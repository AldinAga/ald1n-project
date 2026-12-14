# B1174 – MCP server, prva faza: 27 fajlova (26 novih, 1 izmijenjen)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1173 (izvještaj 1144, stablo 8708 fajlova, 604 ruta) i na produkciju donosi MCP server, prvu fazu (PR 391, izvor `origin/main` c29f9445, `c29f94452628b910609bcbfdd8869fd42e00117b`):

- klase servera, alata i zaštite u `app/Mcp` (20 fajlova, među njima 11 alata u `app/Mcp/Tools`);
- `McpController`, middleware `AuthenticateMcpToken` i naredbe `mcp:token` i `mcp:revoke`;
- `config/mcp.php` i `routes/mcp.php`;
- izmjena `bootstrap/app.php`, koja učitava `routes/mcp.php`. To je jedini izmijenjen fajl i ide posljednji.

Rute idu sa 604 na 606: `POST /mcp` i `GET /mcp`, koji odgovara sa 405. Nema migracija (`personal_access_tokens` i `audit_logs` već postoje), nema brisanja. Vendor i `composer.lock` se ne mijenjaju, Composer se na serveru ne pokreće. Testovi i `docs/plans/mcp-server-plan-SR.md` ne idu na host.

## Instalacija ne uključuje MCP

Instalater ne postavlja `MCP_ENABLED` i ne dira `.env`. Dok vlasnik ne postavi `MCP_ENABLED=true`, svaki zahtjev na `/mcp` dobija 404. Kad je prekidač uključen, zahtjev bez tokena ne dobija 200 (401, a preko HTTP-a bez TLS-a 403).

## Fajlovi (27)

- `app/Console/Commands/McpRevokeCommand.php` (novi, grupa A)
- `app/Console/Commands/McpTokenCommand.php` (novi, grupa A)
- `app/Http/Controllers/McpController.php` (novi, grupa A)
- `app/Http/Middleware/AuthenticateMcpToken.php` (novi, grupa A)
- `app/Mcp/FieldSpec.php` (novi, grupa A)
- `app/Mcp/McpServer.php` (novi, grupa A)
- `app/Mcp/McpTokenService.php` (novi, grupa A)
- `app/Mcp/Redactor.php` (novi, grupa A)
- `app/Mcp/Tool.php` (novi, grupa A)
- `app/Mcp/ToolContext.php` (novi, grupa A)
- `app/Mcp/ToolException.php` (novi, grupa A)
- `app/Mcp/ToolRegistry.php` (novi, grupa A)
- `app/Mcp/Tools/AuditEventsListTool.php` (novi, grupa A)
- `app/Mcp/Tools/CatalogGetTool.php` (novi, grupa A)
- `app/Mcp/Tools/CatalogSearchTool.php` (novi, grupa A)
- `app/Mcp/Tools/CommissionsListTool.php` (novi, grupa A)
- `app/Mcp/Tools/CustomersListTool.php` (novi, grupa A)
- `app/Mcp/Tools/InventoryListTool.php` (novi, grupa A)
- `app/Mcp/Tools/OrdersGetTool.php` (novi, grupa A)
- `app/Mcp/Tools/OrdersListTool.php` (novi, grupa A)
- `app/Mcp/Tools/ReceivablesListTool.php` (novi, grupa A)
- `app/Mcp/Tools/ReportsManagementTool.php` (novi, grupa A)
- `app/Mcp/Tools/StockMovementsListTool.php` (novi, grupa A)
- `app/Mcp/WriteGuard.php` (novi, grupa A)
- `config/mcp.php` (novi, grupa A)
- `routes/mcp.php` (novi, grupa A)
- `bootstrap/app.php` (izmijenjen, grupa E)

Nijedan od pet fajlova baseline-a (`AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) nije u ovom paketu. Instalater ih samo čita i nikad ne piše. Pre-digest `bootstrap/app.php` je pinovan iz lanca instalatera: to je post-digest B1155, a nijedan kasniji sloj nema korak za taj fajl.

## Brojke

- Stablo: 8708 prije, 8734 poslije (26 novih fajlova).
- Rute: 604 prije, 606 poslije.
- Migracije: nema, broj izvršenih ostaje 80.
- Očekivani izvještaj je 1145: `docs/operations/1145-B1174-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1173: izvještaj 1144 (`B1173_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, `bootstrap/app.php` na pinovanom pre-digestu, i nijedna od 26 novih putanja ne postoji.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje B1167b bez B1173, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, tuđi fajl na novoj putanji. Instalater prije prvog upisa čita svih 27 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom.

Oko 10 minuta ne koristite prijavu pomoću passkey-a ni aplikaciju. Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan. Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove, a ista poruka bez Webauthn izuzetka takođe.

## Šta se ne pokreće

Ne pokrećite B1144 do B1173, ni njihov `--rollback`. Svi su instalirani (B1171 je vraćen, a B1173 je instalirao svoje fajlove), a ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio. Isto važi za sve starije pakete.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj. Ponavljanje bez čitanja izvještaja nema smisla.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1174-operator.zip` i `b1174-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1174-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1174-operator.zip.sha256
   ```

3. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1174-operator.zip -d ~/ald1n-project
   ```

4. Pokrenite instalater:

   ```
   bash ~/ald1n-project/incoming/b1174-installer.sh
   ```

5. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1174-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća `bootstrap/app.php` bajt po bajt i briše 26 nova fajla i foldere koje je instalacija napravila. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije sama vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prekinutu instalaciju (npr. `kill`) istom komandom vraća na staro stanje.
- Ponovno pokretanje poslije uspjeha daje `PASS_ALREADY_INSTALLED` i ništa ne mijenja.

## Uključivanje MCP-a poslije instalacije

Ovo radi vlasnik, tek kad izvještaj kaže `PASS` i kad javne strane i administracija rade.

1. U `.env` dodajte `MCP_ENABLED=true`. Fajl mijenja vlasnik, ne instalater.
2. U folderu aplikacije napravite token: `php artisan mcp:token <e-mail> --label=desktop`. Token se ispiše jednom.
3. Osvježite keš konfiguracije: `php artisan config:cache`.
4. U Claude klijentu dodajte server `https://cms.ald1n.com/mcp` sa zaglavljem `Authorization: Bearer <token>`.
5. Opoziv tokena: `php artisan mcp:revoke --id=<id>`, `--email=<e-mail>` ili `--all`.

Token se ne šalje nikome osim u Claude klijent.

Poslije `php artisan config:cache` postoji `bootstrap/cache/config.php`, a preflight ovog instalatera to tretira kao razlog za `HOLD`. Zato se B1174 i njegovo `--rollback` pokreću prije keša, ili tek pošto se keš ukloni sa `php artisan config:clear`.

Preko MCP-a podaci iz CMS-a, uključujući lične podatke kupaca, idu AI dobavljaču. To je odluka vlasnika. Pravno nije provjereno.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om i bazom, bez hosta): 27 koraka, pinovani digesti, `HOLD` slučajevi bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, tuđi fajl na novoj putanji), vraćanje tačnih bajtova, prekid i nastavak, poznata passkey linija prolazi dok svaka druga greška ne prolazi, ponovno pokretanje poslije `HOLD`-a, `/mcp` je 404 prije instalacije, poslije nje i poslije vraćanja dok `MCP_ENABLED` nije `true`, `.env` je nepromijenjen, a zahtjev bez tokena ne dobija 200 ni kad je prekidač uključen. Baseline stanje poslije B1173 fixture slaže ručno iz git blobova izvora B1172 i B1173, jer pravi B1173 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1173 mimo izvještaja 1144 i lanca digesta u repou (host se ne dira); posebno `bootstrap/app.php` na hostu;
- rad alata sa pravim tokenom i stvarnim podacima kupaca;
- ponašanje MCP-a iza Cloudflarea i LiteSpeed-a na produkciji;
- pravna strana slanja ličnih podataka AI dobavljaču;
- prijavljene strane i POST tokovi (alat se ne prijavljuje).

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1174/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1174-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
