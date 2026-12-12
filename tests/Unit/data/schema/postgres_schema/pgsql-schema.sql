--
-- PostgreSQL database dump
--

\restrict voN13Jcrkybm9SFO745e32eTcHh83z9yGWjxZBl9dZvZAFLxc7zifH9dABcTA6V

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

SET statement_timeout = 0;
SELECT pg_catalog.set_config('search_path', '', false);

--
-- Name: mood; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.mood AS ENUM (
    'sad',
    'ok'
);

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: settings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.settings (
    id bigint NOT NULL,
    key character varying(255) NOT NULL,
    index integer NOT NULL,
    value jsonb DEFAULT '{"a": 1, "b": [1, 2]}'::jsonb NOT NULL,
    "order" integer DEFAULT 0 NOT NULL
);

--
-- Name: samples; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.samples (
    id bigint CONSTRAINT samples_id_not_null NOT NULL,
    uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    country character(2) NOT NULL,
    name character varying(255) DEFAULT 'it''s (not null), ok'::character varying NOT NULL,
    nickname character varying(255) DEFAULT NULL::character varying,
    label text DEFAULT ('a'::text || 'b'::text) NOT NULL,
    active boolean DEFAULT true NOT NULL,
    price numeric(10,2) NOT NULL,
    ratio double precision,
    ip inet,
    network cidr NOT NULL,
    mac macaddr NOT NULL,
    data bytea NOT NULL,
    mood public.mood DEFAULT 'ok'::public.mood NOT NULL,
    embedding public.vector(3),
    numbers integer[] DEFAULT '{}'::integer[] NOT NULL,
    search tsvector GENERATED ALWAYS AS (to_tsvector('english'::regconfig, (name)::text)) STORED NOT NULL,
    has_nickname boolean GENERATED ALWAYS AS ((nickname IS NOT NULL)) STORED,
    expires_at timestamp(0) without time zone DEFAULT (CURRENT_TIMESTAMP + '01:00:00'::interval) NOT NULL,
    created_at timestamp(0) with time zone,
    CONSTRAINT samples_country_check CHECK (((country)::text = ANY ((ARRAY['nl'::character varying, 'gb'::character varying])::text[])))
);

--
-- Name: samples samples_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.samples
    ADD CONSTRAINT samples_pkey PRIMARY KEY (id);

\unrestrict voN13Jcrkybm9SFO745e32eTcHh83z9yGWjxZBl9dZvZAFLxc7zifH9dABcTA6V
