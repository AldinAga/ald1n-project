# B1173: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1173 donosi tri spojena PR-a (izvor `origin/main` {{SRC8}}): brisanje naloga iz administracije (PR 390), popravku registracije passkey-a pri obnovi (PR 392) i drugu verziju IG slajdova (PR 393), sa {{FILES}} fajlova: {{NEW}} novih i {{MOD}} izmijenjenih. Stablo ide sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute ostaju {{ROUTES_AFTER}}. Nema migracija, nema brisanja, `vendor/`, `composer.lock` i `.env` ostaju kako jesu. Jedan novi config fajl je `config/account_deletion.php`, a `config/ig_slides.php` se zamjenjuje. MCP (PR 391) nije u ovom paketu. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1173-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1173-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1173-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1173-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1143-B1172-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Izvještaji 1141 i 1142 (B1171, bez instalacije) nisu uslov i ne smetaju. Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1172: stablo 8706 fajlova, 604 rute, feed za trazimnudim usvojen kao osnovica. Svako drugo stanje je `HOLD`. B1173 ima svoj prostor `~/.ald1n-b1173-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Za vrijeme instalacije (oko 10 minuta) ne koristite prijavu pomoću passkey-a i ne koristite aplikaciju. Poznata passkey linija ne ruši instalaciju, ali svaka druga nova linija greške u logu da.
7. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava. Ako se keš kasnije pravi, to ide tek poslije ove instalacije.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1173-operator.zip.sha256
unzip -o /home/icaffeco/b1173-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1173-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1173-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1173-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt i briše {{NEW}} nova fajla i foldere koje je instalacija napravila.

## Izvještaj

Fajl se zove `<broj>-B1173-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1143 od B1172), osim ako već postoji veći. Uspjeh je `B1173_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U liniji `LARAVEL_LOG_SINCE_INSTALL` provjerite `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1173 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1173 na produkciji nije izmjereno; očekuje se oko 10 minuta.

## Šta se mijenja za korisnike

Administracija dobija izmijenjen tok brisanja naloga (rok mirovanja se čita iz `config/account_deletion.php`). Obnova passkey-a koristi popravljene opcije registracije. IG slajdovi dobijaju novu verziju renderera. Nema novih ruta.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1173_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje poslije B1172 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1173_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1172, vraćanja B1144 do B1172, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1173 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
