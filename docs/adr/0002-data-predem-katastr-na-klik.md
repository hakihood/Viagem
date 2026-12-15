# Otevřená data předem, údaje z katastru až na kliknutí

Vše, co je otevřené, stahujeme předem a držíme u sebe, takže mapa ani detail nezávisí na cizí službě. Jde o parcely a BPEJ z RÚIAN, číselník cen BPEJ, LPIS, záplavová území, chráněná území, podkladovou mapu Protomaps a terén Mapterhorn. Číslo LV a plomby v otevřených datech nejsou: bereme je z REST API katastru jednotlivě po kliknutí a krátce je cachujeme. Hromadné stažení nejde: limit API je 500 volání denně pro osobu a 1000 pro firmu bez možnosti navýšení. ČÚZK uvádí, že data katastru nejsou otevřená a jejich vytěžování povoleno není. Automatizované stahování z Nahlížení do KN zakazují jeho podmínky.

## Consequences

- Napojení na katastr je jedno rozhraní s variantami: bez klíče jen odkaz do Nahlížení do KN, s klíčem v proměnné prostředí i číslo LV a plomby. Klíč nikdy neopustí server (podmínky API).
- Průběžná aktualizace běží na serveru: denní změnové soubory RÚIAN navazují přes `PredchoziSoubor`, při mezeře se spustí plný import.
