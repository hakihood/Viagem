-- Data of the cadastre and the territorial register, as published in RÚIAN.
--
-- Geometry is kept twice: geom is the source in S-JTSK (arcs replaced by short lines),
-- geom_3857 is its web mercator copy for tiles. The copy is generated, so it can never
-- drift from the source.
--
-- Other modules refer to a parcel by its id without a foreign key: the cadastre can
-- delete a parcel at any time, and that must not touch or block our own records.

CREATE TABLE municipality (
    code integer PRIMARY KEY,
    district_code integer NOT NULL,
    name text NOT NULL,
    definition_point geometry(Point, 5514) NOT NULL,
    geom geometry(MultiPolygon, 5514) NOT NULL,
    geom_3857 geometry(MultiPolygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED
);

CREATE INDEX municipality_geom_3857 ON municipality USING gist (geom_3857);

CREATE TABLE cadastral_area (
    code integer PRIMARY KEY,
    municipality_code integer NOT NULL REFERENCES municipality,
    name text NOT NULL,
    definition_point geometry(Point, 5514) NOT NULL,
    geom geometry(MultiPolygon, 5514) NOT NULL,
    geom_3857 geometry(MultiPolygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED
);

CREATE INDEX cadastral_area_municipality ON cadastral_area (municipality_code);
CREATE INDEX cadastral_area_geom_3857 ON cadastral_area USING gist (geom_3857);

CREATE TABLE parcel (
    id bigint PRIMARY KEY,
    cadastral_area_code integer NOT NULL REFERENCES cadastral_area,
    -- DruhCislovaniKod: 1 building parcel ("st."), 2 land parcel
    numbering_type smallint NOT NULL,
    number integer NOT NULL,
    subdivision integer,
    -- The parcel number as people write it, for example "st. 11/4"
    label text NOT NULL GENERATED ALWAYS AS (
        CASE numbering_type WHEN 1 THEN 'st. ' ELSE '' END
        || number::text
        || coalesce('/' || subdivision::text, '')
    ) STORED,
    -- Registered area in m², not computed from the geometry
    area integer NOT NULL,
    land_type smallint NOT NULL,
    land_use smallint,
    protections smallint[] NOT NULL,
    definition_point geometry(Point, 5514) NOT NULL,
    geom geometry(Polygon, 5514) NOT NULL,
    geom_3857 geometry(Polygon, 3857) NOT NULL GENERATED ALWAYS AS (ST_Transform(geom, 3857)) STORED
);

CREATE INDEX parcel_number ON parcel (cadastral_area_code, number, subdivision);
CREATE INDEX parcel_geom_3857 ON parcel USING gist (geom_3857);

CREATE TABLE bpej_part (
    parcel_id bigint NOT NULL REFERENCES parcel ON DELETE CASCADE,
    position smallint NOT NULL,
    bpej character(5) NOT NULL,
    area integer NOT NULL,
    -- m² added to this part to close the rounding gap against the parcel area.
    -- The area published in RÚIAN is area - rounding_correction.
    rounding_correction smallint NOT NULL,
    PRIMARY KEY (parcel_id, position)
);

CREATE TABLE municipality_part (
    code integer PRIMARY KEY,
    municipality_code integer NOT NULL REFERENCES municipality,
    name text NOT NULL
);

CREATE INDEX municipality_part_municipality ON municipality_part (municipality_code);

CREATE TABLE street (
    code integer PRIMARY KEY,
    municipality_code integer NOT NULL REFERENCES municipality,
    name text NOT NULL
);

CREATE INDEX street_municipality ON street (municipality_code);

-- Only buildings with a house number, the link between an address and its part of the obec.
CREATE TABLE building (
    code bigint PRIMARY KEY,
    municipality_part_code integer NOT NULL REFERENCES municipality_part,
    -- TypStavebnihoObjektuKod: 1 house number "č. p.", 2 registration number "č. ev."
    house_number_type smallint NOT NULL
);

CREATE INDEX building_municipality_part ON building (municipality_part_code);

CREATE TABLE address_point (
    code bigint PRIMARY KEY,
    building_code bigint NOT NULL REFERENCES building,
    street_code integer REFERENCES street,
    house_number integer NOT NULL,
    orientation_number integer,
    orientation_letter text,
    postal_code integer NOT NULL,
    -- A few disputed addresses have no point in RÚIAN
    geom geometry(Point, 5514)
);

CREATE INDEX address_point_building ON address_point (building_code);
CREATE INDEX address_point_street ON address_point (street_code);
