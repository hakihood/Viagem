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

Zatím nevyplněno.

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
- **Mřížka dlaždic.** V největším přiblížení má krok mřížky na zemi asi 10 cm, v menším přiblížení víc. Tvar na mapě je proto přibližný, výměra je vždy z katastru.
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

**Známé odchylky:**

- RÚIAN nemá vlastní číselník způsobů ochrany, používá kódy katastru. Shodu jsme ověřili na souborech obcí Jičín a Veliš: u všech 10 použitých kódů odpovídá typ ochrany v RÚIAN (`TypOchranyKod`) typu v `SC_ZP_OCHRANY_NEM`.

## LPIS

Zatím nevyplněno.

## Záplavová území Q100

Zatím nevyplněno.

## Chráněná území

Zatím nevyplněno.

## Podkladová mapa Protomaps

Zatím nevyplněno.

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
