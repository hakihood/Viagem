# Vektorové dlaždice generované předem a uložené v Postgresu

Plynulost nad celým okresem je hlavní hodnoticí kritérium. Při importu proto vygenerujeme všechny vektorové dlaždice okresu pomocí PostGIS `ST_AsMVT` a uložíme je do tabulky v Postgresu. Na nízkých zoomech sloučíme sousední parcely stejného druhu. PHP worker je jen vydává s verzí dat v adrese, takže je prohlížeč cachuje natrvalo. Žádné soubory dlaždic na disku, jeden zdroj pravdy, smazání a přegenerování při každém importu.

## Considered Options

- **Martin (Rust tile server) nebo předem sestavený PMTiles soubor**: rychlé, ale z výkonu by úplně vypadlo PHP, které zadání hodnotí.
- **Generování dlaždic při každém požadavku**: zbytečná práce databáze při každém posunu mapy.
