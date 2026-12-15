-- Stav výkupu of parcels. Only the RÚIAN id, without a foreign key, so a parcel the
-- cadastre cancels never takes our record with it. A parcel without a row has no stav.
CREATE TABLE acquisition_status (
    parcel_id bigint PRIMARY KEY,
    status text NOT NULL CHECK (status IN ('interest', 'contacted', 'negotiating', 'acquired', 'rejected'))
);

-- Every change, a null status when the stav was removed.
CREATE TABLE acquisition_status_change (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    parcel_id bigint NOT NULL,
    status text CHECK (status IN ('interest', 'contacted', 'negotiating', 'acquired', 'rejected')),
    changed_at timestamptz NOT NULL,
    -- The name and not a reference, so the history outlives the account
    username text NOT NULL
);

CREATE INDEX acquisition_status_change_parcel ON acquisition_status_change (parcel_id, id);
