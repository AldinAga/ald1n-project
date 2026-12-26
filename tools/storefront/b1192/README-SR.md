# B1192 – Meta katalog feed i novi izgled prijave (PR 507 do PR 510): 28 fajlova, dvije nove web rute, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1191 (izvještaj 1164, stablo 8797 fajlova, 620 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz PR 507 do PR 510 (izvor `origin/main` 5889e89d, `5889e89dedd1c62874ec02fe73437859e1a11f51`): javni Meta katalog feed (`GET /feed/meta-catalog.csv` i slike feeda), novu pozadinu i znak na stranicama prijave, `robots.txt` i izmjene izgleda.

Fajlova je 28: 6 novih i 22 izmijenjenih. Spisak:

- `app/Http/Controllers/MetaCatalogController.php` (novi, grupa A)
- `app/Services/MetaCatalogFeed.php` (novi, grupa A)
- `public/assets/brand/ald1n-mark.svg` (novi, grupa A)
- `public/assets/css/ald1n-live-bg.css` (novi, grupa A)
- `resources/views/auth/partials/live-bg.blade.php` (novi, grupa A)
- `resources/views/components/toggle.blade.php` (novi, grupa A)
- `app/Services/SettingsService.php` (izmijenjen, grupa B)
- `app/Services/SubagentSalesReportService.php` (izmijenjen, grupa B)
- `app/Support/PublicStorefrontAppearance.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Admin/SiteAppearanceController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/Admin/ReportController.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-auth.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-public-register.css` (izmijenjen, grupa C)
- `public/assets/js/ux-runtime.js` (izmijenjen, grupa C)
- `public/robots.txt` (izmijenjen, grupa C)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/auth/partials/brand.blade.php` (izmijenjen, grupa F)
- `resources/views/dashboard/partials/customer-center.blade.php` (izmijenjen, grupa F)
- `resources/views/account/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/settings/appearance.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/settings/automation.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/settings/modules.blade.php` (izmijenjen, grupa F)
- `resources/views/auth/activate-account.blade.php` (izmijenjen, grupa F)
- `resources/views/auth/forgot-password.blade.php` (izmijenjen, grupa F)
- `resources/views/auth/login.blade.php` (izmijenjen, grupa F)
- `resources/views/auth/reset-password.blade.php` (izmijenjen, grupa F)
- `resources/views/public-shop/register.blade.php` (izmijenjen, grupa F)

Grupe: A 6, B 3, C 7, E 1, F 11. Novi fajlovi, biblioteke, kontroleri i fajlovi iz `public/` idu prije ruta; `routes/web.php` ide poslije web probe koja potvrđuje učitavanje klasa; viewovi idu posljednji, poslije probe stylesheeta. Nema migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom A, B, C, E, F. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 22 starih fajlova bajt po bajt. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8797 prije, 8803 poslije (6 novih fajlova).
- Rute: 620 prije, 622 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1165: `docs/operations/1165-B1192-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1191: izvještaj 1164 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1191, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1192-operator.zip` i `b1192-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1192-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1192-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1192-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1192-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1192-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 28 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 620 prije i 622 poslije, bajtovi sva tri stylesheeta i znaka preko web servera, feed, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1191 mimo izvještaja 1164 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- sadržaj produkcijskog kataloga: feed odgovara 503 ako ima više od 500 artikala ili artikal u RSD bez kursa za EUR, pa bi instalacija vratila fajlove;
- `ux-runtime.js` se ne traži preko web servera (provjerava se digest na disku), a slika feeda (`/feed/slika/...`) nema zaseban živi zahtjev (pokriva je broj ruta);
- izmjene u `main` poslije `5889e89d` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1192/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1192-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
