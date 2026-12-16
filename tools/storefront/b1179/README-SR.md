# B1179 – izmjene iz PR 452, 453, 455 i 456: 16 fajlova (6 novih, 10 izmijenjenih), bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1178 (izvještaj 1150, stablo 8763 fajlova, 610 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenih PR-ova 452, 453, 455 i 456 (izvor `origin/main` 17e38652, `17e38652534f436952f307beb93f858af0344637`):

- PR 452: servis oglasnog feed-a (`AdFeedService.php`).
- PR 453: skela za sinhronizaciju oglasa: servisi u `app/Services/AdSync`, komanda `ads:sync` i konfiguracija `config/ad_sync.php`. Sinhronizacija je isključena (`AD_SYNC_ENABLED` se ne postavlja), komanda nije zakazana i ništa ne šalje.
- PR 455: MCP middleware, server i servis tokena, alat za listu audit događaja, `bootstrap/app.php` i `config/mcp.php`.
- PR 456: IG slajdovi (renderer, kontroler i komanda).

Fajlova je 16: 6 novih (pet iz PR 453 i novi middleware iz PR 455) i 10 izmijenjenih. Spisak:

- `app/Console/Commands/AdsSyncCommand.php` (novi, grupa A)
- `app/Http/Middleware/RejectMcpTokenOutsideMcp.php` (novi, grupa A)
- `app/Services/AdSync/AdPublisher.php` (novi, grupa A)
- `app/Services/AdSync/AdSyncService.php` (novi, grupa A)
- `app/Services/AdSync/FakeAdPublisher.php` (novi, grupa A)
- `config/ad_sync.php` (novi, grupa A)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Console/Commands/IgSlidesCommand.php` (izmijenjen, grupa B)
- `app/Mcp/McpTokenService.php` (izmijenjen, grupa B)
- `app/Http/Middleware/AuthenticateMcpToken.php` (izmijenjen, grupa B)
- `app/Mcp/McpServer.php` (izmijenjen, grupa B)
- `app/Mcp/Tools/AuditEventsListTool.php` (izmijenjen, grupa B)
- `app/Services/AdFeedService.php` (izmijenjen, grupa B)
- `config/mcp.php` (izmijenjen, grupa B)
- `app/Http/Controllers/IgSlideController.php` (izmijenjen, grupa C)
- `bootstrap/app.php` (izmijenjen, grupa E)

Grupe: A 6, B 8, C 1, E 1. Nema migracije, nove rute (komanda `ads:sync` nije ruta), izmjene `composer.lock` ni `vendor/`. Dva konfiguraciona fajla (`config/ad_sync.php` novi, `config/mcp.php` izmijenjen) imaju pinovane digeste u koordinatoru; svaki drugi `config/`, `composer.*` i `.env` ostaje zabranjen. Ništa se ne briše, `.env` se ne dira. Composer se na serveru ne pokreće.

## MCP pisanje i sinhronizacija oglasa ostaju isključeni

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi grupe se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa A su novi fajlovi, grupa B biblioteke i konfiguracija, grupa C kontroler, grupa E `bootstrap/app.php` (prije nje se klase iz paketa učitavaju kroz web SAPI). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju starih 10 fajlova bajt po bajt i uklanjaju 6 novih fajlova i njihove nove foldere. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8763 prije, 8769 poslije (6 novih fajlova).
- Rute: 610 prije i poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1151: `docs/operations/1151-B1179-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1178: izvještaj 1150 (`INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 16 fajlova na pinovanim pre-digestima. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1178, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1179-operator.zip` i `b1179-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1179-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1179-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1179-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1179-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1179-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 16 koraka, `HOLD` bez izmjene (strani digest, strani fajl na novoj putanji, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija sa učitavanjem `bootstrap/app.php`, `php artisan list` sa `ads:sync` i `ig:slides`, jedan API zahtjev bez prijave koji vraća 401, ruta 610 prije i poslije, `.env` nepromijenjen, vraćanje tačnih bajtova (poslije vraćanja nema `ads:sync`, a `ig:slides` ostaje), prekid i nastavak na pet tačaka, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1178 mimo izvještaja 1150 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- prijavljene strane i POST tokovi (alat se ne prijavljuje);
- izmjene u `main` poslije `17e38652` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1179/generate.php <ciljni SHA> --chain-report <putanja izvještaja>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1179-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
