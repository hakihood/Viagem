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
- **Parcely menší než mřížka.** Parcela, která by se do mřížky dlaždice nevešla, je v dlaždici jako bod. Na mapě ji v tom přiblížení není vidět, ale v datech dlaždice je. Bod leží na mřížce po 16 jednotkách dlaždice, takže jeho poloha je přibližná. V přiblížení 8 je odchylka až asi 4,5 km, s každým dalším přiblížením nejvýš poloviční.
- **Výměra ve vzdálených dlaždicích.** Do přiblížení 14 je výměra v dlaždici zaokrouhlená dolů na jednu platnou číslici, třeba 1 116 m² na 1 000 m². Filtr výměry na mapě tím nic neztratí. Detail parcely a blízké dlaždice mají výměru přesně podle katastru.
- **Adresy bez bodu.** Čtyři adresní místa v okrese nemají v RÚIAN souřadnice. Ukládáme je bez polohy.

Počty platí pro data k 30. 11. 2026.

## Denní změny RÚIAN

Každou noc doplníme změny parcel ze souborů změn RÚIAN. Jednou za měsíc naimportujeme celý okres znovu ze souborů obcí.

**Adresa:** `https://vdp.cuzk.gov.cz/vymenny_format/soucasna/RRRRMMDD_ST_ZKSH.xml.zip`. Jeden soubor za den pro celou ČR. Soubor za 14. 12. 2026 má zabalený 4,2 MB a rozbalený 20,5 MB.

**Licence a uvedení zdroje:** stejné jako u parcel výše, data ČÚZK pod CC BY 4.0, „ČÚZK, [rok]“.

**Datum dat:** den posledního použitého souboru změn, například 1. 12. 2026 po souboru `20261201_ST_ZKSH`. Po měsíčním importu je to poslední den měsíce. Datum vrací `/api/datasets` a mapa ho ukazuje.

**Kdy soubory vychází:** soubor za den D má hlavičku Last-Modified kolem 00:03 místního času dne D+1. Soubory obcí k poslednímu dni měsíce vychází během noci na 1. den dalšího měsíce. Soubor Jičína k 30. 11. 2026 má Last-Modified 02:05 místního času, soubor Veliše až 03:23. Plánovač proto spouští změny denně v 01:00 UTC a měsíční import 2. dne v měsíci ve 02:00 UTC.

**Zpracování:**

- Soubory jdou po sobě podle prvku `PredchoziSoubor` v hlavičce, ten obsahuje název předchozího souboru (FAQ VFR, otázka 29). Podle čísel transakcí to nejde, jejich návaznost ČÚZK nezaručuje.
- Den bez změn soubor nemá (FAQ VFR, otázka 17). Server na něj odpoví 404 a my den přeskočíme. Například za 5. 12. 2026 soubor není a soubor za 6. 12. navazuje na 4. 12.
- Soubor změn navazuje na soubory obcí. Soubory obcí k 30. 11. 2026 končí transakcí 8644996, stejně jako soubor změn `20261130_ST_ZKSH`. Soubor `20261201_ST_ZKSH` začíná transakcí 8644997 a jeho `PredchoziSoubor` je `20261130_ST_ZKSH.xml.zip`. Po importu k poslednímu dni měsíce proto pokračujeme prvním souborem změn, jehož předchozí soubor není novější než ten den.
- Když je předchozí soubor novější než naše data, nějaký soubor chybí. Pak naimportujeme celý okres ze souborů obcí za minulý měsíc a pokračujeme od nich.
- Soubory změn starší než první den předchozího měsíce ČÚZK nenabízí (FAQ VFR, otázka 17). Když by navazující soubor byl starší, rovnou importujeme celý okres.
- Změněná parcela je v souboru celá i s geometrií a bonitovanými díly. Bereme ji, jen když leží v katastrálním území, které máme naimportované. Nahradí naši parcelu, nebo přibude.
- Zaniklé prvky mají jen typ, id a transakci (FAQ VFR, otázka 18). Mažeme ty s typem `PA`, v číselníku ČÚZK `CS_TYP_PRVKU` je to „Pozemek v podobě parcely“.
- Po každé změně znovu spočítáme, které díly půdních bloků LPIS leží na kterých parcelách, a postavíme nové dlaždice.

**Známé odchylky:**

- **Jen parcely.** Ze souborů změn bereme jen parcely a jejich zánik. Změny adres, ulic, budov a hranic obcí a katastrálních území přijdou až s měsíčním importem, takže mohou být až měsíc staré.
- **Měsíční import vrací data o den zpět, ale jen na chvíli.** Měsíční import nahraje stav k poslednímu dni měsíce a hned potom znovu použije soubory změn od 1. dne, takže výsledek je aktuální.

## Ceny podle BPEJ

Admin vidí u zemědělské parcely základní cenu podle BPEJ. Veřejnost ji nevidí ([ADR 0004](adr/0004-udaje-katastru-jen-pro-admina.md)).

**Adresa:** číselník ČÚZK `https://services.cuzk.gov.cz/sestavy/cis/SC_BPEJ.zip`, soubor CSV se sloupci `KOD;CENA;POPIS;PLATNOST_OD;PLATNOST_DO`. Ceny jsou v Kč za m².

**Právní základ:** vyhláška č. 441/2013 Sb., § 6 odst. 1 až 3 a příloha 4. Ceny v číselníku se shodují s přílohou 4, ověřeno 15. 12. 2026 (podklad v `docs/research/overene-zdroje.md`).

**Licence:** stránka číselníků ani archiv licenci neuvádějí. Ceny jsou součástí vyhlášky, ta jako právní předpis autorskou ochranu nemá.

**Uvedení zdroje:** u ceny uvádíme právní základ „§ 6 odst. 1 až 3 vyhlášky č. 441/2013 Sb.“.

**Datum dat:** staženo 15. 12. 2026.

**Zpracování:**

- Bereme 2 995 kódů bez data `PLATNOST_DO` a jejich `CENA`. Kódy, které už neplatí, vynecháváme. Jsou v migraci `src/Valuation/migrations/20261215170000_create_bpej_code_lists.sql`.
- Cenu počítáme jen pro druhy pozemku 2 až 7 (orná půda, chmelnice, vinice, zahrada, ovocný sad, trvalý travní porost). Je to součet výměr bonitovaných dílů násobených cenou jejich BPEJ (§ 6 odst. 3).
- Pro jiný druh pozemku a pro parcelu bez bonitovaného dílu s cenou ukazujeme „z BPEJ nelze určit“.
- Výměry dílů bereme po dorovnání zaokrouhlení o 1 nebo 2 m² (viz oddíl o RÚIAN). Díl, kterému jsme výměru dorovnali, má proto v ceně o tolik m² víc, než uvádí RÚIAN.
- Když díly nepokryjí parcelu, oceníme jen pokrytou část a ukážeme, kolik m² v ceně chybí.
- Na mapě admina je cena zaokrouhlená na celé Kč.

**Známé odchylky:**

- Nepočítáme přirážky a srážky podle § 6 odst. 4 a přílohy 5. Část z nich je na úvaze znalce.
- § 6 odst. 1 platí, jen když územní plán nepočítá s jiným než zemědělským využitím. Územní plán neznáme, proto cena předpokládá, že parcela zůstane zemědělská. Detail to u ceny píše.
- Nejde o úřední ani tržní cenu.

## Třídy ochrany zemědělské půdy

Admin vidí třídu ochrany I až V u každého bonitovaného dílu a může podle ní zvýraznit parcely na mapě.

**Adresa:** tabulky 1 až 5 přílohy vyhlášky č. 48/2011 Sb. Text jsme převzali z `https://www.zakonyprolidi.cz/cs/2011-48`, znění účinné od 1. 1. 2024.

**Licence:** právní předpis autorskou ochranu nemá.

**Uvedení zdroje:** „vyhláška č. 48/2011 Sb.“

**Datum dat:** staženo 15. 12. 2026.

**Zpracování:**

- Tabulky mají 108, 231, 501, 852 a 1 303 kódů, dohromady 2 995. Jsou to přesně platné kódy číselníku `SC_BPEJ`.
- Třídy jsou ve stejné migraci jako ceny, uložené jako čísla 1 až 5.
- Parcela s díly v různých třídách má všechny jejich třídy. Filtr na mapě ji zvýrazní, když má díl v kterékoli zvolené třídě.

**Známé odchylky:**

- Text jsme nevzali ze Sbírky zákonů, ale z jejího přepisu na zakonyprolidi.cz. Shodu jsme ověřili počtem kódů proti číselníku ČÚZK.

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

Díly půdních bloků ukazujeme jako vrstvu mapy a v detailu parcely s kulturou a s tím, kolik parcely díl zabírá.

**Adresa:** `https://mze.gov.cz/public/app/eagriapp/lpisdata/RRRRMMDD-<kód okresu>-DPB-SHP.zip`, pro okres Jičín kód 3604. Uvnitř je jeden zip se SHP za každé katastrální území. Export z XML nestahujeme, obsahuje osobní údaje.

**Licence:** podle záznamu v NKOD „neobsahuje autorské dílo ani chráněnou databázi, užití bez omezení“. Podklad je v `docs/research/overene-zdroje.md`.

**Uvedení zdroje:** doporučené „LPIS, Ministerstvo zemědělství ČR, stav k datu“. Mapa ho ukazuje s datem exportu.

**Datum dat:** den v názvu exportu, poslední import 12. 12. 2026. Vrací ho `/api/datasets`.

**Zpracování:**

- Souřadnice jsou v S-JTSK, soubor `.prj` uvádí `S_JTSK_Krovak_East_North`. Ukládáme je beze změny jako EPSG:5514.
- Tabulky atributů nemají soubor `.cpg`. Čteme je jako Windows-1250, protože „č“ v názvu Jičín má bajt E8.
- Bereme `ID_DPB`, `CTVEREC`, `ZKOD_DPB`, `KULTURA`, `KULTURANAZ`, `VYMERA` a `KU_KOD`.
- `ID_UZ`, číslo uživatele půdy, ukládáme jen do databáze. Do dlaždic ani do veřejných odpovědí se nedostane.
- Importujeme celý okres, ve kterém leží importované obce. V exportu z 12. 12. 2026 je v okrese Jičín 9 740 dílů.
- Dlaždice do přiblížení 10 mají hrubší mřížku, aby se vešly do 200 kB. Její krok je na zemi asi 97 m v přiblížení 8, 49 m v přiblížení 9 a 24 m v přiblížení 10. Od přiblížení 11 je to nejvýš asi 3 m. Tvar dílu na mapě je proto přibližný.
- Díl menší než mřížka kreslíme jako čtvereček o jednom kroku mřížky, aby z mapy nezmizel. Na mapě je pak větší než ve skutečnosti.
- Průnik dílu s parcelou počítáme v S-JTSK. Průnik pod 10 m² nebo pod 1 % výměry parcely z katastru nebereme v úvahu. Takové průniky vznikají tím, že LPIS a katastr kreslí hranice každý jinak.

**Známé odchylky:**

- Hranice dílů nesouhlasí s hranicemi parcel. Výměra průniku je proto přibližná. Na parcele 1725/3 v k. ú. Jičín s výměrou 238 m² dávají průniky dohromady 234 m².
- Hranice 10 m² a 1 % jsme zvolili sami podle zadání. Nejde o údaj ze zdroje.

## Záplavová území Q100

Záplavová území ukazujeme jako vrstvu mapy a v detailu parcely jménem toku.

**Adresa:** `https://heis.vuv.cz/data/webmap/datovesady/isvs/ZaplavUzemi/E_ISVS$ZAPL_UZ100.zip`. Jeden soubor za celou republiku, 924 polygonů.

**Licence:** CC BY 4.0. Tak ji uvádí záznam v NKOD a metadata v souboru (`MD_ISVS$ZaplavUzemi.xml`, odkaz na https://creativecommons.org/licenses/by/4.0/). Metadata dodávají: „Podmínkou pro další prezentaci těchto dat je vždy uvedení informace o zdroji.“

**Uvedení zdroje:** „Záplavová území Q100 © VÚV TGM, v. v. i., CC BY 4.0“.

**Datum dat:** datum poslední revize v metadatech souboru, teď 31. 8. 2025.

**Zpracování:**

- Souřadnice jsou v S-JTSK (`S-JTSK_Krovak_East_North`), tabulka je podle `.cpg` v UTF-8.
- Polygon je záplavové území podél jednoho toku. Bereme jeho jméno z `NAZ_TOK`.
- Necháváme jen část uvnitř importovaných obcí. Pro rychlé dotazy ji krájíme na kusy po nejvýš 256 bodech, na mapě proto nemá obrys.
- Pro průnik s parcelou platí stejné hranice jako u LPIS, 10 m² a 1 % výměry.

**Známé odchylky:**

- Soubor `info.txt` v archivu říká: „Průběh polygonů záplavových území v této vrstvě je pouze ORIENTAČNÍ“. Závazný průběh zná správce toku nebo vodoprávní úřad. Detail parcely to připomíná.

## Chráněná území

Zvláště chráněná území a lokality Natura 2000 ukazujeme jako vrstvu mapy a v detailu parcely.

**Adresa:** WFS `https://gis.nature.cz/arcgis/services/Aplikace/Opendata/MapServer/WFSServer`, verze 2.0.0, výstup GEOJSON v S-JTSK (`urn:ogc:def:crs:EPSG::5514`), stránkování přes `count` a `startIndex`. Bereme typy:

- `Velkoplosna_zvlaste_chranena_uzemi__VZCHU_`
- `Maloplosna_zvlaste_chranena_uzemi__MZCHU_`
- `Evropsky_vyznamne_lokality`
- `Ptaci_oblasti`

**Licence:** odpověď GetCapabilities uvádí „Licence Creative Commons CC BY 4.0“ a poplatky „žádné“. Ověřeno 15. 12. 2026.

**Uvedení zdroje:** „© AOPK ČR“.

**Datum dat:** služba datum neuvádí a vrací aktuální stav. Jako datum ukládáme den importu.

**Zpracování:**

- Bereme `KOD`, `KAT` (třeba CHKO, PP, EVL) a `NAZEV`.
- Ptáme se jen na území v obdélníku kolem importovaných obcí a necháváme jen jejich část uvnitř obcí.
- Pro průnik s parcelou platí stejné hranice jako u LPIS.

**Známé odchylky:**

- Jedno místo může být zároveň zvláště chráněné území i EVL. Obora Libosad je přírodní památka i evropsky významná lokalita, detail ukazuje obojí.

## Podkladová mapa Protomaps

Podkladová mapa kolem parcel: krajina, silnice a vodní toky. Je to výřez z denního sestavení Protomaps, které vychází z OpenStreetMap a Natural Earth.

**Adresa:** `https://build.protomaps.com/<RRRRMMDD>.pmtiles`, seznam sestavení je na `https://build-metadata.protomaps.dev/builds.json`. Import z RÚIAN i příkaz `basemap:extract` vezmou nejnovější.

**Licence:** Protomaps uvádí, že mapa je šířena „as an Open Database License Produced Work (OpenStreetMap attribution required)“. Zdroj: [docs.protomaps.com/basemaps/downloads](https://docs.protomaps.com/basemaps/downloads). OpenStreetMap uvádí: „OpenStreetMap is open data, licensed under the Open Data Commons Open Database License (ODbL) by the OpenStreetMap Foundation (OSMF).“ Zdroj: [openstreetmap.org/copyright](https://www.openstreetmap.org/copyright).

**Uvedení zdroje:** „© přispěvatelé OpenStreetMap“ s odkazem na stránku s licencí. Mapa ho ukazuje vpravo dole.

**Datum dat:** sestavení ze 14. 12. 2026 s daty OpenStreetMap ze 14. 12. 2026. Datum čteme z metadat souboru (`planetiler:osm:osmosisreplicationtime`) a vrací ho `/api/datasets`.

**Zpracování:**

- `pmtiles extract` vyřízne obdélník kolem importovaných obcí s okrajem 0,15 stupně, tedy asi 10 až 17 km. Pro okres Jičín má výřez 68 MB. Každý import z RÚIAN ho vyřízne znovu, když se změnilo naimportované území.
- Server soubor vydává beze změny z `/data/basemap.pmtiles`, prohlížeč z něj čte po částech.
- Popisky a ikony podkladu nepoužíváme. Potřebovaly by písma pro všechna písma světa a obrázky ikon. Názvy obcí a katastrálních území jsou naše z RÚIAN.

**Známé odchylky:** silnice a vodní plochy z OpenStreetMap se nemusí krýt s hranicemi parcel z katastru.

## 3D terén Mapterhorn

Z terénu kreslíme úvodní stránku. Mapterhorn vydává výšky z otevřených dat jako dlaždice. Pro Česko je má z modelu DMR 4G od ČÚZK.

**Adresa:** `https://download.mapterhorn.com/planet.pmtiles` pro přiblížení 0 až 12 a `https://download.mapterhorn.com/6-34-21.pmtiles` pro přiblížení 13 a dál. Který archiv pokrývá okres, zjistíme ze seznamu `https://download.mapterhorn.com/download_urls.json`. Postup popisuje [mapterhorn.com/data-access](https://mapterhorn.com/data-access/).

**Licence:** Mapterhorn k datům vlastní licenci nepřidává: „No, Mapterhorn does not add its own license to the aggregated dataset.“ O vlastním serveru píše: „Yes, you can download the PMTiles archives and self-host them.“ Obojí je na [mapterhorn.com/faq](https://mapterhorn.com/faq/). Zdroj pro Česko uvádí v [attribution.json](https://download.mapterhorn.com/attribution.json) jako „Digital Terrain Model of the Czech Republic, 4th generation (DMR 4G)“ s licencí „CC-BY 4.0“.

**Uvedení zdroje:** „© Mapterhorn“ s odkazem na [mapterhorn.com/attribution](https://mapterhorn.com/attribution) a „ČÚZK, [rok]“. Mapterhorn uvádíme u 3D scény na úvodní stránce, ne na mapě.

**Datum dat:** den, kdy Mapterhorn archiv vydal, podle hlavičky `Last-Modified`. Archiv `planet.pmtiles` je z 11. 9. 2026. Model DMR 4G převzal Mapterhorn v roce 2025 (`access_year`). Samotný model vznikl z leteckého skenování v letech 2009 až 2013.

**Zpracování:**

- `pmtiles extract` vyřízne z obou archivů stejný obdélník jako u podkladové mapy a `pmtiles merge` je spojí do jednoho souboru. Pro okres Jičín má 48 MB.
- Bereme přiblížení 0 až 13. Pixel tam má na zemi asi 6 m a model ČÚZK má bod po 5 m. Přiblížení 14 by přidalo dalších 124 MB a skoro žádný detail.
- Výšky v metrech jsou v barvách obrázku (kódování terrarium):

$$h = 256 \cdot R + G + \frac{B}{256} - 32\,768$$

- Výšky zvětšujeme, aby byly vidět. Na úvodní stránce 6×. Stránka to píše.

**Známé odchylky:**

- ČÚZK uvádí u DMR 4G „úplnou střední chybou výšky 0,3 m v odkrytém terénu a 1 m v zalesněném terénu“ ve výškovém systému Bpv. Zdroj: popis služby [dmr4g](https://ags.cuzk.gov.cz/arcgis2/rest/services/dmr4g/ImageServer?f=json).
- Mapterhorn výšky zaokrouhluje podle přiblížení: do přiblížení 11 na 1 m, v přiblížení 12 na 50 cm a v přiblížení 13 na 25 cm. Zdroj: [popis zpracování](https://github.com/mapterhorn/mapterhorn/blob/main/pipelines/README.md).
- Výšky z našeho výřezu jsme s modelem ČÚZK nesrovnávali. Služba ČÚZK dotaz na výšky bodů odmítla.
- Je to terén bez budov a lesa.

## Mozaika parcel na úvodní stránce

Obrázek okresu, kde každý pixel nese druh pozemku. Kreslíme ho sami z parcel RÚIAN, takže licence, uvedení zdroje i datum jsou stejné jako u parcel.

**Zpracování:**

- Obrázek má na šířku 2 048 pixelů. V okrese Jičín má pixel na zemi asi 22 m a soubor 244 kB.
- Pixel patří parcele, ve které leží jeho střed. Parcela menší než pixel proto v obrázku často chybí, ale podíl druhů pozemku zůstává správný.
- Obrázek se kreslí znovu po každém importu i denní změně, spolu s počty parcel, obcí a katastrálních území.
- Podíl zemědělské půdy je součet výměr druhů pozemku 2 až 7 děleno součet výměr všech parcel. K 30. 11. 2026 je to 600 401 928 m² z 886 856 243 m², tedy 68 %.

**Známé odchylky:** úvodní stránka zaokrouhluje podíl na celá procenta.

## Základní mapa ČÚZK

Jedna z podkladových map. Prohlížeč ji načítá přímo ze služby ČÚZK.

**Adresa:** `https://ags.cuzk.gov.cz/arcgis1/rest/services/ZTM_WM/MapServer/tile/{z}/{y}/{x}`, dlaždice 256 px ve Web Mercatoru.

**Licence:** CC BY 4.0, viz [podmínky poskytování prostorových dat ČÚZK](https://cuzk.gov.cz/Predpisy/Podminky-poskytovani-prostor-dat-a-sitovych-sluzeb/Podminky-poskytovani-prostorovych-dat-CUZK.aspx).

**Uvedení zdroje:** „ČÚZK, [rok]“. Popis služby uvádí „© ČÚZK“.

**Datum dat:** služba ho neuvádí.

**Zpracování:** žádné. Služba posílá hlavičku `Access-Control-Allow-Origin`, ověřeno 15. 12. 2026.

**Známé odchylky:** rok v uvedení zdroje je aktuální rok, ne rok dat, protože služba rok dat neuvádí. Když se služba nenačte, mapa funguje dál a ukáže krátké upozornění.

## Ortofoto ČÚZK

Jedna z podkladových map. Prohlížeč ji načítá přímo ze služby ČÚZK.

**Adresa:** `https://ags.cuzk.gov.cz/arcgis1/rest/services/ORTOFOTO_WM/MapServer/tile/{z}/{y}/{x}`, dlaždice 256 px ve Web Mercatoru. Stejná služba nabízí i WMTS, dlaždice XYZ stačí.

**Licence:** CC BY 4.0, stejné podmínky jako u Základní mapy.

**Uvedení zdroje:** „ČÚZK, [rok]“. Popis služby uvádí „© ČÚZK“.

**Datum dat:** služba ho neuvádí.

**Zpracování:** žádné. Služba posílá hlavičku `Access-Control-Allow-Origin`, ověřeno 15. 12. 2026.

**Známé odchylky:** stejné jako u Základní mapy. Nad ortofotem i Základní mapou skrýváme barvy parcel, obrysy zůstávají.

## Katastrální mapa ČÚZK

Vrstva přes mapu. Prohlížeč ji načítá přímo ze služby WMS ČÚZK.

**Adresa:** `https://services.cuzk.gov.cz/wms/local-km-wms.asp`, vrstva `KN`, WMS 1.3.0 v EPSG:3857, obrázky PNG 256 px.

**Licence:** CC BY 4.0, stejné podmínky jako u Základní mapy. GetCapabilities uvádí poplatky i omezení „none“.

**Uvedení zdroje:** „ČÚZK, [rok]“.

**Datum dat:** služba ho neuvádí.

**Zpracování:** žádné. Služba posílá hlavičku `Access-Control-Allow-Origin: *`, ověřeno 15. 12. 2026.

**Známé odchylky:**

- Podvrstvy mapy mají v GetCapabilities `MaxScaleDenominator` 5000. Služba je kreslí jen do měřítka 1 : 5 000, což u dlaždic 256 px odpovídá přiblížení 17. Při menším přiblížení vrací prázdný obrázek, proto vrstvu ukazujeme až od přiblížení 17.
- Rok v uvedení zdroje je aktuální rok, jako u Základní mapy.

## REST API katastru nemovitostí

Server vrací adminovi číslo listu vlastnictví a plomby parcely. Bez klíče k API vrátí jen odkaz do Nahlížení do KN. V aplikaci se tyto údaje zatím nezobrazují.

**Adresa:** `https://api-kn.cuzk.gov.cz`, specifikace `https://api-kn.cuzk.gov.cz/swagger/v1.0/swagger.json`. Používáme `GET /api/v1/Parcely/{id}`, `GET /api/v1/Parcely/Vyhledani` a `GET /api/v1/AplikacniSluzby/StavUctu`.

**Podmínky:** API je zdarma, klíč se posílá v hlavičce `ApiKey` a nesmí být na zařízení klienta. Limit je 500 volání denně pro osobu a 1 000 pro firmu a nelze ho navýšit. ČÚZK uvádí, že API neposkytuje osobní údaje. Šířit údaje katastru lze jen se souhlasem ČÚZK (§ 53 katastrálního zákona), proto je vidí jen admin.

**Uvedení zdroje:** „Z REST API katastru“ a stav dat, který API uvádí v `aktualnostDatK`.

**Datum dat:** živá data ke dni dotazu.

**Zpracování:**

- Klíč čte server z proměnné prostředí `CADASTRE_API_KEY`. Bez ní a se zástupným textem `SEM_VLOZTE_KLIC` se API nevolá.
- Parcelu hledáme podle id z RÚIAN. Když ho API nezná (404), hledáme ji podle katastrálního území a parcelního čísla přes `Parcely/Vyhledani`.
- Z odpovědi bereme `lv.cislo`, `rizeniPlomby`, `aktualnostDatK` a `provedenoVolani`. Typy řízení pojmenováváme podle specifikace (V vklad, Z záznam, PGP potvrzení geometrického plánu, PD podací deník, ZPV pomocné řízení V).
- Odpověď s parcelou nebo s jistotou, že parcela neexistuje, držíme 24 hodin. Limit volání z `StavUctu` zjišťujeme jednou za 24 hodin. Zbývající volání ukazujeme jako `limitVolani` minus `provedenoVolani`.
- Vyčerpaný limit (429), odmítnutý klíč (401 a 403), chybu serveru a odpověď po více než 5 sekundách ukážeme jako srozumitelnou poznámku s odkazem do Nahlížení. Takové odpovědi nedržíme.

**Známé odchylky:**

- Id parcely v API je totéž co id parcely z RÚIAN. Ověřeno 15. 12. 2026 na st. 11/4 a 1042/16 v k. ú. Jičín. Hledání podle parcelního čísla je proto jen záloha.
- Testy přehrávají odpovědi nahrané 15. 12. 2026 skriptem `tests/Fixtures/cadastre/record.php`. Žádná z nahraných parcel neměla plombu, čtení plomb proto stojí jen na specifikaci API.
- Nevíme, jestli se volání `StavUctu` počítá do limitu. Proto ho voláme jen jednou denně.
- Údaje v cache mohou být až 24 hodin staré. Číslo zbývajících volání z cache je ke chvíli dotazu.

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
- Limit 5 nabídek za hodinu z jedné IP adresy. Otisk adresy platí hodinu a smaže se nejpozději při nočním příkazu `offers:purge`, tedy do 25 hodin od odeslání.
- Text souhlasu a jeho verze `2026-12-15` ve `frontend/src/offers/consent.ts`.

Stránku neposoudil právník. Před ostrým provozem ji musí zkontrolovat Viagem.

## Nasazení

Údaje v [nasazeni.md](nasazeni.md). Ověřeno 16. 12. 2026.

- Automatické HTTPS v Caddy: doména musí mít záznam A nebo AAAA na server, porty 80 a 443 musí být dostupné zvenku a datová složka trvalá. Certifikát vydá Let's Encrypt, když selže, zkusí ZeroSSL. HTTP přesměruje na HTTPS. Názvy `.localhost` dostanou certifikát z místní certifikační autority Caddy. https://caddyserver.com/docs/automatic-https
- FrankenPHP v produkci: `SERVER_NAME` s doménou zapne HTTPS, s `:80` ho vypne. Certifikáty drží svazek na `/data`, nastavení na `/config`. Let's Encrypt holou IP adresu nepodporuje. https://frankenphp.dev/docs/production/
- `COMPOSE_FILE` v souboru `.env` vybere soubory Compose. Ověřili jsme to příkazem `docker compose config` s Docker Compose 5.6.1.
- Formule Homebrew `postgresql@18` 18.7, `postgis` 3.7.0, `php@8.5` 8.5.13, `composer` 2.11.4 (závisí na `php`, tedy 8.6.0), `caddy` 2.11.9, `node` 26.15.0 a `pmtiles` 1.31.2, všechny z homebrew/core: https://formulae.brew.sh/api/formula/<název>.json
- `php@8.5` je keg-only a sestavuje se s `--enable-fpm`, `--enable-pcntl`, `--with-pdo-pgsql` a `--with-zip`: https://github.com/Homebrew/homebrew-core/blob/main/Formula/p/php@8.5.rb
- `postgresql@18` je keg-only a založí cluster příkazem `initdb` bez volby `--auth`: https://github.com/Homebrew/homebrew-core/blob/main/Formula/p/postgresql@18.rb. Bez ní initdb povolí místní přihlášení metodou trust: https://www.postgresql.org/docs/18/app-initdb.html
- FrankenPHP z Homebrew (`dunglas/frankenphp/frankenphp` 1.14.1) závisí na `shivammathur/php/php-zts`, které je PHP 8.6.0: https://github.com/dunglas/homebrew-frankenphp a https://github.com/shivammathur/homebrew-php
- Rozšíření brotli 0.21.1 na PECL: https://pecl.php.net/package/brotli
- Kontejner na Vercelu: https://vercel.com/docs/functions/runtimes/container. Více služeb v jednom projektu: https://vercel.com/docs/services. Mezipaměť a hlavička `CDN-Cache-Control`: https://vercel.com/docs/caching/cdn-cache. Použití tarifu Hobby: https://vercel.com/legal/terms
- Supabase: limit 500 MB https://supabase.com/docs/guides/platform/database-size, pozastavení projektu https://supabase.com/docs/guides/platform/free-project-pausing, porty a režimy připojení https://supabase.com/docs/guides/database/connecting-to-postgres. Limit 15 spojení ukázala chybová hláška poolingu při provozu ukázky.

## Knihovny a nástroje

Odkud pochází verze knihoven a jejich požadavky uvedené v [zápisníku](zapisnik.md). Ověřeno 15. 12. 2026.

- league/route 7.0: https://packagist.org/packages/league/route
- nyholm/psr7 1.8: https://packagist.org/packages/nyholm/psr7
- nyholm/psr7-server 1.1: https://packagist.org/packages/nyholm/psr7-server
- laminas/laminas-httphandlerrunner 2.15, vyžaduje PHP `~8.3.0 || ~8.4.0 || ~8.5.0 || ~8.6.0`: https://packagist.org/packages/laminas/laminas-httphandlerrunner
- setasign/tfpdf 1.34, vytváří PDF zprávy kampaně, licence LGPL-2.1: https://packagist.org/packages/setasign/tfpdf. Písmo DejaVu Sans je součástí balíčku s licencí v souboru `font/unifont/DejaVu_LICENSE.txt`.
- symfony/console 8.2: https://packagist.org/packages/symfony/console
- react-router 8.5, vyžaduje React `>=19.2.7`: https://www.npmjs.com/package/react-router
- pmtiles 1.31.2, nástroj pro výřez podkladové mapy: https://github.com/protomaps/go-pmtiles/releases
- three 0.187.0, licence MIT: https://www.npmjs.com/package/three
- @react-three/fiber 9.8.2, licence MIT, vyžaduje React `>=19 <19.4`: https://www.npmjs.com/package/@react-three/fiber
- pmtiles 4.5.0 pro prohlížeč, licence BSD-3-Clause: https://www.npmjs.com/package/pmtiles
- @protomaps/basemaps 5.7.2, styl podkladové mapy, licence BSD-3-Clause: https://www.npmjs.com/package/@protomaps/basemaps
- Písmo Noto Sans Regular a Medium pro popisky mapy, soubory glyfů z https://github.com/protomaps/basemaps-assets. Licence: „This Font Software is licensed under the SIL Open Font License, Version 1.1.“ Bereme jen rozsahy znaků 0 až 511 a 8192 až 8447, stačí na češtinu a čísla parcel.
