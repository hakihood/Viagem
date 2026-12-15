# Ověřené zdroje a fakta

Podklad pro spec a tickety. Vše ověřeno 15. 12. 2026 z primárních zdrojů nebo přímo z dat. Hostitelé ČÚZK se přesunuli z `*.cuzk.cz` na `*.cuzk.gov.cz`, v kódu používáme `.gov.cz`.

## Území

| Co | Hodnota | Zdroj |
|---|---|---|
| Okres Jičín | kód RÚIAN 3604, LAU1 CZ0522, kraj 86 | https://vdp.cuzk.gov.cz/vdp/ruian/okresy/3604 |
| Počet obcí | 111 | `https://vdp.cuzk.gov.cz/vdp/ruian/obce?kodOk=3604&search=&mediaType=csv` |
| Počet katastrálních území | 240 | soubor VFR `ST_UZSZ` a dotazy po obcích |
| KÚ Jičín | 659541 | VDP |
| Obec Jičín | 572659 | VDP |

## Parcely z RÚIAN (výměnný formát VFR)

Soubor pro jednu obec: `https://vdp.cuzk.gov.cz/vymenny_format/soucasna/YYYYMMDD_OB_<kodObce>_UKSH.xml.zip`. Datum je poslední den měsíce, vychází kolem 1. dne dalšího měsíce. Příklad `20261130_OB_572659_UKSH.xml.zip` má 3,8 MB zip a 38 MB XML.

Jen soubory `OB_..._UKSH` obsahují parcely, stavební objekty a adresní místa (FAQ VFR, otázka 14). Význam písmen je ve FAQ VFR, otázka 12.

Seznam odkazů pro celý kraj vrací dotaz s `mediaType=text`:
`https://vdp.cuzk.gov.cz/vdp/ruian/vymennyformat?casovyRozsah=U&upObecAPodrazene=true&uzemniPrvky=OB&dsKompletni=true&datovaSada=K&vyZakladniAOrigHranice=true&vyber=vyZakladniAOrigHranice&kodVusc=86&mediaType=text`

Prvky parcely ověřené v souboru obce Jičín (namespace `pai:` pod `vf:Parcela`):

* `Id`, `KmenoveCislo`, `PododdeleniCisla`, `VymeraParcely`, `DruhPozemkuKod`, `DruhCislovaniKod`, `KatastralniUzemi/Kod`
* `ZpusobyVyuzitiPozemku` je jedno celé číslo, ne kolekce
* `ZpusobyOchranyPozemku` je kolekce `com:ZpusobOchrany` s `Kod` a `TypOchranyKod`
* `BonitovaneDily` obsahuje `com:BonitovanyDil` s `Vymera` a `BonitovanaJednotkaKod`. Pozor, v datech je překlep `com:IdTranskace`.
* Geometrie je v `pai:Geometrie`: `DefinicniBod` a `OriginalniHranice`, GML 3.2, EPSG:5514 se zápornými souřadnicemi. Hranice obsahují i oblouky (`ArcString`) a kružnice (`Circle`).

Počty v souboru obce Jičín: 16 980 parcel v 5 KÚ, samotné KÚ Jičín 12 307. Bonitované díly má 6 951 parcel, víc dílů 1 452. Díly mají jen druhy pozemku 2, 5, 6 a 7.

Odchylka v obci Jičín: u 5 parcel je součet výměr dílů o 1 až 2 m² menší než výměra parcely, nejvýš 0,016 %. Rozdíl dorovnáme na největší díl a uvedeme v dokumentaci.

Odchylka v celém okrese: součet je menší u 1 143 parcel z 271 714. U 511 parcel chybí 1 nebo 2 m², u 632 víc, nejvýš 76 003 m². Větší rozdíl není zaokrouhlení, ta část parcely BPEJ nemá.

V RÚIAN jsou jen parcely katastru nemovitostí. Citace z dokumentu ČÚZK „Struktura a popis VFR“ v5.0, kapitola 3.3.13: „V RÚIAN se evidují pouze parcely KN, parcely zjednodušené evidence RÚIAN neobsahuje.“ Parcely katastru pokrývají celé KÚ, změřeno na 14 KÚ okresu s nulovým rozdílem. Parcely zjednodušené evidence leží pod nimi.

## Denní změny

Soubor změn za celou ČR: `https://vdp.cuzk.gov.cz/vymenny_format/soucasna/YYYYMMDD_ST_ZKSH.xml.zip`, asi 4 MB.

* Navazují přes `<vf:PredchoziSoubor>` (FAQ VFR, otázka 29, a hlavička souboru 20261214).
* Obsahují změněné parcely včetně geometrie a BPEJ a zaniklé prvky.
* Vychází kolem 00:03 místního času (hlavička Last-Modified).
* Dny bez změn nemají soubor (FAQ VFR, otázka 17).
* Dostupné asi 92 dní zpět (ověřeno sondou). FAQ slibuje jen od prvního dne předchozího měsíce, spoléhat lze na 1 až 2 měsíce.
* `PredchoziSoubor` je název souboru, například `20261130_ST_ZKSH.xml.zip` v souboru 20261201.
* Den bez souboru vrací HTTP 404. Za 5. 12. 2026 soubor není, soubor 20261206 má `PredchoziSoubor` 20261204.
* Návaznost na soubory obcí FAQ nepopisuje. Ověřeno v hlavičkách: `20261130_OB_572659_UKSH` má `TransakceDo` 8644996, stejně jako `20261130_ST_ZKSH`. Soubor 20261201 má `TransakceOd` 8644997.
* Zaniklé prvky: `vf:ZaniklePrvky/vf:ZaniklyPrvek` s `TypPrvkuKod`, `PrvekId` a `IdTransakce` (FAQ VFR, otázka 18). Kód `PA` je v číselníku `https://services.cuzk.cz/sestavy/cis/CS_TYP_PRVKU.zip` „Pozemek v podobě parcely“.
* Parcela v souboru změn nese jen `KatastralniUzemi/Kod`, ne obec ani okres. Na okres ji proto filtrujeme podle naimportovaných katastrálních území.
* Soubor 20261214: 6 276 parcel, 1 309 zaniklých prvků, zabalený 4,2 MB, rozbalený 20,5 MB.

## Ceny podle BPEJ a třídy ochrany

Číselník ČÚZK `https://services.cuzk.gov.cz/sestavy/cis/SC_BPEJ.zip`, CSV se sloupci `KOD;CENA;POPIS;PLATNOST_OD;PLATNOST_DO`. Obsahuje 2 995 platných kódů a shoduje se se 100 % přílohy 4 vyhlášky 441/2013 Sb. Příklady: 31000 je 17,92 Kč/m², 30610 je 14,34, 52701 je 6,60.

Vyhláška 441/2013 Sb., aktuální znění od 1. 1. 2026 (novela 523/2025 Sb., příloha 4 beze změny), § 6:

* odst. 1 platí pro druhy orná půda, chmelnice, vinice, zahrada, ovocný sad a trvalý travní porost, pokud územní plán nebo povolení nepředpokládá nezemědělské využití
* odst. 2 písm. a) základní cena podle BPEJ z přílohy 4
* odst. 3 „Lze-li pro pozemek určit více základních cen, ocení se jeho jednotlivé části se stejnou základní cenou samostatně. Cena pozemku se určí jako součet cen jeho dílčích částí.“
* odst. 4 přirážky a srážky podle přílohy 5, část z nich je na úvaze znalce. Ty nepočítáme.

Kódy druhů pozemku (`https://services.cuzk.gov.cz/sestavy/cis/SC_D_POZEMKU.zip`): 2 orná, 3 chmelnice, 4 vinice, 5 zahrada, 6 ovocný sad, 7 trvalý travní porost, 10 lesní, 11 vodní, 13 zastavěná plocha, 14 ostatní.

Kód BPEJ podle přílohy 4: první číslice je klimatický region, druhá a třetí hlavní půdní jednotka, čtvrtá svažitost a expozice, pátá hloubka a skeletovitost.

Třídy ochrany I až V jsou v tabulkách 1 až 5 vyhlášky 48/2011 Sb. (https://www.zakonyprolidi.cz/cs/2011-48). Rozparsováno 108, 231, 501, 852 a 1 303 kódů, celkem 2 995, shoda s `SC_BPEJ`.

## Katastr nemovitostí

### REST API

`https://api-kn.cuzk.gov.cz`, specifikace `https://api-kn.cuzk.gov.cz/swagger/v1.0/swagger.json`.

* Zdarma, autentizace hlavičkou ApiKey.
* Fyzická osoba získá klíč přes Identitu občana, firma přes zákaznický účet dálkového přístupu.
* Limit 500 volání denně pro osobu a 1000 pro firmu, nelze navýšit. Zdroj: informace ČÚZK z 23. 11. 2026.
* Bez SLA. „API neposkytuje osobní údaje.“
* Klíč nesmí být na zařízení klienta.

`GET /api/v1/Parcely/{id}` vrací mimo jiné:

* `lv.cislo`
* `rizeniPlomby`
* `typParcely` (`PKN` nebo `PZE`)
* `bpej`
* `zpusobyOchrany`

Dále existuje `Parcely/SousedniParcely/{id}`, `Parcely/Vyhledani` (podle přirozené identifikace) a `Parcely/Polygon` (parcely, jejichž definiční bod leží v polygonu).

Parametr `id` je podle specifikace „Unikátní identifikátor nemovitosti v ISKN“. Shoduje se s `Id` z RÚIAN, ověřeno 15. 12. 2026 odpovědí pro st. 11/4 (id 1753233604, LV 10001) a 1042/16 (id 1761072604, LV 9589) v k. ú. Jičín. Neexistující id vrací 404 s tělem `application/problem+json`, `Parcely/Vyhledani` bez shody vrací 200 s prázdným `data`.

Specifikace nemá endpoint, který by vrátil parcely zjednodušené evidence ležící pod parcelou KN. Objekt `Parcela` má jen pole pro parcelu ZE samotnou (`typParcely`, `zdrojParcelyZE`, `dilParcely`, `katastralniUzemiPuvodni`).

`GET /api/v1/AplikacniSluzby/StavUctu` vrací `provedenoVolani`, `limitVolani`, `aktualniObdobi` a `expiraceApiKey`. Každá odpověď nese také `provedenoVolani` a `aktualnostDatK`.

### Nahlížení do KN

Odkaz `https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=<Id z RÚIAN>` funguje v prohlížeči. Ověřeno ručně pro st. 11/4 v KÚ Jičín (id 1753233604). Nepřihlášenému ukáže číslo LV 10001, výměru a druh, vlastníky až po přihlášení nebo CAPTCHA. Oficiální dokumentace formátu neexistuje. Záloha je `https://vdp.cuzk.gov.cz/vdp/ruian/parcely/<Id>`.

Podmínky Nahlížení: „jakékoli získávání nebo vytěžování dat automatizovanými prostředky není dovoleno.“

### Zákon

Katastrální zákon 256/2013 Sb.:

* § 53: „Šířit údaje katastru lze pouze se souhlasem Českého úřadu zeměměřického a katastrálního“
* § 57 přestupek, pokuta až 100 000 Kč
* § 1 odst. 2 povoluje mimo jiné účely oceňování nemovitostí a hospodářské

## Další vrstvy

| Vrstva | Zdroj | Licence | Uvést |
|---|---|---|---|
| LPIS | `https://mze.gov.cz/public/app/eagriapp/lpisdata/YYYYMMDD-3604-DPB-SHP.zip` (240 souborů KÚ uvnitř) | NKOD: neobsahuje autorské dílo ani chráněnou databázi, užití bez omezení. Jen SHP, export XML obsahuje osobní údaje. | doporučeno „LPIS, Ministerstvo zemědělství ČR, stav k datu“ |
| Záplavová území Q100 | HEIS VÚV `https://heis.vuv.cz/data/webmap/datovesady/isvs/ZaplavUzemi/E_ISVS$ZAPL_UZ100.zip`, WMS vrstva `isvs_zapluz_100` | CC BY 4.0 (NKOD a DCAT VÚV). Ne DIBAVOD, tam licence není. | „Záplavová území Q100 © VÚV TGM, v. v. i., CC BY 4.0“ |
| Chráněná území | WFS `https://gis.nature.cz/arcgis/services/Aplikace/Opendata/MapServer/WFSServer` | CC BY 4.0 | „(c) AOPK ČR“ |
| Ortofoto | WMTS `https://ags.cuzk.gov.cz/arcgis1/rest/services/ORTOFOTO_WM/MapServer/WMTS` | CC BY 4.0 | „ČÚZK, rok“ |
| Základní mapa | `https://ags.cuzk.gov.cz/arcgis1/rest/services/ZTM_WM/MapServer/tile/{z}/{y}/{x}` | CC BY 4.0, starší podmínky služeb uvádějí „ČÚZK on-line“ | obě formy |
| Katastrální mapa WMS | `https://services.cuzk.gov.cz/wms/local-km-wms.asp` | CC BY 4.0 | „ČÚZK, rok“ |
| 3D terén | Mapterhorn `https://tiles.mapterhorn.com/{z}/{x}/{y}.webp`, kódování terrarium, pro ČR z DMR 4G | data CC BY 4.0, kód BSD 3 | „© Mapterhorn“ a zdroje |
| Podkladová mapa | výřez Protomaps, `pmtiles extract https://build.protomaps.com/<datum>.pmtiles okres.pmtiles --bbox=...` | ODbL | OpenStreetMap |

ČÚZK nevydává terén ve formátu, který MapLibre čte přímo, proto Mapterhorn.

### LPIS SHP

Export pro okres Jičín ze dne 12. 12. 2026 (`20261212-3604-DPB-SHP.zip`, 8,2 MB) obsahuje 240 zipů po KÚ. Sloupce ověřené v souboru KÚ 718696 jsou mimo jiné `ID_DPB`, `NKOD_DPB`, `ZKOD_DPB`, `ID_UZ`, `VYMERA` (ha), `KULTURA`, `KULTURANAZ`, `EKO`, `VYSKA`, `SVAZITOST`, `KU_KOD`, `OKRES_KOD`. Jméno uživatele půdy v SHP není, je tam jen jeho číselné `ID_UZ`.

### Mapterhorn ke stažení

Stránka https://mapterhorn.com/data-access nabízí kromě dlaždic i archivy PMTiles: `https://download.mapterhorn.com/planet.pmtiles` pro zoom 0 až 12 a archivy pro zoom 13 až 17 podle pokrytí (seznam v `download_urls.json`). Výřez se dělá příkazem `pmtiles extract --bbox=...`.

FAQ (https://mapterhorn.com/faq): „Yes, you can download the PMTiles archives and self-host them.“ Uvádět Mapterhorn není povinné, uvádět zdroje dat ano. Pro ČR uvádí stránka https://mapterhorn.com „Czech Republic, country-wide, 5 m“.

Licence ČÚZK (Podmínky poskytování prostorových dat ČÚZK): CC BY 4.0 a „prohlížecí služby nad těmito daty musí obsahovat uvedení zdroje ve formátu: „ČÚZK, [rok]“ … v případě šíření upraveného díla, uvést popis úpravy.“

### Překryvné vrstvy, ověřeno 15. 12. 2026

- **LPIS SHP:** `.prj` uvádí `S_JTSK_Krovak_East_North`, typ tvaru PolygonZ (15). Soubor `.cpg` chybí, „Jičín“ má v DBF bajt E8, tedy Windows-1250. Okres Jičín má v exportu z 12. 12. 2026 celkem 9 740 dílů.
- **Q100:** archiv obsahuje `D03_ZaplUzemi100Vody` (`.shp` 642 MB, PolygonZ, 924 záznamů), `.cpg` s hodnotou UTF-8, `.prj` S-JTSK a metadata `MD_ISVS$ZaplavUzemi.xml`. Metadata uvádějí revizi 31. 8. 2025 a licenci Creative Commons BY 4.0. Sloupce `TOK_ID`, `NAZ_TOK`, `IDVT`, `TOKREC_ID`, `REC_NAZ`, `MAX_UTOKJN`. Soubor `info.txt` upozorňuje, že průběh polygonů je jen orientační.
- **AOPK WFS:** GetCapabilities nabízí WFS 2.0.0, výchozí CRS `urn:ogc:def:crs:EPSG::5514`, výstup mimo jiné GEOJSON a stránkování (`ImplementsResultPaging`). AccessConstraints „Licence Creative Commons CC BY 4.0“, Fees „žádné“. Typy chráněných území: `Velkoplosna_zvlaste_chranena_uzemi__VZCHU_`, `Maloplosna_zvlaste_chranena_uzemi__MZCHU_`, `Evropsky_vyznamne_lokality`, `Ptaci_oblasti`. Atributy mají mimo jiné `KOD`, `KAT`, `NAZEV`.
- **ČÚZK dlaždice:** `ZTM_WM` a `ORTOFOTO_WM` vracejí přes `/tile/{z}/{y}/{x}` JPEG a hlavičku `Access-Control-Allow-Origin`. Popis služby uvádí `© ČÚZK`.
- **Katastrální mapa WMS:** podporuje EPSG:3857, vrstva `KN`, podvrstvy s `MaxScaleDenominator` 5000. Odpověď má `access-control-allow-origin: *`. Pro dlaždici 256 px na přiblížení 16 vrátí jen logo, na přiblížení 17 kresbu.

## Viagem

* **Firma:** IČO 04817320, Praha 8.
* **Co dělá:** vykupuje hlavně pozemky a spoluvlastnické podíly, které jsou majitelům „k ničemu“. Majitele oslovuje dopisy, callcentrem a vyjednavači.
* **Mapa na webu:** veřejný soubor `https://www.viagem.cz/assets/js/map.js` má vrstvy vlastnictví, LPIS a územního plánu a režim dopisů. Kontakt hospodáře vidí jen zaměstnanci. Mapa běží na Google Maps JavaScript API se značkami (`google.maps.marker.AdvancedMarkerElement`, `google.maps.Marker`), ověřeno v souboru 15. 12. 2026.
* **Formulář pro majitele** (`/prodej-nemovitosti`) má jen jméno, e-mail, telefon a zprávu.
* **Stack podle inzerátu:** PHP s vlastním frameworkem, PostgreSQL, Docker, LLM API.
* **Dálkový přístup ČÚZK:** mají zákaznický účet.

## Nástroje (verze k 15. 12. 2026)

| Oblast | Nástroj | Verze |
|---|---|---|
| PHP | `brew install php@8.5` (samotné `php` dává 8.6) | 8.5.13 |
| Server | FrankenPHP, image `dunglas/frankenphp`, automatické HTTPS přes Let's Encrypt | 1.14.1 |
| Databáze | `postgis/postgis:18-3.7` | PostGIS 3.7.0 |
| Formát a lint PHP | Mago, výchozí styl PER CS | 1.66.3 |
| Typová kontrola PHP | PHPStan a strict rules | 2.4.0 a 2.1.3 |
| Testy PHP | Pest | 5.4 |
| Lint TS | oxlint s kontrolou typů | 1.98.0 |
| Formát TS, CSS, MD | oxfmt (beta, řazení tříd Tailwind) | 0.83.0 |
| Hooky | lefthook | 2.3.3 |
| Mapa | MapLibre GL JS | 6.22.0 |
| 3D | three.js, React Three Fiber (React do 19.3), drei | r187, 9.8.2, 10.7.9 |
| Animace | Motion (MIT) | 15.0.2 |
| Plánovač | supercronic | 0.2.52 |
| Měření | Lighthouse a Lighthouse CI | 13.8.0 a 0.17.0 |
| Ostatní | Vite, Vitest, Playwright, Tailwind | 8.4.3, 5.1.2, 1.66.0, 4.3.5 |

Prohlížeče: Chrome dovolí 16 aktivních WebGL kontextů, Firefox 1000. three.js a MapLibre se tedy nebijí.
