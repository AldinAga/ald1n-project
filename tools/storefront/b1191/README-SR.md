# B1191 – izvještaj po subagentima i animacije korpe (PR 500, PR 503): 5 izmijenjenih fajlova, jedna nova API ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1190 (izvještaj 1163, stablo 8797 fajlova, 619 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz PR 500 i PR 503 (izvor `origin/main` b6fb3410, `b6fb3410371be4827799ed6d98a2e33f27f04edf`): API izvještaj o prodaji po subagentima (`GET /api/v1/admin/reports/subagents`) i animacije korpe.

Fajlova je 5, svi izmijenjeni. Spisak:

- `app/Http/Controllers/Api/V1/Admin/ReportController.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin-catalog.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin.css` (izmijenjen, grupa C)
- `public/assets/js/cart-ui.js` (izmijenjen, grupa C)
- `routes/api.php` (izmijenjen, grupa E)

Grupe: C 4, E 1. Kontroler i fajlovi iz `public/assets` idu prvi i rade i sa starim `routes/api.php`; ta datoteka ide posljednja, poslije web probe koja potvrđuje učitavanje izmijenjene klase. Nema migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom C, E. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 5 starih fajlova bajt po bajt. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8797 prije, 8797 poslije (0 novih fajlova).
- Rute: 619 prije, 620 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1164: `docs/operations/1164-B1191-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1190: izvještaj 1163 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1190, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1191-operator.zip` i `b1191-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1191-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1191-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1191-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1191-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1191-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 5 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 619 prije i 620 poslije, bajtovi oba admin stylesheeta preko web servera, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1190 mimo izvještaja 1163 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- `cart-ui.js` se ne traži preko web servera (provjerava se digest na disku), a nova API ruta nema zaseban živi zahtjev (pokriva je broj ruta);
- izmjene u `main` poslije `b6fb3410` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1191/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1191-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
