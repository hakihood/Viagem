# Shapefile čteme vlastní čtečkou v PHP

LPIS i záplavová území Q100 vycházejí jako ESRI Shapefile v zipu. V obrazu aplikace není GDAL ani `shp2pgsql` a pro PHP jsme nenašli udržovanou knihovnu, která by četla proud ze zipu. Napsali jsme proto malou čtečku v `src/Overlays`: `Shapefile` čte polygony, `Dbf` tabulku atributů.

Čtečka umí jen to, co potřebujeme. Polygony bez ohledu na Z a M, jeden průchod souborem od začátku, takže čte přímo proud ze zipu. Kroužky polygonu posílá do PostGIS jako WKB a ten z nich `ST_BuildArea` složí polygon s dírami. Kroužky mimo zadaný obdélník vynechá už při čtení, a tak z celostátního souboru Q100 (642 MB) dojde do databáze jen malý kus.

## Considered Options

- **GDAL (`ogr2ogr`) v obrazu**: umí všechno, ale přidá do obrazu velký balík a import by se volal mimo PHP.
- **`shp2pgsql` z klientských nástrojů PostGIS**: v obrazu aplikace není a neumí vynechat kroužky mimo okres.
- **Knihovna pro PHP**: žádná, kterou jsme našli, neumí číst proud ze zipu a filtrovat podle obdélníku.
