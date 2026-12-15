# Vektorové dlaždice generované předem a uložené v Postgresu

Plynulost nad celým okresem je hlavní hodnoticí kritérium. Při importu proto vygenerujeme všechny vektorové dlaždice okresu pomocí PostGIS `ST_AsMVT` a uložíme je do tabulky v Postgresu už zkomprimované. PHP worker je jen vydává s verzí dat v adrese, takže je prohlížeč cachuje natrvalo. Žádné soubory dlaždic na disku, jeden zdroj pravdy, přegenerování při každém importu.

Zadání chce vidět všechny parcely i při pohledu na celý okres. Žádnou parcelu proto na nízkém zoomu neslučujeme ani nevynecháváme. Lehkost dlaždic zajistí zjednodušená geometrie a minimum atributů.

## Jak to funguje

- Každá vrstva má vlastní dlaždice a vlastní adresu. Vypnutou vrstvu tak prohlížeč vůbec nestahuje.
- Modul popíše vrstvu dotazy SQL a přidá ji do registru. O zbytek se stará úložiště dlaždic. Po každém importu se volá jediná funkce `TileStore::rebuild()`.
- Nová verze dat vzniká vedle staré. Živou se stane najednou, až když je hotová. Když se něco pokazí, zůstane stará.
- Verze dat je UUID, ne pořadové číslo. Prohlížeče drží dlaždice navždy a číslo by se po založení nové databáze opakovalo.
- Aktuální verzi prohlížeč zjistí z TileJSON na `/api/tiles/<vrstva>`. Jen tahle odpověď se necachuje.
- Dlaždice generuje víc procesů najednou, jeden na každé jádro procesoru. Počet změní proměnná `TILE_WORKERS`.

## Considered Options

- **Martin (Rust tile server) nebo předem sestavený PMTiles soubor**: rychlé, ale z výkonu by úplně vypadlo PHP, které zadání hodnotí.
- **Generování dlaždic při každém požadavku**: zbytečná práce databáze při každém posunu mapy.
- **Slučování sousedních parcel stejného druhu na nízkém zoomu**: lehčí dlaždice, ale jednotlivé parcely by při pohledu na celý okres zmizely.
