# B1196 – naslovna slika artikla (PR 532): 24 fajla, bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1195 (izvještaj 1168, stablo 8831 fajlova, 623 ruta, 81 migracija) i na produkciju donosi PR 532 iz `apps/cms/current` (izvor `origin/main` f304641e, `f304641ebb6f13a41e1f581ce407c33f9b959964`). Slide 1 postaje naslovna slika artikla u katalozima, admin listi, mobilnom API-ju i Meta feedu; `/ig/{sku}/kvadrat.jpg` daje kvadratnu verziju.

Fotografije artikala i baza se ne mijenjaju.

Fajlova je 24: 5 novih i 19 izmijenjenih. Spisak:

- `app/Services/IgSlides/IgCoverData.php` (novi, grupa A)
- `app/Services/IgSlides/IgCoverSlide.php` (novi, grupa A)
- `app/Support/ProductCover.php` (novi, grupa A)
- `resources/ig/cpu/intel-core-i5.png` (novi, grupa A)
- `resources/ig/instagram.png` (novi, grupa A)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideCache.php` (izmijenjen, grupa B)
- `app/Console/Commands/IgSlidesCommand.php` (izmijenjen, grupa B)
- `app/Http/Resources/ProductResource.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/GdSlideCanvas.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/ImagickSlideCanvas.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/SlideCanvas.php` (izmijenjen, grupa B)
- `app/Services/MetaCatalogFeed.php` (izmijenjen, grupa B)
- `config/ig_slides.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Api/V1/CatalogController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/IgSlideController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/PublicShopController.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin-products.css` (izmijenjen, grupa C)
- `app/Providers/AppServiceProvider.php` (izmijenjen, grupa D)
- `routes/console.php` (izmijenjen, grupa E)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/admin/products/index.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/index.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/show.blade.php` (izmijenjen, grupa F)

Grupe: A 5, B 9, C 4, D 1, E 2, F 3. Nema nove rute, migracije, izmjene `composer.lock` ni `vendor/`, a `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Od `config/` ulazi samo `config/ig_slides.php` sa pinovanim digestom. U raspored ulazi `ig:slides --all` na 10 minuta. Ništa se ne briše. Testovi ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi se upisuju jedan po jedan: instalater svaki prvo napiše u privremeni fajl i provjeri SHA-256. Prije prvog upisa pravi privatnu kopiju svakog fajla koji mijenja. Prije providera i ruta web proba učitava nove klase postojećim autoloaderom; prije providera se radi boot proof, a prije pogleda provjera admin stylesheeta. `--rollback` i automatsko vraćanje poslije greške vraćaju 19 starih fajlova bajt po bajt i brišu 5 novih. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Poslije instalacije: crtanje slide-ova

Poslije instalacije raspored sam pokreće `ig:slides --all` svakih 10 minuta i crta slide-ove koji nedostaju. Prvo pokretanje može trajati duže, a dok ono traje `--rollback` čeka: instalater traži da nijedan `artisan` proces ne radi.

Ručno crtanje nije dio instalatera. Ako ga želite odmah, u `~/ald1n-project/apps/cms/current` pokrenite `artisan ig:slides --all` PHP binarnim fajlom kojim radi cron (ne drugim `php` iz terminala), pa u posljednjoj liniji provjerite `IG_SLIDES_FAILED=0` i `MAX_MS` (najsporiji slide u milisekundama).

## Brojke

- Stablo: 8831 prije, 8836 poslije.
- Rute: 623 prije, 623 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1169: `docs/operations/1169-B1196-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1195: izvještaj 1168 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svi fajlovi koji se mijenjaju na pinovanom pre-digestu (novi ne postoje). Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, poslije B1195, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1195, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1196-operator.zip` i `b1196-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1196-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1196-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1196-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1196-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1196-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 24 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija, broj ruta 623 prije i poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak (i tokom prihvatanja), greška poslije koraka (potpuno vraćanje). Izgled i ponašanje naslovne slike pokrivaju testovi CMS-a iz PR 532, ne ovaj workflow.

Nije provjereno:

- bajtovi fajlova na hostu (pinovi dolaze iz git slojeva); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- trajanje crtanja slide-ova na hostu i dostupnost Imagick ili GD ekstenzije tamo;
- izmjene u `main` poslije `f304641e` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1196/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1196-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
