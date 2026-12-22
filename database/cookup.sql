--
-- PostgreSQL database dump
--


-- Dumped from database version 16.16
-- Dumped by pg_dump version 16.16

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

ALTER TABLE IF EXISTS ONLY public.newsletter_sends DROP CONSTRAINT IF EXISTS newsletter_sends_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.loops DROP CONSTRAINT IF EXISTS loops_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_loop_id_fkey;
ALTER TABLE IF EXISTS ONLY public.collabs DROP CONSTRAINT IF EXISTS collabs_user_id_fkey;
ALTER TABLE IF EXISTS ONLY public.collabs DROP CONSTRAINT IF EXISTS collabs_loop_id_fkey;
DROP TRIGGER IF EXISTS loops_starter_limit ON public.loops;
DROP INDEX IF EXISTS public.users_email_unique;
DROP INDEX IF EXISTS public.loops_user_id_idx;
DROP INDEX IF EXISTS public.loops_genre_idx;
DROP INDEX IF EXISTS public.loops_created_at_idx;
DROP INDEX IF EXISTS public.favorites_loop_id_idx;
DROP INDEX IF EXISTS public.failed_logins_email_idx;
DROP INDEX IF EXISTS public.collabs_user_id_idx;
DROP INDEX IF EXISTS public.collabs_one_pending_idx;
DROP INDEX IF EXISTS public.collabs_loop_id_idx;
ALTER TABLE IF EXISTS ONLY public.users DROP CONSTRAINT IF EXISTS users_pkey;
ALTER TABLE IF EXISTS ONLY public.newsletter_sends DROP CONSTRAINT IF EXISTS newsletter_sends_pkey;
ALTER TABLE IF EXISTS ONLY public.loops DROP CONSTRAINT IF EXISTS loops_pkey;
ALTER TABLE IF EXISTS ONLY public.favorites DROP CONSTRAINT IF EXISTS favorites_pkey;
ALTER TABLE IF EXISTS ONLY public.failed_logins DROP CONSTRAINT IF EXISTS failed_logins_pkey;
ALTER TABLE IF EXISTS ONLY public.collabs DROP CONSTRAINT IF EXISTS collabs_pkey;
DROP TABLE IF EXISTS public.newsletter_sends;
DROP VIEW IF EXISTS public.loop_details;
DROP TABLE IF EXISTS public.favorites;
DROP TABLE IF EXISTS public.failed_logins;
DROP VIEW IF EXISTS public.collab_details;
DROP TABLE IF EXISTS public.users;
DROP TABLE IF EXISTS public.loops;
DROP TABLE IF EXISTS public.collabs;
DROP FUNCTION IF EXISTS public.user_loop_count(p_user_id bigint);
DROP FUNCTION IF EXISTS public.enforce_starter_loop_limit();
--
-- Name: enforce_starter_loop_limit(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.enforce_starter_loop_limit() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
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


--
-- Name: user_loop_count(bigint); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.user_loop_count(p_user_id bigint) RETURNS integer
    LANGUAGE sql STABLE
    AS $$
    SELECT count(*)::integer FROM loops WHERE user_id = p_user_id;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: collabs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.collabs (
    id bigint NOT NULL,
    loop_id bigint NOT NULL,
    user_id bigint,
    audio_path character varying(255) NOT NULL,
    message character varying(500),
    status character varying(20) DEFAULT 'pending'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT collabs_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'accepted'::character varying, 'rejected'::character varying])::text[])))
);


--
-- Name: loops; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.loops (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    title character varying(150) NOT NULL,
    genre character varying(50) NOT NULL,
    bpm smallint NOT NULL,
    musical_key character varying(20) NOT NULL,
    audio_path character varying(255) NOT NULL,
    cover_path character varying(255) NOT NULL,
    description text,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    updated_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT loops_bpm_check CHECK (((bpm >= 40) AND (bpm <= 300)))
);


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(120) NOT NULL,
    email character varying(255) NOT NULL,
    password_hash character varying(255) NOT NULL,
    role character varying(20) DEFAULT 'starter'::character varying NOT NULL,
    newsletter boolean DEFAULT false NOT NULL,
    language character varying(2) DEFAULT 'pl'::character varying NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    CONSTRAINT users_language_check CHECK (((language)::text = ANY ((ARRAY['pl'::character varying, 'en'::character varying])::text[]))),
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['starter'::character varying, 'pro'::character varying, 'admin'::character varying])::text[])))
);


--
-- Name: collab_details; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.collab_details AS
 SELECT collabs.id,
    collabs.loop_id,
    collabs.user_id,
    collabs.audio_path,
    collabs.message,
    collabs.status,
    collabs.created_at,
    users.name AS author_name,
    loops.title AS loop_title,
    loops.user_id AS loop_owner_id
   FROM ((public.collabs
     JOIN public.loops ON ((loops.id = collabs.loop_id)))
     LEFT JOIN public.users ON ((users.id = collabs.user_id)));


--
-- Name: collabs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.collabs ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.collabs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: failed_logins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_logins (
    id bigint NOT NULL,
    email character varying(255) NOT NULL,
    ip_address inet NOT NULL,
    attempted_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_logins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.failed_logins ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.failed_logins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: favorites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.favorites (
    user_id bigint NOT NULL,
    loop_id bigint NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: loop_details; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.loop_details AS
 SELECT loops.id,
    loops.user_id,
    loops.title,
    loops.genre,
    loops.bpm,
    loops.musical_key,
    loops.audio_path,
    loops.cover_path,
    loops.description,
    loops.created_at,
    loops.updated_at,
    users.name AS producer
   FROM (public.loops
     JOIN public.users ON ((users.id = loops.user_id)));


--
-- Name: loops_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.loops ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.loops_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: newsletter_sends; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.newsletter_sends (
    user_id bigint NOT NULL,
    week date NOT NULL,
    sent_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

ALTER TABLE public.users ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Data for Name: collabs; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.collabs (id, loop_id, user_id, audio_path, message, status, created_at) OVERRIDING SYSTEM VALUE VALUES (1, 8, 2, '/uploads/collabs/demo-ostatni-tramwaj-bas-i-perkusja.mp3', 'Perkusja z lekkim swingiem i miękki bas. Twoje akordy zostały bez zmian.', 'accepted', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.collabs (id, loop_id, user_id, audio_path, message, status, created_at) OVERRIDING SYSTEM VALUE VALUES (2, 3, 2, '/uploads/collabs/demo-blok-12-hihaty.mp3', 'Szybkie hi-haty i dzwonki na górze. Daj znać, czy nie za gęsto.', 'pending', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.collabs (id, loop_id, user_id, audio_path, message, status, created_at) OVERRIDING SYSTEM VALUE VALUES (3, 7, 1, '/uploads/collabs/demo-szklo-808.mp3', 'Mocna 808 i perkusja pod Twoje dzwonki.', 'pending', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.collabs (id, loop_id, user_id, audio_path, message, status, created_at) OVERRIDING SYSTEM VALUE VALUES (4, 4, 1, '/uploads/collabs/demo-zimny-beton-rhodes.mp3', 'Wypełniony środek: ciepłe akordy na Rhodesie.', 'rejected', '2026-12-22 17:20:04.198451+00');


--
-- Data for Name: failed_logins; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: favorites; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.favorites (user_id, loop_id, created_at) VALUES (1, 7, '2026-12-22 17:20:04.198451+00');
INSERT INTO public.favorites (user_id, loop_id, created_at) VALUES (1, 6, '2026-12-22 17:20:04.198451+00');
INSERT INTO public.favorites (user_id, loop_id, created_at) VALUES (2, 8, '2026-12-22 17:20:04.198451+00');


--
-- Data for Name: loops; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (1, 1, 'Zielony koc', 'Acoustic', 104, 'G major', '/uploads/audio/demo-zielony-koc.mp3', '/uploads/covers/demo-zielony-koc.png', 'Gitara grana palcami, cztery takty. Dużo miejsca na wokal albo miękką perkusję.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (2, 2, 'Duszny parkiet', 'Other', 124, 'Bb minor', '/uploads/audio/demo-duszny-parkiet.mp3', '/uploads/covers/demo-duszny-parkiet.png', 'Krótkie akordy, bas i stopa na cztery. Gotowa podstawa pod house, brakuje tylko melodii.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (3, 1, 'Blok 12', 'Boom Bap', 90, 'C minor', '/uploads/audio/demo-blok-12.wav', '/uploads/covers/demo-blok-12.png', 'Pianino, bas i surowa perkusja, dwa takty. Szukam kogoś, kto dołoży hi-haty i motyw na refren.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (4, 2, 'Zimny beton', 'Drill', 142, 'F minor', '/uploads/audio/demo-zimny-beton.wav', '/uploads/covers/demo-zimny-beton.png', 'Ciemne pianino i 808 ze slajdami. Środek jest pusty celowo, zostawiam go na Twój pomysł.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (5, 1, 'Kawa o trzeciej', 'R&B / Soul', 92, 'F# minor', '/uploads/audio/demo-kawa-o-trzeciej.mp3', '/uploads/covers/demo-kawa-o-trzeciej.png', 'Akordy na Rhodesie i spokojny bas. Najlepiej brzmi z lekko opóźnionym werblem.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (6, 2, 'Most o północy', 'Synthwave', 110, 'E minor', '/uploads/audio/demo-most-o-polnocy.mp3', '/uploads/covers/demo-most-o-polnocy.png', 'Pulsujący bas, szerokie pady i prosta melodia. Czeka na solo albo wokal.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (7, 2, 'Szkło', 'Trap', 144, 'A minor', '/uploads/audio/demo-szklo.wav', '/uploads/covers/demo-szklo.png', 'Same dzwonki i pad, bez perkusji. Zrób z tego bit po swojemu.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');
INSERT INTO public.loops (id, user_id, title, genre, bpm, musical_key, audio_path, cover_path, description, created_at, updated_at) OVERRIDING SYSTEM VALUE VALUES (8, 1, 'Ostatni tramwaj', 'Lo-fi', 82, 'D minor', '/uploads/audio/demo-ostatni-tramwaj.mp3', '/uploads/covers/demo-ostatni-tramwaj.png', 'Ciepłe akordy z szumem płyty, nagrane późno w nocy. Bez bębnów, żeby każdy mógł dograć swoje.', '2026-12-22 17:20:04.198451+00', '2026-12-22 17:20:04.198451+00');


--
-- Data for Name: newsletter_sends; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.users (id, name, email, password_hash, role, newsletter, language, created_at) OVERRIDING SYSTEM VALUE VALUES (1, 'Nocna Taśma', 'starter@cookup.test', '$2y$10$XxOD3jCICxTrZ73JqJmFOurQYdC0r8dyNtuR3wyfWlHP71VR1iBQe', 'starter', false, 'pl', '2026-12-22 17:20:03.862963+00');
INSERT INTO public.users (id, name, email, password_hash, role, newsletter, language, created_at) OVERRIDING SYSTEM VALUE VALUES (2, 'Piwnica 808', 'pro@cookup.test', '$2y$10$qLY9I6iJkDEJvFq87PZV7uXWfNn/3Ak4SO8qRgmlO0q.20/kbFxwO', 'pro', false, 'pl', '2026-12-22 17:20:03.914251+00');
INSERT INTO public.users (id, name, email, password_hash, role, newsletter, language, created_at) OVERRIDING SYSTEM VALUE VALUES (3, 'Admin CookUP+', 'admin@cookup.test', '$2y$10$.oYnQZMC5.NK/1NGkxAaR.h24dNlf4//VaFz4AShj5gwgFfd0qKta', 'admin', false, 'pl', '2026-12-22 17:20:03.969205+00');


--
-- Name: collabs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.collabs_id_seq', 4, true);


--
-- Name: failed_logins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_logins_id_seq', 1, false);


--
-- Name: loops_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.loops_id_seq', 8, true);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 3, true);


--
-- Name: collabs collabs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.collabs
    ADD CONSTRAINT collabs_pkey PRIMARY KEY (id);


--
-- Name: failed_logins failed_logins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_logins
    ADD CONSTRAINT failed_logins_pkey PRIMARY KEY (id);


--
-- Name: favorites favorites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_pkey PRIMARY KEY (user_id, loop_id);


--
-- Name: loops loops_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loops
    ADD CONSTRAINT loops_pkey PRIMARY KEY (id);


--
-- Name: newsletter_sends newsletter_sends_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.newsletter_sends
    ADD CONSTRAINT newsletter_sends_pkey PRIMARY KEY (user_id, week);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: collabs_loop_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX collabs_loop_id_idx ON public.collabs USING btree (loop_id);


--
-- Name: collabs_one_pending_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX collabs_one_pending_idx ON public.collabs USING btree (loop_id, user_id) WHERE ((status)::text = 'pending'::text);


--
-- Name: collabs_user_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX collabs_user_id_idx ON public.collabs USING btree (user_id);


--
-- Name: failed_logins_email_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX failed_logins_email_idx ON public.failed_logins USING btree (email, attempted_at);


--
-- Name: favorites_loop_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX favorites_loop_id_idx ON public.favorites USING btree (loop_id);


--
-- Name: loops_created_at_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX loops_created_at_idx ON public.loops USING btree (created_at DESC);


--
-- Name: loops_genre_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX loops_genre_idx ON public.loops USING btree (genre);


--
-- Name: loops_user_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX loops_user_id_idx ON public.loops USING btree (user_id);


--
-- Name: users_email_unique; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (lower((email)::text));


--
-- Name: loops loops_starter_limit; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER loops_starter_limit BEFORE INSERT ON public.loops FOR EACH ROW EXECUTE FUNCTION public.enforce_starter_loop_limit();


--
-- Name: collabs collabs_loop_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.collabs
    ADD CONSTRAINT collabs_loop_id_fkey FOREIGN KEY (loop_id) REFERENCES public.loops(id) ON DELETE CASCADE;


--
-- Name: collabs collabs_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.collabs
    ADD CONSTRAINT collabs_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: favorites favorites_loop_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_loop_id_fkey FOREIGN KEY (loop_id) REFERENCES public.loops(id) ON DELETE CASCADE;


--
-- Name: favorites favorites_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: loops loops_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.loops
    ADD CONSTRAINT loops_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: newsletter_sends newsletter_sends_user_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.newsletter_sends
    ADD CONSTRAINT newsletter_sends_user_id_fkey FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- PostgreSQL database dump complete
--


