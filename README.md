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
npm run e2e         # Playwright v Chrome a Firefoxu proti Compose
npm run lighthouse  # Lighthouse proti Compose
```

Playwright používá nainstalovaný Google Chrome. Firefox pro něj stáhne `npx playwright install firefox`.

Projekt nemá CI. Hooky lefthook spustí při commitu formát, lint a statickou analýzu. Před pushem spustí zbylé kontroly PHP, testy Pest a Vitest. Test v prohlížeči potřebuje sestavený stack, proto ho před pull requestem spusťte ručně přes `npm run e2e`.

### Nový modul

Backend je rozdělený na moduly ([ADR 0005](docs/adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Modul je složka v `src` se třídou, která implementuje `Viagem\Kernel\Module`:

- `wire()` zapojí služby modulu
- `routes()` zaregistruje trasy pod `/api`
- `commands()` vrátí konzolové příkazy
- `migrationsDirectory()` ukáže na složku s migracemi `RRRRMMDDHHMMSS_nazev.sql`

Modul pak přidejte jedním řádkem do `config/modules.php`. Plánovanou úlohu přidejte řádkem do `docker/scheduler/crontab`.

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

### Nástroje PHP v kontejneru

Na vývojovém počítači nebylo PHP ani Homebrew. Composer, Mago, PHPStan, Rector a Pest proto běží v kontejneru `tools` ze stejného obrazu FrankenPHP jako aplikace. Lokálně i v hoocích je tak stejná verze PHP.

### MapLibre 6 a jeho worker

MapLibre 6 hledá soubor svého workeru vedle vlastního modulu. Po sestavení přes Vite tam není a mapa se nevykreslí. Odhalil to až test v prohlížeči. Řešením je nechat Vite worker sestavit a předat jeho adresu přes `setWorkerUrl`.

### Výkon mapy zatím pod cílem

Stránku mapy zpomaluje spuštění balíčku s knihovnou MapLibre, které blokuje hlavní vlákno. Lighthouse na to zatím jen upozorní. Aktuální čísla jsou v posledním pull requestu.
