# Mapa parcel okresu Jičín

Webová aplikace pro výkup pozemků. Ukáže všechny parcely okresu Jičín na mapě a pomůže najít ty, které stojí za oslovení majitele. Pojmy jsou vysvětlené v [GLOSSARY.md](GLOSSARY.md), rozhodnutí v [docs/adr](docs/adr), původ dat v [docs/zdroje-dat.md](docs/zdroje-dat.md).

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

Po prvním spuštění je mapa prázdná. Parcely jedné obce stáhne z ČÚZK a ukáže na mapě příkaz:

```sh
docker compose exec app php bin/console ruian:import --municipality=572659
```

Číslo je kód obce v RÚIAN, tady Jičín. Volbu `--municipality` můžete opakovat. Bez volby `--date` se bere konec minulého měsíce.

Vrstvy LPIS, záplavová území Q100 a chráněná území pro importované obce stáhne příkaz:

```sh
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

Volba `--lpis-date` je den exportu LPIS z jeho názvu. Příkaz spusťte až po importu obcí z RÚIAN, vrstvy se k nim ořezávají a díly LPIS se k jejich parcelám přiřazují. Stahuje asi 240 MB, většinu tvoří celostátní soubor Q100.

Výchozí nastavení je lokální ukázka (`APP_DEMO=1`).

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
```

Testovací parcely nahrajte před testy v prohlížeči. Jsou to skutečná data, ale jen výřez, proto nahradí všechny parcely obce Jičín v databázi.

Playwright používá nainstalovaný Google Chrome. Firefox pro něj stáhne `npx playwright install firefox`.

Projekt nemá CI. Hooky lefthook spustí při commitu formát, lint a statickou analýzu. Před pushem spustí zbylé kontroly PHP, testy Pest a Vitest. Test v prohlížeči potřebuje sestavený stack, proto ho před pull requestem spusťte ručně přes `npm run e2e`.

### Nový modul

Backend je rozdělený na moduly ([ADR 0005](docs/adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Modul je složka v `src` se třídou, která implementuje `Viagem\Kernel\Module`:

- `wire()` zapojí služby modulu
- `routes()` zaregistruje trasy pod `/api`
- `commands()` vrátí konzolové příkazy
- `migrationsDirectory()` ukáže na složku s migracemi `RRRRMMDDHHMMSS_nazev.sql`

Modul pak přidejte jedním řádkem do `config/modules.php`. Plánovanou úlohu přidejte řádkem do `docker/scheduler/crontab`.

### Nová vrstva mapy

Na serveru modul v `wire()` přidá do `TileLayers` objekt `TileLayer` s dotazy SQL. Vzor je v `src/Ruian/ParcelTileLayer.php`. Každý sloupec dotazu je veřejný, proto do dlaždic nepatří nic, co smí vidět jen admin. Po změně vrstvy dlaždice znovu vytvoří `bin/console tiles:rebuild`. Modul, který mění data, zavolá po importu `TileStore::rebuild()`.

Na frontendu má každá vrstva mapy vlastní modul stylu v `frontend/src/map/layers` a zapíše se jedním řádkem do `index.ts`. Kliknutí do mapy rozděluje jediný dispečer podle vrstvy (`frontend/src/map/clickDispatcher.ts`).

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

Mapa má vlastní adresu `/mapa`. Úvodní adresa `/` zůstává pro úvodní stránku. Trasy obsluhuje React Router 8.5, který podle npm podporuje React od 19.2.7, tedy i naši verzi 19.3 (zdroj v [docs/zdroje-dat.md](docs/zdroje-dat.md)). Knihovnu MapLibre stahuje prohlížeč až s otevřením mapy, takže úvodní stránku nezdržuje.

### Kliknutí do mapy

Co udělá kliknutí na vrstvu, určuje modul té vrstvy ve `frontend/src/map/layers` svou funkcí `onClick`. Dostane mapu a ovládání spodního panelu. Nová klikací vrstva tak přidá soubor a jeden řádek v seznamu vrstev a stránku mapy nemění. Kliknutí mimo klikací vrstvy panel zavře. Až bude kliknutí znamenat v různých režimech různé věci, třeba při výběru parcel, přidá se stav režimu do kontextu kliknutí.

### Import z RÚIAN

Soubory čteme proudem a do databáze posíláme příkazem COPY, takže paměť neroste s velikostí obce. Data jdou nejdřív do dočasných tabulek a pak se v jedné transakci sloučí s těmi, která už máme. Parcela si při novém importu nechá svůj řádek, zmizelé parcely se smažou.

Ostatní části aplikace si pamatují jen id parcely bez cizího klíče. Katastr může parcelu kdykoli zrušit a naše záznamy o ní tím nesmí zmizet ani import zastavit.

Překvapilo nás, že bonitované díly někdy nepokryjí celou parcelu. Rozdíl 1 nebo 2 m² je zaokrouhlení. Větší rozdíl znamená, že část parcely BPEJ opravdu nemá, a ten necháváme být. Čísla jsou v [docs/zdroje-dat.md](docs/zdroje-dat.md).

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

### Překryvné vrstvy a zdroje dat

- **Shapefile** z LPIS a z HEIS VÚV čteme vlastní malou čtečkou ([ADR 0006](docs/adr/0006-shapefile-ctene-vlastni-ctecku.md)). Celostátní soubor Q100 má 642 MB, čtečka z něj pustí dál jen kroužky kolem importovaných obcí.
- **Uživatel půdy** (`ID_UZ`) zůstává jen v databázi. Testy hlídají, že ho nemají dlaždice ani detail parcely ([ADR 0004](docs/adr/0004-udaje-katastru-jen-pro-admina.md)).
- **Průnik s parcelou** pod 10 m² nebo pod 1 % výměry nebereme v úvahu. Platí pro LPIS, Q100 i chráněná území.
- **Podkladové mapy a katastrální mapa** ČÚZK načítá prohlížeč přímo ze služeb ČÚZK. Když nejdou, mapa funguje dál a ukáže krátké upozornění. Nad cizí podkladovou mapou skrýváme barvy parcel, obrysy zůstávají.
- **Stránka „Zdroje dat“** na adrese `/zdroje-dat` vypíše všechny sady s licencí a datem. Vede na ni odkaz v popisku mapy.

Překvapení: katastrální mapu kreslí služba ČÚZK jen do měřítka 1 : 5 000. U menšího přiblížení vrací prázdný obrázek s logem, proto je vrstva vidět až od přiblížení 17. Další překvapení: spodní panel s detailem zakryl tlačítko vrstev. Ovládání proto teď stojí vždy nad panelem.

### Výkon mapy zatím pod cílem

Stránku mapy zpomaluje spuštění balíčku s knihovnou MapLibre, které blokuje hlavní vlákno. Lighthouse na to zatím jen upozorní. Aktuální čísla jsou v posledním pull requestu.
