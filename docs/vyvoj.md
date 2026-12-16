# Vývoj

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

Služba `tools` pracuje s testovací databází `viagem_test`. Příkazy, které mají změnit data aplikace, spouštějte přes `docker compose exec app php bin/console`.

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

## Prohlídka aplikace

Skill `walkthrough` v `.claude/skills/walkthrough` projde aplikaci v prohlížeči jako návštěvník i jako admin, změří výkon proti cílové větvi a napíše text pull requestu. Postup je v souboru `SKILL.md` a skripty v `frontend/scripts/walkthrough`. Údaje z API katastru do ní nikdy nepatří.

## Nový modul

Backend je rozdělený na moduly ([ADR 0005](adr/0005-moduly-se-zapojenim-a-sql-migracemi.md)). Modul je složka v `src` se třídou, která implementuje `Viagem\Kernel\Module`:

- `wire()` zapojí služby modulu
- `routes()` zaregistruje trasy pod `/api`
- `commands()` vrátí konzolové příkazy
- `migrationsDirectory()` ukáže na složku s migracemi `RRRRMMDDHHMMSS_nazev.sql`

Modul pak přidejte jedním řádkem do `config/modules.php`. Plánovanou úlohu přidejte řádkem do `docker/scheduler/crontab`.

## Nová vrstva mapy

Na serveru modul v `wire()` přidá do `TileLayers` objekt `TileLayer` s dotazy SQL. Vzor je v `src/Ruian/ParcelTileLayer.php`. Každý sloupec dotazu je veřejný, proto do dlaždic nepatří nic, co smí vidět jen admin. Po změně vrstvy dlaždice znovu vytvoří `docker compose exec app php bin/console tiles:rebuild`. Modul, který mění data, zavolá po importu `TileStore::rebuild()`. Co se odvozuje z parcel, modul přihlásí v `wire()` do `ParcelListeners`. Po importu a synchronizaci to spustí `ParcelPublishing`.

Vrstva může mít v různém přiblížení různě jemnou mřížku dlaždic (`extents` v `TileLayer`). Hrubší mřížka dělá lehčí dlaždice.

Na frontendu má každá vrstva mapy vlastní modul stylu v `frontend/src/map/layers` a zapíše se jedním řádkem do `index.ts`. Kliknutí do mapy rozděluje jediný dispečer podle vrstvy (`frontend/src/map/clickDispatcher.ts`). Popisky používají písma ze složky `frontend/public/fonts`.
