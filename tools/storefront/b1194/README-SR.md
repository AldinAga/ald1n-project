# B1194 – nadogradnja composer paketa (PR 520): 325 fajlova, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1193 (izvještaj 1166, stablo 8804 fajlova, 623 ruta, 81 migracija) i na produkciju donosi osvježeni `composer.lock` iz PR 520 (izvor `origin/main` 4a30101c, `4a30101c4400f4610262782227f53cf4a5cdb249`) sa `vendor/` fajlovima za 14 paketa:

- `guzzlehttp/guzzle` (15 fajlova)
- `guzzlehttp/promises` (8 fajlova)
- `guzzlehttp/psr7` (2 fajlova)
- `laravel/serializable-closure` (2 fajlova)
- `league/commonmark` (43 fajlova)
- `nesbot/carbon` (54 fajlova)
- `spomky-labs/pki-framework` (99 fajlova)
- `symfony/error-handler` (5 fajlova)
- `symfony/http-foundation` (18 fajlova)
- `symfony/http-kernel` (33 fajlova)
- `symfony/mailer` (10 fajlova)
- `symfony/mime` (7 fajlova)
- `symfony/routing` (9 fajlova)
- `symfony/serializer` (15 fajlova)

Ukupno 325 fajlova: 27 novih i 298 izmijenjenih (od toga 324 u `vendor/` i `composer.lock`). Nema aplikacijskih fajlova, ruta, migracije, `config/`, `bootstrap/`, `composer.json` ni `.env`, i ništa se ne briše. Composer se na serveru ne pokreće: CI ga pokreće, a paket nosi samo gotove bajtove. `vendor-ship.tsv` (SHA-256 `f721b7fc9c005b73ea656a43d50c97e495735e44c2ebf0f9d3705753e306fc37`) navodi digest prije i poslije za svaki fajl.

Loader fajlovi (`autoload.php`, `autoload_real.php`, `ClassLoader.php`, `InstalledVersions.php`, `platform_check.php`) i `autoload_files.php` ostaju bajt po bajt isti.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi grupe se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`), zatim se upisuju u jednoj tijesnoj petlji: grupa A (novi `vendor/` fajlovi), pa grupa B (izmijenjeni fajlovi, `composer.lock`, composer metadata, `installed.json` posljednji). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Svaki strani digest je `HOLD`. `--rollback` i automatsko vraćanje vraćaju 298 starih fajlova bajt po bajt i brišu 27 novih. Baza se ne dira.

## Brojke

- Stablo: 8804 prije, 8831 poslije.
- Rute: 623 prije i poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1167: `docs/operations/1167-B1194-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Samo stanje poslije B1193: tačno jedan izvještaj 1166 (`INSTALLED_PASS`, `EXIT=0`, id stanja koji se poklapa sa živim pokazivačem i `state.json`; SHA-256 tog izvještaja nije pinovan, vezuje se pri izvršenju) i svaki fajl koji se mijenja na pinovanom pre-digestu. **B1193 mora biti instaliran prije ovog paketa.**

## Koraci na hostu (cPanel terminal)

1. Postavite `b1194-operator.zip` i `b1194-operator.zip.sha256` u početni folder naloga.
2. `cd ~ && sha256sum -c b1194-operator.zip.sha256` mora ispisati `b1194-operator.zip: OK`.
3. `unzip -o ~/b1194-operator.zip -d ~/ald1n-project`
4. `bash ~/ald1n-project/incoming/b1194-installer.sh`
5. Vraćanje (samo ako izvještaj to nudi): `bash ~/ald1n-project/incoming/b1194-installer.sh --rollback`

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Posljednja linija `EXIT=0` znači uspjeh. Ne pokrećite B1144 do B1193, njihov `--rollback`, ni Composer na serveru.

## Šta nije provjereno

- bajtovi `vendor/` fajlova na hostu mimo lanca digesta u repou (ako se razlikuju, instalater staje sa `HOLD`);
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- izmjene u `main` poslije `4a30101c` nisu u paketu.
