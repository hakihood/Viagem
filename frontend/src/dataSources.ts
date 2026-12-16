/**
 * Every dataset the app shows, with its source, licence and the credit the licence asks
 * for. The texts are taken from docs/zdroje-dat.md, where each fact has its source.
 */
export interface DataSource {
  title: string;
  /** Who publishes the data. */
  publisher: string;
  /** Where we take the data from. */
  url: string;
  licence: string;
  /** The credit we show with the data. */
  attribution: string;
  /** The key in /api/datasets with the date of the data. None for services we show live. */
  dataset?: string;
  /** What to keep in mind when reading the data. */
  note?: string;
}

export const DATA_SOURCES = {
  ruian: {
    title: "Parcely a bonitované díly z RÚIAN",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://vdp.cuzk.gov.cz/vymenny_format/soucasna/",
    licence: "CC BY 4.0",
    attribution: "ČÚZK, rok dat",
    dataset: "ruian",
    note: "Tvar parcel na mapě je přibližný. Výměra je vždy z katastru.",
  },
  municipalities: {
    title: "Seznam obcí okresu z VDP",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://vdp.cuzk.gov.cz/vdp/ruian/obce",
    licence: "CC BY 4.0",
    attribution: "ČÚZK, rok dat, spolu s RÚIAN",
    note: "Jen kódy obcí okresu, podle kterých stahujeme jejich soubory RÚIAN.",
  },
  protomaps: {
    title: "Podkladová mapa Protomaps",
    publisher: "Protomaps z dat OpenStreetMap a Natural Earth",
    url: "https://build.protomaps.com/",
    licence: "ODbL, Open Database License",
    attribution: "© přispěvatelé OpenStreetMap",
    dataset: "basemap",
    note: "Silnice a vodní plochy se nemusí krýt s hranicemi parcel z katastru.",
  },
  terrain: {
    title: "Terén Mapterhorn",
    publisher: "Mapterhorn z výškového modelu DMR 4G od ČÚZK",
    url: "https://mapterhorn.com/data-access/",
    licence: "Model DMR 4G má licenci CC BY 4.0, Mapterhorn vlastní nepřidává.",
    attribution: "© Mapterhorn a ČÚZK, rok",
    dataset: "terrain",
    note: "Datum je den, kdy Mapterhorn data vydal. Výšky jsou přibližné a ve 3D zvětšené.",
  },
  codeLists: {
    title: "Názvy druhů pozemku, způsobů využití a ochrany",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://services.cuzk.gov.cz/sestavy/cis/",
    licence: "Stránka číselníků ani archivy licenci neuvádějí.",
    attribution: "ČÚZK, rok dat, spolu s RÚIAN",
  },
  lpis: {
    title: "Díly půdních bloků z LPIS",
    publisher: "Ministerstvo zemědělství ČR",
    url: "https://mze.gov.cz/public/app/eagriapp/lpisdata/",
    licence: "Neobsahuje autorské dílo ani chráněnou databázi, užití je bez omezení.",
    attribution: "LPIS, Ministerstvo zemědělství ČR, stav k datu dat",
    dataset: "lpis",
    note: "Uživatele půdy neukazujeme.",
  },
  q100: {
    title: "Záplavová území Q100",
    publisher: "Výzkumný ústav vodohospodářský T. G. Masaryka, v. v. i.",
    url: "https://heis.vuv.cz/data/webmap/datovesady/isvs/ZaplavUzemi/",
    licence: "CC BY 4.0",
    attribution: "Záplavová území Q100 © VÚV TGM, v. v. i., CC BY 4.0",
    dataset: "q100",
    note: "Průběh hranic je podle zdroje jen orientační. Závazný průběh zná vodoprávní úřad nebo správce toku.",
  },
  protectedAreas: {
    title: "Chráněná území",
    publisher: "Agentura ochrany přírody a krajiny ČR",
    url: "https://gis.nature.cz/arcgis/services/Aplikace/Opendata/MapServer/WFSServer",
    licence: "CC BY 4.0",
    attribution: "© AOPK ČR",
    dataset: "protected_areas",
    note: "Velkoplošná a maloplošná zvláště chráněná území, evropsky významné lokality a ptačí oblasti. Datum je den stažení.",
  },
  cuzkBasemap: {
    title: "Základní mapa ČÚZK",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://ags.cuzk.gov.cz/arcgis1/rest/services/ZTM_WM/MapServer",
    licence: "CC BY 4.0",
    attribution: "ČÚZK, rok",
    note: "Načítá se přímo ze služby ČÚZK.",
  },
  orthophoto: {
    title: "Ortofoto ČÚZK",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://ags.cuzk.gov.cz/arcgis1/rest/services/ORTOFOTO_WM/MapServer",
    licence: "CC BY 4.0",
    attribution: "ČÚZK, rok",
    note: "Načítá se přímo ze služby ČÚZK.",
  },
  cadastralMap: {
    title: "Katastrální mapa ČÚZK",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://services.cuzk.gov.cz/wms/local-km-wms.asp",
    licence: "CC BY 4.0",
    attribution: "ČÚZK, rok",
    note: "Načítá se přímo ze služby ČÚZK. Služba ji kreslí až při velkém přiblížení.",
  },
  cadastreLink: {
    title: "Nahlížení do katastru nemovitostí",
    publisher: "Český úřad zeměměřický a katastrální",
    url: "https://nahlizenidokn.cuzk.gov.cz/",
    licence: "Podmínky nedovolují získávat data automatizovaně.",
    attribution: "Jen odkaz z detailu parcely, data odtud nestahujeme.",
  },
} as const satisfies Record<string, DataSource>;

export type DataSourceId = keyof typeof DATA_SOURCES;
