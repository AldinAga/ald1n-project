# B1175: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

B1175 donosi sve UX izmjene koje su ušle u `main` poslije B1174 (PR 398 do 423, izvor `origin/main` {{SRC8}}), sa {{FILES}} fajlova: {{NEW}} novih i {{MOD}} izmijenjenih. Stablo ide sa {{TREE_BEFORE}} na {{TREE}} fajlova, rute sa 606 na {{ROUTES_AFTER}}, migracije sa 80 na 81. Nema brisanja, `vendor/`, `composer.lock` i `.env` ostaju kako jesu. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

**Ovaj paket nosi migraciju.** Migracija {{MIGRATIONS}} dodaje jednu nullable kolonu `audit_logs.channel`. Pokreće se tek kad su svi fajlovi na mjestu, poslije svježe provjerene rezervne kopije baze, kao jedna naredba samo za taj fajl (`migrate --force --realpath --path=<fajl>`). Ako preduslovi ne stoje, rezultat je `HOLD` bez ijedne izmjene.

**Vraćanje ne briše kolonu.** `--rollback` i automatsko vraćanje vraćaju fajlove bajt po bajt, ali kolona `audit_logs.channel` ostaje u bazi (nullable, samo dodaje, stari kod je ne koristi). Ostaje i fajl migracije. Izvještaj tada kaže `PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD` ili `HOLD_ROLLED_BACK_SCHEMA_AHEAD`, a sljedeće pokretanje ovog instalatera daje `HOLD_SCHEMA_AHEAD` i ništa ne mijenja. Za novi pokušaj treba novi instalater.

Poznata passkey linija (`ERROR`, poruka `User authentication required.`, izuzetak `Webauthn\Exception\AuthenticatorResponseVerificationException`) se ne računa kao greška nego se broji posebno i ispisuje u izvještaju kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje znači neuspjeh i vraćanje fajlova.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1175-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1175-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1175-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1175-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1145-B1174-INSTALLER-*.md` sa `EXIT=0` i stanjem `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Izvještaji 1141 i 1142 (B1171, bez instalacije) nisu uslov i ne smetaju. Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Host je u stanju poslije B1174: stablo 8734 fajla, 606 ruta, 80 migracija, pet fajlova baseline-a na tačnim digestima. Svako drugo stanje je `HOLD`, uključujući kolonu `audit_logs.channel` ili red migracije koji već postoje. B1175 ima svoj prostor `~/.ald1n-b1175-state`.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom) i dok nijedna rezervna kopija nije u toku. Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. **Za vrijeme instalacije (oko 10 minuta) ne koristite aplikaciju**: ni administraciju, ni prijavu, ni passkey. Nove biblioteke upisuju `channel` u audit zapis prije nego što migracija doda kolonu, pa radnja koja piše audit zapis u tom kratkom razmaku može da padne. Javne strane rade.
7. Na hostu ne smije postojati keš konfiguracije (`bootstrap/cache/config.php`); preflight to provjerava.

## Komande (cPanel terminal, nalog `icaffeco`)

```
cd /home/icaffeco && sha256sum -c b1175-operator.zip.sha256
unzip -o /home/icaffeco/b1175-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1175-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1175-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1175-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća {{MOD}} izmijenjenih fajlova bajt po bajt i briše nove fajlove i foldere koje je instalacija napravila, osim fajla migracije. Kolona ostaje.

## Izvještaj

Fajl se zove `<broj>-B1175-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1145 od B1174), osim ako već postoji veći. Uspjeh je `B1175_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova, {{ROUTES_AFTER}} ruta i 81 migraciju. U izvještaju provjerite:

- `DB_BACKUP` (ključ rezervne kopije koja je provjerena prije migracije) i `MIGRATE` sa `rc` 0;
- `LARAVEL_LOG_SINCE_INSTALL`: `newErrorLines=0` (mora biti 0) i `knownPasskeyNoiseLines` (koliko je poznatih passkey linija bilo).

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1175 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`; u njega ulaze i rezervna kopija baze i migracija. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1175 na produkciji nije izmjereno; očekuje se oko 10 minuta.

## Šta se mijenja za korisnike

Tri nove administratorske strane (nenaplaćene uplate, povučeni korisnici, izmjena proizvoda u katalogu), zajednički rječnik akcija, nove komponente, stilovi i skripte u {{VIEWS}} provjerenih pogleda, i zapis izvora radnje u audit dnevnik.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Jedna radnja koja piše audit zapis (npr. izmjena napomene na narudžbi) mora da prođe bez greške. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1175_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom. `SCHEMA_ALREADY_AHEAD_BEFORE_THE_INSTALL_NOTHING_CHANGED` znači da kolona ili red migracije već postoje: ne pokrećite ponovo, pošaljite izvještaj.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: greška je bila prije migracije, fajlovi su vraćeni na stanje poslije B1174, baza nije dirnuta. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok `NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL`, pogledajte u izvještaju o kojoj liniji je riječ prije novog pokušaja.
4. `HOLD_ROLLED_BACK_SCHEMA_AHEAD`: migracija je već bila pokrenuta. Fajlovi su vraćeni, kolona `audit_logs.channel` i fajl migracije ostaju. Stari kod radi uz kolonu. Ne ponavljajte komandu (daje `HOLD_SCHEMA_AHEAD`), pošaljite izvještaj.
5. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
6. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan; kada ispiše `B1175_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom.
7. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
8. Prekid (pad sesije, `kill`) poslije početka migracije: ista komanda ide samo naprijed (`RESUMED_MIGRATION_FORWARD_ONLY`) i završava sa `PASS`.
9. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1174, vraćanja B1144 do B1174, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1175 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`); on vraća fajlove, a kolona ostaje.
