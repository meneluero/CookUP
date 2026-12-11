-- Schemat bazy CookUP+.
-- PostgreSQL wykonuje ten plik automatycznie przy pierwszym starcie z pustym wolumenem
-- (docker-compose.yaml podpina katalog docker/db jako /docker-entrypoint-initdb.d).
-- Ręcznie: docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < docker/db/init.sql
-- Plik można uruchomić wiele razy, ale CREATE TABLE IF NOT EXISTS nie zmienia tabeli, która już istnieje.

CREATE TABLE IF NOT EXISTS users (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    -- wynik password_hash(), nigdy samo hasło; 255 znaków zostawia miejsce na inne algorytmy
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'starter',
    newsletter BOOLEAN NOT NULL DEFAULT FALSE,
    -- język konta (rejestracja, przełącznik PL/EN) - w nim idzie newsletter
    language VARCHAR(2) NOT NULL DEFAULT 'pl',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_role_check CHECK (role IN ('starter', 'pro', 'admin')),
    CONSTRAINT users_language_check CHECK (language IN ('pl', 'en'))
);

-- jeden e-mail = jedno konto, bez względu na wielkość liter (ostatnia linia obrony przy rejestracji)
CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique ON users (LOWER(email));

CREATE TABLE IF NOT EXISTS loops (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- autor pętli; usunięcie konta usuwa też jego pętle (a przez nie wpisy w ulubionych)
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    title VARCHAR(150) NOT NULL,
    genre VARCHAR(50) NOT NULL,
    bpm SMALLINT NOT NULL,
    musical_key VARCHAR(20) NOT NULL,
    -- w bazie tylko ścieżki do plików w public/uploads, same pliki leżą na dysku serwera
    audio_path VARCHAR(255) NOT NULL,
    cover_path VARCHAR(255) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- baza sama pilnuje sensownych wartości, niezależnie od kodu PHP
    CONSTRAINT loops_bpm_check CHECK (bpm BETWEEN 40 AND 300)
);

-- indeksy pod pętle autora, filtrowanie po gatunku i sortowanie od najnowszych
CREATE INDEX IF NOT EXISTS loops_user_id_idx ON loops (user_id);
CREATE INDEX IF NOT EXISTS loops_genre_idx ON loops (genre);
CREATE INDEX IF NOT EXISTS loops_created_at_idx ON loops (created_at DESC);

-- ulubione: para (użytkownik, pętla), każda para najwyżej raz (klucz główny).
-- ON DELETE CASCADE - usunięcie konta albo pętli usuwa też jej wpisy w ulubionych
CREATE TABLE IF NOT EXISTS favorites (
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    loop_id BIGINT NOT NULL REFERENCES loops (id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, loop_id)
);

-- klucz główny przyspiesza "ulubione użytkownika", ten indeks - kasowanie wpisów przy usuwaniu pętli
CREATE INDEX IF NOT EXISTS favorites_loop_id_idx ON favorites (loop_id);

-- nieudane logowania: dziennik do audytu i podstawa blokady po zbyt wielu próbach. Bez haseł.
CREATE TABLE IF NOT EXISTS failed_logins (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address INET NOT NULL,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- pod zapytanie "ile nieudanych prób dla tego e-maila w ostatnich minutach"
CREATE INDEX IF NOT EXISTS failed_logins_email_idx ON failed_logins (email, attempted_at);

-- wysłane newslettery: najwyżej jeden na osobę w tygodniu (klucz główny), więc ponowne
-- uruchomienie skryptu po awarii poczty wysyła tylko brakujące maile, bez duplikatów
CREATE TABLE IF NOT EXISTS newsletter_sends (
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    -- poniedziałek tygodnia, za który poszedł newsletter
    week DATE NOT NULL,
    sent_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, week)
);

-- FUNKCJA: ile pętli ma użytkownik. Liczymy w jednym miejscu - korzysta z niej wyzwalacz niżej
-- i PHP (LoopRepository::countByUser(), np. "4/5 loops used" dla Startera).
CREATE OR REPLACE FUNCTION user_loop_count(p_user_id BIGINT) RETURNS INTEGER
LANGUAGE sql STABLE AS $$
    SELECT count(*)::integer FROM loops WHERE user_id = p_user_id;
$$;

-- WYZWALACZ: Starter może mieć najwyżej 5 pętli (ta sama liczba co User::STARTER_LOOP_LIMIT w PHP).
-- PHP sprawdza limit wcześniej i pokazuje czytelny komunikat, a baza pilnuje go zawsze - także przy INSERT z pominięciem aplikacji.
CREATE OR REPLACE FUNCTION enforce_starter_loop_limit() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    -- FOR UPDATE blokuje wiersz autora do końca transakcji, więc dwa równoległe uploady
    -- tej samej osoby liczą pętle po kolei, a nie oba naraz
    PERFORM 1 FROM users WHERE id = NEW.user_id AND role = 'starter' FOR UPDATE;

    IF FOUND AND user_loop_count(NEW.user_id) >= 5 THEN
        RAISE EXCEPTION 'Starter accounts can upload at most 5 loops'
            USING ERRCODE = 'check_violation';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS loops_starter_limit ON loops;
CREATE TRIGGER loops_starter_limit
    BEFORE INSERT ON loops
    FOR EACH ROW EXECUTE FUNCTION enforce_starter_loop_limit();

-- WIDOK: pętla razem z nazwą autora (JOIN). Aplikacja czyta listy i szczegóły pętli z widoku, nie z tabeli.
CREATE OR REPLACE VIEW loop_details AS
SELECT loops.*, users.name AS producer
FROM loops
JOIN users ON users.id = loops.user_id;

-- collaby: plik audio innego użytkownika dołączony do pętli, z decyzją autora pętli (status)
CREATE TABLE IF NOT EXISTS collabs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- usunięta pętla zabiera swoje collaby
    loop_id BIGINT NOT NULL REFERENCES loops (id) ON DELETE CASCADE,
    -- usunięte konto współtwórcy: collab zostaje przy pętli (np. zaakceptowana wersja), tylko bez autora
    user_id BIGINT NULL REFERENCES users (id) ON DELETE SET NULL,
    audio_path VARCHAR(255) NOT NULL,
    message VARCHAR(500) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT collabs_status_check CHECK (status IN ('pending', 'accepted', 'rejected'))
);

CREATE INDEX IF NOT EXISTS collabs_loop_id_idx ON collabs (loop_id);
CREATE INDEX IF NOT EXISTS collabs_user_id_idx ON collabs (user_id);

-- indeks unikalny CZĘŚCIOWY: jedna osoba ma najwyżej jeden oczekujący collab przy danej pętli
CREATE UNIQUE INDEX IF NOT EXISTS collabs_one_pending_idx ON collabs (loop_id, user_id) WHERE status = 'pending';

-- WIDOK: collab z nazwą autora oraz tytułem i właścicielem pętli. Czytają z niego strona pętli,
-- profil (przychodzące i wysłane) i akceptacja. LEFT JOIN, bo autor mógł usunąć konto (user_id = NULL).
CREATE OR REPLACE VIEW collab_details AS
SELECT collabs.*, users.name AS author_name, loops.title AS loop_title, loops.user_id AS loop_owner_id
FROM collabs
JOIN loops ON loops.id = collabs.loop_id
LEFT JOIN users ON users.id = collabs.user_id;
