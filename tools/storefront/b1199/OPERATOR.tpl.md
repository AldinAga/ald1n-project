# B1199: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1199 primjenjuje na hostu jednu izmjenu (izvor `origin/main` {{SRC8}}): PR 545 (naslovni slajd zadržava glavnu fotografiju: `ig:slides` pravi umanjenu kopiju za prikaz kada je original prevelik za crtanje). Paket nosi {{FILES}} fajlova u `apps/cms/current`, svi su izmjene postojećih (među njima `config/ig_slides.php`, sa pinovanim digestom; u njemu je promijenjen samo komentar). Stablo ostaje {{TREE}} fajlova, rute ostaju {{ROUTES_AFTER}}, migracije ostaju 81. Nema novih ni obrisanih fajlova, ruta, migracije, `vendor/`, `composer.*`, izmjene `bootstrap/` ni `.env`. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}).

**Composer se na hostu ne pokreće.** Instalater samo kopira bajtove iz paketa, svaki sa pinovanim SHA-256, i prije prve izmjene pravi privatnu kopiju svakog fajla koji mijenja.

**Ovaj paket ne nosi migraciju** (migracije: {{MIGRATIONS}}), ne dira bazu i ne pravi rezervnu kopiju baze.

**`.env` se ne mijenja.** Jedini konfiguracioni fajl u paketu je `config/ig_slides.php`.

**MCP pisanje i sinhronizacija oglasa ostaju kakvi jesu.** Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED`, ne piše u `.env` i ne izdaje nijedan token.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1199-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1199-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1199-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1199-operator.zip.sha256
   ```

2. B1198 mora biti instaliran. Mora da postoji tačno jedan izvještaj `1172-B1198-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS`. SHA-256 tog izvještaja nije ugrađen u paket: instalater čita sam izvještaj, uzima iz njega id stanja B1198 i traži da živo stanje `~/.ald1n-b1198-state` nosi isti id sa `INSTALLED_PASS`. Zbir pročitanog izvještaja ispisuje se u izvještaju B1199; uporedite ga sa svojim primjerkom. Raniji izvještaji ne smetaju. Ako izvještaj fali, ima ih dva ili stanje ne odgovara, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1198: stablo {{TREE_BEFORE}} fajlova, {{ROUTES_AFTER}} rute, 81 migracija, svi fajlovi koji se mijenjaju na tačnom digestu. Svako drugo stanje je `HOLD`, a `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu. B1199 ima svoj prostor `~/.ald1n-b1199-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i daje `HOLD`. Ako keš postoji, prije pokretanja izvršite `php artisan config:clear` u `~/ald1n-project/apps/cms/current`. Isto važi za keš ruta.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1199-operator.zip.sha256
unzip -o /home/icaffeco/b1199-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1199-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1199-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1199-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt. Umanjene kopije fotografija koje je `ig:slides` u međuvremenu napravio ostaju na disku; to su keš fajlovi i stari kod ih smije koristiti.

## Izvještaj

Fajl se zove `<broj>-B1199-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji poznati je 1172 od B1198), osim ako već postoji veći. Uspjeh je `B1199_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U izvještaju provjerite:

- `NO_MIGRATIONS_IN_THIS_PAYLOAD` (nema migracije ni rezervne kopije baze);
- `ROUTES_CHECK`: broj ruta je {{ROUTES_AFTER}} (nepromijenjeno);
- `PUBLIC_HTTP_SMOKES`: `/up`, `/login`, `/pravne-informacije`, `/katalog` i `/brisanje-naloga` vraćaju 200, `/mcp` bez tokena vraća 401 (404 ako je MCP na hostu isključen; nikad 200);
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## OPcache i red upisa

Grupa je jedna, B (biblioteke i konfiguracija). Fajlovi se upisuju jedan po jedan: instalater svaki prvo napiše u privremeni fajl i provjeri SHA-256. Ako provjera padne, instalater vraća fajlove; odgovor 429 se ne računa kao pad. Posljednji korak je `queue:restart`, da radnici reda učitaju novi kod.

Na hostu se dokazuju bajtovi (SHA-256 svakog fajla i stablo) i markeri u instaliranim fajlovima. Ponašanje slajda pokrivaju CMS testovi iz PR 545; instalater ga ne provjerava. Provjera galerije (`app:product-media-doctor`) ne zaustavlja instalaciju kada je jedini problem da najnovijoj javnoj slici nedostaje fajl; u izvještaju tada stoji `A_PRODUCT_IMAGE_HAS_NO_FILE_NOT_A_BLOCKER`. Sve ostale greške galerije i dalje daju `HOLD`.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1199 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Raspored (`ig:slides --all`, svakih 10 minuta) od sada pravi umanjenu kopiju za prikaz svake fotografije koja je prevelika za crtanje, pa takva glavna fotografija ostaje na naslovnom slajdu. Prvo pokretanje može trajati duže, a dok ono traje `--rollback` čeka: instalater traži da nijedan `artisan` proces ne radi. Poznati rizici redoslijeda: {{HAZARDS}}

## Poslije instalacije

Na `/admin/catalog/photo-check` (vidi ga samo prijavljen administrator) glavna fotografija koja ni s kopijom ne može na slajd dobija upozorenje `Glavna fotografija ne može na slajd`.

Prijavite se, otvorite katalog i jedan artikal i provjerite naslovnu sliku. Ručno crtanje nije dio instalatera. Ako ga želite odmah, u `~/ald1n-project/apps/cms/current` pokrenite `artisan ig:slides --all` PHP binarnim fajlom kojim radi cron (ne drugim `php` iz terminala), pa u posljednjoj liniji provjerite `IG_SLIDES_FAILED=0` i `MAX_MS` (najsporiji slide u milisekundama). Linije `has no display copy` imenuju fotografije čija kopija nije napravljena.

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1199_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `CONFIG_CACHE_PRESENT` znači da treba `php artisan config:clear`. Uzrok `B1198_REPORT1172_MISSING` znači da B1198 nije instaliran ili izvještaj 1172 nije u `docs/operations`.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je nastala poslije prvog upisa, fajlovi su vraćeni na stanje poslije B1198, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1199_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1198, vraćanja B1144 do B1198, niti Composer, dok vlasnik to ne odobri. Na hostu se `composer install` ne pokreće ni tada bez novog pina. `--rollback` za B1199 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
