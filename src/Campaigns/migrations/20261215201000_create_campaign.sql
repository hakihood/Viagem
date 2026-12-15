-- Kampaně: parcels chosen for one addressee. Who the addressee is stays out of the app.
CREATE TABLE campaign (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    created_at timestamptz NOT NULL
);

-- Only the RÚIAN id, without a foreign key, so a parcel the cadastre cancels never takes
-- the kampaň with it.
CREATE TABLE campaign_parcel (
    campaign_id bigint NOT NULL REFERENCES campaign ON DELETE CASCADE,
    parcel_id bigint NOT NULL,
    PRIMARY KEY (campaign_id, parcel_id)
);
