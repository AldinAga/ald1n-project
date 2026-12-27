# B1195: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1195 primjenjuje na hostu PR 524 (izvor `origin/main` {{SRC8}}): vrijeme uplate i isporuke koje aplikacije šalju u UTC upisuje se u vremenskoj zoni aplikacije. Paket nosi {{FILES}} izmijenjena fajla u `apps/cms/current` (`app/Services/OrderPaymentService.php` i `app/Services/OrderWorkflowService.php`). Stablo ostaje {{TREE}} fajlova, rute ostaju {{ROUTES_AFTER}}, migracije ostaju 81. Nema novog fajla, brisanja, migracije, `vendor/`, `composer.lock`, izmjene `config/` ni `bootstrap/` i izmjene `.env`. Već upisani redovi se ne mijenjaju. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}).

**Composer se na hostu ne pokreće.** Instalater samo kopira bajtove iz paketa, svaki sa pinovanim SHA-256, i prije prve izmjene pravi privatnu kopiju svakog fajla koji mijenja.

**Ovaj paket ne nosi migraciju** (migracije: {{MIGRATIONS}}), ne dira bazu i ne pravi rezervnu kopiju baze.

**`.env` se ne mijenja.** Paket ne nosi nijedan konfiguracioni fajl.

**MCP pisanje i sinhronizacija oglasa ostaju kakvi jesu.** Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED`, ne piše u `.env` i ne izdaje nijedan token.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1195-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1195-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1195-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1195-operator.zip.sha256
   ```

2. B1194 mora biti instaliran. Mora da postoji tačno jedan izvještaj `1167-B1194-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS`. SHA-256 tog izvještaja nije ugrađen u paket: instalater čita sam izvještaj, uzima iz njega id stanja B1194 i traži da živo stanje `~/.ald1n-b1194-state` nosi isti id sa `INSTALLED_PASS`. Zbir izvještaja koji je pročitan ispisuje se u izvještaju B1195; uporedite ga sa svojim primjerkom. Raniji izvještaji su poznati i ne smetaju. Ako izvještaj fali, ima ih dva ili stanje ne odgovara, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1194: stablo {{TREE_BEFORE}} fajlova, 623 rute, 81 migracija, oba fajla koja se mijenjaju na tačnom digestu. Svako drugo stanje je `HOLD`, a `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu. B1195 ima svoj prostor `~/.ald1n-b1195-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i daje `HOLD`. Ako keš postoji, prije pokretanja izvršite `php artisan config:clear` u `~/ald1n-project/apps/cms/current`. Isto važi za keš ruta.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1195-operator.zip.sha256
unzip -o /home/icaffeco/b1195-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1195-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1195-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1195-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjena fajla bajt po bajt.

## Izvještaj

Fajl se zove `<broj>-B1195-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1167 od B1194), osim ako već postoji veći. Uspjeh je `B1195_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U izvještaju provjerite:

- `NO_MIGRATIONS_IN_THIS_PAYLOAD` (nema migracije ni rezervne kopije baze);
- `ROUTES_CHECK`: broj ruta je {{ROUTES_AFTER}}, isti kao prije;
- `PUBLIC_HTTP_SMOKES`: `/up`, `/login`, `/pravne-informacije`, `/katalog` i `/brisanje-naloga` vraćaju 200, `/mcp` bez tokena vraća 401 (404 ako je MCP na hostu isključen; nikad 200);
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## OPcache i red upisa

Fajlovi se upisuju jedan po jedan (grupa B): instalater svaki prvo napiše u privremeni fajl, provjeri SHA-256, zadrži mod i grupu i njime zamijeni stari. `php -l` se na hostu za ova dva fajla ne pokreće. Poslije upisa slijedi provjera: `/up`, `/login` i `/pravne-informacije` moraju vratiti 200, uz uključenu prodavnicu i `/katalog` i prvi proizvod, a `GET /tema` 405; svaki zahtjev ima rok 25 s. Ako provjera padne, instalater čeka puni hold i ponavlja je jednom. Tek drugi pad vraća fajlove; odgovor 429 se ne računa kao pad. Zatim poništava OPcache za ta dva fajla i web probom provjerava koje bajtove radnici čitaju. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, čeka 20 s i ponavlja je najviše 10 puta (oko 200 s). Posljednji korak je `queue:restart`, da radnici reda učitaju novi kod.

Na hostu se dokazuju bajtovi (SHA-256 oba fajla i stablo) i markeri u instaliranim fajlovima. Ponašanje, to jest upis vremena u lokalnoj zoni, pokrivaju CMS testovi iz PR 524; instalater ga ne provjerava.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1195 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Nove uplate i isporuke unesene iz aplikacija imaju tačno lokalno vrijeme. Ranije upisani redovi ostaju kakvi su. Poznati rizici redoslijeda: {{HAZARDS}}

## Poslije instalacije

Prijavite se, evidentirajte ili otvorite jednu uplatu i jednu isporuku iz aplikacije i provjerite da je vrijeme lokalno.

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1195_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `CONFIG_CACHE_PRESENT` znači da treba `php artisan config:clear`. Uzrok `B1194_REPORT1167_MISSING` znači da B1194 nije instaliran ili izvještaj 1167 nije u `docs/operations`.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je nastala poslije prvog upisa, fajlovi su vraćeni na stanje poslije B1194, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1195_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1194, vraćanja B1144 do B1194, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1195 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
