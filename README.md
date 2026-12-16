# Mapa parcel okresu Jičín

Webová aplikace pro výkup pozemků. Ukáže všechny parcely okresu Jičín na mapě a pomůže najít ty, které stojí za oslovení majitele. Pojmy jsou vysvětlené v [GLOSSARY.md](GLOSSARY.md), rozhodnutí v [docs/adr](docs/adr), původ dat v [docs/zdroje-dat.md](docs/zdroje-dat.md).

## Rychlý start

1. Spusťte služby: `docker compose up --build`
2. Naimportujte parcely okresu: `docker compose exec app php bin/console ruian:import`
3. Naimportujte vrstvy: `docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12`
4. Otevřete http://localhost:8080/mapa

Podrobnosti jsou níž. Nasazení na server s HTTPS popisuje [docs/nasazeni.md](docs/nasazeni.md).

## Požadavky

- Docker s Docker Compose v2
- Node.js 26.13 nebo novější, jen pro vývoj frontendu a testy v prohlížeči

PHP ani Composer na počítači nepotřebujete. Běží v kontejnerech.

## Spuštění

```sh
docker compose up --build
```

Příkaz spustí tři služby:

- `app`: FrankenPHP s PHP 8.5 v režimu workeru, vydává API a frontend
- `db`: PostgreSQL 18 s PostGIS 3.7
- `scheduler`: supercronic, který spouští plánované konzolové příkazy

Aplikace běží na http://localhost:8080, mapa na http://localhost:8080/mapa. Při startu se samy použijí čekající migrace databáze.

Po prvním spuštění je mapa prázdná. Parcely všech 111 obcí okresu Jičín stáhne z ČÚZK a ukáže na mapě příkaz:

```sh
docker compose exec app php bin/console ruian:import
```

Jiný okres vybere volba `--district` s kódem okresu v RÚIAN. Jen některé obce naimportuje volba `--municipality` s kódem obce, kterou můžete opakovat. Bez volby `--date` se bere konec minulého měsíce.

Import zároveň vyřízne z denního sestavení Protomaps podkladovou mapu okresu a okolí do vzdálenosti asi 10 až 17 km. Stáhne asi 68 MB. Potom mapa nepotřebuje žádnou službu mimo náš server. Když se naimportované území nezmění, zůstane podkladová mapa stejná. Jiné sestavení vybere proměnná `BASEMAP_SOURCE` s adresou nebo cestou k souboru PMTiles. Mapa začne pohledem na celý okres a dál než asi 7 až 11 km za jeho hranici ji posunout nejde, takže konec podkladové mapy nikdy není vidět. Novější sestavení pro stejné území vyřízne příkaz:

```sh
docker compose exec app php bin/console basemap:extract
```

Stejně import vyřízne terén z Mapterhorn pro 3D, asi 48 MB, a nakreslí mozaiku parcel pro úvodní stránku. Totéž udělá každá synchronizace, která změní parcely nebo znovu sestaví dlaždice. Když se podkladová mapa nebo terén nepovede, import i synchronizace doběhnou a vypíšou příkaz, kterým je doplníte později. Jiný zdroj terénu vybere proměnná `TERRAIN_SOURCE` s adresou nebo složkou, kde je `download_urls.json` a archivy. Kdo má data naimportovaná z dřívější verze, doplní terén a mozaiku příkazy:

```sh
docker compose exec app php bin/console terrain:extract
docker compose exec app php bin/console landing:mosaic
```

Bez terénu a mozaiky aplikace funguje dál, jen úvodní stránka nemá scénu a 3D ukazuje rovinu.

Vrstvy LPIS, záplavová území Q100 a chráněná území pro importované obce stáhne příkaz:

```sh
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

Volba `--lpis-date` je den exportu LPIS z jeho názvu. Příkaz spusťte až po importu obcí z RÚIAN, vrstvy se k nim ořezávají a díly LPIS se k jejich parcelám přiřazují. Stahuje asi 240 MB, většinu tvoří celostátní soubor Q100.

Výchozí nastavení je lokální ukázka (`APP_DEMO=1`).

Číslo listu vlastnictví a plomby ukáže admin jen s klíčem k REST API katastru ČÚZK. Klíč zapište do souboru `.env` v kořeni repozitáře:

```sh
CADASTRE_API_KEY=váš-klíč
```

Soubor `.env` git ignoruje. Compose z něj klíč předá službám `app`, `scheduler` i `tools`. Volitelně jde změnit adresu API (`CADASTRE_API_URL`) a čekání na odpověď v sekundách (`CADASTRE_API_TIMEOUT`, výchozí 5). Bez klíče aplikace běží dál a admin dostane odkaz do Nahlížení do KN. Klíč zůstává na serveru a do prohlížeče se nedostane.

Když je port 8080 obsazený, zvolte jiný proměnnou `HTTP_PORT`, třeba v souboru `.env` s řádkem `HTTP_PORT=8090`. Testům v prohlížeči a příkazu `npm run dev` pak předejte adresu v proměnné `BASE_URL`.

## Vývoj

Hooky pro git a nástroje frontendu nainstaluje:

```sh
cd frontend
npm install
```

Před každým commitem pak lefthook zformátuje a zkontroluje PHP i TypeScript.

Nástroje PHP běží ve službě `tools`:

```sh
docker compose run --rm tools composer install
docker compose run --rm tools composer check   # Mago, PHPStan, Rector
docker compose run --rm tools composer test    # Pest proti PostGIS
docker compose run --rm tools bin/console      # konzolové příkazy
```

Frontend ve složce `frontend`:

```sh
npm run dev         # Vite, API bere ze spuštěného Compose
npm run lint        # oxlint s kontrolou typů
npm run format      # oxfmt
npm run typecheck
npm test            # Vitest
npm run e2e:data    # nahraje do Compose testovací parcely Jičína
npm run e2e         # Playwright v Chrome a Firefoxu proti Compose
npm run lighthouse  # Lighthouse proti Compose
npm run perf        # změří cíle výkonu proti Compose
```

Příkaz `npm run perf` vypíše tabulku: skóre Lighthouse a LCP na mobilním profilu pro úvodní stránku i mapu, velikost JavaScriptu, největší dlaždici každé vrstvy a čas, za který worker vydá dlaždici. Volba `-- --json` vypíše totéž jako JSON.

Testovací parcely nahrajte před testy v prohlížeči. Jsou to skutečná data, ale jen výřez, proto nahradí všechny parcely obce Jičín v databázi. Spolu s nimi se nahraje i malý výřez podkladové mapy.

Playwright používá nainstalovaný Google Chrome. Firefox pro něj stáhne `npx playwright install firefox`.

Projekt nemá CI. Hooky lefthook spustí při commitu formát, lint a statickou analýzu. Před pushem spustí zbylé kontroly PHP. Testy žádný hook nespouští. Pest, Vitest a test v prohlížeči spusťte ručně přes `composer test`, `npm test` a `npm run e2e`.

### Prohlídka aplikace

Skill `walkthrough` v `.claude/skills/walkthrough` projde aplikaci v prohlížeči jako návštěvník i jako admin, změří výkon proti cílové větvi a napíše text pull requestu. Postup je v souboru `SKILL.md` a skripty v `frontend/scripts/walkthrough`. Údaje z API katastru do ní nikdy nepatří.

### Nový modul

Backend je rozdělený na moduly ([ADR 0005](docs/adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Modul je složka v `src` se třídou, která implementuje `Viagem\Kernel\Module`:

- `wire()` zapojí služby modulu
- `routes()` zaregistruje trasy pod `/api`
- `commands()` vrátí konzolové příkazy
- `migrationsDirectory()` ukáže na složku s migracemi `RRRRMMDDHHMMSS_nazev.sql`

Modul pak přidejte jedním řádkem do `config/modules.php`. Plánovanou úlohu přidejte řádkem do `docker/scheduler/crontab`.

### Nová vrstva mapy

Na serveru modul v `wire()` přidá do `TileLayers` objekt `TileLayer` s dotazy SQL. Vzor je v `src/Ruian/ParcelTileLayer.php`. Každý sloupec dotazu je veřejný, proto do dlaždic nepatří nic, co smí vidět jen admin. Po změně vrstvy dlaždice znovu vytvoří `bin/console tiles:rebuild`. Modul, který mění data, zavolá po importu `TileStore::rebuild()`. Co se odvozuje z parcel, modul přihlásí v `wire()` do `ParcelListeners`. Po importu a synchronizaci to spustí `ParcelPublishing`.

Vrstva může mít v různém přiblížení různě jemnou mřížku dlaždic (`extents` v `TileLayer`). Hrubší mřížka dělá lehčí dlaždice.

Na frontendu má každá vrstva mapy vlastní modul stylu v `frontend/src/map/layers` a zapíše se jedním řádkem do `index.ts`. Kliknutí do mapy rozděluje jediný dispečer podle vrstvy (`frontend/src/map/clickDispatcher.ts`). Popisky používají písma ze složky `frontend/public/fonts`.

## Zápisník

Rozhodnutí, překvapení a co bychom příště udělali jinak.

### Knihovny pro HTTP a směrování

Bez frameworku ([ADR 0001](docs/adr/0001-php-bez-frameworku.md)) stojí backend na čtyřech malých knihovnách. Verze jsme ověřili na Packagist 15. 12. 2026, odkazy jsou v [docs/zdroje-dat.md](docs/zdroje-dat.md):

- **league/route 7.0**: router podle PSR-15 nad FastRoute. Obslužné třídy jsou obyčejné `RequestHandlerInterface`, takže je skládáme ručně jako všechno ostatní. Samotný FastRoute by potřeboval vlastní lepidlo k PSR-15. Symfony Routing je větší a PSR-15 sám neumí. Slim je už mikroframework.
- **nyholm/psr7 1.8 a nyholm/psr7-server 1.1**: malá a rychlá implementace PSR-7 a PSR-17 bez dalších závislostí. Požadavek se staví z globálních proměnných, což funguje i ve workeru FrankenPHP pro každý požadavek zvlášť.
- **laminas/laminas-httphandlerrunner 2.15**: odešle odpověď PSR-7 klientovi. Podporu PHP 8.5 uvádí výslovně.
- **symfony/console 8.2**: konzolové příkazy, jak určuje zadání.

### Moduly a migrace v SQL

Backend je rozdělený na moduly, které se přidávají jedním řádkem ([ADR 0005](docs/adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Souběžné tickety tak přidávají soubory a nepřepisují stejná místa. Migrace jsou čisté SQL s časovým razítkem v názvu, protože dotazy do PostGIS píšeme v SQL tak jako tak.

### Worker a výpadek databáze

Worker FrankenPHP drží jedno spojení do databáze po celou dobu běhu. Když databáze spadne, spojení zůstane mrtvé. Worker proto po chybě databáze skončí a FrankenPHP spustí nový, který se připojí znovu. Kontrola `/api/health` si otevírá vlastní spojení, takže ukazuje skutečný stav databáze. Ověřeno ručně zastavením a spuštěním služby `db`.

### Trasy frontendu

Mapa má vlastní adresu `/mapa`. Úvodní adresa `/` zůstává pro úvodní stránku. Trasy obsluhuje React Router 8.5, který podle npm podporuje React od 19.2.7, tedy i naši verzi 19.3 (zdroj v [docs/zdroje-dat.md](docs/zdroje-dat.md)). Knihovnu MapLibre stahuje prohlížeč až s otevřením mapy, takže úvodní stránku nezdržuje. Stránka mapy nejdřív vykreslí vyhledávání, filtry a tlačítka a MapLibre začne stahovat až potom. Lighthouse tak měří LCP na vyhledávacím poli a ne až po startu mapy.

### Kliknutí do mapy

Co udělá kliknutí na vrstvu, určuje modul té vrstvy ve `frontend/src/map/layers` svou funkcí `onClick`. Dostane mapu a ovládání spodního panelu. Nová klikací vrstva tak přidá soubor a jeden řádek v seznamu vrstev a stránku mapy nemění. Kliknutí mimo klikací vrstvy panel zavře. Až bude kliknutí znamenat v různých režimech různé věci, třeba při výběru parcel, přidá se stav režimu do kontextu kliknutí.

### Import z RÚIAN

Soubory čteme proudem a do databáze posíláme příkazem COPY, takže paměť neroste s velikostí obce. Data jdou nejdřív do dočasných tabulek a pak se v jedné transakci sloučí s těmi, která už máme. Parcela si při novém importu nechá svůj řádek, zmizelé parcely se smažou.

Ostatní části aplikace si pamatují jen id parcely bez cizího klíče. Katastr může parcelu kdykoli zrušit a naše záznamy o ní tím nesmí zmizet ani import zastavit.

Překvapilo nás, že bonitované díly někdy nepokryjí celou parcelu. Rozdíl 1 nebo 2 m² je zaokrouhlení. Větší rozdíl znamená, že část parcely BPEJ opravdu nemá, a ten necháváme být. Čísla jsou v [docs/zdroje-dat.md](docs/zdroje-dat.md).

### Denní změny z RÚIAN

Plánovač každou noc spustí `ruian:sync`. Ten stáhne soubory změn od data našich dat a použije je po sobě. Když soubor v řadě chybí, naimportuje celý okres znovu. Měsíční import je `ruian:sync --full-import`, takže po něm hned přijdou změny od začátku měsíce. Proč stav synchronizace je datum dat, popisuje [ADR 0008](docs/adr/0008-denni-zmeny-navazuji-na-datum-dat.md).

Překvapilo nás, že návaznost na soubory obcí FAQ ČÚZK nepopisuje. Ověřili jsme ji na číslech transakcí v hlavičkách. Soubory obcí k 30. 11. končí stejnou transakcí jako soubor změn za 30. 11.

Ze souborů změn bereme jen parcely. Adresy a hranice se obnoví s měsíčním importem.

### Dlaždice a brotli

Dlaždice jsou v databázi zabalené metodou brotli. Chrome i Firefox ji ale přijímají jen přes HTTPS a na localhostu, ověřili jsme to v obou. Když mapu otevřete z telefonu přes adresu počítače v místní síti, server dlaždici přebalí do gzipu.

### Nástroje PHP v kontejneru

Na vývojovém počítači nebylo PHP ani Homebrew. Composer, Mago, PHPStan, Rector a Pest proto běží v kontejneru `tools` ze stejného obrazu FrankenPHP jako aplikace. Lokálně i v hoocích je tak stejná verze PHP.

### MapLibre 6 a jeho worker

MapLibre 6 hledá soubor svého workeru vedle vlastního modulu. Po sestavení přes Vite tam není a mapa se nevykreslí. Odhalil to až test v prohlížeči. Řešením je nechat Vite worker sestavit a předat jeho adresu přes `setWorkerUrl`.

### Detail parcely, hledání a filtr

- **Klik na parcelu** jde přes `onClick` modulu vrstvy parcel. Ten otevře spodní panel s detailem. Stránka mapy kliknutí sama neřeší.
- **Detail** vrací `/api/parcels/<id>` podle id z RÚIAN. Co odpověď obsahuje, určuje role. Zatím existuje jen veřejná. Odkaz do Nahlížení do KN skládá brána katastru (`src/Cadastre`), která zatím umí jen odkazy. Varianta s REST API katastru přijde s vlastním ticketem.
- **Bonitované díly** v detailu ukazujeme s výměrou, jak ji zveřejňuje RÚIAN. Rozdíl ze zaokrouhlení, který dorovnáváme pro výpočet ceny, veřejnost nevidí.
- **Adresa v prohlížeči** nese vybranou parcelu v `?parcela=` a pohled mapy za `#`. Pohled zapisuje MapLibre sám. Odkaz bez pohledu mapu přiblíží na parcelu.
- **Hledání** `/api/search` nebere ohled na velikost písmen ani diakritiku, takže „jicin st. 11/4“ najde st. 11/4 v k. ú. Jičín. U adresy vrací i parcelu pod adresním bodem.
- **Filtr** podle druhu pozemku a výměry počítá prohlížeč přímo z dlaždic, které obě hodnoty nesou. Není potřeba žádný dotaz na server a zvýraznění platí v celém okrese hned. Spec počítá s koncovým bodem, který vrací id vyhovujících parcel. Ten bude potřeba až pro filtry admina, jejichž hodnoty v dlaždicích nejsou.
- **Hranice výměry** ve filtru (do 1 000 m², 1 000 až 10 000 m², nad 1 ha) jsme zvolili sami jako kulatá čísla. Nejde o údaj z dat.

Překvapení: `fieldset` je v prohlížeči vždy aspoň tak široký jako jeho obsah. Řádek filtrů proto nejdřív odsunul celou mapu stranou, když se klikem posunul na poslední tlačítko. Odhalil to až test v prohlížeči. Pomohlo `min-width: 0`.

### Nabídka k prodeji a přihlášení admina

- **Výběr parcel** je režim mapy. Tlačítko „Nabídnout k prodeji“ ho zapne a přidá stav do kontextu kliknutí. Klik na parcelu ji pak přidá do výběru nebo odebere, místo aby otevřel detail. Výměru a číslo bere výběr přímo z dlaždice.
- **Podíl** se píše zlomkem. Prázdné pole nebo 1/1 znamená celou parcelu. Stejná pravidla platí v prohlížeči i na serveru.
- **Odkaz pro smazání** nese token za `#`, takže ho prohlížeč nepošle na server ani do logu. Server zná jen jeho SHA-256. Špatný token nesmaže nic.
- **Spam** zastaví skryté pole, které vyplní jen robot, a limit 5 nabídek za hodinu z jedné IP adresy. Robot dostane stejnou odpověď jako člověk, ale nic se neuloží. FrankenPHP běží bez proxy, takže adresa klienta je adresa spojení. Docker Desktop ale může všem spojením dát adresu své brány. Pak limit platí pro všechny dohromady. Limit se kontroluje pod zámkem v databázi, takže souběžné požadavky ho neobejdou. Odmítnutá a neplatná nabídka se do limitu nepočítá. Při opakovaném testu v prohlížeči proto pomůže `docker compose exec db psql -U viagem -c "DELETE FROM sale_offer_attempt"`.
- **Mazání po 12 měsících** dělá příkaz `bin/console offers:purge`, plánovač ho spouští každou noc ve 2:30. Stejný příkaz maže i otisky IP adres starší než hodina, takže zmizí i tehdy, když nikdo nic neodešle.
- **Přihlášení admina** popisuje [ADR 0006](docs/adr/0006-prihlaseni-admina-a-serverove-relace.md). Účet založí `docker compose run --rm tools bin/console admin:create-user <jméno>`, heslo se zeptá dvakrát.
- **Ukázkový režim** je zapnutý ve výchozím Compose (`APP_DEMO=1`). Bez něj účet admin/admin ani nápověda na formuláři neexistují.
- **Detail nabídky** pro admina ukáže parcely na mapě a vedle nich podíl. Klik na parcelu otevře její detail, zavření vrátí nabídku.
- **Text souhlasu** má verzi, kterou server uloží k nabídce. Při změně textu se mění i verze ve `frontend/src/offers/consent.ts`.

Překvapení: parcela st. 11/4 má jen 1 m². Na přiblížení 18 měří na obrazovce asi dva pixely a test v prohlížeči se do ní nestrefil. Proto ji test vybírá na přiblížení 21.

### Všechny parcely okresu v každém přiblížení

Okres Jičín má 271 714 parcel. V pohledu na celý okres jich jedna dlaždice nese až 165 000. Aby žádná nechyběla, dostane parcela menší než mřížka dlaždice místo tvaru bod.

Rozpočet 200 kB na dlaždici teď platí v každém přiblížení ([ADR 0009](docs/adr/0009-lehke-vzdalene-dlazdice-parcel.md)). Největší dlaždice na celém okrese, dříve a teď:

- přiblížení 8: 945 kB, teď 12 kB
- přiblížení 9: 991 kB, teď 48 kB
- přiblížení 10: 1 156 kB, teď 187 kB
- přiblížení 11: 520 kB, teď 166 kB
- přiblížení 12: 234 kB, teď 118 kB
- přiblížení 13 a dál: nejvýš 176 kB, teď 158 kB

Co dlaždice zlehčilo:

- hrubší mřížka v přiblížení 8 až 13, dlaždice klesly asi na polovinu
- vzdálené dlaždice nemají číslo parcely
- bod parcely menší než mřížka nemá id ani výměru, protože ho žádný styl nekreslí
- body leží na hrubé mřížce a řadíme je podle druhu pozemku a polohy, takže se opakují a brotli je zabalí skoro do ničeho
- vzdálené dlaždice mají výměru zaokrouhlenou dolů na jednu platnou číslici, filtr výměry přitom vychází stejně

Nejtěžší je přiblížení 10. Má kolem 18 000 parcel jako tvar s id a do rozpočtu zbývá jen asi 7 %. Id z RÚIAN tam zabírají asi 50 kB. Kdyby okres přibral parcely, pomohla by pořadová id místo id z RÚIAN.

### Popisky parcel a hranic

Velká parcela leží v několika dlaždicích a každá dlaždice by jí dala vlastní číslo. Blízké dlaždice proto mají pro každou parcelu ještě jeden bod v jejím definičním bodu z RÚIAN a číslo se kreslí jen u něj. Stejně jsou udělané názvy obcí a katastrálních území.

Klepnutí na obec nebo katastrální území přiblíží mapu na celé území. Dlaždice nesou jeho rozsah ve stupních, protože v klepnuté dlaždici bývá jen část území. V pohledu na celý okres klepnutí vybere obec, v bližším pohledu katastrální území.

### Překvapení: pracovník dlaždic „umřel“

Dlaždice celého okresu staví několik procesů najednou a každý ohlásí výsledek až na konci. Na celém okrese to trvá minuty a hlavní proces po 60 sekundách přestal čekat, protože PHP má takové výchozí čekání na socket. Sestavení pak skončilo hláškou o mrtvém procesu. Na malém výřezu v testech se to nikdy neukázalo.

### Překryvné vrstvy a zdroje dat

- **Shapefile** z LPIS a z HEIS VÚV čteme vlastní malou čtečkou ([ADR 0007](docs/adr/0007-shapefile-ctene-vlastni-ctecku.md)). Celostátní soubor Q100 má 642 MB, čtečka z něj pustí dál jen kroužky kolem importovaných obcí.
- **Uživatel půdy** (`ID_UZ`) zůstává jen v databázi. Testy hlídají, že ho nemají dlaždice ani detail parcely ([ADR 0004](docs/adr/0004-udaje-katastru-jen-pro-admina.md)).
- **Průnik s parcelou** pod 10 m² nebo pod 1 % výměry nebereme v úvahu. Platí pro LPIS, Q100 i chráněná území.
- **Podkladové mapy a katastrální mapa** ČÚZK načítá prohlížeč přímo ze služeb ČÚZK. Když nejdou, mapa funguje dál a ukáže krátké upozornění. Nad cizí podkladovou mapou skrýváme barvy parcel, obrysy zůstávají.
- **Stránka „Zdroje dat“** na adrese `/zdroje-dat` vypíše všechny sady s licencí a datem. Vede na ni odkaz v popisku mapy.

Překvapení: katastrální mapu kreslí služba ČÚZK jen do měřítka 1 : 5 000. U menšího přiblížení vrací prázdný obrázek s logem, proto je vrstva vidět až od přiblížení 17. Další překvapení: spodní panel s detailem zakryl tlačítko vrstev. Ovládání proto teď stojí vždy nad panelem.

### Výkon mapy zatím pod cílem

Na celém okrese Jičín a mobilním profilu Lighthouse jsme naměřili:

- skóre mapy dříve 47, teď 67, cíl je 95
- LCP mapy dříve 7,2 s, teď 0,8 s

LCP je teď na vyhledávacím poli, které se vykreslí před mapou. Skóre dál sráží spuštění knihovny MapLibre. Jedna úloha na hlavním vlákně trvá asi 1,8 s a celkové blokování je asi 2,5 s. Bez menší knihovny map nebo kreslení mimo hlavní vlákno se to zlepšit nedá.

### Úvodní stránka ve 3D

- **Nejdřív text, potom scéna.** Nadpis, text a tlačítko do mapy jsou obyčejné HTML. Three.js, terén a mozaika se stahují, až když je stránka na obrazovce a prohlížeč nemá co dělat.
- **Mozaika** není z dlaždic mapy, ty jsou pro první návštěvu moc těžké. Server při importu nakreslí jeden obrázek, kde pixel je kód druhu pozemku. Barvy přidá až prohlížeč ze stejného seznamu jako mapa. Obrázek kreslíme v PHP bez knihovny GD. Ta by obarvila i pixely, kterých se parcela jen dotkne, a malé parcely by vypadaly větší.
- **Dekódování a výpočet povrchu** běží ve web workeru, aby stránka šla posouvat.
- **Snímky** kreslíme, jen když se něco hýbe. Stojící scéna nestojí nic. S omezeným pohybem v systému se nakreslí jen první pohled.
- **Plátno** si vytváříme sami přes `createRoot` z React Three Fiber. Hotová komponenta `Canvas` přidá do balíku celé three.js, zabalený byl 245 kB, teď má 182 kB. Knihovnu drei jsme proto nepoužili, otáčení náhledu je přímo z three.js.

### 3D na mapě

- **Ve 2D mapa za 3D neplatí.** Terén i zvednuté parcely se do mapy přidají až po zapnutí 3D a po vypnutí zase zmizí. Hlídají to testy.
- **Výška parcely** roste s odmocninou výměry nebo ceny, protože parcely mají od 1 m² po víc než kilometr čtvereční. Čtyřikrát větší parcela je dvakrát vyšší. S filtrem se zvednou jen vyhovující parcely.
- **Vzdálené dlaždice** mají výměru zaokrouhlenou ([ADR 0009](docs/adr/0009-lehke-vzdalene-dlazdice-parcel.md)), výška v nich je proto jen přibližná.

### Cena podle BPEJ a třídy ochrany

Ceny z číselníku `SC_BPEJ` a třídy ochrany z vyhlášky 48/2011 Sb. jsou v migraci, stejně jako ostatní číselníky. Mění se jen se změnou vyhlášky, a pak přijde nová migrace. Import ani síť k tomu nepotřebujeme.

Překvapilo nás, že tabulky vyhlášky 48/2011 Sb. obsahují přesně 2 995 kódů, tedy stejné kódy jako platná část číselníku `SC_BPEJ`. Kontrolu shody proto stačí udělat počtem.

Cenu ani třídu ochrany nedáváme do dlaždic. Admin je dostane zvlášť jako sloupce pro celý okres a mapa je přiloží k parcelám jako stav prvku (feature state). Filtry admina jsou pak výrazy nad tímto stavem a po prvním načtení nepotřebují další dotaz na server.

### Stav výkupu, kampaně a export

- **Stav výkupu** nastaví admin v detailu parcely. Každá změna zůstane v historii s časem a jménem. Stav jde i odebrat, třeba po omylu.
- **Barvy podle stavu** zapíná admin v nástrojích na mapě. Server pošle jen parcely, které stav mají, a ty dostanou stav prvku (feature state). Dokud je režim vypnutý, mapa kvůli němu nemá žádnou vrstvu navíc. V pohledu na okres je parcela menší než pixel, proto ji do přiblížení 14 ukazuje i tečka.
- **Výběr parcel** používá stejný režim klikání jako nabídka k prodeji. Co leží v lasu a kolik to je dohromady, počítá vždy server, protože vzdálené dlaždice nemají přesnou výměru ani id malých parcel ([ADR 0009](docs/adr/0009-lehke-vzdalene-dlazdice-parcel.md)).
- **Laso** vybere parcely, jejichž definiční bod leží uvnitř. Na tom místě mapa píše číslo parcely. Dlouhá silnice se tak nevybere jen proto, že ji laso přeťalo.
- **Nejvýš 10 000 parcel** v jednom výběru je naše volba, ne údaj z dat.
- **Zpráva** nikdy neuvádí cenu, stejně jako veřejná část. Nese datum dne, kdy ji admin otevřel nebo stáhl. Adresáta aplikace nezná a neukládá.
- **Osloveno** nastaví zkopírování zprávy nebo stažení PDF, ale jen u parcel bez stavu nebo se stavem zájem. Hlídá to jeden dotaz SQL, takže pozdější stav nepřepíše ani souběžná změna.
- **CSV** má středníky a značku UTF-8 na začátku, aby ho otevřel Excel v českém nastavení. Tabulkový program může vzít číslo 11/4 jako datum, proto je v souboru i zvlášť kmenové číslo a poddělení.
- **GeoJSON** je podle RFC 7946 ve WGS 84. Kdo export šíří dál, uvede zdroj „ČÚZK, [rok]“ podle [docs/zdroje-dat.md](docs/zdroje-dat.md).

PDF skládá malá knihovna tFPDF, protože zpráva je jen prostý text a z písma DejaVu se vloží jen použité znaky. Dompdf nebo mPDF by kvůli tomu přinesly celé zpracování HTML.

Překvapení: ceny a třídy ochrany pro filtry admina jsme dřív přikládali k 145 tisícům parcel okresu hned po přihlášení. Každá nová dlaždice je pak procházela všechny znovu a posun mapy se zasekával. Teď se načtou až s prvním filtrem admina.

### REST API katastru

Bránu jsme nejdřív postavili bez klíče podle specifikace API. Testy běží proti malému místnímu serveru, který přehrává skutečné odpovědi nahrané 15. 12. 2026 nebo vrací jen stavový kód bez těla. Nahrávky dělá skript `tests/Fixtures/cadastre/record.php` a ukládá jen stavový řádek, typ obsahu a tělo, klíč ani hlavičky požadavku ne. Vymyšlenou odpověď ČÚZK do repozitáře nedáváme.

První nahrávka potvrdila, že id parcely v API je totéž co id z RÚIAN. Hledání podle katastrálního území a parcelního čísla zůstává jako záloha pro případ, že API id nezná.

Se zapsaným klíčem spustí živý test proti API příkaz `docker compose run --rm -e CADASTRE_LIVE_TEST=1 tools composer test -- --filter=live`. Běžné spuštění testů ho vynechá, aby nespotřebovalo volání. Zástupný text `SEM_VLOZTE_KLIC` v `.env` aplikace bere jako chybějící klíč.

### Souvislé bloky

Blok tvoří sousedící parcely orné půdy, chmelnic, vinic, zahrad, sadů a trvalých travních porostů. Sousedí, když jsou od sebe nejvýš 10 cm, což přemostí úsečky místo oblouků. Cesta nebo potok mezi poli je samostatná parcela, takže pole rozdělí. Bloky počítá PostGIS při každém dotazu (`ST_ClusterDBSCAN`). Rychlost na celém okrese jsme zatím neměřili.
