# B1200 – gotov plakat se na slajdu prikazuje kakav jeste (PR 549): 3 fajlova, bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1199 (izvještaj 1173, stablo 8855 fajlova, 624 ruta, 81 migracija) i na produkciju donosi iz `apps/cms/current` (izvor `origin/main` 690b1584, `690b15842060f64ad457f194addd403f3ac6bba9`): PR 549 (artikli sa spiska `cover_skip_skus`, čija je glavna fotografija gotov plakat, na slajdu 1 i na kvadratu dobijaju tu fotografiju cijelu, bez naslovne kartice preko nje).

Instalacija ne mijenja fotografije ni bazu. Poslije nje `ig:slides` ponovo crta slide-ove samo za artikle sa tog spiska; ostali zadržavaju keširane.

Fajlova je 3: 0 novih i 3 izmijenjenih, obrisanih 0. Spisak:

- `config/ig_slides.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Support/ProductCover.php` (izmijenjen, grupa B)

Grupe: B 3. Nema nove rute ni migracije; `bootstrap/`, `composer.*`, `vendor/` i `.env` ne ulaze u paket. Od `config/` ulazi samo `config/ig_slides.php` sa pinovanim digestom. Ništa se ne briše. Testovi ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi se upisuju jedan po jedan: instalater svaki prvo napiše u privremeni fajl i provjeri SHA-256. Prije prvog upisa pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 3 starih fajlova bajt po bajt. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Poslije instalacije: crtanje slide-ova

Poslije instalacije raspored sam pokreće `ig:slides --all` svakih 10 minuta i crta slide-ove koji nedostaju ili su zastarjeli. Prvo pokretanje može trajati duže, a dok ono traje `--rollback` čeka: instalater traži da nijedan `artisan` proces ne radi.

Ručno crtanje nije dio instalatera. Ako ga želite odmah, u `~/ald1n-project/apps/cms/current` pokrenite `artisan ig:slides --all` PHP binarnim fajlom kojim radi cron (ne drugim `php` iz terminala), pa u posljednjoj liniji provjerite `IG_SLIDES_FAILED=0` i `MAX_MS` (najsporiji slide u milisekundama).

## Brojke

- Stablo: 8855 prije, 8855 poslije.
- Rute: 624 prije, 624 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1174: `docs/operations/1174-B1200-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1199: izvještaj 1173 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svi fajlovi koji se mijenjaju na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih. Stanje pojedinih artikala ne utiče na instalaciju: ako je jedini problem galerije to što najnovijoj javnoj slici nedostaje fajl, `app:product-media-doctor` se samo bilježi u izvještaju.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, poslije B1199, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1199, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1200-operator.zip` i `b1200-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1200-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1200-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1200-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1200-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1200-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 3 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija dok je artikal sa najstarijom slikom arhiviran i obrisan, broj ruta 624 prije i 624 poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka. Ponašanje slajda pokrivaju testovi CMS-a iz PR 549, ne ovaj workflow.

Nije provjereno:

- bajtovi fajlova na hostu (pinovi dolaze iz git slojeva); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- trajanje crtanja slide-ova na hostu i dostupnost Imagick ili GD ekstenzije tamo;
- izmjene u `main` poslije `690b1584` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1200/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1200-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
