# CookUP+

Projekt zaliczeniowy na przedmiot WDPAI.

Autor: Wiktor Kościółek ([meneluero](https://github.com/meneluero))

Projekt jednoosobowy. Zakres prac: projekt bazy danych, backend w PHP, interfejs (HTML, CSS, JavaScript), konfiguracja Dockera, testy i dokumentacja.

CookUP+ to miejsce dla beatmakerów do wymiany pętli audio i wspólnego tworzenia utworów. Jeden użytkownik wrzuca pętlę (np. melodię), inni ją pobierają, dorabiają swoją część (np. perkusję) i odsyłają ją jako collab. Aplikacja umożliwia ciągłe odtwarzanie muzyki podczas przeglądania bazy, łatwe filtrowanie i wgrywanie plików. Ma dwa poziomy kont, automatyczny newsletter, pełną responsywność, tryb ciemny/jasny oraz interfejs po polsku i angielsku.

## Spis treści
- [Funkcje](#funkcje)
- [Role i uprawnienia](#role-i-uprawnienia)
- [Ekrany](#ekrany)
- [Flow aplikacji](#flow-aplikacji)
- [Technologie](#technologie)
- [Architektura](#architektura)
- [Routing / endpointy](#routing--endpointy)
- [Baza danych (ERD)](#baza-danych-erd)
- [Uruchomienie](#uruchomienie)
- [Bezpieczeństwo](#bezpieczeństwo)
- [Upload plików](#upload-plików)
- [Collaby](#collaby)
- [Tłumaczenia (PL/EN)](#tłumaczenia-plen)
- [E-mail i CRON](#e-mail-i-cron)
- [Deploy](#deploy)
- [Dostępność (WCAG)](#dostępność-wcag)
- [Testy](#testy)
- [Checklista wymagań](#checklista-wymagań)

## Funkcje
- Przeglądanie, wyszukiwanie i filtrowanie pętli (gatunek, BPM, tonacja, sortowanie) bez przeładowania strony (Fetch API).
- Odsłuchiwanie pętli i collabów w odtwarzaczu na dolnym pasku (przycisk „Odtwórz”, w czasie grania „Pauza”). Odtwarzacz ma własne sterowanie: kształt dźwięku liczony w przeglądarce z pliku (bez zapisu w bazie), który służy też do przewijania, czas i skrót Spacja. Na stronie pętli kliknięcie w duży kształt dźwięku przewija w to miejsce, a jeśli pętla nie gra, włącza ją od tego miejsca. Zapamiętuje utwór i pozycję między stronami; po przejściu na inną stronę wznawia się jednym kliknięciem, bo przeglądarki nie pozwalają samodzielnie włączać dźwięku.
- Wgrywanie pętli: plik audio (MP3/WAV) i okładka (JPG/PNG/WEBP). Pliki są zapisywane na serwerze, a w bazie przechowywany jest tylko URL.
- Pobieranie pętli i dodawanie ich do ulubionych.
- Collab: użytkownik wysyła swoją wersję pętli, a właściciel ją akceptuje albo odrzuca. Zaakceptowane collaby są widoczne pod pętlą.
- Profil: własne pętle (z limitem Startera), ulubione, collaby (przychodzące i wysłane) i przycisk zapisu na newsletter albo wypisania. Publiczny profil producenta (`/users/{id}`: nazwa, rola, pętle, bez e-maila) widzi każdy, także gość - prowadzi do niego nazwa producenta przy pętli i autora collabu.
- Newsletter: co poniedziałek (CRON + PHPMailer) zapisani użytkownicy dostają maila z pętlami dodanymi w ostatnich 7 dniach, w języku swojego konta (PL albo EN).
- Tryb ciemny i jasny, interfejs PL i EN.

## Role i uprawnienia
| Rola | Uprawnienia |
|---|---|
| Gość | przegląda, filtruje i odsłuchuje pętle, widzi profile |
| Starter (domyślna) | wszystko co gość + pobieranie MP3, maks. 5 wgranych pętli, collaby, ulubione |
| Pro | wszystko co Starter + bez limitu pętli, pobieranie WAV |
| Admin | panel administracyjny: zmiana ról i usuwanie użytkowników, usuwanie pętli |

Przejście na Pro odbywa się przyciskiem „Przejdź na Pro” na stronie Cennik (bez płatności).

## Ekrany
1. Home
2. Loops - lista z wyszukiwarką i filtrami
3. Szczegóły pętli
4. Upload pętli
5. Collab - wysłanie collabu do pętli; przychodzące i wysłane collaby są na profilu
6. Profil (własny) i publiczny profil producenta
7. Pricing
8. Logowanie / rejestracja
9. Panel admina
10. Strony błędów (403, 404)

Zrzuty pokazują działającą aplikację z danymi demo (kliknięcie otwiera pełny rozmiar).

### Desktop (1280 px)
| Strona główna, tryb ciemny | Lista pętli z filtrami, gra „Szkło” |
|---|---|
| ![Strona główna z listą najnowszych pętli, tryb ciemny](docs/screenshots/desktop-home.png) | ![Lista pętli z filtrami i dolnym odtwarzaczem, tryb ciemny](docs/screenshots/desktop-loops.png) |

| Szczegóły pętli z zaakceptowanym collabem, tryb jasny | Profil Startera z limitem 4 z 5 |
|---|---|
| ![Strona pętli „Ostatni tramwaj” z kształtem dźwięku i collabem, tryb jasny](docs/screenshots/desktop-petla.png) | ![Profil Startera z limitem pętli i listą własnych pętli, tryb ciemny](docs/screenshots/desktop-profil.png) |

| Panel admina, tryb jasny |
|---|
| ![Panel admina: zmiana ról, usuwanie kont i pętli, tryb jasny](docs/screenshots/desktop-admin.png) |

### Telefon (390 px)
| Strona główna | Rozwinięte filtry | Szczegóły pętli | Upload pętli | Wysłanie collabu |
|---|---|---|---|---|
| ![Strona główna na telefonie, tryb jasny](docs/screenshots/mobile-home.png) | ![Lista pętli na telefonie z rozwiniętymi filtrami, tryb ciemny](docs/screenshots/mobile-loops-filtry.png) | ![Strona pętli na telefonie, gra pętla, tryb ciemny](docs/screenshots/mobile-petla.png) | ![Formularz uploadu na telefonie z limitem Startera, tryb jasny](docs/screenshots/mobile-upload.png) | ![Formularz collabu na telefonie, tryb ciemny](docs/screenshots/mobile-collab.png) |

## Flow aplikacji
Główna ścieżka - od pętli do wspólnej wersji:

```mermaid
flowchart LR
    A[Producent A<br>wgrywa pętlę] --> B[Pętla na liście<br>/loops]
    B --> C[Producent B słucha,<br>pobiera i dogrywa swoją część]
    C --> D[Wysyła collab<br>/loops/id/collab]
    D --> E{Producent A<br>ocenia}
    E -- Zaakceptuj --> F[Collab słychać<br>pod pętlą, widzą go wszyscy]
    E -- Odrzuć --> G[Collab widzi<br>tylko autor pętli i nadawca]
```

1. **Gość zakłada konto.** Przegląda i odsłuchuje pętle bez logowania. Gdy chce pobrać pętlę, polubić ją albo wysłać collab, trafia na logowanie i po nim wraca na tę samą stronę. Rejestracja (`/register`) tworzy konto Starter i wysyła mail powitalny.
2. **Starter wgrywa pętlę.** `/loops/new` → formularz z plikiem audio i okładką → serwer sprawdza dane i pliki → strona nowej pętli z potwierdzeniem. Po piątej pętli formularz znika, a strona proponuje plan Pro.
3. **Inny producent szuka pętli.** `/loops` → filtry (gatunek, BPM, tonacja) odświeżają listę bez przeładowania → odsłuch w dolnym pasku → strona pętli → pobranie pliku.
4. **Collab.** Producent wysyła swoją wersję z wiadomością. Autor pętli widzi na profilu „Do oceny”, odsłuchuje collab na stronie pętli i klika „Zaakceptuj” albo „Odrzuć”.
5. **Przejście na Pro.** `/pricing` → „Przejdź na Pro” → znika limit pętli i można pobierać WAV.
6. **Admin** (`/admin`) zmienia role, usuwa konta i pętle razem z plikami.

## Technologie
- PHP 8.3 (obiektowo, własne MVC i router)
- PostgreSQL
- JavaScript (Fetch API), HTML, CSS
- Docker Compose: nginx, php-fpm (z CRON-em), postgres, pgAdmin, mailpit; na produkcji dodatkowo Caddy (HTTPS)
- Composer: PHPMailer, PHPUnit

## Architektura
1. Nginx przekazuje każde żądanie do `public/index.php` (front controller).
2. W `index.php` są zarejestrowane trasy, np. `$routing->get('/loops/{id}', LoopController::class, 'show')`.
3. `Routing::dispatch()` zamienia każdą trasę na wyrażenie regularne (`{id}` pasuje tylko do cyfr), dopasowuje adres, tworzy kontroler i wywołuje jego metodę z parametrem, np. `show(1)`.
4. Kontroler pobiera dane z repozytorium (zapytanie SQL do PostgreSQL, wynik jako encje) i wywołuje `render()`.
5. `AppController::render()` przekazuje dane do widoku. Widoki korzystają ze wspólnych fragmentów (nagłówek, nawigacja, odtwarzacz).
6. Gdy żadna trasa nie pasuje, wyświetlany jest widok 404 z kodem odpowiedzi 404.
7. Adresy `/api/...` obsługują kontrolery dziedziczące po `ApiController`: zamiast widoku HTML zwracają JSON z kodem HTTP. Dotyczy to też błędów 404 i 500 (`ApiErrorController`).
8. Upload pętli i wysłanie collabu mają wspólną klasę bazową `UploadController`: sprawdzenie pliku i zapis wiersza razem z plikami w transakcji są napisane raz.

### Fetch API: lista pętli na stronie `/loops`
1. Serwer wysyła stronę z filtrami, pustą listą i szablonem karty (`<template>`).
2. `public/js/loops.js` po każdej zmianie filtra wysyła `fetch('/api/loops?genre=Trap&bpm_min=120')` i zapisuje filtry w adresie strony (`/loops?genre=Trap`).
3. `LoopApiController::index()` sprawdza parametry (`LoopFilter`, zła wartość = 400), `LoopRepository::findByFilter()` wykonuje `SELECT ... WHERE` z parametrami (prepared statement).
4. Odpowiedź `{"data": [...]}` - JavaScript buduje karty przez `textContent` (bez `innerHTML`) i pokazuje stan: ładowanie, liczba wyników, brak wyników, błąd z serwera albo brak sieci.
5. Serduszko „Ulubiona” wysyła `POST` (dodaj) albo `DELETE` (usuń) na `/api/loops/{id}/favorite` z tokenem CSRF w nagłówku `X-CSRF-Token`. Gdy sesja wygasła (401), skrypt przenosi na `/login?back=...`, a po zalogowaniu wraca na listę z tymi samymi filtrami.

## Routing / endpointy
| Metoda | Ścieżka | Dostęp | Opis |
|---|---|---|---|
| GET | `/` | wszyscy | strona główna |
| GET | `/loops` | wszyscy | lista pętli z filtrami (dane pobiera JavaScript z `/api/loops`) |
| GET | `/loops/{id}` | wszyscy | szczegóły pętli: okładka, odtwarzacz (404 dla nieistniejącego id) |
| GET, POST | `/loops/new` | zalogowany | upload pętli (Starter maks. 5, przy limicie POST daje 403) |
| GET | `/loops/{id}/download` | zalogowany | pobranie pliku; Starter tylko MP3 i własne pliki, cudzy WAV daje 403 |
| GET, POST | `/loops/{id}/collab` | zalogowany, nie autor pętli | wysłanie collabu (plik audio + wiadomość); do własnej pętli 403, drugi oczekujący 409 |
| GET | `/pricing` | wszyscy | plany, przycisk zależy od roli |
| POST | `/pricing/upgrade` | Starter | zmiana roli na Pro, bez płatności |
| GET, POST | `/login` | gość | logowanie; `?back=/ścieżka` - po zalogowaniu powrót pod ten adres (tylko w serwisie, inaczej `/profile`) |
| GET, POST | `/register` | gość | rejestracja |
| POST | `/logout` | zalogowany | wylogowanie |
| POST | `/language` | wszyscy | zmiana języka (`lang=pl` albo `en`, token CSRF): ciasteczko `lang` i powrót na tę samą stronę; zalogowanemu zapisuje też język w koncie (w nim idzie newsletter) |
| GET | `/profile` | zalogowany | własny profil: pętle, ulubione, collaby przychodzące i wysłane, newsletter |
| POST | `/profile/newsletter` | zalogowany | zapis (`newsletter=1`) albo wypisanie (`newsletter=0`) z newslettera, powrót na `/profile` |
| GET | `/users/{id}` | wszyscy | publiczny profil producenta: nazwa, rola, pętle (bez e-maila); nieistniejące id daje 404 |
| GET | `/admin` | Admin | panel admina |
| POST | `/admin/users/{id}/role` | Admin | zmiana roli (400 dla nieznanej roli) |
| POST | `/admin/users/{id}/delete` | Admin | usunięcie konta |
| POST | `/admin/loops/{id}/delete` | Admin | usunięcie pętli |
| GET | `/api/loops` | wszyscy | JSON z listą pętli (z formatem pliku `mp3` / `wav`); filtry: `genre`, `bpm_min`, `bpm_max` (40-300), `key`, `q`, `sort` (`latest`, `bpm_asc`, `bpm_desc`, `title`), `favorites=1` (tylko zalogowany) |
| POST | `/api/loops/{id}/favorite` | zalogowany | dodanie do ulubionych: 201, albo 200 gdy pętla już była w ulubionych |
| DELETE | `/api/loops/{id}/favorite` | zalogowany | usunięcie z ulubionych: 204 bez treści |
| PATCH | `/api/collabs/{id}` | autor pętli | decyzja o collabie: JSON `{"status": "accepted"}` albo `"rejected"`, odpowiedź 200 |

- Uprawnienia sprawdza serwer na początku każdej akcji. Gość na stronie dla zalogowanych trafia na `/login?back=adres` (303) i po zalogowaniu wraca na tę stronę, a zalogowany bez wymaganej roli dostaje **403**. Adres powrotu musi być ścieżką w serwisie (`//evil.com` czy `https://...` dają `/profile`), więc nie ma open redirect.
- API odpowiada JSON-em `{"data": ...}` albo `{"error": "komunikat"}`: **400** zła wartość filtra albo niepoprawny JSON, **401** brak logowania, **403** zły token CSRF albo collab cudzej pętli, **404** nieistniejąca pętla, collab albo adres (albo pętli nie ma w ulubionych), **422** zły status albo collab już oceniony, **500** błąd serwera (szczegóły tylko w logu).
- Rola jest czytana z bazy przy każdym żądaniu, więc zmiana roli w panelu admina działa od razu.
- Formularz z błędami wraca z kodem **422** i wpisanymi danymi (bez hasła i plików), a plik większy niż limit serwera daje **413**.
- Każdy formularz POST wymaga tokenu CSRF (bez niego 403). `{id}` przyjmuje tylko cyfry, a nieistniejące id daje 404.

## Baza danych (ERD)
Obecny schemat (PostgreSQL):

```mermaid
erDiagram
    LOOPS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint user_id FK "users.id, ON DELETE CASCADE, indeks"
        varchar title "NOT NULL, max 150"
        varchar genre "NOT NULL, indeks"
        smallint bpm "NOT NULL, CHECK 40-300"
        varchar musical_key "NOT NULL"
        varchar audio_path "NOT NULL, ścieżka w public/uploads/audio"
        varchar cover_path "NOT NULL, ścieżka w public/uploads/covers"
        text description "NULL"
        timestamptz created_at "NOT NULL, DEFAULT now, indeks"
        timestamptz updated_at "NOT NULL, DEFAULT now"
    }
    USERS ||--o{ LOOPS : "wgrywa"
    USERS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        varchar name "NOT NULL, max 120"
        varchar email "NOT NULL, UNIQUE (bez względu na wielkość liter)"
        varchar password_hash "NOT NULL, wynik password_hash()"
        varchar role "NOT NULL, DEFAULT starter, CHECK starter/pro/admin"
        boolean newsletter "NOT NULL, DEFAULT false"
        varchar language "NOT NULL, DEFAULT pl, CHECK pl/en"
        timestamptz created_at "NOT NULL, DEFAULT now"
    }
    NEWSLETTER_SENDS {
        bigint user_id PK, FK "users.id, ON DELETE CASCADE"
        date week PK "poniedziałek tygodnia wysyłki"
        timestamptz sent_at "NOT NULL, DEFAULT now"
    }
    USERS ||--o{ NEWSLETTER_SENDS : "dostaje newsletter"
    FAVORITES {
        bigint user_id PK, FK "users.id, ON DELETE CASCADE"
        bigint loop_id PK, FK "loops.id, ON DELETE CASCADE, indeks"
        timestamptz created_at "NOT NULL, DEFAULT now"
    }
    USERS ||--o{ FAVORITES : "dodaje do ulubionych"
    LOOPS ||--o{ FAVORITES : "jest w ulubionych"
    COLLABS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        bigint loop_id FK "loops.id, ON DELETE CASCADE, indeks"
        bigint user_id FK "users.id, NULL, ON DELETE SET NULL, indeks"
        varchar audio_path "NOT NULL, ścieżka w public/uploads/collabs"
        varchar message "NULL, max 500"
        varchar status "NOT NULL, DEFAULT pending, CHECK pending/accepted/rejected"
        timestamptz created_at "NOT NULL, DEFAULT now"
    }
    LOOPS ||--o{ COLLABS : "dostaje collaby"
    USERS |o--o{ COLLABS : "wysyła"
    FAILED_LOGINS {
        bigint id PK "GENERATED ALWAYS AS IDENTITY"
        varchar email "NOT NULL, indeks z attempted_at, bez FK (także nieistniejące konta)"
        inet ip_address "NOT NULL"
        timestamptz attempted_at "NOT NULL, DEFAULT now"
    }
```

Akcje na referencjach:
- `ON DELETE CASCADE` - usunięcie konta usuwa jego pętle i wpisy w `newsletter_sends`; usunięcie pętli usuwa jej collaby i wpisy w `favorites`.
- `ON DELETE SET NULL` (`collabs.user_id`) - gdy współtwórca usunie konto, jego collab zostaje przy cudzej pętli (np. zaakceptowana wersja), a jako autor pokazuje się „Usunięte konto” („Deleted account” po angielsku).
- Indeks unikalny częściowy `collabs_one_pending_idx` (`WHERE status = 'pending'`) - jedna osoba ma najwyżej jeden oczekujący collab przy danej pętli.

### Widok, funkcja, wyzwalacz, transakcja
| Obiekt | Co robi | Gdzie go używamy |
|---|---|---|
| Widok `loop_details` | pętla razem z nazwą autora (`JOIN users`) | `LoopRepository` czyta listy i szczegóły pętli z widoku zamiast z tabeli |
| Funkcja `user_loop_count(user_id)` | liczy pętle użytkownika | wyzwalacz poniżej oraz PHP (`LoopRepository::countByUser()`, licznik „4 z 5” na profilu) |
| Wyzwalacz `loops_starter_limit` (`BEFORE INSERT ON loops`) | Starter może mieć najwyżej 5 pętli; blokuje wiersz autora (`FOR UPDATE`), więc dwa równoległe uploady nie obejdą limitu | każdy `INSERT INTO loops`, także z pominięciem aplikacji (PHP sprawdza limit wcześniej, z czytelnym komunikatem) |
| Widok `collab_details` | collab z nazwą autora oraz tytułem i właścicielem pętli (`JOIN loops`, `LEFT JOIN users` - autor może być usunięty) | `CollabRepository`: collaby na stronie pętli, przychodzące i wysłane na profilu, sprawdzenie autora pętli przy decyzji |
| Transakcja (`Repository::transaction()`) | zapis wiersza i przeniesienie plików razem - albo wszystko, albo nic | upload pętli i wysłanie collabu (oba przez `UploadController::saveWithFiles()`); przy błędzie baza się cofa, a zapisane pliki są kasowane. Newsletter: wpis w `newsletter_sends` i wysyłka maila - błąd poczty cofa wpis |

Sprawdzenie wyzwalacza (konto demo Starter ma 4 pętle, więc po jednym uploadzie ma 5):
```bash
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT email, user_loop_count(id) FROM users"'
```


Schemat bazy: `docker/db/init.sql` - PostgreSQL wykonuje go automatycznie przy pierwszym starcie z pustym wolumenem.

### Eksport i import (`database/cookup.sql`)
Plik zawiera cały schemat (tabele, widoki, funkcje, wyzwalacz, indeksy) i dane demo: 3 konta, 8 pętli, 4 collaby i ulubione. Nie ma w nim danych prawdziwych osób.

Import. Działa na pustej bazie i na już używanej, ale **zastępuje tabele aplikacji, więc obecne dane znikną**:
```bash
docker compose exec -T db sh -c 'psql -q -v ON_ERROR_STOP=1 -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/cookup.sql
# w bazie są tylko ścieżki do plików - ten skrypt dokłada audio i okładki demo do public/uploads
docker compose exec php php scripts/seed-loops.php
```
Ponowny eksport (`sed` usuwa linie `\restrict`, których nie zna starszy `psql` i pgAdmin):
```bash
docker compose exec -T db sh -c 'pg_dump --clean --if-exists --no-owner --no-privileges --column-inserts -U "$POSTGRES_USER" "$POSTGRES_DB"' | sed -E '/^\\(un)?restrict /d' > database/cookup.sql
```

## Uruchomienie
Potrzebne programy: Git i Docker z Docker Compose (np. Docker Desktop; na Windows polecenia wpisuj w terminalu WSL). PHP, Composer i PostgreSQL działają w kontenerach, więc nie trzeba ich instalować. Wolne porty: 443, 8080, 8025, 5433 i 5050 (wszystkie oprócz 443 można zmienić w `.env`).

```bash
git clone https://github.com/meneluero/CookUP.git
cd CookUP
cp .env.example .env
docker compose up --build -d
docker compose exec php composer install
# konta demo, po jednym dla każdej roli (uruchomienie drugi raz niczego nie dubluje)
docker compose exec php php scripts/seed-users.php
# przykładowe pętle, collaby i ulubione razem z plikami ze scripts/demo (potrzebują kont demo, też bez dublowania)
docker compose exec php php scripts/seed-loops.php
```

### Zmienne środowiskowe (`.env`)
Plik `.env` nie trafia do repozytorium. Wzór z bezpiecznymi wartościami jest w `.env.example`.

| Zmienna | Do czego służy |
|---|---|
| `APP_PORT` | port HTTP, który przekierowuje na https://localhost (domyślnie 8080) |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | nazwa bazy, użytkownik i hasło (używają ich kontenery `db` i `php`) |
| `POSTGRES_PORT` | port bazy na komputerze, np. dla DBeavera (5433) |
| `MAILPIT_PORT` | podgląd wysłanych maili (8025) |
| `PGADMIN_CONTAINER_NAME`, `PGADMIN_DEFAULT_EMAIL`, `PGADMIN_DEFAULT_PASSWORD`, `PGADMIN_PORT` | pgAdmin do pracy lokalnej (5050) |
| `DOMAIN` | tylko produkcja: domena, dla której Caddy pobiera certyfikat HTTPS |

### Konta demo
Hasło do wszystkich kont: `demo1234`

| Rola | E-mail | Co można pokazać |
|---|---|---|
| Starter („Nocna Taśma”) | `starter@cookup.test` | ma 4 pętle: jeden upload przejdzie (5/5), kolejny zablokuje limit; cudzą pętlę MP3 („Most o północy”) pobierze, a cudzego WAV („Szkło”) nie (403); przy pętli „Blok 12” czeka collab do oceny; Upgrade na Pro; wejście na `/admin` kończy się 403 |
| Pro („Piwnica 808”) | `pro@cookup.test` | plan Pro oznaczony jako obecny, pobieranie WAV („Blok 12”), upload bez limitu; przy jego pętli „Szkło” czeka collab do oceny |
| Admin („Admin CookUP+”) | `admin@cookup.test` | panel admina (link na profilu): zmiana ról, usuwanie kont i pętli |

Muzyka i okładki w `scripts/demo/` powstały na potrzeby projektu (dźwięk z syntezy w kodzie, grafiki SVG) - nie ma tam cudzych nagrań ani zdjęć.

Podgląd tabeli w bazie:
```bash
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "\d loops"'
```

Po zmianie `docker/db/init.sql` na bazie, która już istnieje (plik można uruchomić wielokrotnie; nowe tabele, funkcje, widoki i wyzwalacze się dodadzą, ale istniejącej tabeli `CREATE TABLE IF NOT EXISTS` nie zmienia):
```bash
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/init.sql
```
- Aplikacja: https://localhost (adres `http://localhost:8080` przekierowuje na HTTPS). Certyfikat jest lokalny, więc przy pierwszym wejściu przeglądarka pokaże ostrzeżenie - kliknij „Zaawansowane”, potem „Przejdź do localhost”.
- Mailpit: http://localhost:8025

## Bezpieczeństwo
### Security Bingo (25/25)
| Pole | Zabezpieczenie | Jak jest zrobione i jak to sprawdzić |
|---|---|---|
| A1 | Ochrona przed SQL injection | Każde zapytanie w `src/Repository/` idzie przez `prepare()` z parametrami, także filtry listy pętli (`LoopRepository::findByFilter()`). `/api/loops?genre=' OR 1=1 --` zwraca pustą listę. |
| B1 | Nie zdradzam, czy e-mail istnieje | `SecurityController::login()`: ten sam komunikat „Nieprawidłowy e-mail lub hasło.” dla złego hasła i dla nieistniejącego konta, w obu przypadkach kod 422. |
| C1 | Walidacja e-maila na serwerze | `filter_var($email, FILTER_VALIDATE_EMAIL)` w `register()`; zły format daje „Podaj prawidłowy adres e-mail.” |
| D1 | UserRepository: singleton / DI | DI: repozytoria są tworzone raz w `public/index.php` i trafiają do kontrolerów przez fabryki w `Routing`. Jedno połączenie PDO na żądanie (`Database::connect()`). DI zamiast singletonu, bo łatwiej je podmienić w testach. |
| E1 | Logowanie tylko przez HTTPS | nginx: port 80 przekierowuje (301) na `https://`, port 443 z certyfikatem (`docker/nginx/`). `curl -I http://localhost:8080/login` daje `Location: https://localhost/login`. |
| A2 | Login i rejestracja: dane tylko z POST | `login()` i `register()`: GET tylko wyświetla formularz, dane czyta wyłącznie gałąź POST. Trasy w `public/index.php` to biała lista metod (np. PUT `/login` daje 404). |
| B2 | Token CSRF w logowaniu | Ukryte pole `csrfToken` w `login.html.php`, porównanie `hash_equals()` w `AppController::isCsrfTokenValid()`. Zły token daje 403. |
| C2 | Token CSRF w rejestracji | Jak B2 (ten sam widok i ta sama metoda). API (`fetch`) wysyła token w nagłówku `X-CSRF-Token`. |
| D2 | Limit długości danych | Imię do 120 znaków, e-mail do 255, hasło 8-72 bajty (`SecurityController`, także `maxlength` w formularzu), wyszukiwarka do 100 (`LoopFilter`), tytuł pętli do 150 i opis do 1000 znaków, pliki: audio do 15 MB, okładka do 2 MB (`UploadService`, limity PHP i nginx). |
| E2 | Hasła jako hash | `password_hash($password, PASSWORD_DEFAULT)` (bcrypt), w bazie tylko kolumna `password_hash`. |
| A3 | Hasła nie trafiają do logów | Hasła nigdzie nie logujemy. `zend.exception_ignore_args = On` usuwa argumenty funkcji ze śladów wyjątków w logu. Tabela `failed_logins` nie ma kolumny na hasło. |
| B3 | Nowe ID sesji po logowaniu | `session_regenerate_id(true)` w `login()` po poprawnym haśle (ochrona przed session fixation). |
| C3 | Ciasteczko HttpOnly | `session_set_cookie_params()` w `public/index.php`. Nagłówek: `Set-Cookie: PHPSESSID=...; path=/; secure; HttpOnly; SameSite=Lax`. |
| D3 | Ciasteczko Secure | `'secure' => true` - cały ruch idzie przez HTTPS (E1). |
| E3 | SameSite | `Lax`, a nie `Strict`: przy `Strict` osoba wchodząca z linku w mailu (newsletter) widziałaby się jako wylogowana. `Lax` i tak nie dołącza ciasteczka do formularzy POST z obcych stron. |
| A4 | Limit prób logowania | 5 nieudanych prób w ciągu 15 minut dla jednego e-maila blokuje logowanie na 15 minut (kod 429, „Zbyt wiele nieudanych prób logowania...”). Blokada jest sprawdzana przed hasłem, więc w tym czasie nawet dobre hasło nie przechodzi. |
| B4 | Złożoność hasła | Minimum 8 znaków (serwer i `minlength`), maksimum 72 bajty (dalszą część hasła bcrypt i tak pomija). |
| C4 | Sprawdzanie e-maila przy rejestracji | `findByEmail()` i unikalny indeks `users_email_unique`. Zajęty e-mail kończy się tym samym przekierowaniem i komunikatem co nowe konto („Dziękujemy za rejestrację!...”). |
| D4 | Escapowanie w widokach (XSS) | `htmlspecialchars()` w widokach, `textContent` w `public/js/loops.js`. Pętla z tytułem `<img src=x onerror=...>` wyświetla się jako zwykły tekst. |
| E4 | Brak surowych błędów na produkcji | `php.ini-production` (`display_errors = Off`, błędy w `docker compose logs php`), `expose_php = Off` (brak nagłówka z wersją PHP). Wyjątki łapie `public/index.php` i pokazuje ogólną stronę 500. nginx wykonuje tylko `index.php`, więc `/views/admin.html.php` daje 404. |
| A5 | Sensowne kody HTTP | 303 po formularzach, 400 (zły filtr), 401 (API bez logowania), 403 (zła rola, zły CSRF), 404, 409 (drugi oczekujący collab), 413 (za duży plik), 422 (błędy w formularzu, złe dane logowania), 429 (blokada logowania), 500; w API także 201 i 204. |
| B5 | Hasło nie trafia do widoków | Widok logowania dostaje tylko komunikaty, a wpisane hasło nie wraca do formularza. |
| C5 | Z bazy tylko potrzebne dane | Konkretne kolumny zamiast `SELECT *`. API zwraca tylko pola z `Loop::jsonSerialize()`, bez danych kont. |
| D5 | Poprawne wylogowanie | `POST /logout` z tokenem CSRF, `AppController::destroySession()` czyści `$_SESSION`, usuwa ciasteczko i wywołuje `session_destroy()`. `Cache-Control: no-store`, więc przycisk Wstecz nie pokaże chronionej strony. |
| E5 | Dziennik nieudanych logowań | Tabela `failed_logins`: e-mail, IP (`INET`) i czas, bez hasła. Wpisy starsze niż 30 dni usuwa codziennie CRON. Podgląd: `docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB" -c "SELECT email, ip_address, attempted_at FROM failed_logins ORDER BY id DESC LIMIT 10"'` |

Pozostałe zabezpieczenia: uprawnienia sprawdzane po stronie serwera przy każdym żądaniu (rola czytana z bazy), sekrety tylko w `.env` (poza repozytorium).

Znane ograniczenia:
- Lokalny certyfikat jest self-signed, więc przeglądarka pokazuje ostrzeżenie. W konfiguracji produkcyjnej prawdziwy certyfikat pobiera Caddy (zob. [Deploy](#deploy)).
- Blokada liczy próby dla e-maila, więc ktoś może celowo zablokować cudze konto na 15 minut.
- Czas odpowiedzi nie jest wyrównany: ktoś mierzący czas mógłby odróżnić istniejące konto od nieistniejącego.

## Upload plików
- Formularz `/loops/new` (multipart, token CSRF) przyjmuje plik audio i okładkę. Sprawdza je `src/Service/UploadService.php`:
  - prawdziwy typ pliku z zawartości (`finfo`): audio `audio/mpeg` albo WAV, okładka `image/jpeg`, `image/png` albo `image/webp`;
  - rozszerzenie w nazwie z listy dozwolonych (np. skrypt PHP przemianowany na `.png` odpada na obu sprawdzeniach);
  - rozmiar: audio do 15 MB, okładka do 2 MB; błędy przesyłania PHP.
- Plik dostaje losową nazwę (32 znaki hex) i rozszerzenie wynikające z prawdziwego typu, trafia do `public/uploads/audio/` albo `public/uploads/covers/`. **W bazie zapisujemy tylko ścieżkę** (`loops.audio_path`, `loops.cover_path`).
- nginx nie wykona żadnego pliku `.php` z `public/uploads/` (PHP uruchamia tylko `index.php`). Folder jest poza Gitem (`.gitignore`).
- Zapis pętli i plików jest w jednej transakcji, a usunięcie pętli albo konta przez admina kasuje też pliki z dysku.
- Znane ograniczenie: odsłuch jest publiczny (gość może słuchać pętli), więc znając adres pliku z odtwarzacza, da się pobrać WAV z pominięciem `/loops/{id}/download`. Pełna ochrona wymagałaby osobnego podglądu MP3 w niskiej jakości.

## Collaby
1. Zalogowany producent (nie autor pętli) otwiera `/loops/{id}/collab`, wgrywa swoją wersję (MP3/WAV do 15 MB, ten sam `UploadService` co przy pętlach) i dopisuje wiadomość.
2. Collab trafia do bazy ze statusem `pending`; zapis wiersza i pliku jest w jednej transakcji.
3. Autor pętli widzi na jej stronie oczekujące collaby z odtwarzaczem i przyciskami „Zaakceptuj” i „Odrzuć”. Kliknięcie wysyła `PATCH /api/collabs/{id}` (Fetch, JSON) i zmienia status bez przeładowania strony.
4. Zapytanie `UPDATE ... WHERE status = 'pending'` zmienia status tylko raz - druga decyzja (np. z drugiej karty) dostaje 422.
5. Zaakceptowane collaby widzą i słyszą wszyscy pod pętlą. Na profilu są tabele „Przychodzące” (collaby do moich pętli) i „Wysłane” (moje collaby), ze statusem.

## Tłumaczenia (PL/EN)
- Wszystkie teksty interfejsu, komunikaty walidacji, błędy (także w JSON-ie z API) i e-maile są w `lang/pl.php` i `lang/en.php` jako `klucz => tekst`, np. `'loops.title' => 'Przeglądaj pętle'`. Oba pliki mają te same klucze.
- `src/Service/Translator.php` zwraca tekst dla klucza i podstawia parametry, np. `'Tytuł może mieć najwyżej {max} znaków.'`. Kontrolery wołają `$this->t('klucz')`, widoki `$t('klucz')` (wynik jest już przepuszczony przez `htmlspecialchars()`).
- `UploadService` i `LoopFilter` nie znają języka strony, więc rzucają `ValidationException` z kluczem tekstu, a kontroler zamienia go na komunikat.
- Domyślny język to polski. Przełącznik PL/EN w nagłówku to formularz `POST /language` z tokenem CSRF. Zapisuje ciasteczko `lang` (na rok, `HttpOnly`, `Secure`, `SameSite=Lax`) i wraca na tę samą stronę. Adres powrotu musi być ścieżką w serwisie (np. `/loops?genre=Trap`), inny (`//evil.com`, `https://...`) daje `/`, więc nie ma open redirect. Nieznana wartość ciasteczka = polski.
- Razem z językiem zmienia się `<html lang="pl|en">` (czytnik ekranu czyta z właściwą wymową) i format daty (`08.12.2026` / `8 Dec 2026`).
- JavaScript nie ma tekstów na sztywno: komunikaty dla `loops.js` przygotowuje PHP w atrybucie `data-messages`.
- Nazwy gatunków i tonacji (`Trap`, `C minor`) oraz planów (`Starter`, `Pro`) to dane z bazy, więc się nie tłumaczą.

## E-mail i CRON
### Mail po rejestracji (PHPMailer + Mailpit)
- Po rejestracji `SecurityController` wywołuje `MailService` (`src/Service/MailService.php`), który wysyła wiadomość przez SMTP (PHPMailer) na `mailpit:1025`.
- Lokalnie poczta nie wychodzi do internetu: Mailpit przechwytuje ją i pokazuje na http://localhost:8025 (treść, nagłówki i źródło wiadomości).
- Nowe konto dostaje mail powitalny z imieniem, w języku, w którym użytkownik oglądał stronę (PL albo EN). Przy zajętym adresie właściciel konta dostaje ostrzeżenie o próbie rejestracji, a formularz pokazuje ten sam komunikat co przy nowym koncie (nie zdradza, kto ma u nas konto).
- Awaria serwera poczty nie cofa rejestracji: konto zostaje zapisane, przekierowanie dostaje `?mail=failed`, użytkownik widzi krótki komunikat, a szczegóły trafiają do logu (`docker compose logs php`).
- Test awarii: `docker compose stop mailpit`, rejestracja nowego konta, `docker compose logs php`, na koniec `docker compose start mailpit`.
- Konfiguracja w `config.php`: `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM`, `MAIL_FROM_NAME` ze zmiennych środowiskowych (domyślnie Mailpit).

### Newsletter (CRON)
- Co poniedziałek o 8:00 (czas kontenera, UTC) skrypt `scripts/send-newsletter.php` wysyła zapisanym użytkownikom mail z najnowszymi pętlami z ostatnich 7 dni (najwyżej 10, z linkami). Mail jest w języku konta (`users.language`, zapisywany przy rejestracji i przy zmianie PL/EN po zalogowaniu), a stopka mówi, jak się wypisać.
- Zapis i wypisanie: pole przy rejestracji oraz przycisk „Zapisz się” / „Wypisz się” na profilu (`POST /profile/newsletter` z tokenem CSRF).
- Dlaczego w tle, a nie przy żądaniu: wysyłka do wielu osób trwa, a strona nie może czekać na serwer poczty. Skrypt uruchomiony przez CRON można też bezpiecznie powtórzyć, gdy poczta nie działała.
- Bez duplikatów: tabela `newsletter_sends` (klucz główny: użytkownik + tydzień). Wpis i wysyłka są w jednej transakcji, więc błąd SMTP cofa wpis, skrypt kończy się kodem 1, a ponowne uruchomienie w tym samym tygodniu dosyła tylko brakujące maile. Bez nowych pętli skrypt niczego nie wysyła.
- CRON działa w kontenerze php: harmonogram jest w `docker/php/crontab`, `docker/php/Dockerfile` kopiuje go do obrazu i uruchamia `crond` w tle obok `php-fpm`. Wynik trafia do `docker compose logs php`, np. `2026-12-14 08:00:01 [newsletter] 3 new loops, 2 emails sent, 0 failed.`
- Linki w mailu biorą adres strony z `APP_URL` (`config.php`, domyślnie `https://localhost`), bo skrypt z CRON-a nie ma żądania HTTP.

Pokaz bez czekania na poniedziałek:
1. Zaloguj się, na profilu kliknij „Zapisz się”, wgraj pętlę (newsletter bierze pętle z ostatnich 7 dni).
2. Uruchom skrypt ręcznie - to samo polecenie, które wykonuje CRON:
   ```bash
   docker compose exec php php scripts/send-newsletter.php
   ```
3. Mail jest w Mailpit: http://localhost:8025. Drugie uruchomienie w tym samym tygodniu pokaże `0 emails sent`.

Sprawdzenie CRON-a: `docker compose exec php crontab -l` (harmonogram) i `docker compose exec php ps` (proces `crond -b`). Po zmianie `docker/php/crontab` trzeba przebudować obraz: `docker compose up --build -d`.

### Czyszczenie dziennika logowań (CRON)
Codziennie o 3:00 (UTC) skrypt `scripts/clean-failed-logins.php` usuwa z `failed_logins` wpisy starsze niż 30 dni. Blokada logowania potrzebuje tylko ostatnich 15 minut, a adresów e-mail i IP nie trzymamy dłużej, niż to potrzebne. Ręcznie: `docker compose exec php php scripts/clean-failed-logins.php`.

## Deploy
Konfiguracja produkcyjna jest gotowa i przetestowana na własnym komputerze. Aplikacja nie jest wystawiona na stałe w internecie: instrukcja laboratorium pozwala nie kupować serwera VPS, dlatego poniżej są kroki wdrożenia.

```
Internet → Caddy :443 (HTTPS) → nginx :80 → PHP-FPM :9000 → PostgreSQL
```

| Plik | Co robi |
|---|---|
| `compose.production.yaml` | kontenery produkcyjne (osobny projekt `cookup-production`); lokalny `docker-compose.yaml` zostaje bez zmian |
| `Caddyfile` | Caddy: automatyczny certyfikat HTTPS (Let's Encrypt) dla domeny z `DOMAIN`, przekierowanie HTTP → HTTPS, kompresja |
| `docker/nginx/production.conf` | nginx za Caddy: zwykłe HTTP w wewnętrznej sieci, prawdziwy adres IP odwiedzającego z nagłówka `X-Forwarded-For` |
| `docker/nginx/app.conf` | reguły wspólne dla lokalnej i produkcyjnej konfiguracji nginx (PHP wykonuje tylko `index.php`) |
| `.dockerignore` | `.env` z hasłami, `.git` i pliki użytkowników nie trafiają do obrazów |

Czym produkcja różni się od wersji lokalnej:
- Na zewnątrz wystawiony jest tylko Caddy (porty 80 i 443). Baza, nginx i Mailpit działają wyłącznie w wewnętrznej sieci `app-network`; nie ma pgAdmina.
- Kod jest w obrazach (PHP razem z bibliotekami z `composer install --no-dev`), bez montowania katalogu projektu. Zapisywać można tylko w wolumenie `uploads` (pętle, okładki, collaby), a nginx czyta go w trybie tylko do odczytu.
- Dane leżą w nazwanych wolumenach (`pg-data`, `uploads`, certyfikaty Caddy), więc przetrwają restart i aktualizację. `restart: unless-stopped` uruchamia kontenery po restarcie serwera.
- CRON działa tak samo; linki w mailach prowadzą pod `https://` + `DOMAIN`.

Test na własnym komputerze (bez serwera):
```bash
docker compose stop    # wersja lokalna zajmuje port 443
docker compose -f compose.production.yaml up -d --build
docker compose -f compose.production.yaml exec php php scripts/seed-users.php
docker compose -f compose.production.yaml exec php php scripts/seed-loops.php
```
Strona działa pod https://localhost (bez domeny Caddy wystawia lokalny certyfikat, więc przeglądarka pokaże ostrzeżenie). Powrót do wersji lokalnej: `docker compose -f compose.production.yaml down`, potem `docker compose up -d`.

Wdrożenie na serwer VPS (Ubuntu 24.04, publiczny IPv4, co najmniej 2 GB RAM):
1. Utwórz VPS z kluczem SSH. W firewallu dostawcy otwórz porty TCP 22, 80 i 443.
2. Na serwerze: użytkownik `deploy` z `sudo`, zapora UFW (najpierw `sudo ufw allow OpenSSH`, potem `80/tcp`, `443/tcp` i `sudo ufw enable`) oraz Docker Engine z oficjalnego repozytorium Dockera.
3. Domena: rekord DNS `A` z adresem IP serwera. Bez kupowania domeny można użyć adresu `cookup.<IP serwera>.sslip.io` (np. `cookup.203.0.113.10.sslip.io`) - wskazuje na serwer bez ustawiania DNS.
4. Pobranie projektu i konfiguracja:
   ```bash
   git clone https://github.com/meneluero/CookUP.git /srv/apps/cookup
   cd /srv/apps/cookup
   cp .env.example .env
   nano .env              # DOMAIN=twoja.domena i własne silne POSTGRES_PASSWORD
   git check-ignore .env  # wypisze .env, czyli plik z hasłami nie trafi do Gita
   ```
5. Uruchomienie i dane demo:
   ```bash
   docker compose -f compose.production.yaml config --quiet
   docker compose -f compose.production.yaml up -d --build
   docker compose -f compose.production.yaml exec php php scripts/seed-users.php
   docker compose -f compose.production.yaml exec php php scripts/seed-loops.php
   ```
6. Sprawdzenie: `curl -I https://twoja.domena` z własnego komputera, na serwerze `docker compose -f compose.production.yaml ps` i `docker compose -f compose.production.yaml logs --tail=100 proxy` (tak samo `server` i `php`). Brak certyfikatu zwykle oznacza, że domena jeszcze nie wskazuje na serwer albo port 80 jest zamknięty.
7. Aktualizacja - najpierw kopia bazy (poza katalogiem projektu), potem nowa wersja:
   ```bash
   docker compose -f compose.production.yaml exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' > ~/backup-$(date +%F).sql
   git pull --ff-only
   docker compose -f compose.production.yaml up -d --build
   ```
   Zmiany w `docker/db/init.sql` nie zmieniają istniejącej bazy - migrację uruchamiamy osobno, po kopii.

Znane ograniczenia:
- Mailpit na produkcji nie jest wystawiony, więc maile (powitanie, newsletter) zostają na serwerze. Prawdziwa wysyłka wymaga dostawcy SMTP (`MAIL_HOST`, `MAIL_PORT` w `environment` usługi `php`) i logowania SMTP w `MailService`.
- Konta demo mają jawne hasło `demo1234` - na publicznym serwerze po prezentacji trzeba je usunąć albo zmienić im hasła.

## Dostępność (WCAG)
Cel: WCAG 2.1 na poziomie AA, dodatkowo automatyczne reguły z WCAG 2.2 AA. Badanie z 22.12.2026, przeglądarka Microsoft Edge, aplikacja z danymi demo.

| Narzędzie | Zakres | Wynik |
|---|---|---|
| Lighthouse 13.9.1 (Accessibility) | 9 ekranów: strona główna, lista pętli, szczegóły pętli, rejestracja, cennik, upload, profil, panel admina, collab | **100/100** na każdym |
| axe-core 4.14.1 (WCAG 2.1 A/AA, 2.2 AA i dobre praktyki) | 100 widoków: gość, Starter, Pro i Admin, tryb jasny i ciemny, 1280 i 390 px, także strona 404, pusta lista, błędy formularza i grający odtwarzacz | **0 naruszeń** |
| Klawiatura (Tab, przejście sterowane skryptem) | 933 kroki na wszystkich ekranach, 1280 i 390 px | każdy element ma widoczną ramkę i nie chowa się pod odtwarzaczem |
| Wąski ekran 320 px | wszystkie ekrany | bez przewijania w bok |

![Raport Lighthouse dla listy pętli: Accessibility 100](docs/screenshots/lighthouse.png)

Co znalazło badanie i jak zostało poprawione:

| Problem | Kryterium | Poprawka (`public/css/style.css`) |
|---|---|---|
| Tytuły pętli na listach miały 17 px wysokości | 2.5.8 Rozmiar celu (WCAG 2.2) | większe pole kliknięcia, co najmniej 24 px |
| Element zaznaczony klawiszem Tab chował się całkiem albo częściowo pod dolnym odtwarzaczem (83 miejsca) | 2.4.11 Widoczność fokusu (WCAG 2.2) | `scroll-padding-bottom`, przeglądarka przewija stronę nad odtwarzacz |

Co jeszcze pomaga w dostępności:
- link „Przejdź do treści”, jeden `<h1>` na stronie, nagłówki i sekcje w logicznej kolejności, język strony w `<html lang>`;
- etykieta przy każdym polu, błędy formularzy z `role="alert"`, wyniki filtrowania i potwierdzenia z `role="status"`;
- przyciski z samą ikoną mają tekst dla czytnika, a stan (gra, ulubiona, status collabu) nie jest pokazany samym kolorem;
- `prefers-reduced-motion` wyłącza animacje, `prefers-color-scheme` ustawia motyw przy pierwszej wizycie.

Ograniczenia badania: narzędzia automatyczne wykrywają tylko część problemów. Aplikacja nie była testowana z czytnikiem ekranu. Axe nie potrafił sam ocenić kontrastu tekstu przewiniętego pod dolny odtwarzacz.

## Testy
Testy jednostkowe w PHPUnit 12 (folder `tests/`, konfiguracja `phpunit.xml`). PHPUnit instaluje `composer install` z sekcji „Uruchomienie”.
```bash
docker compose exec -T php vendor/bin/phpunit
# czytelna lista testów
docker compose exec -T php vendor/bin/phpunit --testdox
```
Wynik: `OK (59 tests, 887 assertions)`. Test nie przechodzi także przy ostrzeżeniu albo uwadze PHP.

| Plik | Co sprawdza |
|---|---|
| `tests/RoutingTest.php` | router: właściwa metoda kontrolera, `{id}` jako liczba, query string poza ścieżką, HEAD jak GET; nieznane adresy (złe id, zła metoda, `//nope`, `/loops/1:80`) nic nie wywołują |
| `tests/Controller/AppControllerTest.php` | powrót po zalogowaniu tylko pod adres w serwisie: odrzuca obce strony, `//`, ukośnik wsteczny, znaki sterujące i `javascript:` (ochrona przed open redirect) |
| `tests/Service/UploadServiceTest.php` | prawdziwy PNG i WAV są przyjmowane pod losową nazwą (32 znaki hex), typ ustala zawartość pliku; odrzucenie: brak pliku, za duży, przerwany upload, skrypt PHP nazwany `.png`, PNG z rozszerzeniem `.gif` lub `.php` |
| `tests/Repository/LoopFilterTest.php` | filtry listy pętli z adresu: poprawne wartości, wartości graniczne (BPM 40 i 300, wyszukiwanie do 100 znaków), błędy (BPM poza zakresem lub nie liczba, odwrócony zakres, nieznane sortowanie, za długie wyszukiwanie, tablica zamiast tekstu, uszkodzone znaki UTF-8) |
| `tests/Service/TranslatorTest.php` | parametry `{nazwa}` w PL i EN, brakujący klucz, nieobsługiwany język, domyślny polski; `lang/pl.php` i `lang/en.php` mają te same klucze i te same parametry |
| `tests/Entity/UserTest.php` | role Starter, Pro, Admin i odrzucenie nieznanej roli |
| `tests/Entity/LoopTest.php` | format pliku (mp3 / wav) z rozszerzenia, ID nadawane tylko raz, API dostaje tylko publiczne pola pętli |

Testy nie łączą się z bazą ani z pocztą: sprawdzają logikę i walidację w PHP, więc są szybkie i zawsze dają ten sam wynik.
Reguły w bazie (limit 5 pętli, widoki, kaskady) sprawdzamy ręcznie poleceniami z sekcji [Baza danych](#baza-danych-erd).
PHPUnit i folder `tests/` nie trafiają do obrazu produkcyjnego (`composer install --no-dev`, `.dockerignore`).

## Checklista wymagań
- [x] Dokumentacja w README.md (ze screenami, opisami, flow aplikacji)
- [x] Docker
- [x] Architektura aplikacji MVC
- [x] Routing: regex pattern, path parameter (id), query param
- [x] Kod napisany obiektowo (część backendowa)
- [x] Diagram ERD w README.md (Mermaid)
- [x] Git (systematyka commitów, całość zmergowana do main)
- [x] Realizacja tematu
- [x] HTML
- [x] PostgreSQL
- [x] Złożoność bazy danych
- [x] Eksport bazy do pliku .sql
- [x] PHP
- [x] JavaScript
- [x] Fetch API (AJAX)
- [x] Design
- [x] Responsywność
- [x] Tryb dark/light (data-theme na `<html>`, zapis w localStorage, prefers-color-scheme, skrypt anty-FOUC w `<head>`)
- [x] Zgodność z WCAG (raport w README.md)
- [x] Logowanie
- [x] Sesja użytkownika
- [x] Uprawnienia użytkowników
- [x] Role użytkowników (co najmniej dwie)
- [x] Wylogowywanie
- [x] Widoki, wyzwalacze, funkcje, transakcje
- [x] Akcje na referencjach
- [x] Bezpieczeństwo (security bingo)
- [x] Brak replikacji kodu
- [x] Czystość i przejrzystość kodu
- [x] Tłumaczenia (PL, EN)
- [x] Unit testy
- [x] CRON
- [x] PHPMailer
- [x] Upload zdjęć (plik na serwerze, w bazie tylko URL)
- [x] Zmienne w .env
- [ ] Deploy: konfiguracja produkcyjna gotowa i sprawdzona na własnym komputerze, bez publicznego adresu ([opis](#deploy))
