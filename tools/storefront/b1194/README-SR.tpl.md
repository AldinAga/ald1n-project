# B1194 – nadogradnja composer paketa (PR 520): {{FILES}} fajlova, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1193 (izvještaj {{CHAIN_REPORT}}, stablo {{TREE_BEFORE}} fajlova, {{ROUTES}} ruta, {{RAN}} migracija) i na produkciju donosi osvježeni `composer.lock` iz PR 520 (izvor `origin/main` {{SRC8}}, `{{SRC}}`) sa `vendor/` fajlovima za {{PACKAGES}} paketa:

{{PACKAGE_LIST}}

Ukupno {{FILES}} fajlova: {{NEW}} novih i {{MOD}} izmijenjenih (od toga {{VENDOR_FILES}} u `vendor/` i `composer.lock`). Nema aplikacijskih fajlova, ruta, migracije, `config/`, `bootstrap/`, `composer.json` ni `.env`, i ništa se ne briše. Composer se na serveru ne pokreće: CI ga pokreće, a paket nosi samo gotove bajtove. `vendor-ship.tsv` (SHA-256 `{{TSV_SHA}}`) navodi digest prije i poslije za svaki fajl.

Loader fajlovi (`autoload.php`, `autoload_real.php`, `ClassLoader.php`, `InstalledVersions.php`, `platform_check.php`) i `autoload_files.php` ostaju bajt po bajt isti.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi grupe se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`), zatim se upisuju u jednoj tijesnoj petlji: grupa A (novi `vendor/` fajlovi), pa grupa B (izmijenjeni fajlovi, `composer.lock`, composer metadata, `installed.json` posljednji). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Svaki strani digest je `HOLD`. `--rollback` i automatsko vraćanje vraćaju {{MOD}} starih fajlova bajt po bajt i brišu {{NEW}} novih. Baza se ne dira.

## Brojke

- Stablo: {{TREE_BEFORE}} prije, {{TREE}} poslije.
- Rute: {{ROUTES}} prije i poslije. Migracije: {{RAN}} prije i poslije.
- Očekivani izvještaj je {{NEXT_REPORT}}: `docs/operations/{{NEXT_REPORT}}-B1194-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Samo stanje poslije B1193: tačno jedan izvještaj {{CHAIN_REPORT}} (`INSTALLED_PASS`, `EXIT=0`, id stanja koji se poklapa sa živim pokazivačem i `state.json`; SHA-256 tog izvještaja nije pinovan, vezuje se pri izvršenju) i svaki fajl koji se mijenja na pinovanom pre-digestu. **B1193 mora biti instaliran prije ovog paketa.**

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
- izmjene u `main` poslije `{{SRC8}}` nisu u paketu.
