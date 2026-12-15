-- How fresh each imported dataset is.
CREATE TABLE dataset (
    name text PRIMARY KEY,
    -- The day the data describe, as stated by their source
    dataset_date date NOT NULL,
    imported_at timestamptz NOT NULL DEFAULT now()
);
