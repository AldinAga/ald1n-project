# B1174: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1174 donosi MCP server, prvu fazu (PR 391, izvor `origin/main` {{SRC8}}), sa {{FILES}} fajlova: {{NEW}} novih i {{MOD}} izmijenjen (`bootstrap/app.php`, koji učitava `routes/mcp.php`). Stablo ide sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute sa 604 na {{ROUTES_AFTER}} (`POST /mcp` i `GET /mcp`, koji odgovara sa 405). Nema migracija, nema brisanja, `vendor/`, `composer.lock` i `.env` ostaju kako jesu. Jedan novi config fajl je `config/mcp.php`. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

**Instalacija ne uključuje MCP.** Instalater ne postavlja `MCP_ENABLED` i ne dira `.env`. Dok vlasnik sam ne uključi prekidač (odjeljak "Uključivanje MCP-a"), adresa `/mcp` odgovara sa 404.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1174-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1174-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1174-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1174-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1144-B1173-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Izvještaji 1141 i 1142 (B1171, bez instalacije) nisu uslov i ne smetaju. Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1173: stablo 8708 fajlova, 604 rute, feed za trazimnudim usvojen kao osnovica, `bootstrap/app.php` na pinovanom bajtu iz B1155. Svako drugo stanje je `HOLD`. B1174 ima svoj prostor `~/.ald1n-b1174-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Za vrijeme instalacije (oko 10 minuta) ne koristite prijavu pomoću passkey-a i ne koristite aplikaciju. Poznata passkey linija ne ruši instalaciju, ali svaka druga nova linija greške u logu da.
7. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava. Keš se pravi tek poslije instalacije (vidi "Uključivanje MCP-a").

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1174-operator.zip.sha256
unzip -o /home/icaffeco/b1174-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1174-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1174-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1174-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjen fajl (`bootstrap/app.php`) bajt po bajt i briše {{NEW}} nova fajla i foldere koje je instalacija napravila.

## Izvještaj

Fajl se zove `<broj>-B1174-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1144 od B1173), osim ako već postoji veći. Uspjeh je `B1174_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U liniji `LARAVEL_LOG_SINCE_INSTALL` provjerite `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1174 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1174 na produkciji nije izmjereno; očekuje se oko 10 minuta.

## Šta se mijenja za korisnike

Ništa vidljivo. Za sajt i administraciju ne mijenja se nijedna strana. Dodaje se samo adresa `/mcp` za Claude klijent, i ona je zatvorena (404) dok vlasnik ne uključi prekidač.

## Uključivanje MCP-a (tek poslije uspješne instalacije, radi vlasnik)

Ovo instalater ne radi. Koraci su vaši i idu tek kad izvještaj kaže `PASS` i kad ste otvorili naslovnu, katalog, prijavu i administraciju.

1. U `.env` aplikacije dodajte liniju `MCP_ENABLED=true`. Fajl mijenjate sami.
2. U folderu aplikacije (`apps/cms/current`) napravite token za svoj nalog:

   ```
   php artisan mcp:token <e-mail> --label=desktop
   ```

   Token se ispiše samo jednom. Ne šaljite ga nikome osim u Claude klijent, i ne stavljajte ga u poruke, tikete ni repozitorij.
3. Osvježite keš konfiguracije da prekidač stupi na snagu:

   ```
   php artisan config:cache
   ```

4. U Claude klijentu dodajte server na adresu `https://cms.ald1n.com/mcp`, sa zaglavljem `Authorization: Bearer <token>`.
5. Opoziv: `php artisan mcp:revoke --id=<id tokena>`, `php artisan mcp:revoke --email=<e-mail>` ili `php artisan mcp:revoke --all`. Isključivanje cijelog MCP-a: uklonite `MCP_ENABLED=true` (ili ga postavite na `false`) i ponovo pokrenite `php artisan config:cache`.

Dvije stvari koje morate znati:

- Poslije `php artisan config:cache` postoji `bootstrap/cache/config.php`, a preflight ovog instalatera ga tretira kao razlog za `HOLD`. Zato B1174 (i njegovo `--rollback`) pokrećete prije keša ili tek pošto ga uklonite sa `php artisan config:clear`.
- Preko MCP-a podaci iz CMS-a, uključujući lične podatke kupaca, idu AI dobavljaču. To je odluka vlasnika; pravno nije provjereno.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Adresa `https://cms.ald1n.com/mcp` mora da odgovori sa 404 dok `MCP_ENABLED` nije `true`. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1174_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje poslije B1173 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1174_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1173, vraćanja B1144 do B1173, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1174 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
