# B1183 – izmjene iz PR 471 (MCP alati za kreiranje artikala): 9 fajlova (4 novih, 5 izmijenjenih), bez ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1182 (izvještaj 1154, stablo 8773 fajlova, 615 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 471 (izvor `origin/main` a89b9e2b, `a89b9e2bb347708e2fcc85d48900de560df8ad88`): MCP alati za kreiranje artikla i dodavanje slika artiklu. Novi su `app/Mcp/CatalogTaxonomy.php`, `app/Mcp/ImageIntake.php`, `app/Mcp/Tools/ProductCreateTool.php` i `app/Mcp/Tools/ProductImagesAddTool.php`. Izmijenjeni su `app/Mcp/McpServer.php`, `app/Mcp/ToolRegistry.php`, `app/Mcp/Tools/ProductWriteTool.php`, `app/Services/ProductAdminService.php` i `config/mcp.php`.

Fajlova je 9: 4 novih i 5 izmijenjenih. Spisak:

- `app/Mcp/CatalogTaxonomy.php` (novi, grupa A)
- `app/Mcp/ImageIntake.php` (novi, grupa A)
- `app/Mcp/Tools/ProductCreateTool.php` (novi, grupa A)
- `app/Mcp/Tools/ProductImagesAddTool.php` (novi, grupa A)
- `app/Mcp/McpServer.php` (izmijenjen, grupa B)
- `app/Mcp/ToolRegistry.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/ProductWriteTool.php` (izmijenjen, grupa B)
- `app/Services/ProductAdminService.php` (izmijenjen, grupa B)
- `config/mcp.php` (izmijenjen, grupa B)

Grupe: A 4, B 5. Nema migracije, izmjene `composer.lock` ni `vendor/` i nema nove rute. Jedini konfiguracioni fajl je `config/mcp.php`, pinovan na tačan pre i post digest; dva nova ključa (`MCP_IMAGE_CALL_MAX_BYTES`, `MCP_IMAGE_FETCH_TIMEOUT`) imaju podrazumijevane vrijednosti u njemu, pa se `.env` ne mijenja. Nijedan drugi fajl iz `config/`, `bootstrap/`, `routes/`, `composer.*` ni `.env` ne ulazi u paket. Ništa se ne briše. Testovi, `docs/MCP-PRODUCT-CREATE.md` i `CHANGELOG.md` iz PR-a 471 ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa A su četiri nova fajla, grupa B pet izmijenjenih. Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 5 starih fajlova bajt po bajt i uklanjaju 4 nova fajla. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8773 prije, 8777 poslije (4 nova fajla).
- Rute: 615 prije, 615 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1155: `docs/operations/1155-B1183-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1182: izvještaj 1154 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 5 postojećih fajlova na pinovanim pre-digestima, dok četiri nova fajla ne smiju postojati. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1182, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1183-operator.zip` i `b1183-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1183-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1183-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1183-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1183-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1183-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 9 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija po grupama A i B, `php artisan list` sa `ads:sync` i `ig:slides`, broj ruta 615 prije i poslije, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova i uklanjanje novih fajlova, prekid i nastavak, greška poslije koraka (potpuno vraćanje). Broj alata u MCP registru (16) dokazuje test `McpToolsPrivacyTest` u CI-ju nad pravim Laravelom.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1182 mimo izvještaja 1154 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- stvarni MCP pozivi sa uključenim `MCP_ENABLED` i `MCP_WRITE_ENABLED` i stvarno preuzimanje slika sa spoljnih adresa (paket ih ne uključuje, instalater ne šalje token);
- broj alata u registru na hostu (čita se samo uz token);
- izmjene u `main` poslije `a89b9e2b` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1183/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1183-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
