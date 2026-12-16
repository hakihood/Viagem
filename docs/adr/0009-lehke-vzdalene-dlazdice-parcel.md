# Lehké vzdálené dlaždice parcel

Dlaždice celého okresu nesou až 165 000 parcel a musí se vejít do 200 kB. S id z RÚIAN a přesnou výměrou u každé parcely měly až 1 156 kB. Doplňujeme proto [ADR 0003](0003-dlazdice-predem-v-postgresu.md) o to, co nesou vzdálené dlaždice, tedy přiblížení pod 15.

## Jak to funguje

- Parcela, která se do mřížky dlaždice vejde jako tvar, nese id z RÚIAN, druh pozemku a výměru. Jde na ni kliknout, zvýraznit ji a obarvit přes feature state jako dřív.
- Parcela menší než mřížka zůstane v dlaždici jako bod. Žádný styl mapy body nekreslí, takže bod nemá id a nese jen druh pozemku. Leží jen v té dlaždici, kde parcela je, a na mřížce po 16 jednotkách dlaždice. V pohledu na celý okres je to šestnáctina dlaždice.
- Body jsou v dlaždici ve vlastní vektorové vrstvě `parcels_points`. Prohlížeč čte z dlaždice jen vrstvy, které styl kreslí, a čte je celé. V nejtěžší dlaždici je 132 227 bodů a 18 470 tvarů. Dokud byly pohromadě, rozebíral všechny, než mapu ukázal.
- Body řadíme podle druhu pozemku a polohy. Většina pak opakuje bod před sebou a brotli je zabalí skoro do ničeho.
- Výměra je zaokrouhlená dolů na jednu platnou číslici, třeba 1 116 m² na 1 000 m². Filtr výměry na mapě má hranice s jednou platnou číslicí (1 000 a 10 000 m²), takže porovnání vychází stejně jako s přesnou výměrou. Hranice filtru proto musí mít jednu platnou číslici, hlídá to test.
- Blízké dlaždice od přiblížení 15 nesou přesnou výměru, číslo parcely a bod s id pro každou parcelu, beze změny.

Kdo bude potřebovat id nebo přesnou výměru i u bodů, musí dlaždice znovu zvětšit. Proto je to zapsané tady.

## Considered Options

- **Pořadová id místo id z RÚIAN** s převodní tabulkou: menší čísla, ale převod by potřeboval detail parcely, výběr do nabídky, feature state admina i odkazy. Po zaokrouhlení výměry a odlehčení bodů už nebylo potřeba.
- **Místo výměry jen třída podle filtru**: ještě o kousek lehčí, ale hranice tříd by byly napevno na serveru a výměra by se nedala použít jinak, třeba pro výšku parcel ve 3D.
- **Hrubší mřížka pro tvary**: lehčí, ale v pohledu na okres by z mozaiky zmizely další malé parcely.
- **Slučování nebo vynechání parcel**: zadání nedovoluje.
