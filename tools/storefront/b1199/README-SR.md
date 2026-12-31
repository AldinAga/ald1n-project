# B1199 – naslovni slajd zadržava glavnu fotografiju (PR 545): 5 fajlova, bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1198 (izvještaj 1172, stablo 8855 fajlova, 624 ruta, 81 migracija) i na produkciju donosi iz `apps/cms/current` (izvor `origin/main` dc0571da, `dc0571dae0349c8a50c835a087adca059da8e63d`): PR 545 (naslovni slajd zadržava glavnu fotografiju: `ig:slides` pravi umanjenu kopiju za prikaz kada je original prevelik za crtanje).

Instalacija ne mijenja originalne fotografije ni bazu. Poslije nje `ig:slides` pravi umanjene kopije koje nedostaju.

Fajlova je 5: 0 novih i 5 izmijenjenih, obrisanih 0. Spisak:

- `app/Services/ProductImageMetadataService.php` (izmijenjen, grupa B)
- `config/ig_slides.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Console/Commands/IgSlidesCommand.php` (izmijenjen, grupa B)
- `app/Support/ProductPhotoWarnings.php` (izmijenjen, grupa B)

Grupe: B 5. Nema nove rute ni migracije; `bootstrap/`, `composer.*`, `vendor/` i `.env` ne ulaze u paket. Od `config/` ulazi samo `config/ig_slides.php` sa pinovanim digestom. Ništa se ne briše. Testovi ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi se upisuju jedan po jedan: instalater svaki prvo napiše u privremeni fajl i provjeri SHA-256. Prije prvog upisa pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 5 starih fajlova bajt po bajt (napravljene kopije fotografija ostaju). Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Poslije instalacije: crtanje slide-ova

Poslije instalacije raspored sam pokreće `ig:slides --all` svakih 10 minuta, pravi umanjene kopije koje nedostaju i crta slide-ove koji nedostaju. Prvo pokretanje može trajati duže, a dok ono traje `--rollback` čeka: instalater traži da nijedan `artisan` proces ne radi.

Ručno crtanje nije dio instalatera. Ako ga želite odmah, u `~/ald1n-project/apps/cms/current` pokrenite `artisan ig:slides --all` PHP binarnim fajlom kojim radi cron (ne drugim `php` iz terminala), pa u posljednjoj liniji provjerite `IG_SLIDES_FAILED=0` i `MAX_MS` (najsporiji slide u milisekundama).

## Brojke

- Stablo: 8855 prije, 8855 poslije.
- Rute: 624 prije, 624 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1173: `docs/operations/1173-B1199-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1198: izvještaj 1172 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svi fajlovi koji se mijenjaju na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih. Stanje pojedinih artikala ne utiče na instalaciju: ako je jedini problem galerije to što najnovijoj javnoj slici nedostaje fajl, `app:product-media-doctor` se samo bilježi u izvještaju.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, poslije B1198, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1198, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1199-operator.zip` i `b1199-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1199-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1199-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1199-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1199-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1199-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 5 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija dok je artikal sa najstarijom slikom arhiviran i obrisan, broj ruta 624 prije i 624 poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka. Ponašanje slajda pokrivaju testovi CMS-a iz PR 545, ne ovaj workflow.

Nije provjereno:

- bajtovi fajlova na hostu (pinovi dolaze iz git slojeva); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- trajanje crtanja slide-ova na hostu i dostupnost Imagick ili GD ekstenzije tamo;
- izmjene u `main` poslije `dc0571da` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1199/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1199-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
