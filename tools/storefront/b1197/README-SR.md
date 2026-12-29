# B1197 – bedževi naslovnog slajda, katalog na stanju i nadogradnja zavisnosti (PR 534, 536, 538): 126 fajlova, bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1196 (izvještaj 1170, stablo 8836 fajlova, 623 ruta, 81 migracija) i na produkciju donosi iz `apps/cms/current` (izvor `origin/main` e9f371ae, `e9f371aebc0c7211f1cd268dc12e7c8bdf1d79a8`): PR 534 (bedževi procesora po generaciji, TikTok logo), PR 536 (katalog prikazuje artikle na stanju, rasprodati su u svom tabu, prag niskih zaliha 0) i PR 538 (nadogradnja zavisnosti).

Fotografije artikala i baza se ne mijenjaju.

Fajlova je 126: 11 novih, 114 izmijenjenih i 1 obrisan (`resources/ig/cpu/intel-core-i5.png`). Spisak:

- `resources/ig/cpu/intel-core-i5-gen11-13.png` (novi, grupa A)
- `resources/ig/cpu/intel-core-i7-gen11-13.png` (novi, grupa A)
- `resources/ig/tiktok.png` (novi, grupa A)
- `composer.lock` (izmijenjen, grupa B)
- `app/Models/Product.php` (izmijenjen, grupa B)
- `app/Services/ProductAdminService.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/ProductCreateTool.php` (izmijenjen, grupa B)
- `app/Services/CatalogQueryService.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgCoverData.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgCoverSlide.php` (izmijenjen, grupa B)
- `config/ig_slides.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/ImagickSlideCanvas.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Services/OperationalAutomationService.php` (izmijenjen, grupa B)
- `app/Services/ProductImportService.php` (izmijenjen, grupa B)
- `app/Support/PublicCatalogPresentation.php` (izmijenjen, grupa B)
- `app/Services/PublicRetailCatalogService.php` (izmijenjen, grupa B)
- `app/Support/ProductCover.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Admin/ProductController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/Admin/CatalogProductController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/PublicShopController.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-public-storefront.css` (izmijenjen, grupa C)
- `resources/ig/cpu/intel-core-i5.png` (obrisan, grupa C)
- `resources/views/admin/products/form.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/index.blade.php` (izmijenjen, grupa F)
- `resources/views/public-shop/catalog.blade.php` (izmijenjen, grupa F)
- `vendor/` (100 fajlova iz `vendor-ship.tsv`, 8 novih, grupe A i B)

Grupe: A 11, B 107, C 5, F 3. Nema nove rute ni migracije; `bootstrap/`, `composer.json` i `.env` ne ulaze u paket. Od `config/` ulazi samo `config/ig_slides.php` sa pinovanim digestom. Briše se samo stari bedž, a `--rollback` ga vraća. Testovi ne idu na host.

`composer.lock` i fajlovi u `vendor/` upisuju se kao bajtovi iz paketa, svaki sa pinovanim digestom prije i poslije. CI ih provjerava protiv `vendor/` koji sam gradi iz novog `composer.lock`. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi se upisuju jedan po jedan: instalater svaki prvo napiše u privremeni fajl i provjeri SHA-256. Brisanje je posljednji korak grupe C. Prije prvog upisa pravi privatnu kopiju svakog fajla koji mijenja ili briše. `--rollback` i automatsko vraćanje poslije greške vraćaju 114 starih fajlova (uz `composer.lock` i `vendor/`) i obrisani bedž bajt po bajt i brišu 11 novih. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Poslije instalacije: obavještenja i crtanje slide-ova

Prvo pokretanje automatizacije poslije instalacije jednom obavještava administratore za svaki aktivan rasprodati artikal (prag 0). To je očekivano.

Poslije instalacije raspored sam pokreće `ig:slides --all` svakih 10 minuta i crta slide-ove koji nedostaju. Prvo pokretanje može trajati duže, a dok ono traje `--rollback` čeka: instalater traži da nijedan `artisan` proces ne radi.

Ručno crtanje nije dio instalatera. Ako ga želite odmah, u `~/ald1n-project/apps/cms/current` pokrenite `artisan ig:slides --all` PHP binarnim fajlom kojim radi cron (ne drugim `php` iz terminala), pa u posljednjoj liniji provjerite `IG_SLIDES_FAILED=0` i `MAX_MS` (najsporiji slide u milisekundama).

## Brojke

- Stablo: 8836 prije, 8846 poslije.
- Rute: 623 prije, 623 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1171: `docs/operations/1171-B1197-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1196: izvještaj 1170 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svi fajlovi koji se mijenjaju ili brišu na pinovanom pre-digestu (novi ne postoje). Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih. Stanje pojedinih artikala ne utiče na instalaciju: ako je jedini problem galerije to što najnovijoj javnoj slici nedostaje fajl, `app:product-media-doctor` se samo bilježi u izvještaju.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, poslije B1196, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1196, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1197-operator.zip` i `b1197-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1197-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1197-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1197-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1197-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1197-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 126 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija dok je artikal sa najstarijom slikom arhiviran i obrisan, broj ruta 623 prije i poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka. Izgled slajda i kataloga pokrivaju testovi CMS-a iz PR 534 i 536, ne ovaj workflow.

Nije provjereno:

- bajtovi fajlova na hostu (pinovi dolaze iz git slojeva); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- trajanje crtanja slide-ova na hostu i dostupnost Imagick ili GD ekstenzije tamo;
- izmjene u `main` poslije `e9f371ae` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1197/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1197-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
