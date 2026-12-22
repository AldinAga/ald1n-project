# B1188 – izmjene iz PR 488 do 493: 20 fajlova (6 novih, 14 izmijenjenih), 4 nove rute, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1187 (izvještaj 1159, stablo 8786 fajlova, 615 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenih PR-ova 488 do 493 (izvor `origin/main` 1a71de60, `1a71de601c2c14ebb2b71ea191eac81d67da06d0`): share pregled i kontakt dugmad na javnoj stranici artikla, javni sitemap, instagram slajdovi na ekranu artikla, opseg osoblja poslije preraspodjele narudžbe, MCP alati samo za čitanje i API za uplate na čekanju i obračune provizije.

Fajlova je 20: 6 novih i 14 izmijenjenih. Spisak:

- `app/Http/Controllers/Api/V1/Admin/PendingPaymentsController.php` (novi, grupa A)
- `app/Mcp/Tools/AfterSalesListTool.php` (novi, grupa A)
- `app/Mcp/Tools/SubagentSalesTool.php` (novi, grupa A)
- `app/Mcp/Tools/WarrantiesListTool.php` (novi, grupa A)
- `app/Support/PublicContactPhone.php` (novi, grupa A)
- `resources/views/partials/product-ig-slides.blade.php` (novi, grupa A)
- `app/Mcp/McpServer.php` (izmijenjen, grupa B)
- `app/Mcp/ToolRegistry.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Services/AdFeedService.php` (izmijenjen, grupa B)
- `app/Services/OrderOperationalService.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Api/V1/CommissionController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/CatalogController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/PublicShopController.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin-catalog.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-public-storefront.css` (izmijenjen, grupa C)
- `routes/api.php` (izmijenjen, grupa E)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/catalog/show.blade.php` (izmijenjen, grupa F)
- `resources/views/public-shop/show.blade.php` (izmijenjen, grupa F)

Grupe: A 6, B 5, C 5, E 2, F 2. Prije grupe E (dvije datoteke ruta) web proba potvrđuje da se učitava 8 PHP klasa iz paketa. Nove su četiri imenovane rute. Nema migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l` za PHP, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom A, B, C, E, F, pa ni jedan međukorak ne traži klasu ili prikaz koji još nije upisan. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 14 starih fajlova bajt po bajt i uklanjaju 6 novih. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8786 prije, 8792 poslije (6 novih fajlova).
- Rute: 615 prije, 619 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1160: `docs/operations/1160-B1188-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1187: izvještaj 1159 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1187, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1188-operator.zip` i `b1188-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1188-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1188-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1188-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1188-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1188-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 20 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 615 prije i 619 poslije, `GET /up` sa lažnim `X-Forwarded-For` jednak običnom `GET /up`, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1187 mimo izvještaja 1159 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- izgled i rad novih stranica i dugmadi u pravom pregledaču i mobilnoj aplikaciji; treba ih probati ručno;
- izmjene u `main` poslije `1a71de60` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1188/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1188-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
