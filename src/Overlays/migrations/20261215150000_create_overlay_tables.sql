-- Overlays: díly půdních bloků from LPIS, flood zones Q100 and protected areas.
--
-- Like the parcels, geometry is kept in S-JTSK (EPSG:5514) with a generated web mercator
-- copy for tiles. Q100 and the protected areas cover the whole country at the source, we
-- keep only what lies in the imported obce.

-- One díl půdního bloku (DPB) from the LPIS export of the Ministry of Agriculture.
CREATE TABLE lpis_block (
    -- ID_DPB
    id bigint PRIMARY KEY,
    -- CTVEREC and ZKOD_DPB, together the code farmers know the díl by, for example "670-1010 0111/1"
    square text NOT NULL,
    code text NOT NULL,
    -- KULTURA and KULTURANAZ, the kind of farming as LPIS records it
    culture smallint NOT NULL,
    culture_name text NOT NULL,
    -- VYMERA, area in hectares as LPIS states it
    area_ha numeric(9, 2) NOT NULL,
    cadastral_area_code integer NOT NULL,
    -- ID_UZ, the number of the uživatel půdy (the farmer). Never public: no tile, no public
    -- response may contain it. Kept for the internal tools of later tickets.
    user_id integer,
    geom geometry(MultiPolygon, 5514) NOT NULL,
    geom_3857 geometry(MultiPolygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED
);

CREATE INDEX lpis_block_geom ON lpis_block USING gist (geom);
CREATE INDEX lpis_block_geom_3857 ON lpis_block USING gist (geom_3857);

-- Which díly lie on a parcel and on how many m² of it. Overlaps below 1 % of the parcel
-- area or below 10 m² are left out, they come from boundaries drawn differently.
-- No foreign keys, see the note in the RÚIAN tables.
CREATE TABLE parcel_lpis_block (
    parcel_id bigint NOT NULL,
    block_id bigint NOT NULL,
    area integer NOT NULL,
    PRIMARY KEY (parcel_id, block_id)
);

CREATE INDEX parcel_lpis_block_block ON parcel_lpis_block (block_id);

-- Záplavové území Q100 along one stream, cut into pieces of a few hundred points so that
-- queries for one parcel stay fast.
CREATE TABLE flood_zone (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- NAZ_TOK, the name of the stream
    stream text NOT NULL,
    geom geometry(Polygon, 5514) NOT NULL,
    geom_3857 geometry(Polygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED
);

CREATE INDEX flood_zone_geom ON flood_zone USING gist (geom);
CREATE INDEX flood_zone_geom_3857 ON flood_zone USING gist (geom_3857);

-- Zvláště chráněná území and Natura 2000 sites from the open data WFS of AOPK ČR.
CREATE TABLE protected_area (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    -- The WFS feature type: vzchu, mzchu, evl or po
    kind text NOT NULL,
    -- KOD, the code in the register of AOPK ČR (unique within a kind)
    code integer NOT NULL,
    -- KAT, for example "CHKO", "PP" or "EVL"
    category text NOT NULL,
    -- NAZEV
    name text NOT NULL,
    geom geometry(MultiPolygon, 5514) NOT NULL,
    geom_3857 geometry(MultiPolygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED,
    UNIQUE (kind, code)
);

CREATE INDEX protected_area_geom ON protected_area USING gist (geom);
CREATE INDEX protected_area_geom_3857 ON protected_area USING gist (geom_3857);
