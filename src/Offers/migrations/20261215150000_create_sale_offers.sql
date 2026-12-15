-- Nabídky k prodeji from majitelé. Personal data, purged after the retention period.
CREATE TABLE sale_offer (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    submitted_at timestamptz NOT NULL,
    name text NOT NULL,
    email text,
    phone text,
    CHECK (email IS NOT NULL OR phone IS NOT NULL),
    -- The version of the consent text the majitel agreed to
    consent_version text NOT NULL,
    -- SHA-256 of the private deletion token, the token itself is never stored
    deletion_token_hash text NOT NULL UNIQUE
);

CREATE INDEX sale_offer_submitted_at ON sale_offer (submitted_at);

-- The offered parcels. Only the RÚIAN id, without a foreign key, so a parcel the
-- cadastre cancels never takes the offer with it.
CREATE TABLE sale_offer_parcel (
    offer_id bigint NOT NULL REFERENCES sale_offer ON DELETE CASCADE,
    position integer NOT NULL,
    parcel_id bigint NOT NULL,
    -- Spoluvlastnický podíl as a fraction, both null for the whole parcel
    share_numerator bigint,
    share_denominator bigint,
    CHECK ((share_numerator IS NULL) = (share_denominator IS NULL)),
    CHECK (share_numerator > 0 AND share_numerator < share_denominator),
    PRIMARY KEY (offer_id, parcel_id)
);

-- Recent submissions per IP address for the rate limit. Only a hash of the
-- address, kept for the length of the limit window.
CREATE TABLE sale_offer_attempt (
    ip_hash text NOT NULL,
    attempted_at timestamptz NOT NULL
);

CREATE INDEX sale_offer_attempt_ip ON sale_offer_attempt (ip_hash, attempted_at);
