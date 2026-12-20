# B1185: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1185 primjenjuje na hostu izmjene iz PR 477, odnosno pravu IP adresu posjetioca iza Cloudflarea (izvor `origin/main` {{SRC8}}). Paket nosi {{FILES}} fajla u `apps/cms/current`: {{NEW}} novi i {{MOD}} izmijenjen. Novi je `config/trustedproxy.php` (Cloudflare opsezi), izmijenjen je `bootstrap/app.php` (vjeruje `X-Forwarded-For` i `X-Forwarded-Proto` samo od peera iz tih opsega, `X-Forwarded-Host` nikad). Stablo raste sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute ostaju {{ROUTES_AFTER}}, migracije ostaju 81. Nema brisanja, migracije, `vendor/`, `composer.lock` ni izmjene `.env`. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}).

**Composer se na hostu ne pokreće.** Instalater samo kopira bajtove iz paketa, svaki sa pinovanim SHA-256, i prije prve izmjene pravi privatnu kopiju svakog fajla koji mijenja.

**Ovaj paket ne nosi migraciju** (migracije: {{MIGRATIONS}}), ne dira bazu i ne pravi rezervnu kopiju baze.

**`.env` se ne mijenja.** Paket nosi jedan konfiguracioni fajl, `config/trustedproxy.php`; `TRUSTED_PROXIES_EXTRA` se ne postavlja (dodatne opsege po potrebi upisuje vlasnik, ručno).

**MCP pisanje i sinhronizacija oglasa ostaju kakvi jesu.** Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED`, ne piše u `.env` i ne izdaje nijedan token.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1185-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1185-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1185-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1185-operator.zip.sha256
   ```

2. B1184 mora biti instaliran. Mora da postoji tačno jedan izvještaj `1156-B1184-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS`. SHA-256 tog izvještaja nije ugrađen u paket: instalater čita sam izvještaj, uzima iz njega id stanja B1184 i traži da živo stanje `~/.ald1n-b1184-state` nosi isti id sa `INSTALLED_PASS`. Zbir izvještaja koji je pročitan ispisuje se u izvještaju B1185; uporedite ga sa svojim primjerkom. Raniji izvještaji (1146, 1147, 1152, 1153, 1154 i stariji) su poznati i ne smetaju. Ako izvještaj fali, ima ih dva ili stanje ne odgovara, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1184: stablo {{TREE_BEFORE}} fajlova, 615 ruta, 81 migracija, svaki fajl koji se mijenja na tačnom digestu. Svako drugo stanje je `HOLD`, a `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu. B1185 ima svoj prostor `~/.ald1n-b1185-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava i daje `HOLD`. Ako keš postoji, prije pokretanja izvršite `php artisan config:clear` u `~/ald1n-project/apps/cms/current`.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1185-operator.zip.sha256
unzip -o /home/icaffeco/b1185-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1185-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1185-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1185-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt i uklanja {{NEW}} nova fajla.

## Izvještaj

Fajl se zove `<broj>-B1185-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1156 od B1184), osim ako već postoji veći. Uspjeh je `B1185_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. U izvještaju provjerite:

- `NO_MIGRATIONS_IN_THIS_PAYLOAD` (nema migracije ni rezervne kopije baze);
- `ROUTES_CHECK`: broj ruta je {{ROUTES_AFTER}}, nijedna nova ruta;
- `PUBLIC_HTTP_SMOKES`: `/up`, `/login`, `/pravne-informacije`, `/katalog` i `/brisanje-naloga` vraćaju 200, `/mcp` bez tokena vraća 401 (404 ako je MCP na hostu isključen; nikad 200), a red `/up with a forged X-Forwarded-For` mora biti `PASS` u oba stanja (isti odgovor kao običan `/up`);
- `BOOT_PROOF` (prije izmjene `bootstrap/app.php`) i `TRUST_PROXIES_ACCEPTANCE` (poslije): svih pet činjenica `true` (Cloudflare IPv4 i IPv6 peer pokazuju prosljeđenu adresu, peer van opsega je ne može lažirati, `X-Forwarded-Host` se ne prihvata, nema džokera u listi);
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## OPcache i red upisa

Fajlovi se prvo pripreme u privatnim privremenim fajlovima uz `php -l` i provjeru digesta, a zatim se upisuju po grupama: A je novi `config/trustedproxy.php` (bez dejstva dok ga niko ne čita), E je `bootstrap/app.php`. Prije grupe E instalater izvodi CLI provjeru novog fajla (bez web provjere klasa: paket ne nosi nijednu PHP klasu). Odmah poslije grupe E provjerava `/up` i `/katalog` sa kratkim rokom, pa čeka reviziju OPcache-a, proba da li radnici vide nove bajtove i provjerava `/up` i `/login`. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Ako provjera padne, svi fajlovi se vraćaju automatski. Posljednji korak je `queue:restart`, da radnici reda učitaju novi kod.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1185 na produkciji nije izmjereno; paket ima {{FILES}} fajla u dvije grupe.

## Šta se mijenja za korisnike

Prodavnica i administracija ostaju kakve jesu. Aplikacija od sada kao adresu posjetioca uzima prvu nepovjerenu adresu iz `X-Forwarded-For` kad zahtjev stiže preko Cloudflarea, pa sve što se vezuje za IP adresu (zapisi i ograničenja po adresi) vidi posjetioca, a ne Cloudflare server. Poznati rizici redoslijeda: {{HAZARDS}}

## Poslije instalacije

Provjerite naslovnu, katalog, prijavu i administraciju. Lista Cloudflare opsega u `config/trustedproxy.php` je statična; ako Cloudflare objavi nove opsege na `https://www.cloudflare.com/ips-v4` ili `https://www.cloudflare.com/ips-v6`, treba je dopuniti novim izdanjem.

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1185_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `CONFIG_CACHE_PRESENT` znači da treba `php artisan config:clear`. Uzrok `B1184_REPORT1156_MISSING` znači da B1184 nije instaliran ili izvještaj 1156 nije u `docs/operations`.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je nastala poslije prvog upisa, fajlovi su vraćeni na stanje poslije B1184, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1185_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1184, vraćanja B1144 do B1184, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1185 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
