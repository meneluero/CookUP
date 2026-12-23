# AGENTS.md

## Cel projektu
CookUP+ to projekt na przedmiot WDPAI. Jest to miejsce dla beatmakerów do wymiany pętli audio
i wspólnego tworzenia utworów. Jeden użytkownik wrzuca pętlę, inni ją pobierają, dorabiają swoją
część i odsyłają ją jako collab.

Priorytet: najprostsze działające rozwiązanie, które spełnia wymagania prowadzącego.
Figma jest tylko inspiracją wizualną, nie odwzorowujemy jej 1:1.
Pełna lista funkcji, ekranów i checklista wymagań jest w `README.md`.

## Model domeny
- **Pętla (loop)** - jeden plik audio + okładka + tytuł, gatunek, BPM i tonacja.
- **Collab** - plik audio innego użytkownika powiązany z pętlą. Ma status: oczekuje, zaakceptowany albo odrzucony.
- Nie robimy stemów, paczek, utworów, sesji, czatu ani wersjonowania.

## Role i uprawnienia
- **Gość** - przegląda, filtruje i odsłuchuje pętle, widzi profile.
- **Starter** (rola domyślna) - może wgrać maksymalnie 5 pętli i pobierać tylko MP3.
- **Pro** - bez limitu pętli, pobieranie WAV. Przycisk „Upgrade” na stronie Pricing tylko zmienia rolę, nie ma płatności.
- **Admin** - prosty panel: lista użytkowników (zmiana roli, usuwanie) i lista pętli (usuwanie).
- Limit 5 pętli dla Startera sprawdzamy w PHP i dodatkowo wyzwalaczem w bazie.
- Uprawnienia zawsze sprawdzamy po stronie serwera.

## Stack
- PHP 8.3 obiektowo, własne MVC (Controller / Repository / View).
- Własny router na regexach - parametry ścieżki (np. `/loops/{id}`) i query (np. `?genre=trap&bpm_min=120`).
- PostgreSQL przez PDO z prepared statements.
- Czysty JavaScript (Fetch API) i czysty CSS. Bez npm, bundlerów i frameworków.
- Composer tylko dla PHPMailer i PHPUnit.
- Docker Compose: nginx, php-fpm (z cronem), postgres, mailpit i pgAdmin do pracy lokalnej (`docker-compose.yaml`).
  Produkcja: `compose.production.yaml` (projekt `cookup-production`): Caddy (HTTPS, porty 80/443) → nginx → php,
  baza i Mailpit bez portów na zewnątrz, kod w obrazach, zapisywalny tylko wolumen `uploads`. Opis w README (Deploy).
- Konfiguracja w `.env`, w repo trzymamy `.env.example`.

## Struktura
Obecnie:
- `public/index.php` - punkt wejścia, tutaj rejestrujemy trasy.
- `src/Routing.php` - dopasowanie tras i uruchamianie kontrolerów (`get`, `post`, `patch`, `delete`).
- `src/Controller/` - kontrolery w namespace `App\Controller`, dziedziczą po `AppController`.
- `src/Entity/` - encje w namespace `App\Entity` (`Loop`, `User` ze stałymi ról i językiem konta, `Collab` ze stałymi statusów):
  prywatne pola i gettery. Kontrolery przekazują do widoków encje, nie tablice. `Loop` ma autora (`userId`), ścieżki
  `audioPath` / `coverPath` i listy dozwolonych `GENRES` / `KEYS`; format (mp3/wav) wynika z rozszerzenia pliku.
  `Collab` może nie mieć autora (`userId` i `getAuthorName()` = null po usunięciu konta; tekst „Usunięte konto” daje widok).
- `src/Repository/` - repozytoria w namespace `App\Repository`, dziedziczą po `Repository`
  (`transaction()` - kilka operacji w jednej transakcji). Cały SQL jest tutaj (prepared statements),
  wiersze z bazy mapujemy na encje. `LoopRepository` czyta z widoku `loop_details` (pętla + nazwa autora).
  `LoopFilter` - sprawdzone filtry listy pętli z adresu; `FavoriteRepository` - tabela `favorites`;
  `CollabRepository` czyta z widoku `collab_details`, decyzja `review()` zmienia tylko collab w stanie `pending`.
  `UserRepository` obsługuje też język konta i newsletter (`findNewsletterRecipients()`, `markNewsletterSent()` -
  tabela `newsletter_sends`, jeden wpis na osobę i tydzień).
- `src/Database.php` + `config.php` - połączenie PDO z PostgreSQL. Dane logowania z `.env`
  (przez `environment` usługi `php` w `docker-compose.yaml`), połączenie otwierane przy pierwszym zapytaniu.
  `PGTZ` w obu plikach compose = polska strefa czasowa połączenia z bazą (daty na stronie i tydzień newslettera).
  W `config.php` są też `MAIL_*` i `APP_URL` (adres strony do linków w mailach z crona), z domyślnymi wartościami.
- Zależności (repozytoria) tworzymy w `public/index.php` i przekazujemy kontrolerom przez fabryki w `Routing`.
- Sesja startuje tylko w `public/index.php` (strict mode, ciasteczko HttpOnly + SameSite=Lax,
  `session_cache_limiter('nocache')` = `Cache-Control: no-store`, więc Wstecz po wylogowaniu nie pokaże strony).
  W sesji trzymamy tylko `user_id`, `user_name` i `csrf_token`. Roli nie trzymamy w sesji - zawsze czytamy ją z bazy.
- `AppController` - wspólne metody: `isPost()`, `redirect()` (303), `requireLogin()`, `requireUser()`,
  `requireRole()` (zła rola = 403), `requireCsrfToken()`, `forbidden()`, `destroySession()`,
  `isPostTooLarge()` (formularz z plikami większy niż post_max_size), `t()` (tekst z `lang/`), `language()` (język żądania),
  `safeBackUrl()` (adres powrotu tylko w serwisie, ochrona przed open redirect) i `loginUrl()` (`/login?back=bieżący adres`). `render()` dodaje do każdego widoku
  `csrfToken`, `currentUserName`, `lang`, `dateFormat`, `currentUrl`, `loginUrl` i funkcję `$t('klucz', [parametry])` (wynik już po `htmlspecialchars()`).
- `ApiController` - baza kontrolerów `/api/...`: `json()`, `jsonError()` (`{"error": tekst z lang/}`), `noContent()` (204), `jsonBody()` (zły JSON = 400). Nadpisuje `unauthorized()` (401 zamiast
  przekierowania), `forbidden()` (403 w JSON) i `submittedCsrfToken()` (token z nagłówka `X-CSRF-Token`),
  więc te same `requireUser()` / `requireCsrfToken()` działają w API. `ApiErrorController` - nieznany adres `/api/...` i błąd 500 w JSON
  (dla zwykłych adresów robi to `DefaultController`; wybór w `public/index.php`).
- `UploadController` - baza `LoopController` i `CollabController`: `checkFile()` (błąd pliku dopisany do listy) i `saveWithFiles()`
  (transakcja: wiersz + przeniesienie plików, sprzątanie po błędzie).
- `LoopApiController` - `GET /api/loops` (filtry z query, `LoopFilter`, zła wartość = 400) oraz
  `POST` / `DELETE /api/loops/{id}/favorite` (ulubione).
- `SecurityController` - rejestracja, logowanie i wylogowanie (POST + CSRF). Chronione akcje
  zaczynają się od `requireUser()` albo `requireRole()` (np. `/profile`, `/admin`). Gość trafia na `/login?back=...`
  (ukryte pole `back` w formularzu), po zalogowaniu wraca pod ten adres (przez `safeBackUrl()`, domyślnie `/profile`).
  Po 5 nieudanych logowaniach w 15 minut blokada (429); próby zapisuje `FailedLoginRepository` (tabela `failed_logins`, bez haseł).
  Błędy formularzy (także złe dane logowania) mają kod 422.
  Rejestracja nie zdradza, czy e-mail jest zajęty (to samo przekierowanie co nowe konto).
  Po rejestracji wysyła mail przez `MailService` (nowe konto: powitanie, zajęty adres: ostrzeżenie do właściciela);
  błąd poczty idzie do logu i daje `?mail=failed`, konto zostaje zapisane.
- `src/Service/` - serwisy w namespace `App\Service`: `MailService` (PHPMailer, SMTP z `config.php`,
  lokalnie Mailpit `mailpit:1025`, podgląd http://localhost:8025; treść w języku strony, newsletter w języku konta), `UploadService` (sprawdza plik: finfo,
  rozszerzenie, rozmiar; zapisuje pod losową nazwą do `public/uploads/audio|covers`, kasuje pliki) i `Translator`
  (tekst dla klucza z `lang/pl.php` / `lang/en.php`, parametry `{nazwa}`; brakujący klucz wraca jako sam klucz).
- `src/Exception/ValidationException.php` - błąd walidacji z kluczem tekstu i parametrami; rzucają go klasy bez
  dostępu do tłumaczeń (`UploadService`, `LoopFilter`), a kontroler zamienia klucz na tekst.
- `lang/pl.php`, `lang/en.php` - wszystkie teksty interfejsu, walidacji, błędów API i maili (te same klucze w obu plikach).
  Polski jest domyślny. `LanguageController` - `POST /language` (CSRF): ciasteczko `lang` na rok (zalogowanemu też
  `users.language`) i powrót pod adres z pola `back` (tylko ścieżka w serwisie, inaczej `/`).
  Rejestracja zapisuje język strony w koncie. Gatunki, tonacje i nazwy planów to dane - nie tłumaczymy ich.
- `LoopController` - lista (`/loops`), szczegóły, upload (`/loops/new`: limit Startera w PHP, zapis pętli
  i plików w transakcji, potem `/loops/{id}?uploaded=1` z komunikatem tylko dla autora) i pobieranie
  (`/loops/{id}/download`: Starter tylko MP3 i własne pliki). Reklama Pro na `/loops` tylko dla gościa i Startera.
  Na stronie pętli autor widzi wszystkie collaby, pozostali tylko zaakceptowane.
- `CollabController` - `/loops/{id}/collab`: wysłanie collabu (nie do własnej pętli, jeden oczekujący na osobę,
  plik przez `UploadService` do `public/uploads/collabs`, zapis w transakcji).
- `CollabApiController` - `PATCH /api/collabs/{id}` z `{"status": "accepted"|"rejected"}`: decyzja autora pętli
  (403 dla innych, 422 gdy już oceniony). Przyciski obsługuje `loops.js` (przed odrzuceniem pyta `confirm()`).
- `ProfileController` - `/profile` (własny: pętle i limit, ulubione, collaby przychodzące z liczbą „Do oceny” i wysłane, zapis/wypisanie
  z newslettera przez `POST /profile/newsletter` z `newsletter=1|0`) oraz `/users/{id}`
  (publiczny, widzi go gość: nazwa, rola, pętle, bez e-maila). Oba używają widoku `profile.html.php` (`isPublic`).
  Nazwa producenta na karcie pętli i autor collabu to linki do `/users/{id}` (API `/api/loops` podaje `userId`).
- `PricingController` - plany i Upgrade (Starter → Pro, tylko zmiana roli).
- `AdminController` - panel `/admin`: zmiana roli i usuwanie kont, usuwanie pętli (razem z plikami pętli i jej collabów).
  Admin nie zmienia ani nie usuwa siebie.
- `docker/db/init.sql` - schemat bazy, wykonywany automatycznie przy pierwszym starcie z pustym wolumenem.
  Zawiera funkcję `user_loop_count()`, wyzwalacz `loops_starter_limit` (limit 5 pętli Startera), widoki `loop_details`
  i `collab_details`, indeks częściowy `collabs_one_pending_idx` i tabelę `newsletter_sends`. `collabs.user_id` ma `ON DELETE SET NULL`, reszta FK `CASCADE`.
  Cały folder `docker/db` jest montowany jako skrypty startowe bazy, więc nie wkładamy tam eksportu.
- `database/cookup.sql` - eksport: schemat + dane demo (import i ponowny eksport: README). Po zmianie schematu albo seedów
  zrób go od nowa z czystej bazy (tylko konta demo, puste `failed_logins` i `newsletter_sends`).
- `scripts/seed-users.php` - konta demo (starter, pro, admin; hasło w README). Uruchamiamy przed `seed-loops.php`.
- `scripts/seed-loops.php` - 8 pętli (4 Startera, 4 Pro; MP3 i WAV), 4 collaby (zaakceptowany, 2 oczekujące, odrzucony) i ulubione.
  Gotowe pliki są w `scripts/demo/{audio,covers,collabs}` (własna synteza i grafiki); skrypt zawsze kopiuje brakujące do `public/uploads`
  pod stałymi nazwami `demo-*` (te same ścieżki ma `database/cookup.sql`), a wpisy dodaje tylko do pustej tabeli `loops`.
- `docs/screenshots/` - zrzuty ekranu i raport Lighthouse do README.
- `scripts/send-newsletter.php` - newsletter (pętle z 7 dni, maks. 10) do zapisanych, w języku konta. Wpis w `newsletter_sends`
  i wysyłka w jednej transakcji: błąd poczty cofa wpis, ponowne uruchomienie dosyła brakujące, bez duplikatów.
  Uruchamia go cron (`docker/php/crontab`, poniedziałek 8:00 UTC); wynik w `docker compose logs php`.
- `scripts/clean-failed-logins.php` - kasuje z `failed_logins` wpisy starsze niż 30 dni (cron, codziennie 3:00 UTC).
- `public/uploads/` - pliki użytkowników (poza Gitem); nginx nie wykona tu PHP.
- `public/views/` - widoki `*.html.php`, wspólne fragmenty są w `public/views/partials/`.
  Wspólna strona błędów: `error.html.php` (`AppController::renderError()`), lista błędów formularza: `partials/errors.html.php` (`$errors`).
  `partials/loop-card.html.php` - karta pętli dla list z PHP (strona główna, profil) i dla `<template>` na `/loops`
  (z `$cardLoop = null` dane wstawia `loops.js`); `partials/play-button.html.php` - przycisk Play (pętla albo collab:
  `$playCollab`), ikony Play/Pauza w `partials/play-icons.html.php`;
  `partials/player.html.php` - dolny odtwarzacz (własne sterowanie: Play/Pauza, kształt dźwięku z suwakiem przewijania, czas;
  bez JS zwykłe `<audio controls>` w `<noscript>` na stronie pętli i collabu);
  `partials/limit-pads.html.php` - limit Startera jako 5 padów (profil i upload).
- `public/css/style.css` - jeden wspólny arkusz, zmienne w `:root`, podejście mobile first.
  Wygląd „Sampler”: czarna/biała baza, fiolet tylko jako mała „dioda” (aktywne, wybrane, fokus), czcionka Archivo
  z `public/fonts` (OFL). Kierunek projektu: `PRODUCT.md` i `.impeccable/surfaces/`.
- `public/js/` - czysty JS ładowany z `defer` w `partials/head.html.php` (bez `onclick` w HTML,
  bez `innerHTML` z danymi użytkownika): `theme.js` (motyw), `toggle.js` (zwijane menu i filtry na mniejszych ekranach:
  przycisk `data-toggle` + `aria-controls`; zwijanie tylko przy klasie `js` na `<html>`), `player.js` (dolny odtwarzacz: przyciski `data-play`
  dla pętli i collabów ze stanem Play/Pauza, kształt dźwięku `data-waveform` liczony w przeglądarce z pliku (duży na stronie pętli z `data-waveform-seek`: kliknięcie przewija i włącza pętlę), Spacja = Play/Pauza,
  utwór i pozycja w sessionStorage między stronami; `loops.js` po odświeżeniu listy wysyła zdarzenie `loops-rendered`), `forms.js` (`data-match` dla powtórzenia
  hasła, `data-confirm` przed usuwaniem; teksty komunikatów podaje PHP w atrybutach `data-`).
  Skrypt tylko dla jednej strony kontroler podaje w `'scripts'`, np. `loops.js` (Fetch: lista pętli z `/api/loops`,
  przycisk ulubionych z `partials/favorite-button.html.php`, decyzja o collabach przez PATCH; teksty w `<main data-messages>`).
- `docker/` - Dockerfile dla nginx, php i bazy. nginx: `app.conf` (wspólne reguły: PHP wykonuje tylko `index.php`),
  `nginx.conf` lokalnie (HTTP przekierowuje na HTTPS, certyfikat self-signed tworzony przy budowaniu obrazu),
  `production.conf` za Caddy (HTTP, prawdziwe IP z `X-Forwarded-For`); obraz ma kopię `public/` (na produkcji bez montowania).
  `.dockerignore`: `.env`, `.git`, `vendor`, `public/uploads` nie trafiają do obrazów. php: `composer install --no-dev`,
  `php.ini-production` + `cookup.ini`, `crontab` kopiowany do `/etc/crontabs/root`; CMD tworzy foldery `public/uploads/*` i oddaje je www-data
  (przy starcie, bo katalog projektu lub wolumen przykrywa te z obrazu), uruchamia `crond` w tle (zadania dziedziczą zmienne kontenera)
  i `php-fpm` jako proces nr 1. Wynik zadań kierujemy do `/proc/1/fd/2` (stdout php-fpm to `/dev/null`).
  Po zmianie `crontab` lub Dockerfile: `docker compose up --build -d`.
- `tests/` - testy jednostkowe PHPUnit 12 (namespace `App\Tests`, konfiguracja `phpunit.xml`, `failOnWarning` / `failOnRisky`):
  `Routing`, `AppController::safeBackUrl()`, `UploadService`, `LoopFilter`, `Translator` (też zgodność kluczy i parametrów `lang/`), encje `User` i `Loop`.
  Bez bazy i poczty (pliki tymczasowe w `sys_get_temp_dir()`). PHPUnit jest w `require-dev`; `tests/` i `phpunit.xml`
  są w `.dockerignore`, więc nie trafiają do obrazu produkcyjnego.

## Zasady pracy
- Rób tylko to, o co poproszono. Nie rozbudowuj ponad zakres. Jeśli coś jest niejasne, wybierz prostszą opcję i to zaznacz.
- Kod (klasy, zmienne, tabele) po angielsku. Komentarze krótko po polsku, tylko tam, gdzie coś nie jest oczywiste.
- W plikach PHP zostawiaj `declare(strict_types=1)`.
- Kontroler przygotowuje dane, a widok tylko je wyświetla.
- Dane wyświetlane w HTML zabezpieczaj przez `htmlspecialchars()`.
- Bez duplikacji kodu: wspólny layout i komponenty, bazowy Controller i Repository.
- Interfejs po polsku (domyślnie) i po angielsku. Nowy tekst = nowy klucz w `lang/pl.php` i `lang/en.php` jednocześnie;
  bez tekstów na sztywno w widokach, kontrolerach i JS (JS dostaje teksty od PHP w atrybutach `data-`).
- Nie dodawaj frameworków ani bibliotek bez pytania.
- Commity małe, w formacie `feat:`, `fix:`, `refactor:`, `docs:`, `test:`, `style:`, `chore:`. Commituj tylko na wyraźną prośbę.
- Agent nie commituje ani nie pushuje - robi to autor. Agent proponuje tylko treść commita.

## Uruchamianie i weryfikacja
- Start (w terminalu WSL, w katalogu projektu): `docker compose up --build -d`
- Aplikacja: https://localhost (http://localhost:8080 przekierowuje), Mailpit: http://localhost:8025 (domyślne porty).
  Testy curl z flagą `-k` (certyfikat self-signed). Błędy PHP nie są wyświetlane - są w `docker compose logs php`.
- Dane przykładowe (w tej kolejności): `docker compose exec -T php php scripts/seed-users.php`, potem `scripts/seed-loops.php`
- Newsletter ręcznie (to samo, co robi cron): `docker compose exec -T php php scripts/send-newsletter.php`,
  harmonogram: `docker compose exec php crontab -l`
- Produkcja lokalnie (zajmuje porty 80/443, więc najpierw `docker compose stop`):
  `docker compose -f compose.production.yaml up -d --build`, potem seedy przez `-f compose.production.yaml exec php ...`;
  powrót: `docker compose -f compose.production.yaml down` i `docker compose up -d`.
- Baza (psql): `docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'`
- Sprawdzenie składni: `docker compose exec -T php php -l ścieżka/do/pliku.php`
- Testy: `docker compose exec -T php vendor/bin/phpunit` (lista testów: `--testdox`)
- Po zmianie trasy sprawdź poprawny adres i odpowiedź 404 dla nieistniejącego adresu.
- Przed zakończeniem pokaż `git diff` i podsumuj zmienione pliki.

## Bezpieczeństwo
- Hasła przez `password_hash`, zapytania przez prepared statements, token CSRF w formularzach.
- Po zalogowaniu regeneruj ID sesji. Ciasteczka z flagami HttpOnly i SameSite.
- Upload sprawdzaj po stronie serwera: typ MIME, rozmiar i losowa nazwa pliku.
- nginx wykonuje tylko `public/index.php` - inne pliki `.php` w `public/` (widoki, uploads) dają 404.
  Nie dodawaj do `public/` plików wykonywalnych poza widokami.
- Pełna lista zabezpieczeń (Security Bingo 25/25) jest w `README.md`.
- Nie odczytuj ani nie commituj sekretów z `.env`.
- Nie ruszaj `vendor/` ani `uploads/` (pliki użytkowników).
- Nie wykonuj destrukcyjnych poleceń bez potwierdzenia.
