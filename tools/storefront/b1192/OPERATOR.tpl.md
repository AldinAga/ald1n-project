# B1192: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1192 primjenjuje na hostu PR 507 do PR 510 (izvor `origin/main` {{SRC8}}): javni Meta katalog feed (`GET /feed/meta-catalog.csv`), novu pozadinu i znak na stranicama prijave, novi `robots.txt` i izmjene izgleda u administraciji. Paket nosi {{FILES}} fajlova u `apps/cms/current` ({{MOD}} izmijenjenih i {{NEW}} novih). Stablo ide sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute idu na {{ROUTES_AFTER}}, migracije ostaju 81. Nema brisanja, migracije, `vendor/`, `composer.lock`, izmjene `config/` ni `bootstrap/` i izmjene `.env`. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}).

**Composer se na hostu ne pokreće.** Instalater samo kopira bajtove iz paketa, svaki sa pinovanim SHA-256, i prije prve izmjene pravi privatnu kopiju svakog fajla koji mijenja.

**Ovaj paket ne nosi migraciju** (migracije: {{MIGRATIONS}}), ne dira bazu i ne pravi rezervnu kopiju baze.

**`.env` se ne mijenja.** Paket ne nosi nijedan konfiguracioni fajl.

**MCP pisanje i sinhronizacija oglasa ostaju kakvi jesu.** Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED`, ne piše u `.env` i ne izdaje nijedan token.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1192-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1192-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1192-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1192-operator.zip.sha256
   ```

2. B1191 mora biti instaliran. Mora da postoji tačno jedan izvještaj `1164-B1191-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS`. SHA-256 tog izvještaja nije ugrađen u paket: instalater čita sam izvještaj, uzima iz njega id stanja B1191 i traži da živo stanje `~/.ald1n-b1191-state` nosi isti id sa `INSTALLED_PASS`. Zbir izvještaja koji je pročitan ispisuje se u izvještaju B1192; uporedite ga sa svojim primjerkom. Raniji izvještaji (1146, 1147, 1152, 1153, 1154 i stariji) su poznati i ne smetaju. Ako izvještaj fali, ima ih dva ili stanje ne odgovara, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1191: stablo {{TREE_BEFORE}} fajlova, 620 ruta, 81 migracija, svaki fajl koji se mijenja na tačnom digestu. Svako drugo stanje je `HOLD`, a `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu. B1192 ima svoj prostor `~/.ald1n-b1192-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i daje `HOLD`. Ako keš postoji, prije pokretanja izvršite `php artisan config:clear` u `~/ald1n-project/apps/cms/current`. Isto važi za keš ruta.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1192-operator.zip.sha256
unzip -o /home/icaffeco/b1192-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1192-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1192-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1192-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt i briše {{NEW}} novih.

## Izvještaj

Fajl se zove `<broj>-B1192-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1164 od B1191), osim ako već postoji veći. Uspjeh je `B1192_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U izvještaju provjerite:

- `NO_MIGRATIONS_IN_THIS_PAYLOAD` (nema migracije ni rezervne kopije baze);
- `ROUTES_CHECK`: broj ruta je {{ROUTES_AFTER}} (dvije nove web rute);
- `ADMIN_STYLESHEET`: sva tri stylesheeta `PASS` (200, `text/css`, bajtovi iz paketa), među njima `ald1n-live-bg.css`;
- `BRAND_MARK_SVG`: `PASS` (200, `image/svg+xml`, bajtovi iz paketa); `/login` mora sadržavati novi stylesheet;
- `META_CATALOG_FEED`: `PASS` (200 `text/csv` kada je prodavnica otvorena, inače 404). Feed odgovara 503 ako ima više od 500 artikala ili artikal u RSD bez kursa za EUR; tada instalater vraća fajlove;
- `ROBOTS_TXT_ON_DISK`: `PASS`; `ROBOTS_TXT_HTTP` je samo informacija, jer Cloudflare može držati staru kopiju;
- `PUBLIC_IMAGE_ROUTE` i `PUBLIC_IMAGE_ROUTE_IF_NONE_MATCH`: oba `PASS` poslije upisa (200 sa ETag-om, pa 304); ako nema slike na stranici, red je `INFO` i sliku provjerite ručno;
- `PUBLIC_HTTP_SMOKES`: `/up`, `/login`, `/pravne-informacije`, `/katalog` i `/brisanje-naloga` vraćaju 200, `/mcp` bez tokena vraća 401 (404 ako je MCP na hostu isključen; nikad 200), a red `/up with a forged X-Forwarded-For` mora biti `PASS` u oba stanja (isti odgovor kao običan `/up`);
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## OPcache i red upisa

Fajlovi se prvo pripreme u privatnim privremenim fajlovima uz `php -l` i provjeru digesta, a zatim se upisuju po grupama: A (novi fajlovi), B (biblioteke), C (kontroleri i fajlovi iz `public/`), E (`routes/web.php`) i F (viewovi). Prije grupe E web proba potvrđuje učitavanje 7 PHP klasa, a prije grupe F stylesheete. Poslije svake grupe instalater čeka reviziju OPcache-a, proba da li radnici vide nove bajtove i provjerava `/up` i `/login`. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Ako provjera padne, svi fajlovi se vraćaju automatski. Posljednji korak je `queue:restart`, da radnici reda učitaju novi kod.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1192 na produkciji nije izmjereno; paket ima {{FILES}} fajlova u pet grupa.

## Šta se mijenja za korisnike

Stranice prijave dobijaju novu pozadinu i znak, a prodavnica javni feed za Meta katalog. CSS i JS nose `?v=` po vremenu izmjene fajla, pa preglednik uzima nove. Poznati rizici redoslijeda: {{HAZARDS}}

## Poslije instalacije

Provjerite naslovnu, katalog, dodavanje u korpu, stranicu artikla, prijavu i administraciju.

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1192_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `CONFIG_CACHE_PRESENT` znači da treba `php artisan config:clear`. Uzrok `B1191_REPORT1164_MISSING` znači da B1191 nije instaliran ili izvještaj 1164 nije u `docs/operations`.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je nastala poslije prvog upisa, fajlovi su vraćeni na stanje poslije B1191, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1192_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1191, vraćanja B1144 do B1191, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1192 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
