# Vektorové dlaždice generované předem a uložené v Postgresu

Plynulost nad celým okresem je hlavní hodnoticí kritérium. Při importu proto vygenerujeme všechny vektorové dlaždice okresu pomocí PostGIS `ST_AsMVT` a uložíme je do tabulky v Postgresu už zkomprimované. PHP worker je jen vydává s verzí dat v adrese, takže je prohlížeč cachuje natrvalo. Žádné soubory dlaždic na disku, jeden zdroj pravdy, přegenerování při každém importu.

Zadání chce vidět všechny parcely i při pohledu na celý okres. Žádnou parcelu proto na nízkém zoomu neslučujeme ani nevynecháváme. Lehkost dlaždic zajistí zjednodušená geometrie a minimum atributů.

## Considered Options

- **Martin (Rust tile server) nebo předem sestavený PMTiles soubor**: rychlé, ale z výkonu by úplně vypadlo PHP, které zadání hodnotí.
- **Generování dlaždic při každém požadavku**: zbytečná práce databáze při každém posunu mapy.
- **Slučování sousedních parcel stejného druhu na nízkém zoomu**: lehčí dlaždice, ale jednotlivé parcely by při pohledu na celý okres zmizely.
