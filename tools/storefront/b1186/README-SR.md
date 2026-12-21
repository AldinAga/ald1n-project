# B1186 – izmjene iz PR 481 i PR 482 (podešavanja tipa artikla i biblioteka specifikacija u adminu): 7 fajlova (3 novih, 4 izmijenjena), bez ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1185 (izvještaj 1157, stablo 8783 fajlova, 615 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenih PR-ova 481 i 482 (izvor `origin/main` 743c95f4, `743c95f4d1ca5a289b82a9a09ff34d0e9fe87e09`). PR 481 pojednostavljuje stranicu podešavanja tipa artikla: izmijenjen je prikaz `product-type.blade.php`, a novi su stilovi `ald1n-admin-type-settings.css` i skripta `type-settings.js`. PR 482 pojednostavljuje biblioteku polja specifikacije: izmijenjeni su prikazi `fields.blade.php` i `index.blade.php`, a novi je stil `ald1n-admin-spec-library.css`. Uz to ide izmijenjena provjera `bin/product-type-page-render-hotfix-smoke.php`, koju je PR 481 prilagodio novom prikazu.

Fajlova je 7: 3 novih i 4 izmijenjena. Spisak:

- `public/assets/css/ald1n-admin-spec-library.css` (novi, grupa A)
- `public/assets/css/ald1n-admin-type-settings.css` (novi, grupa A)
- `public/assets/js/type-settings.js` (novi, grupa A)
- `bin/product-type-page-render-hotfix-smoke.php` (izmijenjen, grupa C)
- `resources/views/admin/dictionary/fields.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/dictionary/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/dictionary/product-type.blade.php` (izmijenjen, grupa F)

Grupe: A 3, C 1, F 3. Nema PHP klase pod `app/`, pa nema ni provjere klasa. Nema migracije, izmjene `composer.lock` ni `vendor/`, nema nove rute, a `config/`, `bootstrap/`, `routes/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi, `CHANGELOG.md` i ostala dokumentacija iz PR-ova 481 i 482 ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l` za PHP, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Redoslijed je: grupa A (tri nova fajla pod `public/assets`, bez dejstva dok ih prikazi ne povežu), grupa C (`bin/product-type-page-render-hotfix-smoke.php`), pa grupa F (tri prikaza). Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 4 stara fajla bajt po bajt i uklanjaju 3 nova. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8783 prije, 8786 poslije (3 novih fajlova).
- Rute: 615 prije, 615 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1158: `docs/operations/1158-B1186-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1185: izvještaj 1157 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu, dok tri nova fajla ne smiju postojati. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1185, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1186-operator.zip` i `b1186-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1186-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1186-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1186-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1186-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1186-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 7 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija po grupama A, C i F, broj ruta 615 prije i poslije, `GET /up` sa lažnim `X-Forwarded-For` jednak običnom `GET /up`, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova i uklanjanje novih fajlova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1185 mimo izvještaja 1157 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- izgled stranica podešavanja tipa artikla i biblioteke specifikacija u pravom pregledaču poslije instalacije (fixture ne otvara admin stranice u pregledaču); treba ih otvoriti ručno, u svijetloj i tamnoj temi;
- izmjene u `main` poslije `743c95f4` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1186/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1186-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
