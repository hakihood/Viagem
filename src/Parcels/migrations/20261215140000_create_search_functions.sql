-- Search ignores case and diacritics: "jicin" finds "Jičín".
CREATE EXTENSION IF NOT EXISTS unaccent;

-- unaccent() is only stable, because its dictionary could change. Ours never does, and an
-- immutable wrapper lets the planner fold it like any other expression.
CREATE FUNCTION fold(text) RETURNS text
    LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
    RETURN lower(unaccent('unaccent'::regdictionary, $1));
