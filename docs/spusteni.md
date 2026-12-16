# Spuštění podrobně

Stručný postup je v [README](../README.md). Tady jsou volby importu, nastavení a klíč ke katastru.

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

Stejně import vyřízne terén z Mapterhorn pro 3D scénu, asi 48 MB, a nakreslí mozaiku parcel pro úvodní stránku. Totéž udělá každá synchronizace, která změní parcely nebo znovu sestaví dlaždice. Když se podkladová mapa nebo terén nepovede, import i synchronizace doběhnou a vypíšou příkaz, kterým je doplníte později. Jiný zdroj terénu vybere proměnná `TERRAIN_SOURCE` s adresou nebo složkou, kde je `download_urls.json` a archivy. Kdo má data naimportovaná z dřívější verze, doplní terén a mozaiku příkazy:

```sh
docker compose exec app php bin/console terrain:extract
docker compose exec app php bin/console landing:mosaic
```

Bez terénu a mozaiky aplikace funguje dál, jen úvodní stránka nemá scénu.

Vrstvy LPIS, záplavová území Q100 a chráněná území pro importované obce stáhne příkaz:

```sh
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

Volba `--lpis-date` je den exportu LPIS z jeho názvu. Příkaz spusťte až po importu obcí z RÚIAN, vrstvy se k nim ořezávají a díly LPIS se k jejich parcelám přiřazují. Stahuje asi 240 MB, většinu tvoří celostátní soubor Q100.

Výchozí nastavení je lokální ukázka (`APP_DEMO=1`).

Číslo listu vlastnictví a plomby vrátí server adminovi jen s klíčem k REST API katastru ČÚZK. V aplikaci se zatím nezobrazují. Klíč zapište do souboru `.env` v kořeni repozitáře:

```sh
CADASTRE_API_KEY=váš-klíč
```

Soubor `.env` git ignoruje. Compose z něj klíč předá službám `app`, `scheduler` i `tools`. Volitelně jde změnit adresu API (`CADASTRE_API_URL`) a čekání na odpověď v sekundách (`CADASTRE_API_TIMEOUT`, výchozí 5). Bez klíče aplikace běží dál a admin dostane odkaz do Nahlížení do KN. Klíč zůstává na serveru a do prohlížeče se nedostane.

Když je port 8080 obsazený, zvolte jiný proměnnou `HTTP_PORT`, třeba v souboru `.env` s řádkem `HTTP_PORT=8090`. Testům v prohlížeči a příkazu `npm run dev` pak předejte adresu v proměnné `BASE_URL`.
