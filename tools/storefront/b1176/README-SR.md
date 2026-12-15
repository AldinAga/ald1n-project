# B1176 – MCP alati za pisanje proizvoda, lozinka za povlačenje naloga i zajednički dijalog potvrde: 16 fajlova (3 novih, 13 izmijenjenih), bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1175 (izvještaj 1147, stablo 8745 fajlova, 609 ruta, 81 migracija) i na produkciju donosi runtime izmjene koje su u `main` ušle poslije izvora B1175 (izvor `origin/main` d4f79859, `d4f79859dca1ea79241d441939faf8313b7c20c3`):

- PR 426: zajednički dijalog potvrde (`ux-runtime.js`) i pogledi za komisije, formu artikla i katalog;
- PR 430: povlačenje naloga preko API-ja traži lozinku administratora (`UserRetirementService`, oba `UserController`-a);
- PR 429: MCP faza 2 (alati za pisanje proizvoda: `ProductWriteTool`, `ProductSetStatusTool`, `ProductUpdatePriceStockTool`, `WriteGuard`, `McpTokenCommand`).

Fajlova je 16, po grupama: A 3, B 7, C 3, F 3. Nema migracije, nema nove rute (rute ostaju 609), nema izmjene konfiguracije, `vendor/` ni `composer.lock`, i ništa se ne briše. Composer se na serveru ne pokreće, `.env` se ne dira.

Šta je isključeno iz paketa i zašto: testovi, dokumentacija, `docs/openapi.yaml` i bin alati za provjeru nisu runtime fajlovi aplikacije, pa na host ne idu. Među runtime fajlovima nema isključenih (0). Fajlove `AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php` i `AdFeedController.php` ovaj paket ne mijenja.

## MCP pisanje ostaje isključeno

Instalater ne postavlja `MCP_ENABLED` ni `MCP_WRITE_ENABLED` i ne piše u `.env`. Novi alati za pisanje proizvoda postoje u kodu, ali dok vlasnik sam ne uključi prekidač u `.env`, `/mcp` odgovara kao i prije (404) i nijedan alat ne piše. Uključivanje je zasebna odluka vlasnika, poslije instalacije.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam.

## Vraćanje

`--rollback` i automatsko vraćanje poslije greške vraćaju svih 13 izmijenjenih fajlova bajt po bajt i brišu 3 nova fajla i foldere koje je instalacija napravila. Baza se ne dira ni u jednom koraku (nema migracije, nema rezervne kopije baze u ovom paketu). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Fajlovi (16)

- `app/Mcp/Tools/ProductSetStatusTool.php` (novi, grupa A)
- `app/Mcp/Tools/ProductUpdatePriceStockTool.php` (novi, grupa A)
- `app/Mcp/Tools/ProductWriteTool.php` (novi, grupa A)
- `app/Mcp/McpTokenService.php` (izmijenjen, grupa B)
- `app/Console/Commands/McpTokenCommand.php` (izmijenjen, grupa B)
- `app/Mcp/McpServer.php` (izmijenjen, grupa B)
- `app/Mcp/Tool.php` (izmijenjen, grupa B)
- `app/Mcp/ToolRegistry.php` (izmijenjen, grupa B)
- `app/Mcp/WriteGuard.php` (izmijenjen, grupa B)
- `app/Services/UserRetirementService.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Admin/UserController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/Admin/UserController.php` (izmijenjen, grupa C)
- `public/assets/js/ux-runtime.js` (izmijenjen, grupa C)
- `resources/views/admin/commissions/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/products/form.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/show.blade.php` (izmijenjen, grupa F)

Pet fajlova baseline-a (`AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) provjerava se prije prvog upisa i instalater ne piše nijedan od njih.

## Brojke

- Stablo: 8745 prije, 8748 poslije (3 novih fajlova).
- Rute: 609 prije, 609 poslije. Brojanje je iz koda (`route:list`), ne procjena.
- Migracije: 81 prije, 81 poslije.
- Očekivani izvještaj je 1148: `docs/operations/1148-B1176-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1175: izvještaj 1147 (`B1175_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, svih 13 izmijenjenih fajlova na pinovanim pre-digestima, i nijedna od 3 novih putanja ne postoji. Izvještaj 1146 (raniji `HOLD` instalatera B1175, ništa nije mijenjano) je poznat i ne smeta, ali ne zamjenjuje 1147.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje bez B1175, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, tuđi fajl na novoj putanji, keš konfiguracije ili ruta, skup migracija koji nije 81 izvršenih. Instalater prije prvog upisa čita svih 16 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom, i ne počinje dok neka rezervna kopija traje.

Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan. Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove.

## Šta se ne pokreće

Ne pokrećite B1144 do B1175, ni njihov `--rollback`. Svi su instalirani (B1171 je vraćen), a ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1176-operator.zip` i `b1176-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1176-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1176-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1176-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1176-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1176-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): 16 koraka, pinovani digesti, `HOLD` bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, tuđi fajl na novoj putanji, keš ruta i konfiguracije, skup migracija koji nije 81), čist put bez migracije, rute i migracije nepromijenjene, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak na četiri tačke, greška poslije koraka (potpuno vraćanje), poznata passkey linija prolazi dok svaka druga greška ne prolazi. Baseline stanje poslije B1175 fixture slaže ručno iz git blobova izvora B1172, B1173, B1174 i B1175, jer pravi B1175 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1175 mimo izvještaja 1147 i lanca digesta u repou (host se ne dira);
- rad MCP alata za pisanje (prekidač je isključen, a fixture ga ne uključuje);
- prijavljene strane i POST tokovi (alat se ne prijavljuje);
- izmjene u `main` poslije `d4f79859` nisu u paketu.

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1176/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1176-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
