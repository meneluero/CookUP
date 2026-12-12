# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Beatmakerzy na różnym poziomie.** Początkujący i hobbyści zwykle mają plan Starter i szukają inspiracji oraz kogoś do współpracy. Bardziej zaawansowani producenci mają plan Pro i wiedzą, czego szukają.
- **Dwie sytuacje użycia.**
  - Komputer obok programu do muzyki (DAW): szukanie pętli do bitu, odsłuch, pobieranie, wgrywanie własnych pętli, wysyłanie i ocena collabów.
  - Telefon: przeglądanie i słuchanie w wolnej chwili.
- **Gość (bez konta)** przegląda, filtruje i odsłuchuje pętle oraz widzi publiczne profile.
- **Admin** zarządza kontami (rola, usuwanie) i pętlami (usuwanie).
- **Drugi odbiorca: prowadzący przedmiot WDPAI.** Ocenia projekt według 36 kryteriów podczas pokazu na laptopie autora, z bliska.

## Product Purpose

CookUP+ służy do wymiany pętli audio i wspólnego tworzenia utworów:
1. Jeden użytkownik wrzuca pętlę.
2. Inni ją pobierają, dorabiają swoją część i odsyłają jako collab.
3. Autor pętli akceptuje albo odrzuca collab.

Sukces to:
- beatmaker w kilka sekund znajduje i słyszy pętlę pasującą do bitu (gatunek, BPM, tonacja), pobiera ją i wysyła collab;
- projekt spełnia wymagania prowadzącego (cel: 34+/36 pkt, lista w `README.md` → Checklista wymagań).

## Positioning

- **To nie zwykła biblioteka sampli.** Pętla jest zaproszeniem do współpracy. Cały obieg widać w serwisie: pętla, collab, decyzja autora, a na końcu zaakceptowany collab słychać pod pętlą.
- **Muzyka gra cały czas.** Dolny odtwarzacz pamięta utwór i pozycję między stronami, więc przegląda się, słuchając.

## Operating Context

- Najczęściej używane elementy to Play, BPM, tonacja i gatunek. Przy nich użytkownik decyduje, czy pętla pasuje do bitu.
- Pobrany plik trafia do DAW, więc liczy się format: Starter pobiera MP3, Pro pobiera WAV.
- Autor pętli wraca do serwisu, żeby odsłuchać i ocenić oczekujące collaby.
- Na pokazie prowadzący sprawdza między innymi:
  - design i responsywność;
  - tryb ciemny i jasny;
  - WCAG i tłumaczenia PL/EN;
  - Fetch API: stan ładowania, sukces, błąd;
  - uprawnienia ról.

## Capabilities and Constraints

- **Pętla:** jeden plik audio (MP3/WAV, do 15 MB), okładka (JPG/PNG/WEBP, do 2 MB), tytuł, gatunek, BPM i tonacja.
- **Collab:** plik audio innego użytkownika z wiadomością. Ma status oczekuje, zaakceptowany albo odrzucony.
- **Czego nie robimy:** stemów, paczek, utworów, sesji, czatu ani wersjonowania.
- **Role:**
  - Gość.
  - Starter: rola domyślna, maks. 5 pętli, pobiera tylko MP3.
  - Pro: bez limitu, pobiera WAV. „Przejdź na Pro” na stronie Cennik tylko zmienia rolę, bez płatności.
  - Admin.

  Uprawnienia zawsze sprawdza serwer.
- **Ekrany:** Home, lista pętli z filtrami (Fetch, bez przeładowania), szczegóły pętli, upload, wysłanie collabu, profil własny i publiczny, cennik, logowanie/rejestracja, panel admina, strony błędów 403/404.
- **Poczta:** mail po rejestracji, cotygodniowy newsletter (CRON).
- **Stack:** PHP 8.3 z własnym MVC i widokami `public/views/*.html.php`. Czysty JavaScript i czysty CSS: jeden arkusz `public/css/style.css`, zmienne w `:root`, mobile first. Bez npm, bundlerów i frameworków; nowa biblioteka tylko po zgodzie autora.
- **Teksty:** każdy tekst interfejsu jest w `lang/pl.php` i `lang/en.php` (polski domyślny). JS dostaje teksty od PHP w atrybutach `data-`. Bez `onclick` w HTML i bez `innerHTML` z danymi użytkownika.
- **Wymagane przez prowadzącego:**
  - tryb ciemny i jasny (`data-theme` na `<html>`, zapis w localStorage, `prefers-color-scheme`, skrypt anty-FOUC w `<head>`);
  - pełna responsywność.
- **Ograniczenia przeglądarki i znane braki:**
  - Przeglądarka nie pozwala samej włączyć dźwięku po przejściu na inną stronę, więc odtwarzanie wznawia się jednym kliknięciem.
  - Odsłuch jest publiczny, więc adres pliku z odtwarzacza pozwala pobrać plik z pominięciem limitu formatu.
- **Terminologia:** pętla, collab, producent, Starter, Pro. Gatunki, tonacje i nazwy planów to dane, więc ich nie tłumaczymy.
- **Nierozstrzygnięte:** publiczny deploy. Konfiguracja produkcyjna działa lokalnie, ale nie ma serwera.

## Brand Commitments

- **Nazwa:** CookUP+ (z plusem). Logo jest tekstowe, nie ma plików graficznych marki.
- **Ton:** zwracamy się do użytkownika na „ty”, krótko i konkretnie, po polsku i angielsku.
- **Kolory (decyzja autora z 2026-12-12):** akcent to chłodny fiolet, a baza jest między grafitem a czernią. Bez neonów, gradientów i świecenia.
- **Figma** była tylko inspiracją, nie odwzorowujemy jej.

## Evidence on Hand

- **Dane demo:**
  - `scripts/seed-users.php`: konta starter, pro i admin.
  - `scripts/seed-loops.php`: 5 pętli z wygenerowanymi plikami WAV i okładkami PNG oraz 3 collaby.

  Dane demo zostaną odświeżone podczas przebudowy wyglądu.
- **Czego nie ma:** prawdziwych opinii, statystyk, liczby użytkowników ani logotypów partnerów. Nie wymyślamy ich.

## Product Principles

1. **Najpierw słychać.** Odsłuch jest jednym kliknięciem z każdej listy, a muzyka nie przerywa się przy przeglądaniu.
2. **Liczby do pracy.** BPM, tonacja i format pliku są zawsze widoczne i łatwe do porównania.
3. **Współpraca na wierzchu.** Droga od pętli do collabu i decyzji autora jest krótka i jasna dla obu stron.
4. **Uczciwie.** Plany i limity pokazujemy tak, jak działają: Upgrade bez płatności, limit 5 pętli Startera.
5. **Najprościej, jak się da.** Najprostsze działające rozwiązanie, które spełnia wymagania prowadzącego.

## Accessibility & Inclusion

- WCAG 2.1 AA w obu motywach: kontrast, obsługa klawiaturą, widoczny focus, etykiety pól. Raport WCAG w README jest wymaganiem przedmiotu.
- `<html lang>` zmienia się razem z językiem interfejsu.
- Szanujemy `prefers-reduced-motion`.
