# B1190 – slike kataloga sa ETag (PR 499): 3 izmijenjena fajla, bez novih fajlova, ruta i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1189 (izvještaj 1162, stablo 8797 fajlova, 619 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz PR 499 (izvor `origin/main` 2cea8354, `2cea8354b003865c92239e64256111c08ec16255`): javne slike kataloga se provjeravaju preko ETag-a (`private, no-cache`, `304` na `If-None-Match`) i služe se bez sesije i kolačića.

Fajlova je 3, svi izmijenjeni. Spisak:

- `app/Http/Controllers/PublicShopController.php` (izmijenjen, grupa C)
- `app/Http/Middleware/SecurityHeaders.php` (izmijenjen, grupa C)
- `routes/web.php` (izmijenjen, grupa E)

Grupe: C 2, E 1. Kontroler i middleware idu prvi i rade i sa starim `routes/web.php`; ta datoteka ide posljednja, poslije web probe koja potvrđuje učitavanje 2 izmijenjene klase. Nema nove rute, migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom C, E. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 3 stara fajla bajt po bajt. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8797 prije, 8797 poslije (0 novih fajlova).
- Rute: 619 prije, 619 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1163: `docs/operations/1163-B1190-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1189: izvještaj 1162 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1189, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1190-operator.zip` i `b1190-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1190-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1190-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1190-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1190-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1190-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 3 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 619 prije i 619 poslije, slika kataloga sa ETag-om, `private, no-cache`, `304` i bez kolačića, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1189 mimo izvještaja 1162 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- ponašanje Cloudflare-a ispred slika (ETag i kolačići na rubu) provjerava se tek živim provjerama pri instalaciji;
- izmjene u `main` poslije `2cea8354` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1190/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1190-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
