-- ČÚZK code lists for the codes stored on a parcel, with the names exactly as ČÚZK
-- publishes them (abbreviations included). Downloaded on 2026-12-15 from
-- https://services.cuzk.gov.cz/sestavy/cis/<name>.zip, see docs/zdroje-dat.md.
-- Codes no longer valid stay in, because older records may still carry them.

-- druh pozemku, SC_D_POZEMKU
CREATE TABLE land_type (
    code smallint PRIMARY KEY,
    name text NOT NULL
);

INSERT INTO land_type (code, name) VALUES
    (2, 'orná půda'),
    (3, 'chmelnice'),
    (4, 'vinice'),
    (5, 'zahrada'),
    (6, 'ovocný sad'),
    (7, 'trvalý travní porost'),
    (8, 'trvalý travní porost'),
    (10, 'lesní pozemek'),
    (11, 'vodní plocha'),
    (13, 'zastavěná plocha a nádvoří'),
    (14, 'ostatní plocha');

-- způsob využití pozemku, SC_ZP_VYUZITI_POZ
CREATE TABLE land_use (
    code smallint PRIMARY KEY,
    name text NOT NULL
);

INSERT INTO land_use (code, name) VALUES
    (1, 'skleník, pařeniště'),
    (2, 'školka'),
    (3, 'plantáž dřevin'),
    (4, 'les jiný než hospodářský'),
    (5, 'lesní pozemek, na kterém je budova'),
    (6, 'rybník'),
    (7, 'koryto vodního toku přirozené nebo upravené'),
    (8, 'koryto vodního toku umělé'),
    (9, 'vodní nádrž přírodní'),
    (10, 'vodní nádrž umělá'),
    (11, 'zamokřená plocha'),
    (12, 'společný dvůr'),
    (13, 'zbořeniště'),
    (14, 'dráha'),
    (15, 'dálnice'),
    (16, 'silnice'),
    (17, 'ostatní komunikace'),
    (18, 'ostatní dopravní plocha'),
    (19, 'zeleň'),
    (20, 'sportoviště a rekreační plocha'),
    (21, 'pohřebiště'),
    (22, 'kulturní a osvětová plocha'),
    (23, 'manipulační plocha'),
    (24, 'dobývací prostor'),
    (25, 'skládka'),
    (26, 'jiná plocha'),
    (27, 'neplodná půda'),
    (28, 'vodní plocha, na které je budova'),
    (29, 'fotovoltaická elektrárna'),
    (30, 'mez, stráň');

-- způsob ochrany nemovitosti, SC_ZP_OCHRANY_NEM
CREATE TABLE protection (
    code smallint PRIMARY KEY,
    name text NOT NULL
);

INSERT INTO protection (code, name) VALUES
    (1, 'menší chráněné území'),
    (2, 'rozsáhlé chráněné území'),
    (3, 'vnitř.lázeň.území, ložis.slatin a rašeliny, ochr.pásmo 1.st.'),
    (4, 'památkově chráněné území'),
    (5, 'značka geodetického bodu a její chráněné území'),
    (6, 'národní park - I.zóna'),
    (7, 'národní park - II.zóna'),
    (8, 'národní park - III.zóna'),
    (9, 'ochranné pásmo národního parku'),
    (10, 'chráněná krajinná oblast - I.zóna'),
    (11, 'chráněná krajinná oblast - II.-IV.zóna'),
    (12, 'národní přírodní rezervace nebo národní přírodní památka'),
    (13, 'přírodní rezervace nebo přírodní památka'),
    (14, 'ochr. pásmo jiného zvlášť chrán. území nebo pam.stromu'),
    (15, 'nemovitá národní kulturní památka'),
    (16, 'pam. rezervace - budova, pozemek v památkové rezervaci'),
    (17, 'pam. zóna - budova, pozemek v památkové zóně'),
    (18, 'nemovitá kulturní památka'),
    (19, 'ochr.pásmo nem.kult.pam.,pam.zóny,rezervace,nem.nár.kult.pam'),
    (20, 'vnitřní území lázeňského místa'),
    (21, 'přír. léč. zdroj nebo zdroj přír. miner. vody'),
    (22, 'ochr. pásmo přír. léčiv. zdroje nebo zdroje přír. miner.vody'),
    (23, 'chr.lož.území, chr.území pro zvl.zásahy do z.kůry'),
    (24, 'chráněná značka geodetického bodu'),
    (25, 'chráněné území značky geodetického bodu'),
    (26, 'pozemek určený k plnění funkcí lesa'),
    (27, 'zemědělský půdní fond'),
    (28, 'ochranné pásmo vodního díla'),
    (29, 'ochranné pásmo vodního zdroje'),
    (30, 'ochranné pásmo vodního díla 1.stupně'),
    (31, 'ochranné pásmo vodního díla 2.stupně'),
    (32, 'ochranné pásmo vodního zdroje 1.stupně'),
    (33, 'ochranné pásmo vodního zdroje 2.stupně'),
    (34, 'evropsky významná lokalita'),
    (35, 'ptačí oblast'),
    (36, 'pozemek určený k plnění funkcí lesa - dočasně odňato'),
    (37, 'zemědělský půdní fond - dočasně odňato'),
    (38, 'národní park'),
    (39, 'chráněná krajinná oblast'),
    (40, 'národní park - zóna přírodní'),
    (41, 'národní park - zóna přírodě blízká'),
    (42, 'národní park - zóna soustředěné péče'),
    (43, 'národní park - zóna kulturní krajina'),
    (44, 'chráněná krajinná oblast - II. zóna'),
    (45, 'chráněná krajinná oblast - III. zóna'),
    (46, 'chráněná krajinná oblast - IV. zóna'),
    (47, 'národní přírodní rezervace'),
    (48, 'národní přírodní památka'),
    (49, 'přírodní rezervace'),
    (50, 'přírodní památka'),
    (51, 'ochranné pásmo národní přírodní rezervace'),
    (52, 'ochranné pásmo národní přírodní památky'),
    (53, 'ochranné pásmo přírodní rezervace'),
    (54, 'ochranné pásmo přírodní památky'),
    (55, 'ochranné pásmo památného stromu'),
    (56, 'chráněná ložisková území'),
    (57, 'chráněná území pro zvl. zásahy do zemské kůry');
