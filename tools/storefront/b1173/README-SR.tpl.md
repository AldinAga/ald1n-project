# B1173 – brisanje naloga iz administracije, popravka registracije passkey-a i IG slajdovi v2: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1172 (izvještaj {{CHAIN_REPORT}}, stablo {{TREE_BEFORE}} fajlova, {{ROUTES}} ruta) i na produkciju donosi tri spojena PR-a, izvor `origin/main` {{SRC8}} (`{{SRC}}`):

- PR 390: brisanje naloga iz administracije (kontroleri, servisi, notifikacija, naredba za obradu zahtjeva i novi fajl `config/account_deletion.php`);
- PR 392: popravka registracije passkey-a pri obnovi (nova klasa `RestoreCredentialRegistrationOptions` i izmjena `RestoreCredentialController`);
- PR 393: druga verzija IG slajdova (`IgSlideRenderer`, `IgDeviceType`, `config/ig_slides.php`).

MCP server (PR 391) nije dio ovog paketa. Ide zasebnim instalaterom. Zato se ne šalju fajlovi koje taj PR dodaje ili mijenja ({{EXCLUDED}} putanja u razlici izvora), a `bootstrap/app.php` ostaje kakav jest.

Nema migracija, nema novih ruta, nema brisanja. Vendor i `composer.lock` se ne mijenjaju, Composer se na serveru ne pokreće. `CHANGELOG.md`, dokumenti, testovi i OpenAPI kopije su u razlici izvora, ali se ne šalju jer ne idu na host.

## Fajlovi ({{FILES}})

{{FILE_LIST}}

Nijedan od pet fajlova baseline-a (`AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) nije u ovom paketu. Instalater ih samo čita i nikad ne piše. Pre-digesti izmijenjenih fajlova su pinovani iz lanca instalatera i iz payloada B1172.

## Šta se ne šalje (izuzeto)

{{EXCLUDED_LIST}}

## Brojke

- Stablo: {{TREE_BEFORE}} prije, {{TREE}} poslije ({{NEW}} novih fajlova).
- Rute: {{ROUTES}} prije, {{ROUTES_AFTER}} poslije (nema novih).
- Migracije: nema, broj izvršenih ostaje 80.
- Očekivani izvještaj je {{NEXT_REPORT}}: `docs/operations/{{NEXT_REPORT}}-B1173-INSTALLER-<datum>-<vrijeme>.md`.

## Keš konfiguracije

Na hostu ne postoji keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i staje ako postoji. Laravel zato čita `config/account_deletion.php` i `config/ig_slides.php` direktno. Instalater ne pokreće ništa što gradi keš. Ako se keš konfiguracije bude pravio kasnije, to treba uraditi tek poslije ove instalacije, da uključi oba fajla.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1172: izvještaj {{CHAIN_REPORT}} (`B1172_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima (provider, `routes/web.php` i `AdFeedService.php` na digestima iz B1172, `config/services.php` i `AdFeedController.php` na ručno spojenim digestima), pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, i nijedna od {{NEW}} novih putanja ne postoji. Svaki izmijenjeni fajl mora imati tačno pinovani pre-digest.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje B1167b bez B1172, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, tuđi fajl na novoj putanji. Instalater prije prvog upisa čita svih {{FILES}} članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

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

- `--rollback` vraća {{MOD}} izmijenjenih fajlova bajt po bajt i briše {{NEW}} nova fajla i foldere koje je instalacija napravila. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije sama vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prekinutu instalaciju (npr. `kill`) istom komandom vraća na staro stanje.
- Ponovno pokretanje poslije uspjeha daje `PASS_ALREADY_INSTALLED` i ništa ne mijenja.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om i bazom, bez hosta): {{FILES}} koraka, pinovani digesti, `HOLD` slučajevi bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, tuđi fajl na novoj putanji), vraćanje tačnih bajtova, prekid i nastavak, poznata passkey linija prolazi dok svaka druga greška ne prolazi, ponovno pokretanje poslije `HOLD`-a. Baseline stanje poslije B1172 fixture slaže ručno iz git blobova izvora B1172, jer pravi B1172 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1172 mimo izvještaja {{CHAIN_REPORT}} i lanca digesta u repou (host se ne dira);
- ponašanje brisanja naloga sa stvarnim podacima i slanje e-pošte na produkciji;
- render IG slika na hostu (GD/Imagick verzije i izgled slajdova);
- prijavljene strane i POST tokovi (alat se ne prijavljuje).

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1173/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1173-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
