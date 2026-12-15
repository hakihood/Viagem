-- Answers of the cadastre REST API, kept for 24 hours (ADR 0002). The daily limit of calls
-- is small, so the admin opening a parcel again costs no call. Only answers with data or a
-- definite "not found" are kept, never an outage.
CREATE TABLE cadastre_lookup (
    parcel_id bigint PRIMARY KEY,
    -- status, ownershipSheet, plombs, callsMade and dataAsOf of CadastreLookup
    result jsonb NOT NULL,
    fetched_at timestamptz NOT NULL
);

-- The state of the API key from AplikacniSluzby/StavUctu, one row.
CREATE TABLE cadastre_account (
    id boolean PRIMARY KEY DEFAULT true CHECK (id),
    call_limit integer NOT NULL,
    fetched_at timestamptz NOT NULL
);
