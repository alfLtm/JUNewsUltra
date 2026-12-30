# Redakce – redakční systém pro web města

Samostatná aplikace v PHP a MySQL: veřejný web a administrace. Nesouvisí s Joomla modulem v kořeni repozitáře.

## Co umí

- **Aktuality, stránky, akce a úřední deska** se schvalováním (koncept → ke schválení → publikováno → archiv), plánovaným zveřejněním i stažením, historií verzí s porovnáním, interními poznámkami a zámkem proti souběžné úpravě.
- **Úřední deska:** po vyvěšení nelze dokument změnit ani smazat, nelze ho antedatovat, přílohy mají otisk SHA-256, sejmuté dokumenty zůstávají v archivu.
- **Hlášení závad** od občanů s fotografií a kódem pro sledování stavu.
- **Krizová upozornění**, menu s řazením přetažením, rubriky, soubory, vyhledávání, RSS, iCal, sitemap.
- **Role:** správce, šéfredaktor, redaktor, úřední deska, řešitel hlášení.
- **Bezpečnost:** dvoufázové ověření (TOTP), omezení pokusů o přihlášení, CSRF, čištění HTML, CSP, soubory mimo veřejný adresář, odstranění EXIF z fotek, protokol činnosti.

## Administrace

- Editor s jednou hlavní akcí (uložit a publikovat / odeslat ke schválení), zkratkou Ctrl+S, lištou formátování, výběrem obrázku z náhledů a přetahováním příloh.
- Chyba při ukládání se ukáže jako hláška, rozepsaný text zůstane na místě.
- Přehled s úkoly, které čekají právě na vás; seznamy se záložkami podle stavu.
- Světlý i tmavý režim, použitelné i na telefonu. Klávesa `/` skočí do hledání.

## Požadavky

PHP 8.2+ (`pdo_mysql`, `gd`, `mbstring`, `fileinfo`, volitelně `exif`), MySQL 8.0+, Composer.

## Instalace

```bash
cd redakce
composer install --no-dev
mysql -e "CREATE DATABASE redakce CHARACTER SET utf8mb4;
          CREATE USER 'redakce'@'localhost' IDENTIFIED BY 'ZMENTE';
          GRANT ALL ON redakce.* TO 'redakce'@'localhost';"
cp config.sample.php config.php     # doplňte heslo k databázi a název města
REDAKCE_ADMIN_PASSWORD='aspon-12-znaku' php bin/install.php spravce@mesto.cz "Jméno Správce"
```

`--demo` na konci příkazu přidá vymyšlený ukázkový obsah.

Vývojový server: `php -S localhost:8000 -t public bin/router.php`

## Nasazení

- Kořen webu nastavte na `redakce/public/` (nikdy na `redakce/`). Apache potřebuje `mod_rewrite` a `AllowOverride All`; u Nginx: `try_files $uri /index.php$is_args$args;`.
- Adresář `storage/` musí být zapisovatelný. Provozujte jen přes HTTPS.
- Limity nahrávání: `upload_max_filesize=16M`, `post_max_size=64M` (`public/.user.ini` platí jen pro PHP-FPM/CGI).
- Zálohujte databázi (`mysqldump`) i `storage/uploads/`.

## Před ostrým provozem

- Doplňte stránky *Kontakty* a *Prohlášení o přístupnosti* (zákon č. 99/2019 Sb.).
- Ověřte s úřadem požadavky na úřední desku (§ 26 správního řádu) a ochranu osobních údajů u hlášení závad. Systém neprošel právním ani bezpečnostním auditem a nemá rozhraní pro Národní katalog otevřených dat.
- E-mailové notifikace zatím nejsou.

## Vývoj

Testy smažou všechny tabulky v zadané databázi, proto její název musí končit `_test`:

```bash
REDAKCE_DB_DSN='mysql:host=127.0.0.1;dbname=redakce_test;charset=utf8mb4' \
REDAKCE_DB_USER=redakce REDAKCE_DB_PASSWORD=... php tests/run.php
```

Sestavené soubory administrace jsou v repozitáři. Po změně `assets-src/admin.js`: `cd assets-src && npm ci && npm run build`.

## Použité knihovny

Vybrané podle katalogu [web-zdroje](https://github.com/alfLtm/web-zdroje): [Tiptap](https://github.com/ueberdosis/tiptap), [SortableJS](https://github.com/SortableJS/Sortable), [Chart.js](https://github.com/chartjs/Chart.js), [Tabler Icons](https://github.com/tabler/tabler-icons) (vše MIT) a písmo [Inter](https://github.com/rsms/inter) (OFL-1.1). Na serveru [Symfony HtmlSanitizer](https://github.com/symfony/html-sanitizer) (MIT). Vzhled administrace je vlastní (`public/assets/css/admin.css`).
