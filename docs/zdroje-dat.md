# Zdroje dat

Odkud pochází každý údaj v aplikaci. Každá datová sada má vlastní oddíl. Podklady jsou v `docs/research/overene-zdroje.md`. Oddíl vyplní ticket, který sadu importuje nebo zobrazuje.

U každé sady uvádíme:

- adresu, odkud data stahujeme
- licenci jako doslovnou citaci
- povinné uvedení zdroje
- datum dat
- jak data zpracováváme
- známé odchylky

## Obce a katastrální území okresu z VDP

Import okresu potřebuje seznam jeho obcí. Ten vydává Veřejný dálkový přístup k datům RÚIAN (VDP). Katastrální území každé obce jsou pak v jejím souboru RÚIAN.

**Adresa:** `https://vdp.cuzk.gov.cz/vdp/ruian/obce?kodOk=<kód okresu>&search=&mediaType=csv`. Soubor CSV v UTF-8 se středníky, první sloupec je kód obce.

**Licence:** stejná jako u parcel, data ČÚZK pod CC BY 4.0, viz oddíl níže.

**Uvedení zdroje:** „ČÚZK, [rok]“ jako u parcel.

**Datum dat:** seznam platí ke dni stažení. Dne 15. 12. 2026 měl okres Jičín (kód 3604) 111 obcí a jejich soubory 240 katastrálních území.

**Zpracování:** bereme jen kódy obcí a pro každou stáhneme její soubor RÚIAN.

**Známé odchylky:** žádné nejsou známé. Pro kód, který okres není, VDP vrátí stránku HTML místo CSV a import skončí chybou.

## Parcely a bonitované díly z RÚIAN

Ze stejného souboru bereme parcely, bonitované díly, adresní místa a hranice obcí a katastrálních území.

**Adresa:** `https://vdp.cuzk.gov.cz/vymenny_format/soucasna/RRRRMMDD_OB_<kód obce>_UKSH.xml.zip`. Jeden soubor za obec, vždy k poslednímu dni měsíce. Popis formátu je v dokumentu ČÚZK „Struktura a popis VFR“ v5.0.

**Licence:** „Český úřad zeměměřický a katastrální (dále jen „ČÚZK“) poskytuje prostorová data spadající do kategorie otevřený dat (včetně metadat) bezúplatně na základě licence Creative Commons CC-BY 4.0.“ Zdroj: [podmínky poskytování prostorových dat ČÚZK](https://cuzk.gov.cz/Predpisy/Podminky-poskytovani-prostor-dat-a-sitovych-sluzeb/Podminky-poskytovani-prostorovych-dat-CUZK.aspx).

**Uvedení zdroje:** „ČÚZK, [rok]“, kde rok patří k datu použitých dat. Mapa ho ukazuje vpravo dole a rok bere z data dat.

**Datum dat:** 30. 11. 2026. Bereme ho z hlavičky souboru (`PlatnostDatK/ISKN`). Datum posledního importu vrací `/api/datasets`.

**Zpracování:**

- Číslo, výměra, druh pozemku, způsob využití a způsob ochrany jsou beze změny.
- Hranice ukládáme v původním S-JTSK (EPSG:5514) a k nim kopii ve Web Mercatoru (EPSG:3857) pro mapu. Převod dělá PostGIS.
- Oblouky a kružnice nahrazujeme krátkými úsečkami.
- Pro dlaždice mapy zaokrouhlujeme souřadnice na mřížku dlaždice.
- Budovy používáme jen k tomu, abychom k adrese našli část obce. Budovy bez čísla neukládáme.

**Známé odchylky:**

- **Zaokrouhlení bonitovaných dílů.** Součet výměr dílů je někdy o 1 nebo 2 m² menší než výměra parcely. Rozdíl přičteme k největšímu dílu a uložíme, kolik jsme přičetli. V okrese Jičín se to týká 511 parcel z 271 714.
- **Část parcely bez BPEJ.** Když chybí víc než 2 m², nejde o zaokrouhlení a nic nedoplňujeme. V okrese je takových parcel 632, největší rozdíl je 76 003 m².
- **Oblouky.** Úsečky se od původního oblouku liší nejvýš o 1 cm. V okrese mají oblouk nebo kružnici hranice 716 parcel.
- **Převod souřadnic.** Na kontrolním bodu se převod lišil od služby ČÚZK o 4 cm.
- **Mřížka dlaždic.** V největším přiblížení má krok mřížky na zemi asi 10 cm. V přiblížení 14 asi 40 cm, v přiblížení 13 asi 6 m. Dlaždice celého okresu (přiblížení 8 až 12) mají hrubší mřížku, aby byly lehčí, krok je od 24 m do 390 m. Tvar na mapě je proto přibližný, výměra je vždy z katastru.
- **Parcely menší než mřížka.** Parcela, která by se do mřížky dlaždice nevešla, je v dlaždici jako bod. Na mapě ji v tom přiblížení není vidět, ale v datech dlaždice je.
- **Adresy bez bodu.** Čtyři adresní místa v okrese nemají v RÚIAN souřadnice. Ukládáme je bez polohy.

Počty platí pro data k 30. 11. 2026.

## Denní změny RÚIAN

Zatím nevyplněno.

## Ceny podle BPEJ

Zatím nevyplněno.

## Třídy ochrany zemědělské půdy

Zatím nevyplněno.

## Druhy pozemku, způsoby využití a způsoby ochrany

Parcela v RÚIAN nese jen kódy. Názvy k nim bereme z číselníků ČÚZK a ukazujeme je doslova, i se zkratkami, které ČÚZK používá (třeba „pam. rezervace - budova, pozemek v památkové rezervaci“).

**Adresa:** `https://services.cuzk.gov.cz/sestavy/cis/<číselník>.zip`, číselníky ISKN popisuje stránka https://cuzk.gov.cz/Katastr-nemovitosti/Poskytovani-udaju-z-KN/Ciselniky-ISKN.aspx

- druh pozemku: `SC_D_POZEMKU`
- způsob využití pozemku: `SC_ZP_VYUZITI_POZ`
- způsob ochrany nemovitosti: `SC_ZP_OCHRANY_NEM`, typy ochrany v `SC_T_OCHRANY_NEM`

**Licence:** stránka číselníků ani archivy licenci neuvádějí.

**Uvedení zdroje:** názvy jsou součástí údajů o parcele, uvádíme je spolu s RÚIAN jako „ČÚZK, [rok]“.

**Datum dat:** staženo 15. 12. 2026. Soubory jsou v kódování Windows-1250.

**Zpracování:**

- Číselníky jsou přepsané do migrace `src/Ruian/migrations/20261215130000_create_code_lists.sql` beze změny kódů a názvů.
- Necháváme i kódy, které už neplatí (třeba druh pozemku 8), protože je mohou nést starší záznamy.
- Filtr druhu pozemku na mapě nabízí jen platné kódy.
- Legenda mapy ukazuje platné druhy pozemku. Názvy jsou beze změny v `frontend/src/map/landTypes.ts`, barvy jsou naše.

**Známé odchylky:**

- Chmelnice v okrese Jičín žádná není, v legendě je kvůli úplnosti.
- RÚIAN nemá vlastní číselník způsobů ochrany, používá kódy katastru. Shodu jsme ověřili na souborech obcí Jičín a Veliš: u všech 10 použitých kódů odpovídá typ ochrany v RÚIAN (`TypOchranyKod`) typu v `SC_ZP_OCHRANY_NEM`.

## LPIS

Zatím nevyplněno.

## Záplavová území Q100

Zatím nevyplněno.

## Chráněná území

Zatím nevyplněno.

## Podkladová mapa Protomaps

Podkladová mapa kolem parcel: krajina, silnice a vodní toky. Je to výřez z denního sestavení Protomaps, které vychází z OpenStreetMap a Natural Earth.

**Adresa:** `https://build.protomaps.com/<RRRRMMDD>.pmtiles`, seznam sestavení je na `https://build-metadata.protomaps.dev/builds.json`. Příkaz `basemap:extract` vezme nejnovější.

**Licence:** Protomaps uvádí, že mapa je šířena „as an Open Database License Produced Work (OpenStreetMap attribution required)“. Zdroj: [docs.protomaps.com/basemaps/downloads](https://docs.protomaps.com/basemaps/downloads). OpenStreetMap uvádí: „OpenStreetMap is open data, licensed under the Open Data Commons Open Database License (ODbL) by the OpenStreetMap Foundation (OSMF).“ Zdroj: [openstreetmap.org/copyright](https://www.openstreetmap.org/copyright).

**Uvedení zdroje:** „© přispěvatelé OpenStreetMap“ s odkazem na stránku s licencí. Mapa ho ukazuje vpravo dole.

**Datum dat:** sestavení ze 14. 12. 2026 s daty OpenStreetMap ze 14. 12. 2026. Datum čteme z metadat souboru (`planetiler:osm:osmosisreplicationtime`) a vrací ho `/api/datasets`.

**Zpracování:**

- `pmtiles extract` vyřízne obdélník kolem importovaných obcí s okrajem 0,01 stupně. Pro okres Jičín má výřez 26 MB.
- Server soubor vydává beze změny z `/data/basemap.pmtiles`, prohlížeč z něj čte po částech.
- Popisky a ikony podkladu nepoužíváme. Potřebovaly by písma pro všechna písma světa a obrázky ikon. Názvy obcí a katastrálních území jsou naše z RÚIAN.

**Známé odchylky:** silnice a vodní plochy z OpenStreetMap se nemusí krýt s hranicemi parcel z katastru.

## 3D terén Mapterhorn

Zatím nevyplněno.

## Základní mapa ČÚZK

Zatím nevyplněno.

## Ortofoto ČÚZK

Zatím nevyplněno.

## Katastrální mapa ČÚZK

Zatím nevyplněno.

## REST API katastru nemovitostí

Zatím nevyplněno.

## Nahlížení do katastru nemovitostí

Detail parcely má tlačítko, které parcelu otevře v Nahlížení do KN. Data odtud nestahujeme, jen na ně odkazujeme.

**Adresa:** `https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=<Id parcely z RÚIAN>`. Oficiální popis formátu neexistuje. Odkaz jsme ověřili ručně v prohlížeči pro st. 11/4 v k. ú. Jičín (id 1753233604).

**Záloha:** stránka parcely ve Veřejném dálkovém přístupu k RÚIAN, `https://vdp.cuzk.gov.cz/vdp/ruian/parcely/<Id>`. Detail ji nabízí pod tlačítkem pro případ, že Nahlížení nefunguje.

**Podmínky:** „jakékoli získávání nebo vytěžování dat automatizovanými prostředky není dovoleno.“ Proto jde jen o odkaz, který otevře člověk sám.

**Zpracování:** žádné. Odkaz skládá server z id parcely, stránku nikdy nevolá.

## Ochrana osobních údajů

Stránka `/ochrana-osobnich-udaju` a text souhlasu u nabídky k prodeji. Data nestahujeme, jen citujeme a odkazujeme. Ověřeno 15. 12. 2026.

**Obecné nařízení o ochraně osobních údajů:** nařízení Evropského parlamentu a Rady (EU) 2016/679, české znění z Úředního věstníku L 119 ze 4. 5. 2016. Stáhli jsme ho z Úřadu pro publikace EU, `http://publications.europa.eu/resource/celex/32016R0679` (s hlavičkou `Accept: application/xhtml+xml`). Stránka EUR-Lex automatickým nástrojům vrací prázdnou odpověď.

- čl. 6 odst. 1 písm. a): „subjekt údajů udělil souhlas se zpracováním svých osobních údajů pro jeden či více konkrétních účelů“
- čl. 7 odst. 3: „Subjekt údajů má právo svůj souhlas kdykoli odvolat.“ a „Odvolat souhlas musí být stejně snadné jako jej poskytnout.“
- čl. 15 odst. 1: „Subjekt údajů má právo získat od správce potvrzení, zda osobní údaje, které se ho týkají, jsou či nejsou zpracovávány“
- čl. 17 odst. 1: „Subjekt údajů má právo na to, aby správce bez zbytečného odkladu vymazal osobní údaje“
- čl. 77 odst. 1: „má každý subjekt údajů právo podat stížnost u některého dozorového úřadu“

**Úřad pro ochranu osobních údajů:** adresa „Pplk. Sochora 27, 170 00 Praha 7“ ze stránky `https://uoou.gov.cz`.

**Viagem:** IČO 04817320 a Praha 8 z `docs/research/overene-zdroje.md`. Plný název firmy jsme neověřili, proto ho stránka neuvádí.

**Naše rozhodnutí, ne údaje ze zákona:**

- Lhůta 12 měsíců pro nabídky k prodeji. Zákon žádnou lhůtu nepředepisuje, stanovila ji specifikace. Stránka to tak i uvádí.
- Limit 5 nabídek za hodinu z jedné IP adresy a otisk adresy držený hodinu.
- Text souhlasu a jeho verze `2026-12-15` ve `frontend/src/offers/consent.ts`.

Stránku neposoudil právník. Před ostrým provozem ji musí zkontrolovat Viagem.

## Knihovny a nástroje

Odkud pochází verze knihoven a jejich požadavky uvedené v README. Ověřeno 15. 12. 2026.

- league/route 7.0: https://packagist.org/packages/league/route
- nyholm/psr7 1.8: https://packagist.org/packages/nyholm/psr7
- nyholm/psr7-server 1.1: https://packagist.org/packages/nyholm/psr7-server
- laminas/laminas-httphandlerrunner 2.15, vyžaduje PHP `~8.3.0 || ~8.4.0 || ~8.5.0 || ~8.6.0`: https://packagist.org/packages/laminas/laminas-httphandlerrunner
- symfony/console 8.2: https://packagist.org/packages/symfony/console
- react-router 8.5, vyžaduje React `>=19.2.7`: https://www.npmjs.com/package/react-router
- pmtiles 1.31.2, nástroj pro výřez podkladové mapy: https://github.com/protomaps/go-pmtiles/releases
- pmtiles 4.5.0 pro prohlížeč, licence BSD-3-Clause: https://www.npmjs.com/package/pmtiles
- @protomaps/basemaps 5.7.2, styl podkladové mapy, licence BSD-3-Clause: https://www.npmjs.com/package/@protomaps/basemaps
- Písmo Noto Sans Regular a Medium pro popisky mapy, soubory glyfů z https://github.com/protomaps/basemaps-assets. Licence: „This Font Software is licensed under the SIL Open Font License, Version 1.1.“ Bereme jen rozsahy znaků 0 až 511 a 8192 až 8447, stačí na češtinu a čísla parcel.
