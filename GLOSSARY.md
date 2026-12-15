# Mapa parcel

Nástroj pro výkup pozemků: zobrazí všechny **parcely** v **okrese** na mapě a pomáhá najít ty, které stojí za oslovení vlastníka.

## Územní členění

**Okres**:
Správní území složené z **obcí**. Nese jméno svého **okresního města** (okres Jičín ≠ město Jičín).
_Avoid_: kraj, region, district

**Okresní město**:
**Obec**, podle které se **okres** jmenuje a ve které sídlil okresní úřad.
_Avoid_: hlavní město okresu

**Obec**:
Základní samosprávný celek. Má jedno nebo více **katastrálních území**.
_Avoid_: město, vesnice (obojí jsou jen typy obce)

**Katastrální území**:
Evidenční jednotka katastru, ve které se **parcely** číslují. Obec Jičín má několik KÚ, jedno z nich se jmenuje také Jičín.
_Avoid_: katastr, k. ú. bez kontextu, území

## Parcela

**Parcela**:
Pozemek s vlastním **parcelním číslem** v jednom **katastrálním území**, zakreslený v katastrální mapě.
_Avoid_: pozemek (v hovoru OK, v kódu a UI vždy parcela), lot

**Parcelní číslo**:
Identifikace **parcely** v rámci **katastrálního území**: kmenové číslo a případně poddělení (např. `1234/5`). Stavební parcely se píší s předponou `st.`.
_Avoid_: číslo pozemku, ID

**Stavební parcela**:
**Parcela** s druhem pozemku zastavěná plocha a nádvoří, má vlastní číselnou řadu.
_Avoid_: stavební pozemek (to je územně plánovací pojem)

**Výměra**:
Výměra **parcely** evidovaná v katastru, v m². Nemusí přesně odpovídat ploše spočtené z geometrie.
_Avoid_: plocha, rozloha

**Druh pozemku**:
Katastrální kategorie **parcely** (orná půda, trvalý travní porost, lesní pozemek, zahrada, zastavěná plocha…).
_Avoid_: typ pozemku, kultura

**Způsob využití**:
Upřesnění **druhu pozemku** (např. ostatní plocha → silnice).
_Avoid_: využití, účel

**Parcela zjednodušené evidence**:
Pozemek evidovaný podle starých map (PK, EN), který nemá vlastní tvar v katastrální mapě a leží uvnitř jedné nebo více **parcel**. Má své číslo a může mít jiného vlastníka než parcela nad ním.
_Avoid_: parcela PK/EN, ZE parcela, „díra v mapě“

**Plomba**:
Vyznačení na **parcele**, že probíhá řízení o změně vlastnictví nebo jiného práva k ní.
_Avoid_: zámek, blokace, probíhající prodej

## Hodnota půdy

**BPEJ**:
Bonitovaná půdně ekologická jednotka: pětimístný kód kvality zemědělské půdy. Jedna **parcela** může mít více **bonitovaných dílů**.
_Avoid_: bonita, třída půdy

**Bonitovaný díl**:
Část **parcely** se stejnou **BPEJ** a vlastní výměrou.
_Avoid_: díl BPEJ

**Základní cena podle BPEJ**:
Součet výměr **bonitovaných dílů** zemědělské **parcely** násobených cenou jejich **BPEJ** z oceňovací vyhlášky, bez přirážek a srážek. Nejde o úřední ani tržní cenu.
_Avoid_: úřední cena, odhad ceny, tržní cena, hodnota

**Třída ochrany**:
Stupeň ochrany zemědělské půdy (I až V) přiřazený každému kódu **BPEJ** vyhláškou. I je nejcennější půda.
_Avoid_: bonita, kvalita půdy

**Souvislý blok**:
Skupina sousedících zemědělských **parcel** (druh pozemku 2 až 7), které se navzájem dotýkají. Cesta nebo potok mezi nimi blok rozdělí, protože jsou samostatné **parcely**.
_Avoid_: půdní blok (to je pojem LPIS), lán

**Díl půdního bloku**:
Plocha zemědělské půdy z registru LPIS, kterou obhospodařuje jeden **uživatel půdy**. Hranice nesouhlasí s **parcelami**.
_Avoid_: DPB bez vysvětlení, půdní blok, pole

**Uživatel půdy**:
Zemědělec nebo firma, která **díl půdního bloku** obhospodařuje. Ministerstvo zemědělství zveřejňuje i jeho jméno.
_Avoid_: nájemce, pachtýř (právní vztah z dat neplyne)

**Kultura**:
Způsob hospodaření na **dílu půdního bloku**, jak ho vede LPIS, třeba standardní orná půda nebo úhor. Nezaměňovat s **druhem pozemku** z katastru.
_Avoid_: druh pozemku (to je údaj katastru)

**Záplavové území Q100**:
Území, které zaplaví povodeň, jaká přijde v průměru jednou za sto let. Hranice v datech jsou jen orientační.
_Avoid_: povodňová zóna, aktivní zóna (to je jiná vrstva)

**Chráněné území**:
Zvláště chráněné území (třeba přírodní památka nebo CHKO) nebo lokalita Natura 2000 (evropsky významná lokalita, ptačí oblast) z dat AOPK ČR.
_Avoid_: rezervace bez upřesnění

## Vlastnictví

**List vlastnictví**:
Dokument katastru, který k **parcelám** přiřazuje vlastníky. V otevřených datech není.
_Avoid_: LV bez vysvětlení, vlastnický list

**Spoluvlastnický podíl**:
Část vlastnictví **parcely** zapsaná zlomkem (např. 1/4). **Majitel** může vlastnit celou parcelu nebo jen podíl.
_Avoid_: díl (to je **bonitovaný díl** nebo **díl půdního bloku**), část

**Majitel**:
Člověk, který vlastní **parcelu** nebo její podíl a může ji Viagemu nabídnout k prodeji. V aplikaci ho známe jen z toho, co sám vyplní v **nabídce k prodeji**.
_Avoid_: vlastník (v UI), klient, zákazník

## Výkup

**Nabídka k prodeji**:
Žádost **majitele**, aby Viagem vykoupil vybrané **parcely**. Obsahuje kontakt a souhlas se zpracováním údajů.
_Avoid_: lead, poptávka, objednávka

**Kampaň**:
Výběr **parcel**, jejichž **majitele** chce Viagem oslovit, spolu se zprávou vytvořenou ze šablony.
_Avoid_: košík, rozesílka, mailing

**Stav výkupu**:
Kde je jednání o **parcele**: zájem, osloveno, jedná se, vykoupeno, zamítnuto.
_Avoid_: status, fáze, pipeline (v UI)
