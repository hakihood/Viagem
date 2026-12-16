-- Prepares a Supabase project for Viagem. Run as postgres, the app's own migrations follow.
--
-- The tables live in a schema of their own. The Data API of Supabase publishes the schema
-- public, where its roles get access to every new table, and we keep sessions and offers.
CREATE EXTENSION IF NOT EXISTS postgis WITH SCHEMA extensions;
CREATE EXTENSION IF NOT EXISTS unaccent WITH SCHEMA extensions;

-- The password is set on its own, so that it is never written down here.
CREATE ROLE viagem_app LOGIN;
GRANT viagem_app TO postgres;
GRANT USAGE ON SCHEMA extensions TO viagem_app;
CREATE SCHEMA viagem AUTHORIZATION viagem_app;
ALTER ROLE viagem_app SET search_path = viagem, extensions;

-- PostgreSQL 18 has uuidv7(), Supabase runs 17. The first 48 bits are the time in milliseconds.
CREATE FUNCTION viagem.uuidv7() RETURNS uuid
    LANGUAGE sql VOLATILE
    RETURN encode(
        set_bit(
            set_bit(
                overlay(
                    uuid_send(gen_random_uuid())
                    PLACING substring(int8send((extract(epoch FROM clock_timestamp()) * 1000)::bigint) FROM 3)
                    FROM 1 FOR 6
                ),
                52, 1
            ),
            53, 1
        ),
        'hex'
    )::uuid;
ALTER FUNCTION viagem.uuidv7() OWNER TO viagem_app;
