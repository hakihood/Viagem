-- Vector tiles generated ahead of time, see docs/adr/0003-dlazdice-predem-v-postgresu.md.

-- One build of the whole tile store. The id is part of tile URLs that browsers cache
-- forever, so it must never repeat, not even after the database is created again.
CREATE TABLE tile_version (
    id uuid PRIMARY KEY DEFAULT uuidv7(),
    live boolean NOT NULL DEFAULT false
);

CREATE UNIQUE INDEX tile_version_one_live ON tile_version (live) WHERE live;

-- What the browser needs to know about a layer before it asks for tiles.
CREATE TABLE tile_layer (
    version_id uuid NOT NULL REFERENCES tile_version ON DELETE CASCADE,
    name text NOT NULL,
    attribution text NOT NULL,
    -- [west, south, east, north] around all data in degrees, as TileJSON wants it.
    -- A layer without data has an empty box, so browsers ask for none of its tiles.
    bounds jsonb NOT NULL,
    PRIMARY KEY (version_id, name)
);

CREATE TABLE tile (
    version_id uuid NOT NULL REFERENCES tile_version ON DELETE CASCADE,
    layer text NOT NULL,
    z smallint NOT NULL,
    x integer NOT NULL,
    y integer NOT NULL,
    -- Brotli compressed, so Postgres must not try to compress it again
    data bytea STORAGE EXTERNAL NOT NULL,
    PRIMARY KEY (version_id, layer, z, x, y)
);
