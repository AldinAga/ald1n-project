# B1173 – brisanje naloga iz administracije, popravka registracije passkey-a i IG slajdovi v2: 19 fajlova (2 novih, 17 izmijenjenih)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1172 (izvještaj 1143, stablo 8706 fajlova, 604 ruta) i na produkciju donosi tri spojena PR-a, izvor `origin/main` c29f9445 (`c29f94452628b910609bcbfdd8869fd42e00117b`):

- PR 390: brisanje naloga iz administracije (kontroleri, servisi, notifikacija, naredba za obradu zahtjeva i novi fajl `config/account_deletion.php`);
- PR 392: popravka registracije passkey-a pri obnovi (nova klasa `RestoreCredentialRegistrationOptions` i izmjena `RestoreCredentialController`);
- PR 393: druga verzija IG slajdova (`IgSlideRenderer`, `IgDeviceType`, `config/ig_slides.php`).

MCP server (PR 391) nije dio ovog paketa. Ide zasebnim instalaterom. Zato se ne šalju fajlovi koje taj PR dodaje ili mijenja (27 putanja u razlici izvora), a `bootstrap/app.php` ostaje kakav jest.

Nema migracija, nema novih ruta, nema brisanja. Vendor i `composer.lock` se ne mijenjaju, Composer se na serveru ne pokreće. `CHANGELOG.md`, dokumenti, testovi i OpenAPI kopije su u razlici izvora, ali se ne šalju jer ne idu na host.

## Fajlovi (19)

- `app/Services/RestoreCredentialRegistrationOptions.php` (novi, grupa A)
- `config/account_deletion.php` (novi, grupa A)
- `app/Notifications/AccountDeletionNotification.php` (izmijenjen, grupa B)
- `app/Services/UserDeletionService.php` (izmijenjen, grupa B)
- `app/Console/Commands/AccountDeletionsProcessCommand.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgDeviceType.php` (izmijenjen, grupa B)
- `app/Services/IgSlides/IgSlideRenderer.php` (izmijenjen, grupa B)
- `app/Support/PublicLegalTemplates.php` (izmijenjen, grupa B)
- `app/Services/PublicLegalPagesService.php` (izmijenjen, grupa B)
- `app/Services/UserRetirementService.php` (izmijenjen, grupa B)
- `config/ig_slides.php` (izmijenjen, grupa B)
- `app/Http/Controllers/AccountDeletionController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/UserController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/AccountController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/Admin/UserController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Api/V1/RestoreCredentialController.php` (izmijenjen, grupa C)
- `routes/api.php` (izmijenjen, grupa E)
- `resources/views/account/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/retirement-preview.blade.php` (izmijenjen, grupa F)

Nijedan od pet fajlova baseline-a (`AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) nije u ovom paketu. Instalater ih samo čita i nikad ne piše. Pre-digesti izmijenjenih fajlova su pinovani iz lanca instalatera i iz payloada B1172.

## Šta se ne šalje (izuzeto)

- `app/Console/Commands/McpRevokeCommand.php`
- `app/Console/Commands/McpTokenCommand.php`
- `app/Http/Controllers/McpController.php`
- `app/Http/Middleware/AuthenticateMcpToken.php`
- `app/Mcp/FieldSpec.php`
- `app/Mcp/McpServer.php`
- `app/Mcp/McpTokenService.php`
- `app/Mcp/Redactor.php`
- `app/Mcp/Tool.php`
- `app/Mcp/ToolContext.php`
- `app/Mcp/ToolException.php`
- `app/Mcp/ToolRegistry.php`
- `app/Mcp/Tools/AuditEventsListTool.php`
- `app/Mcp/Tools/CatalogGetTool.php`
- `app/Mcp/Tools/CatalogSearchTool.php`
- `app/Mcp/Tools/CommissionsListTool.php`
- `app/Mcp/Tools/CustomersListTool.php`
- `app/Mcp/Tools/InventoryListTool.php`
- `app/Mcp/Tools/OrdersGetTool.php`
- `app/Mcp/Tools/OrdersListTool.php`
- `app/Mcp/Tools/ReceivablesListTool.php`
- `app/Mcp/Tools/ReportsManagementTool.php`
- `app/Mcp/Tools/StockMovementsListTool.php`
- `app/Mcp/WriteGuard.php`
- `bootstrap/app.php`
- `config/mcp.php`
- `routes/mcp.php`

## Brojke

- Stablo: 8706 prije, 8708 poslije (2 novih fajlova).
- Rute: 604 prije, 604 poslije (nema novih).
- Migracije: nema, broj izvršenih ostaje 80.
- Očekivani izvještaj je 1144: `docs/operations/1144-B1173-INSTALLER-<datum>-<vrijeme>.md`.

## Keš konfiguracije

Na hostu ne postoji keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i staje ako postoji. Laravel zato čita `config/account_deletion.php` i `config/ig_slides.php` direktno. Instalater ne pokreće ništa što gradi keš. Ako se keš konfiguracije bude pravio kasnije, to treba uraditi tek poslije ove instalacije, da uključi oba fajla.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1172: izvještaj 1143 (`B1172_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima (provider, `routes/web.php` i `AdFeedService.php` na digestima iz B1172, `config/services.php` i `AdFeedController.php` na ručno spojenim digestima), pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, i nijedna od 2 novih putanja ne postoji. Svaki izmijenjeni fajl mora imati tačno pinovani pre-digest.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje B1167b bez B1172, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, tuđi fajl na novoj putanji. Instalater prije prvog upisa čita svih 19 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom.

Oko 10 minuta ne koristite prijavu pomoću passkey-a ni aplikaciju. Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan. Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove, a ista poruka bez Webauthn izuzetka takođe.

## Šta se ne pokreće

Ne pokrećite B1144 do B1172, ni njihov `--rollback`. Svi su instalirani (B1171 je vraćen, a B1172 je instalirao njegove fajlove), a ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio. Isto važi za sve starije pakete.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj. Ponavljanje bez čitanja izvještaja nema smisla.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1173-operator.zip` i `b1173-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1173-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1173-operator.zip.sha256
   ```

3. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1173-operator.zip -d ~/ald1n-project
   ```

4. Pokrenite instalater:

   ```
   bash ~/ald1n-project/incoming/b1173-installer.sh
   ```

5. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1173-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća 17 izmijenjenih fajlova bajt po bajt i briše 2 nova fajla i foldere koje je instalacija napravila. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije sama vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prekinutu instalaciju (npr. `kill`) istom komandom vraća na staro stanje.
- Ponovno pokretanje poslije uspjeha daje `PASS_ALREADY_INSTALLED` i ništa ne mijenja.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om i bazom, bez hosta): 19 koraka, pinovani digesti, `HOLD` slučajevi bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, tuđi fajl na novoj putanji), vraćanje tačnih bajtova, prekid i nastavak, poznata passkey linija prolazi dok svaka druga greška ne prolazi, ponovno pokretanje poslije `HOLD`-a. Baseline stanje poslije B1172 fixture slaže ručno iz git blobova izvora B1172, jer pravi B1172 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1172 mimo izvještaja 1143 i lanca digesta u repou (host se ne dira);
- ponašanje brisanja naloga sa stvarnim podacima i slanje e-pošte na produkciji;
- render IG slika na hostu (GD/Imagick verzije i izgled slajdova);
- prijavljene strane i POST tokovi (alat se ne prijavljuje).

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1173/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1173-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
