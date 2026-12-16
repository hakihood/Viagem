# Denní změny navazují na datum dat, mezera znamená import celého okresu

Každou noc doplníme změny parcel ze souborů změn RÚIAN (`ST_ZKSH`). Soubory na sebe navazují přes `PredchoziSoubor` v hlavičce. Potřebujeme poznat, který soubor je další, a kdy nějaký chybí.

Stav synchronizace si nikde zvlášť nepamatujeme. Je to datum dat RÚIAN, které stejně ukazuje mapa. Po importu ze souborů obcí je to poslední den měsíce, po souboru změn jeho den.

- Soubor změn navazuje, když jeho `PredchoziSoubor` není novější než datum dat.
- Den bez souboru je normální, ČÚZK ho v den bez změn nevydá.
- Když je `PredchoziSoubor` novější, soubor mezi nimi chybí. Pak naimportujeme celý okres ze souborů obcí za minulý měsíc a pokračujeme od nich.
- Když by další potřebný soubor byl starší, než ČÚZK nabízí, importujeme celý okres rovnou.
- Měsíční import dělá stejný příkaz s volbou `--full-import`. Po importu hned doplní změny od začátku měsíce, takže data nikdy nezůstanou o den zpět.
- Import i synchronizace drží zámek v databázi, nikdy neběží dvě najednou.
- Import datum zapíše až po poslední obci. Přerušený import datum nezanechá, takže další synchronizace naimportuje celý okres.
- Dlaždice mají vlastní záznam `ruian-tiles` s datem dat, ze kterých vznikly. Když je pozadu za datem dat, například po selhání sestavení, další synchronizace je sestaví znovu.

Pravidlo „není novější“ místo „je přesně ten soubor“ potřebujeme kvůli importu ze souborů obcí. Kdyby poslední den měsíce neměl soubor změn, první soubor dalšího měsíce by ukazoval na starší den. Na data k poslednímu dni měsíce by přesto navazoval.

## Considered Options

- **Vlastní tabulka se jménem posledního souboru**: druhý zdroj pravdy vedle data dat, který by se mohl rozejít.
- **Návaznost podle čísel transakcí**: ČÚZK ji nezaručuje (FAQ VFR, otázka 29). V prosinci 2026 mezi soubory za 4. a 6. 12. chybí 20 čísel.
- **Měsíční import příkazem `ruian:import`**: vrátil by data na poslední den měsíce až do další noci.
