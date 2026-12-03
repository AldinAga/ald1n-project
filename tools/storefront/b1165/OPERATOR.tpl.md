# B1165: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1164 (izvještaj 1132, 8667 fajlova, 602 rute, `origin/main` 1d4e2d2a) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Šalju se bezbjednosne izmjene PR 305 do 308 i PR 315 (CSV izvozi, dokazi uplate i isporuke, portal kupaca, rasporedi izvještaja) i dva config fajla iz PR 297: `config/database.php` i `config/release.php`. Ta dva fajla idu sa pinovanim digestima: instalater ih mijenja samo ako na serveru imaju tačno bajtove koje B1164 nije dirao. Ostatak `config/`, `vendor/`, `composer.json` i `composer.lock` ostaju kakvi jesu.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1165-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1165-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1165-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1165-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1132-B1164-INSTALLER-*.md` sa `EXIT=0`, a stanje B1164 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene. Dok izvještaj 1132 nije arhiviran i njegovi pinovi nisu upisani, paket uvijek staje sa `B1164_REPORT_PINS_NOT_FILLED_IN` i ništa ne mijenja.
3. Poslije B1164 niste ručno mijenjali ništa u `vendor/`, `config/` ni u `apps/cms/current`. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1165-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajlova na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1164 (novi fajlovi se brišu, oba config fajla dobijaju stare bajtove) i nikad ne dira `vendor/`.

## Izvještaj

Fajl se zove `<broj>-B1165-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1132 od B1164), osim ako već postoji veći. Uspjeh je `B1165_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1165 prihvata samo to stanje ili stanje koje ne postoji; svaka druga faza B1162 je `HOLD` bez izmjena. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Proba radi na pet mjesta, pa prozor do rezervne kopije računa 1000 s čekanja. Status `false` ili OPcache koji nije učitan i dalje vraćaju fajlove bez čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1165 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

CSV izvozi više ne mogu da nose formule, ekstenzija dokaza uplate i isporuke se određuje iz sadržaja fajla, portal kupaca poštuje opseg dobavljača, a rasporede izvještaja vidi i šalje samo njihov kreator. Poslije instalacije `app:release-check` više nema `legacy` i `release_integrity` provjere, a `legacy` konekcija više ne postoji.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1165_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1164. Pošaljite izvještaj.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Izvještaj ima `RECOVERY_NOTE` i blok komandi za ručno završavanje. Izvršite ga tačno kako je napisan.
6. Poslije `PASS` nikad ne pokrećete ponovo B1144 do B1165 ni njihova vraćanja. To važi i za B1162, B1163 i B1164 instalater i njihov `--rollback`.
