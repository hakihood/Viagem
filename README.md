# Mapa parcel okresu Jičín

Webová aplikace pro výkup pozemků. Na jedné mapě ukáže všech 271 714 parcel okresu Jičín, tedy 111 obcí a 240 katastrálních území. Po kliknutí na parcelu zobrazí její údaje.

Součástí repozitáře je i vlastní skill pro AI agenta. Po každé větší změně projde aplikaci za vás a ukáže, co se zlepšilo nebo pokazilo. Víc v části [Vlastní skill](#vlastní-skill-walkthrough).

![Přiblížení z celého okresu na parcelu a její detail](docs/gif/mapa.gif)

## Spuštění

**Co je potřeba:**

- Docker s Docker Compose v2
- připojení k internetu, import stáhne stovky MB
- Node.js 26.13 nebo novější, jen pro vývoj

PHP 8.5, Composer ani PostgreSQL 18 instalovat nemusíte, běží v kontejnerech.

```sh
docker compose up --build -d
docker compose exec app php bin/console ruian:import
docker compose exec app php bin/console overlays:import --lpis-date=2026-12-12
```

1. První příkaz spustí aplikaci, databázi a plánovač.
2. Druhý stáhne parcely, podkladovou mapu a terén. Do té doby je mapa prázdná.
3. Třetí stáhne vrstvy LPIS, záplavová a chráněná území.

Pak otevřete:

- úvodní stránka: http://localhost:8080
- mapa: http://localhost:8080/mapa
- administrace: http://localhost:8080/admin, jméno `admin`, heslo `admin` (jen v ukázkovém režimu)

Když je port 8080 obsazený, napište do souboru `.env` třeba `HTTP_PORT=8090`.

### Klíč ke katastru chybí, ale není potřeba

- Bez klíče k REST API katastru ČÚZK běží všechno ostatní. Z detailu parcely vede odkaz do Nahlížení do KN.
- S klíčem umí server vrátit adminovi i číslo listu vlastnictví a plomby. Na obrazovce zatím nejsou. Klíč patří do `.env` jako `CADASTRE_API_KEY`.

Další volby jsou v [docs/spusteni.md](docs/spusteni.md), provoz na serveru v [docs/nasazeni.md](docs/nasazeni.md).

## Co aplikace umí

**Veřejná část**

- mapa celého okresu, detail parcely, hledání podle čísla parcely, obce a adresy
- zvýraznění podle výměry a druhu pozemku
- vrstvy LPIS, záplavová území, chráněná území, ortofoto a katastrální mapa
- majitel vybere své parcely na mapě a nabídne je k prodeji

![Zvýraznění orné půdy a zapnutí vrstev](docs/gif/vrstvy.gif)

**Administrace**

- výběr parcel lasem, součet výměry a základní cena podle BPEJ
- hledání souvislých bloků zemědělské půdy
- z výběru kampaň s dopisem v PDF nebo export do CSV a GeoJSON
- přehled přijatých nabídek

![Výběr parcel lasem v administraci](docs/gif/admin.gif)

**Úvodní stránka** s 3D scénou ze skutečných parcel a terénu

![Úvodní stránka s 3D scénou okresu](docs/gif/uvod.gif)

## Technologie a proč

| Co | Proč |
| --- | --- |
| PHP 8.5 bez frameworku | zadání ho preferuje a v kódu není nic skrytého |
| FrankenPHP v režimu workeru | PHP nestartuje s každým požadavkem znovu |
| PostgreSQL 18 a PostGIS | prostorové dotazy i hotové dlaždice na jednom místě |
| Vektorové dlaždice | prohlížeč dostane jen kus mapy, který je vidět |
| MapLibre GL | kreslí mapu na grafické kartě, je otevřený a nepotřebuje klíč |
| React, TypeScript, Vite, Tailwind | obrazovka z malých komponent, typy chytají chyby |
| Three.js | 3D scéna na úvodní stránce |
| Protomaps | vlastní podkladová mapa bez závislosti na cizí službě |
| Docker Compose | stejné prostředí u každého, jeden příkaz na spuštění |

Backend je rozdělený na moduly ve složce `src`, třeba `Parcels`, `Tiles` nebo `Campaigns`. Seznam je v `config/modules.php`.

## Workflow

Aplikaci jsem stavěl s AI agentem, takzvaným agentic vývojem. Kód psal Claude Code, já určoval směr, rozhodoval a kontroloval výsledek. Používal jsem doladěné skilly, které na sebe navazují. Vycházejí ze [skillů Matta Pococka](https://github.com/mattpocock/skills) a z přístupu [Dexe Horthyho](https://github.com/humanlayer/12-factor-agents) k práci s agenty.

1. **Grill me** (`grill-me`, `grill-with-docs`): agent se mě vyptává, dokud není plán jasný. Vznikl z toho [slovník pojmů](GLOSSARY.md) a [zápisy rozhodnutí](docs/adr).
2. **To spec** (`to-spec`): z rozhovoru vznikne jedna specifikace v GitHub Issues.
3. **To tickets** (`to-tickets`): specifikace se rozdělí na malé tickety s jasným cílem a pořadím.
4. **Implementace** (`implement-spec`, `tdd`): ticket po ticketu ve větvích, test vzniká spolu s kódem.
5. **Kontrola** (`code-review`, `pr`): kontrola změn proti zadání a pravidlům projektu, potom pull request.
6. **Úklid architektury** (`improve-codebase-architecture`, `codebase-design`): agent hledá místa, která jdou zjednodušit, a já vyberu, co se předělá.

Pravidla pro agenta jsou v [AGENTS.md](AGENTS.md). Nejdůležitější je, že si nesmí vymýšlet data. Každý údaj má zdroj v [docs/zdroje-dat.md](docs/zdroje-dat.md).

## Kvalita kódu

| | PHP | Frontend |
| --- | --- | --- |
| Formátování | Mago | oxfmt |
| Linter | Mago | oxlint |
| Typy a analýza | PHPStan na nejvyšší úrovni, Rector | TypeScript |
| Testy | Pest proti skutečné databázi | Vitest |
| Testy v prohlížeči | | Playwright v Chrome a Firefoxu |

Co se spouští samo přes lefthook:

- **commit**: formátování, linter a kontrola typů, u PHP i PHPStan
- **push**: celá kontrola PHP (Mago, PHPStan, Rector)
- **testy**: v žádném hooku nejsou, pouštějí se ručně

```sh
docker compose run --rm tools composer install
docker compose run --rm tools composer check   # kontroly PHP
docker compose run --rm tools composer test    # Pest
cd frontend && npm install
npm test                                       # Vitest
npm run e2e:data && npm run e2e                # Playwright
```

Pozor, `e2e:data` nahradí parcely obce Jičín i vrstvy malým testovacím výřezem. Plná data vrátí znovu oba importy ze [Spuštění](#spuštění). Zbytek je v [docs/vyvoj.md](docs/vyvoj.md).

## Zápisník

### Rozhodnutí

Kde zadání nechávalo volbu, rozhodl jsem takto:

- **Celý okres místo čtyř území.** Plynulost se pozná až na velkých datech.
- **Data předem, ne živě.** Mapa nečeká na ČÚZK a funguje, i když má výpadek. Změny se stahují každou noc.
- **Dlaždice hotové předem.** Server je při posunu mapy nepočítá, jen vydá.
- **Žádná parcela nechybí.** Zadání chce parcely i v pohledu na celý okres, proto je ani tam neslučuju.
- **Citlivé údaje jen pro admina.** Údaje katastru se smí šířit jen se souhlasem ČÚZK, veřejnost proto vidí pouze otevřená data.

### Co mě překvapilo

- Jedna dlaždice v pohledu na celý okres nese až 165 000 parcel. Největší měla 1 156 kB, po odlehčení má 187 kB.
- List vlastnictví a plomby v otevřených datech nejsou. API katastru má limit 500 dotazů denně na osobu, takže stáhnout předem nejdou.
- Server ČÚZK kreslí katastrální mapu jen při velkém přiblížení. Jinak pošle prázdný obrázek.

### Proč to trvalo déle

Zabralo mi to asi 20 hodin místo 4 až 12.

- **Rychlost.** První verze mapy byla nad celým okresem těžká. Dlaždice i start mapy jsem několikrát předělával.
- **Další nápady.** Pořád mě napadalo, co ještě přidat: nabídky od majitelů, laso, kampaně, ceny podle BPEJ, 3D úvod. Povinné zadání by bylo hotové dřív.

### Co bych s více časem ladil a udělal jinak

- **Rychlost:** start mapy na slabším telefonu. Lighthouse dává mapě 100 bodů, jenže mapa se spouští až s prvním dotykem a ten Lighthouse neměří. Ještě lehčí by mohly být i dlaždice v pohledu na okres.
- **Dashboard admina:** hledání, řazení a filtry v nabídkách a kampaních, stav nabídky (nová, řeší se, uzavřená), poznámky a přehledová čísla nahoře. Vrátit do detailu parcely číslo listu vlastnictví a plomby.
- **Pořadí práce:** měřit rychlost nad celým okresem od prvního dne a nové nápady přidávat až potom.
- **Testy:** spouštět je automaticky v CI při každém pull requestu.

Podrobnosti ke každé části jsou v [docs/zapisnik.md](docs/zapisnik.md).

## Vlastní skill walkthrough

Je hlavně do budoucna, až změn přibude. Z kódu se u pull requestu těžko pozná, jestli něco nezpomalil nebo nerozbil. Skill to ukáže:

1. Spustí vedle sebe dvě verze aplikace, současnou a novou.
2. Obě projde v prohlížeči jako návštěvník i jako admin, na počítači i na mobilu.
3. Každou obrazovku vyfotí. Rychlost změří u úvodní stránky, mapy a dlaždic.
4. Výsledky porovná v tabulce a označí, co se zhoršilo.
5. Z tabulky a snímků připraví text pull requestu.

Kdo změnu schvaluje, vidí výsledek bez spuštění aplikace. Údaje z katastru se do snímků nikdy nedostanou. Mapa se od vzniku skillu změnila, takže kroky admina je před prvním použitím potřeba upravit. Skill je v [.claude/skills/walkthrough](.claude/skills/walkthrough/SKILL.md).
