# B1180 – izmjene iz PR 461: 6 fajlova (1 novi, 5 izmijenjenih), bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1179 (izvještaj 1151, stablo 8769 fajlova, 610 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 461 (izvor `origin/main` c1877e4f, `c1877e4f8c9c726f0ff9d0f50b4d75e1261526e9`): MCP alat za promjenu statusa narudžbe (`OrderSetStatusTool.php`) i izmjene pet postojećih MCP fajlova (`Tool.php`, `ToolRegistry.php`, `OrdersGetTool.php`, `OrdersListTool.php`, `ProductWriteTool.php`).

Fajlova je 6: 1 novi i 5 izmijenjenih. Spisak:

- `app/Mcp/Tools/OrderSetStatusTool.php` (novi, grupa A)
- `app/Mcp/Tool.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/OrdersGetTool.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/OrdersListTool.php` (izmijenjen, grupa B)
- `app/Mcp/ToolRegistry.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/ProductWriteTool.php` (izmijenjen, grupa B)

Grupe: A 1, B 5. Nema migracije, nove rute, izmjene `composer.lock` ni `vendor/`. Nijedan fajl iz `config/`, `bootstrap/`, `composer.*` ni `.env` ne ulazi u paket. Ništa se ne briše, `.env` se ne dira. Composer se na serveru ne pokreće.

## MCP pisanje i sinhronizacija oglasa ostaju isključeni

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa A je novi fajl, grupa B su izmijenjeni fajlovi. Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 5 starih fajlova bajt po bajt i uklanjaju 1 novi fajl. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8769 prije, 8770 poslije (1 novi fajl).
- Rute: 610 prije i poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1152: `docs/operations/1152-B1180-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1179: izvještaj 1151 (`INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 6 fajlova na pinovanim pre-digestima. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1179, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1180-operator.zip` i `b1180-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1180-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1180-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1180-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1180-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1180-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 6 koraka, `HOLD` bez izmjene (strani digest, strani fajl na novoj putanji, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija sa učitavanjem novog MCP alata, `php artisan list` sa `ads:sync` i `ig:slides`, jedan API zahtjev bez prijave koji vraća 401, ruta 610 prije i poslije, MCP koji i poslije instalacije odgovara 404 dok `MCP_ENABLED` nije postavljen, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak na pet tačaka, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1179 mimo izvještaja 1151 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- stvarni MCP pozivi sa uključenim `MCP_ENABLED` i `MCP_WRITE_ENABLED` (paket ih ne uključuje);
- izmjene u `main` poslije `c1877e4f` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1180/generate.php <ciljni SHA> --chain-report <putanja izvještaja>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1180-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
