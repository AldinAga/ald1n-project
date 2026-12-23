# B1189 – javna status stranica (PR 496): 7 fajlova (5 novih, 2 izmijenjenih), bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1188 (izvještaj 1161, stablo 8792 fajlova, 619 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz PR 496 (izvor `origin/main` 5f8c1ae5, `5f8c1ae55bfc6f3c6bc308689a001c011ec656da`): javnu status stranicu na `/up` i zakazanu naredbu `app:status-sample`. Aplikacija sama pravi `storage/app/private/status-history.json`; taj fajl nije dio paketa i vraćanje ga ostavlja.

Fajlova je 7: 5 novih i 2 izmijenjenih. Spisak:

- `app/Console/Commands/StatusSampleCommand.php` (novi, grupa A)
- `app/Http/Controllers/PublicStatusController.php` (novi, grupa A)
- `app/Services/PublicStatusService.php` (novi, grupa A)
- `public/assets/css/ald1n-status.css` (novi, grupa A)
- `resources/views/status.blade.php` (novi, grupa A)
- `routes/console.php` (izmijenjen, grupa E)
- `routes/web.php` (izmijenjen, grupa E)

Grupe: A 5, E 2. Prije grupe E (dvije datoteke ruta) web proba potvrđuje da se učitavaju 3 nove PHP klase iz paketa. Nema nove rute: `/up` zamjenjuje ugrađenu health rutu. Nema migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l` za PHP, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom A, E, pa ni jedan međukorak ne traži klasu ili prikaz koji još nije upisan. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 2 starih fajlova bajt po bajt i uklanjaju 5 novih. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8792 prije, 8797 poslije (5 novih fajlova).
- Rute: 619 prije, 619 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1162: `docs/operations/1162-B1189-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1188: izvještaj 1161 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1188, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1189-operator.zip` i `b1189-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1189-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1189-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1189-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1189-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1189-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 7 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 619 prije i 619 poslije, `GET /up` sa lažnim `X-Forwarded-For` jednak običnom `GET /up`, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1188 mimo izvještaja 1161 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- izgled status stranice u pravom pregledaču i da cron na hostu pokreće `app:status-sample`; treba provjeriti ručno;
- izmjene u `main` poslije `5f8c1ae5` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1189/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1189-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
