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

Výchozí nastavení je lokální ukázka (`APP_DEMO=1`). Pro server nastavte v prostředí nebo v souboru `.env`:

- `APP_DEMO=0`
- `SERVER_NAME=vase-domena.cz`, Caddy pak sám získá certifikát od Let's Encrypt
- `HTTP_PORT=80` a `HTTPS_PORT=443`
- `DB_PASSWORD` s vlastním heslem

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
npm run lighthouse  # Lighthouse CI proti Compose
```

Prohlížeče pro Playwright stáhne `npx playwright install chromium firefox`.

GitHub Actions spouští stejné kontroly a testy.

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

Bez frameworku ([ADR 0001](docs/adr/0001-php-bez-frameworku.md)) stojí backend na čtyřech malých knihovnách. Verze ověřené na Packagist 15. 12. 2026:

- **league/route 7.0**: router podle PSR-15 nad FastRoute. Obslužné třídy jsou obyčejné `RequestHandlerInterface`, takže je skládáme ručně jako všechno ostatní. Samotný FastRoute by potřeboval vlastní lepidlo k PSR-15. Symfony Routing je větší a PSR-15 sám neumí. Slim je už mikroframework.
- **nyholm/psr7 1.8 a nyholm/psr7-server 1.1**: malá a rychlá implementace PSR-7 a PSR-17 bez dalších závislostí. Požadavek se staví z globálních proměnných, což funguje i ve workeru FrankenPHP pro každý požadavek zvlášť.
- **laminas/laminas-httphandlerrunner 2.15**: odešle odpověď PSR-7 klientovi. Podporu PHP 8.5 uvádí výslovně.
- **symfony/console 8.2**: konzolové příkazy, jak určuje zadání.

### Moduly a migrace v SQL

Backend je rozdělený na moduly, které se přidávají jedním řádkem ([ADR 0005](docs/adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Souběžné tickety tak přidávají soubory a nepřepisují stejná místa. Migrace jsou čisté SQL s časovým razítkem v názvu, protože dotazy do PostGIS píšeme v SQL tak jako tak.

### Worker a výpadek databáze

Worker FrankenPHP drží jedno spojení do databáze po celou dobu běhu. Když databáze spadne, spojení zůstane mrtvé. Worker proto po chybě databáze skončí a FrankenPHP spustí nový, který se připojí znovu. Kontrola `/api/health` si otevírá vlastní spojení, takže ukazuje skutečný stav databáze. Ověřeno ručně zastavením a spuštěním služby `db`.

### Trasy frontendu

Mapa má vlastní adresu `/mapa`. Úvodní adresa `/` zůstává pro úvodní stránku. Trasy obsluhuje React Router 8.5, který podle npm podporuje React od 19.2.7, tedy i naši verzi 19.3. Knihovnu MapLibre stahuje prohlížeč až s otevřením mapy, takže úvodní stránku nezdržuje.

### Nástroje PHP v kontejneru

Na vývojovém počítači nebylo PHP ani Homebrew. Composer, Mago, PHPStan, Rector a Pest proto běží v kontejneru `tools` ze stejného obrazu FrankenPHP jako aplikace. Lokálně, v hoocích i v CI je tak stejná verze PHP.

### MapLibre 6 a jeho worker

MapLibre 6 hledá soubor svého workeru vedle vlastního modulu. Po sestavení přes Vite tam není a mapa se nevykreslí. Odhalil to až test v prohlížeči. Řešením je nechat Vite worker sestavit a předat jeho adresu přes `setWorkerUrl`.

### Výkon mapy zatím pod cílem

Lighthouse v mobilním profilu, jeden běh změřený lokálně 15. 12. 2026:

- úvodní stránka má skóre výkonu 1 a LCP 0,76 s
- stránka mapy má skóre výkonu 0,72 a LCP 0,76 s

Skóre mapy sráží doba blokování hlavního vlákna 2 180 ms. Z toho 2 013 ms připadá na spuštění balíčku s knihovnou MapLibre. CI na to zatím jen upozorní.
