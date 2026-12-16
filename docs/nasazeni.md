# Nasazení

Jak aplikaci spustit na serveru pro skutečný provoz. Lokální ukázku popisuje [README](../README.md), vývoj [vyvoj.md](vyvoj.md).

Produkční profil je stejný Compose jako pro vývoj, jen s druhým souborem `compose.prod.yaml`. Oproti vývoji:

- ukázkový režim je vždy vypnutý, účet admin/admin ani nápověda na přihlášení neexistují
- databáze potřebuje vlastní heslo, bez něj Compose nic nespustí
- s nastavenou doménou aplikace běží přes HTTPS s certifikátem Let's Encrypt
- aplikace poslouchá na portech 80 a 443

Ukázkový režim, heslo databáze a HTTPS hlídá test `node --test tests/deployment/production.test.mjs`, který spustíte ručně z kořene repozitáře. Žádný hook ho nespouští. Odkud pochází údaje v tomto návodu, je v [zdroje-dat.md](zdroje-dat.md#nasazení).

## Co server potřebuje

- Docker s Docker Compose v2
- doménu, jejíž záznam A (případně AAAA) ukazuje na adresu serveru
- porty 80 a 443 otevřené z internetu

Certifikát vydá Let's Encrypt jen pro doménu. Pro holou IP adresu ho nevydá. Port 80 je potřeba i s HTTPS, Caddy na něm přesměruje na HTTPS.

## Spuštění s Dockerem

Naklonujte repozitář na server a v jeho kořeni vytvořte soubor `.env`:

```sh
COMPOSE_FILE=compose.yaml:compose.prod.yaml
DOMAIN=parcely.example.cz
DB_PASSWORD=dlouhé-náhodné-heslo
CADDY_GLOBAL_OPTIONS=email vas@example.cz
CADASTRE_API_KEY=váš-klíč
RUIAN_DISTRICT=3604
```

- `COMPOSE_FILE` zařídí, že každý příkaz `docker compose` použije produkční profil
- `DOMAIN` je adresa webu. Bez ní aplikace běží jen přes HTTP na portu 80
- `DB_PASSWORD` je heslo databáze. Heslo z vývoje (`viagem`) sem nedávejte
- `CADDY_GLOBAL_OPTIONS` je nepovinné. Na tento e-mail píše Let's Encrypt o certifikátu
- `CADASTRE_API_KEY` je nepovinné, popisuje ho [spusteni.md](spusteni.md)
- `RUIAN_DISTRICT` je nepovinný kód okresu v RÚIAN. Používají ho oba noční úkoly a příkaz `ruian:import` bez volby `--district`. Bez něj platí okres Jičín (3604)

Heslo databáze se zapíše při prvním spuštění. Pozdější změna v `.env` už heslo v databázi nezmění.

Aplikaci sestaví a spustí:

```sh
docker compose up -d --build
```

Při prvním požadavku na doménu si Caddy vyžádá certifikát a dál ho sám obnovuje. Certifikáty drží svazek `caddy-data`, takže po restartu se o ně nežádá znovu. Kdyby Let's Encrypt nešel, zkusí Caddy certifikát od ZeroSSL.

## Po prvním spuštění

Data okresu a překryvné vrstvy stáhnou stejné příkazy jako v README:

```sh
docker compose exec app php bin/console ruian:import
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

Hodnotu `--lpis-date` vezměte z názvu aktuálního exportu LPIS.

Účet admina založí příkaz, který se dvakrát zeptá na heslo:

```sh
docker compose exec app php bin/console admin:create-user jmeno
```

Denní změny z RÚIAN a mazání starých nabídek spouští služba `scheduler` sama.

## Aktualizace

```sh
git pull
docker compose up -d --build
```

Migrace databáze se použijí při startu aplikace. Když změna mění obsah dlaždic, vytvoří je znovu příkaz:

```sh
docker compose exec app php bin/console tiles:rebuild
```

## Záloha

Všechna data jsou v databázi. Soubor podkladové mapy jde kdykoli vyříznout znovu příkazem `basemap:extract`.

```sh
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > viagem.dump
```

## Na Vercelu a Supabase

Živá ukázka běží na Vercelu a její databáze na Supabase, obojí v tarifu zdarma. Stránky a mapové soubory posílá síť Vercelu, API běží v kontejneru ze stupně `vercel` v souboru `Dockerfile`. Popisuje to `vercel.json`.

### Databáze

1. V novém projektu Supabase spusťte v SQL editoru `deploy/supabase/setup.sql` a roli `viagem_app` nastavte vlastní heslo.
2. Do souboru `~/.viagem/supabase.env` zapište `DB_HOST`, `DB_PORT=5432`, `DB_NAME=postgres`, `DB_USER`, `DB_PASSWORD`, `PGSSLMODE=require` a `APP_DEMO=1`. Adresu a uživatele ukáže Supabase u připojení Session pooler.
3. Tabulky založí migrace: `docker run --rm --entrypoint php --env-file ~/.viagem/supabase.env viagem-app bin/console migrate`
4. Data z místní databáze zkopíruje `deploy/supabase/copy-data.sh`. Cíl čte z proměnných popsaných na jeho začátku. Účty, kampaně a nabídky nepřenáší.

Aplikace na Vercelu používá port 6543 a `DB_POOL_MODE=transaction`, protože na portu 5432 má tarif zdarma jen 15 spojení. Příkazy `bin/console` patří na port 5432, drží si zámky po celou dobu spojení.

Živá ukázka běží v ukázkovém režimu. `APP_DEMO=1` založí účet admin/admin a přihlašovací stránka ho ukáže, takže nabídky i kampaně vidí a může smazat kdokoliv. Pro skutečný provoz nastavte `APP_DEMO=0` v souboru i na Vercelu, ukázkový účet tím zmizí. Vlastní účet pak založí stejné spuštění kontejneru s volbou `-it` a příkazem `bin/console admin:create-user jmeno`.

### Aplikace

Soubory `basemap.pmtiles`, `mosaic.json` a `mosaic.png` ze složky `/app/data` patří do `deploy/vercel/map`. Terén se vyřízne při sestavení.

```sh
node deploy/vercel/connect.mjs
npx vercel deploy --prod
node deploy/vercel/warm-tiles.mjs https://viagem-umber-alpha.vercel.app
```

Poslední příkaz uloží dlaždice do mezipaměti Vercelu. Po každém nasazení je prázdná.

### Omezení

- noční úkoly z RÚIAN ani mazání starých nabídek tu neběží, spouští se ručně
- databáze může mít nejvýš 500 MB, pak ji Supabase přepne jen na čtení
- Supabase projekt bez provozu po týdnu pozastaví
- tarif Hobby na Vercelu je jen pro osobní nebo nekomerční použití

## Bez Dockeru, s Homebrew

Na Macu s Homebrew jde aplikace spustit i bez kontejnerů. Tento postup jsme sestavili z formulí Homebrew, ale na čistém počítači jsme ho celý nevyzkoušeli. Automaticky je ověřený jen soubor `deploy/homebrew/Caddyfile`.

Formule FrankenPHP z Homebrew je sestavená s PHP 8.6 a aplikace potřebuje PHP 8.5. Místo FrankenPHP proto běží Caddy a PHP-FPM. Aplikace pak nejede v režimu workeru, každý požadavek ji spustí znovu.

### Instalace

```sh
brew install postgresql@18 postgis php@8.5 composer caddy node pmtiles
```

Formule `php@8.5` a `postgresql@18` se samy nepřilinkují. Aplikace také čte nastavení z proměnných prostředí. Obojí zapište do souboru mimo repozitář, třeba `~/viagem.env`:

```sh
export PATH="/opt/homebrew/opt/php@8.5/bin:/opt/homebrew/opt/php@8.5/sbin:/opt/homebrew/opt/postgresql@18/bin:/opt/homebrew/bin:$PATH"
export APP_DEMO=0
export DB_HOST=127.0.0.1
export DB_PORT=5432
export DB_NAME=viagem
export DB_USER="$USER"
export DB_PASSWORD=
export MAP_DATA_DIRECTORY="$HOME/viagem/data"
export TILE_WORKERS=4
```

- `PATH` začíná PHP 8.5. Jinak se použije PHP 8.6, které si s sebou přinesl Composer. Cesta `/opt/homebrew` platí pro Mac s Apple Silicon, jinde ji ukáže `brew --prefix`
- `DB_USER` je váš uživatel. PostgreSQL z Homebrew ho založí jako správce a na tomto počítači ho pouští bez hesla
- `MAP_DATA_DIRECTORY` je složka `data` v klonu repozitáře, tady `~/viagem`
- `TILE_WORKERS` je počet procesů, které staví dlaždice. Bez něj aplikace hledá příkaz `nproc`, který macOS nemá, a staví jen jedním procesem

PHP-FPM proměnné z prostředí nepředává. Stejné hodnoty kromě `PATH` proto patří i do `$(brew --prefix)/etc/php/8.5/php-fpm.d/www.conf`, každá na vlastní řádek ve tvaru `env[DB_NAME] = viagem`.

Rozšíření pcntl, pdo_pgsql a zip už `php@8.5` má. Chybí jen brotli:

```sh
. ~/viagem.env
pecl install brotli
```

### Databáze

```sh
. ~/viagem.env
brew services start postgresql@18
createdb viagem
```

Rozšíření PostGIS zapne první migrace sama.

### Sestavení a spuštění

V klonu repozitáře:

```sh
. ~/viagem.env
composer install --no-dev --classmap-authoritative
(cd frontend && npm ci && npm run build)
php bin/console migrate
brew services start php@8.5
APP_ROOT="$PWD" caddy run --config deploy/homebrew/Caddyfile
```

Aplikace běží na http://localhost:8080. S doménou v proměnné `SERVER_NAME` ji Caddy vydá přes HTTPS stejně jako v Dockeru. Import dat a účet admina založí stejné příkazy jako výše, jen místo `docker compose exec app php` stačí `php`.

### Plánované úlohy

Místo služby `scheduler` je spustí cron. Řádky z `docker/scheduler/crontab` přidejte příkazem `crontab -e`, každý s načtením proměnných, třeba:

```sh
0 1 * * * . ~/viagem.env && cd ~/viagem && php bin/console ruian:sync
```

Časy v souboru jsou v UTC. Cron na Macu běží v místním čase, takže je posuňte.
