# B1178 – ažuriran vendor iz PR 447: 1302 fajlova (15 novih, 1287 izmijenjenih), 12 paketa, bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1177 (izvještaj 1149, stablo 8748 fajlova, 610 ruta, 81 migracija) i na produkciju donosi `composer.lock` iz PR 447 (izvor `origin/main` fdaef22f, `fdaef22f989307474836c2285930b93b22a28805`) zajedno sa bajtovima `vendor/` koje je CI dobio komandom `composer install --no-dev --optimize-autoloader` nad tim lockom: Laravel framework v13.47.0, guzzle 7.18.0, psr7 2.13.8, promises 2.6.2, commonmark 2.10.12, carbon 3.15.2, phpdotenv v5.8.1, symfony/http-foundation i mime v8.2.1, result-type v1.2.0, phpoption 1.10.0 i novi paket symfony/polyfill-time v1.42.0. Pint je razvojni paket i ne ide.

Fajlova je 1302: `composer.lock` i 1301 fajlova iz `vendor/`, od toga 15 novih. Spisak je `tools/storefront/b1178/vendor-ship.tsv` (putanja, digest prije, digest poslije), SHA-256 spiska je `f9b21c799f53814c1afd149f76732f22b25d95050bdad652e89aed4e63bfae54`. Paketi:

- `graham-campbell/result-type` (5 fajlova)
- `guzzlehttp/guzzle` (16 fajlova)
- `guzzlehttp/promises` (6 fajlova)
- `guzzlehttp/psr7` (8 fajlova)
- `laravel/framework` (1114 fajlova)
- `league/commonmark` (39 fajlova)
- `nesbot/carbon` (66 fajlova)
- `phpoption/phpoption` (5 fajlova)
- `symfony/http-foundation` (9 fajlova)
- `symfony/mime` (4 fajlova)
- `symfony/polyfill-time` (5 fajlova)
- `vlucas/phpdotenv` (19 fajlova)

U `vendor/composer` mijenjaju se samo `autoload_classmap.php`, `autoload_psr4.php`, `autoload_static.php`, `installed.php` i `installed.json`. Loader (`autoload_real.php`, `vendor/autoload.php`, `ClassLoader.php`, `InstalledVersions.php`) i `autoload_files.php` ostaju bajt po bajt isti; CI to provjerava i paket bi pao kada ne bi bilo tako. Classmap nije autoritativan (bez `-a`), pa nove klase koje nisu u mapi učitava PSR-4. Nema migracije, nove rute ni izmjene konfiguracije, ništa se ne briše, `.env` se ne dira. Composer se na serveru ne pokreće.

## MCP pisanje ostaje isključeno

Instalater ne postavlja `MCP_ENABLED` ni `MCP_WRITE_ENABLED` i ne piše u `.env`.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi grupe se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa A su novi fajlovi, grupa B izmijenjeni fajlovi, `composer.lock` i metapodaci, `installed.json` posljednji. Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju starih 1287 fajlova bajt po bajt i uklanjaju 15 novih fajlova i njihove nove foldere. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8748 prije, 8763 poslije (15 novih fajlova).
- Rute: 610 prije i poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1150: `docs/operations/1150-B1178-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1177: izvještaj 1149 (`INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 1302 fajlova na pinovanim pre-digestima. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući stranu izmjenu bilo kog fajla iz `vendor/`, strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1177, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1178-operator.zip` i `b1178-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1178-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1178-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1178-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1178-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1178-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 1302 koraka, izvedeni spisak vendor fajlova iz dva composer runtimea (stari lock i novi lock), loader fajlovi bez izmjene, svi fajlovi koje novi classmap imenuje postoje, `HOLD` bez izmjene (strani digest, strani fajl na novoj putanji, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija sa novim verzijama u `installed.json` i u artisan-u, ruta 610 prije i poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak na pet tačaka (i usred grupe B, odmah poslije `composer.lock`), greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1177 mimo izvještaja 1149 i lanca digesta u repou (host se ne dira); digesti `autoload_classmap.php`, `autoload_static.php` i `installed.php` na hostu su pinovani iz ranijeg izvještaja, a ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- prijavljene strane i POST tokovi (alat se ne prijavljuje);
- izmjene u `main` poslije `fdaef22f` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1178/generate.php <ciljni SHA> --chain-report <putanja izvještaja>
```

Generator piše `Payload.php` i ovaj README iz `vendor-ship.tsv` koji izvodi CI. Workflow `b1178-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
