# Backend v PHP bez frameworku

Zadání preferuje „čisté PHP“ a hodnotí čitelnost PHP kódu. Viagem sám používá vlastní PHP framework, ne Laravel ani Symfony. Backend proto stavíme na PHP 8.5 bez frameworku: několik malých knihoven podle PSR (router, HTTP zprávy, konzole), objekty skládané ručně v jednom místě a SQL přes PDO, protože prostorové dotazy do PostGIS jsou stejně čisté SQL. Aplikační server je FrankenPHP v režimu workeru.

## Considered Options

- **Laravel 13** (+ Octane, Boost): rychlejší start a nástroje pro agenty, ale stovky cizích souborů a skrytá logika (fasády, Eloquent), které hodnotitel musí odlišit od naší práce. Eloquent nic nepřidá k dotazům PostGIS.
- **Supabase místo samotného Postgresu**: přidává asi 12 služeb, které nepotřebujeme, a lokálně chce aspoň 7 GB RAM. PostGIS je v obyčejném Postgresu stejně.
