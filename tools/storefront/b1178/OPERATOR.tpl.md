# B1178: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1178 primjenjuje na hostu ažurirani `vendor/` iz PR 447 (izvor `origin/main` {{SRC8}}): Laravel framework v13.47.0, guzzle 7.18.0, psr7 2.13.8, promises 2.6.2, commonmark 2.10.12, carbon 3.15.2, phpdotenv v5.8.1, symfony/http-foundation i mime v8.2.1, result-type v1.2.0, phpoption 1.10.0 i novi paket symfony/polyfill-time v1.42.0. Paket nosi {{FILES}} fajlova: `composer.lock`, {{VENDOR_FILES}} fajlova iz `vendor/` ({{NEW}} novih, ostali izmijenjeni) u {{PACKAGES}} paketa i metapodatke `vendor/composer` (`autoload_classmap.php`, `autoload_psr4.php`, `autoload_static.php`, `installed.php`, `installed.json`). Stablo ide sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute ostaju {{ROUTES_AFTER}}, migracije ostaju 81. Nema brisanja, fajlova aplikacije, konfiguracije ni izmjene `.env`. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz bajtova koje je CI dobio komandom `composer install --no-dev --optimize-autoloader` nad zaključanim `composer.lock`.

**Composer se na hostu ne pokreće.** Instalater samo kopira bajtove iz paketa, svaki sa pinovanim SHA-256, i prije prve izmjene pravi privatnu kopiju svakog fajla koji mijenja.

**Ovaj paket ne nosi migraciju** (migracije: {{MIGRATIONS}}), ne dira bazu i ne pravi rezervnu kopiju baze.

**MCP pisanje ostaje isključeno.** Instalater ne postavlja `MCP_ENABLED` ni `MCP_WRITE_ENABLED` i ne piše u `.env`.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1178-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1178-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1178-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1178-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1149-B1177-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Raniji izvještaji 1146 (`HOLD`, ništa nije mijenjano) i 1147 (B1175, `PASS`) su poznati i ne smetaju, kao ni 1141 i 1142 (B1171, bez instalacije). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1177: stablo {{TREE_BEFORE}} fajlova, {{ROUTES_AFTER}} ruta, 81 migracija, svaki fajl koji se mijenja na tačnom digestu. Svako drugo stanje je `HOLD`, a `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu. B1178 ima svoj prostor `~/.ald1n-b1178-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i daje `HOLD`. Ako keš postoji, prije pokretanja izvršite `php artisan config:clear` u `~/ald1n-project/apps/cms/current`.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1178-operator.zip.sha256
unzip -o /home/icaffeco/b1178-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1178-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1178-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1178-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt (stari `vendor/`, stari `composer.lock`, stari metapodaci) i uklanja {{NEW}} novih fajlova i njihove nove foldere.

## Izvještaj

Fajl se zove `<broj>-B1178-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1149 od B1177), osim ako već postoji veći. Uspjeh je `B1178_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U izvještaju provjerite:

- `NO_MIGRATIONS_IN_THIS_PAYLOAD` (nema migracije ni rezervne kopije baze);
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## OPcache, metapodaci i red upisa

Fajlovi se prvo pripreme u privatnim privremenim fajlovima uz `php -l` i provjeru digesta, a zatim se upisuju jednom petljom po grupi: grupa A su novi fajlovi (nitko ih ne učitava dok metapodaci ne budu novi), grupa B su izmijenjeni fajlovi, `composer.lock` i na kraju metapodaci `vendor/composer` (`installed.json` posljednji). Nakon svake grupe instalater čeka reviziju OPcache-a, proba da li radnici vide nove bajtove i provjerava `/up` i `/login`. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Dok traje upis grupe B kratko je moguća mješavina starih i novih fajlova; ako provjera padne, svi fajlovi se vraćaju automatski. Posljednji korak je `queue:restart`, da radnici reda učitaju novi kod.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1178 na produkciji nije izmjereno; paket ima {{FILES}} fajlova (rezervna kopija i provjera svakog fajla traju duže nego kod ranijih paketa).

## Šta se mijenja za korisnike

Ništa vidljivo: radi se o održavanju zavisnosti (sigurnosne ispravke i ispravke grešaka u Laravelu, guzzle-u, carbonu i commonmarku). Provjereno pogleda: {{VIEWS}}.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1178_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `CONFIG_CACHE_PRESENT` znači da treba `php artisan config:clear`.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je nastala poslije prvog upisa, fajlovi su vraćeni na stanje poslije B1177, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1178_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1177, vraćanja B1144 do B1177, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1178 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
