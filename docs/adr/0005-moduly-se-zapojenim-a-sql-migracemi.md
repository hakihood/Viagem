# Moduly s vlastním zapojením, trasami a SQL migracemi

Více ticketů vzniká souběžně. Aby se nepřetahovaly o stejné soubory, je backend rozdělený na moduly. Každý modul je jedna třída s rozhraním `Viagem\Kernel\Module`. Ta zapojí služby modulu do kontejneru, zaregistruje jeho trasy pod `/api` a konzolové příkazy a ukáže na složku s migracemi. Nový modul se přidá jedním řádkem v `config/modules.php`.

Upřesňuje to [ADR 0001](0001-php-bez-frameworku.md). Objekty dál skládáme ručně, bez frameworku a bez automatického zapojení. Každý modul ale zapojí svou část sám a jediným místem, které je všechny vyjmenuje, je `config/modules.php`.

Migrace jsou čisté soubory SQL pojmenované `RRRRMMDDHHMMSS_nazev.sql`. Spouští se podle časového razítka napříč všemi moduly, každá jednou a v transakci. Použité verze jsou v tabulce `schema_migrations`. Příkaz `migrate` běží při startu kontejneru app.

## Considered Options

- **Jeden společný soubor s trasami a jeden se službami**: jednodušší začátek, ale každý ticket by měnil stejné soubory a konflikty by byly pravidlem.
- **Knihovna pro migrace (Doctrine Migrations, Phinx)**: přináší vlastní abstrakci schématu. Dotazy do PostGIS píšeme stejně v SQL, takže by jen přidala závislost.
- **Migrace číslované pořadovým číslem**: dva souběžné tickety by si vzaly stejné číslo. Časové razítko kolizi prakticky vylučuje.
