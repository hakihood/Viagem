# Mapa parcel okresu Jičín

Celý okres Jičín na jedné mapě. **271 714 parcel, 111 obcí, 240 katastrálních území.** Kliknete na parcelu a hned vidíte, co je zač.

**Vyzkoušejte online: [viagem-umber-alpha.vercel.app](https://viagem-umber-alpha.vercel.app/)**

![Přiblížení z celého okresu na parcelu a její detail](docs/gif/mapa.gif)

## Jak to funguje

1. **Otevřete mapu.** Vidíte celý okres a každou parcelu v něm.
2. **Najdete parcelu.** Přiblížením, nebo hledáním podle čísla, obce či adresy.
3. **Kliknete na ni.** Ukáže se výměra, druh pozemku, BPEJ a odkaz do katastru.
4. **Zapnete si vrstvy.** Zemědělská půda, záplavy, chráněná území, ortofoto.
5. **Majitel nabídne pozemek.** Označí své parcely na mapě a pošle nabídku.
6. **Admin vybírá k výkupu.** Obkreslí pole lasem, vidí výměru i základní cenu a vytvoří kampaň s dopisem v PDF.

### Vrstvy a zvýraznění

![Zvýraznění orné půdy a zapnutí vrstev](docs/gif/vrstvy.gif)

### Výběr lasem pro admina

![Výběr parcel lasem v administraci](docs/gif/admin.gif)

### Úvodní stránka ve 3D

![Úvodní stránka s 3D scénou okresu](docs/gif/uvod.gif)

## Spuštění

Stačí Docker s Docker Compose v2. PHP 8.5 i databáze běží v něm.

```sh
docker compose up --build -d
docker compose exec app php bin/console ruian:import
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

1. Spustí se aplikace.
2. Stáhnou se parcely, stovky MB. Do té doby je mapa prázdná.
3. Stáhnou se vrstvy.

- Mapa: http://localhost:8080/mapa
- Admin: http://localhost:8080/admin, jméno `admin`, heslo `admin`
- Obsazený port: do souboru `.env` napište `HTTP_PORT=8090`
- API klíč ke katastru v projektu není a není potřeba, všechno výše funguje bez něj

Víc možností: [spuštění](docs/spusteni.md), [nasazení na server](docs/nasazeni.md).

## Technologie

**Backend**

- PHP 8.5, čisté, bez frameworku
- FrankenPHP
- PostgreSQL 18 a PostGIS

**Frontend**

- TypeScript
- React
- Vite
- Tailwind CSS
- MapLibre GL, mapa
- Three.js, 3D úvod

**Kontrola kódu**

- Mago, formátování a linting PHP
- PHPStan a Rector
- oxlint a oxfmt
- Pest a Vitest, testy
- Playwright, e2e testy v Chrome a Firefoxu

**Provoz**

- Docker Compose

**Data**

- ČÚZK (RÚIAN), LPIS, VÚV, AOPK, OpenStreetMap, Mapterhorn
- každý zdroj je popsaný v [docs/zdroje-dat.md](docs/zdroje-dat.md)

## Jak jsem přistupoval

**Agentic vývoj. AI staví, já nastavuju architekturu, pravidla a kontrolu.**

Žádné „udělej mi mapu“. Agent má jasné zadání, pevné mantinely a každý krok po něm něco zkontroluje. Workflow stojí na skillech [Matta Pococka](https://github.com/mattpocock/skills) a na přístupu [Dexe Horthyho](https://github.com/humanlayer/12-factor-agents).

1. **Pochopit zadání.** Čemu se Viagem opravdu věnuje a k čemu by mapu používal.
2. **Grill me with docs.** AI se mě vyptávala, dokud jsme si nerozuměli, co stavíme. Vznikl [společný slovník](GLOSSARY.md) a [zápisy rozhodnutí](docs/adr).
3. **PRD.** Z rozhovoru jedna specifikace: co, pro koho a proč.
4. **GitHub Issues.** Specifikace rozsekaná na malé úkoly s jasným cílem.
5. **Stavba.** Úkol po úkolu, každý ve své větvi, s testy.
6. **Kontrola.** Review proti zadání, pull request, oprava.
7. **Úklid architektury.** Skill `improve-codebase-architecture` hledá, co zjednodušit. Já vybírám, co se předělá.

**Mantinely pro AI**

- pravidla projektu v [AGENTS.md](AGENTS.md), to hlavní: žádná vymyšlená data
- při commitu se samo spustí formátování, linting a kontrola typů
- před pushem celá kontrola PHP
- testy se pouštějí ručně, příkazy jsou v [docs/vyvoj.md](docs/vyvoj.md)

**Hlavní rozhodnutí**

- **Celý okres, ne jen čtyři území.** Plynulost se pozná až na velkých datech.
- **Data předem, ne živě.** Mapa nečeká na ČÚZK a jede i při jeho výpadku.
- **Mapa rozřezaná na dlaždice.** Prohlížeč stahuje jen to, co je vidět.
- **Veřejnost vidí jen otevřená data.** Údaje katastru se bez souhlasu ČÚZK šířit nesmí.

**Co mě překvapilo**

- Jediná dlaždice mapy může nést 165 000 parcel. Největší jsem zmenšil z 1 156 kB na 187 kB.
- Číslo listu vlastnictví v otevřených datech není.

Podrobnosti jsou v [zápisníku](docs/zapisnik.md).

## Navíc

### Nasazená aplikace

Aplikaci si můžete projít rovnou v prohlížeči, bez instalace: [viagem-umber-alpha.vercel.app](https://viagem-umber-alpha.vercel.app/)

- **Vercel:** běží na něm celá aplikace v kontejneru, PHP backend i frontend
- **Supabase:** databáze PostgreSQL s PostGIS, parcely i hotové dlaždice mapy

Online verze má kopii dat. Noční aktualizace níže běží ve verzi s Dockerem.

### Data se aktualizují sama

Každou noc se z ČÚZK stáhnou změny parcel a mapa se podle nich přestaví. Když nějaký den chybí, stáhne se celý okres znovu. Jednou měsíčně proběhne plný import pro jistotu.

- kdy se to spouští: [docker/scheduler/crontab](docker/scheduler/crontab)
- co se spouští: [src/Ruian/SyncCommand.php](src/Ruian/SyncCommand.php)
- jak se změny použijí: [src/Ruian/ChangeSync.php](src/Ruian/ChangeSync.php)

### Vlastní PR skill

Skill pro AI, který ke každé změně připraví důkaz, že nic nerozbila. Spustí starou a novou verzi vedle sebe, projde je v prohlížeči, vyfotí obrazovky a porovná rychlost. Výsledek zapíše do pull requestu.

Je to základ do budoucna. Mapa se mezitím změnila, takže kroky admina v něm ještě čekají na úpravu.

- skill: [.claude/skills/walkthrough/SKILL.md](.claude/skills/walkthrough/SKILL.md)
- skripty: [frontend/scripts/walkthrough](frontend/scripts/walkthrough)

## Kolik to zabralo

**18 hodin.** Víc než odhad, a to ze dvou důvodů:

- **Rychlost.** Celý okres musel být plynulý, mapu jsem kvůli tomu několikrát předělával.
- **Nápady.** Pořád mě napadalo, co by se Viagemu hodilo: nabídky od majitelů, laso, kampaně, ceny půdy.

## Kdybych měl víc času

- **Admin dashboard:** hledání, filtry, stavy nabídek, přehledová čísla
- **Mobil:** doladit ovládání a rychlejší start mapy
- **Animace:** plynulejší přechody mezi mapou a detailem
- **E-mail:** upozornění na novou nabídku a odeslání kampaně přímo z aplikace
- **Další funkce:** uložená hledání, poznámky k parcelám, další okresy
- **Jinak bych udělal:** rychlost měřit od prvního dne, nové funkce až potom
