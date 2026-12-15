# Přihlášení admina se serverovými relacemi v Postgresu

Admin se přihlásí jménem a heslem. Heslo ukládáme jako hash Argon2id z `password_hash()`. Po přihlášení dostane prohlížeč náhodný token v cookie `viagem_admin` a server si v tabulce `admin_session` uloží jen jeho SHA-256. Relace končí odhlášením nebo 12 hodin po přihlášení. Účty zakládá příkaz `bin/console admin:create-user`.

Cookie má `HttpOnly`, `SameSite=Strict`, cestu `/api` a přes HTTPS i `Secure`. Je to jediná cookie aplikace a dostane ji jen přihlášený admin. Veřejná část tak žádnou cookie nenastaví.

Proti CSRF má každá relace vlastní token. Admin ho dostane po přihlášení a z `/api/admin/session` a posílá ho v hlavičce `X-CSRF-Token`. Bez něj server odmítne každý požadavek admina kromě čtení. Přihlášení bere jen JSON, který formulář z cizího webu poslat nemůže.

Ukázkový režim (`APP_DEMO=1`) založí účet admin/admin s příznakem `demo` a přihlašovací formulář ho ukáže. Bez ukázkového režimu aplikace při prvním použití účet smaže i s jeho relacemi. Stav se srovnává jednou za běh procesu.

## Considered Options

- **Nativní sessions PHP**: ukládají se do souborů v kontejneru, po restartu by zmizely a ve worker módu FrankenPHP se `session_start()` chová jinak než v klasickém PHP. Tabulka v Postgresu, který už máme, funguje stejně v testech i v provozu.
- **Podepsaný token (JWT) bez stavu na serveru**: nejde zneplatnit při odhlášení ani při vypnutí ukázkového režimu.
- **Účet admin/admin v migraci**: zůstal by v databázi i po vypnutí ukázkového režimu.
