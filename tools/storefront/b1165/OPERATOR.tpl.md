# B1165: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1163 (izvještaj 1131, 8666 fajlova, 602 rute, `origin/main` 0958f2f2; B1162 je vraćen, izvještaji 1129 i 1130) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Mijenjaju se četiri komande, `AppServiceProvider`, `SystemHealthService`, `bin/static-check.php` i prikazi, a dodaje se `layouts/partials/theme-bootstrap.blade.php` (PR 293, 294, 296, 297 i 298). `vendor/`, `config/` i `composer.lock` ostaju kakvi jesu.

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

2. Mora da postoji tačno jedan izvještaj `1131-B1163-INSTALLER-*.md` sa `EXIT=0`, stanje B1163 mora biti `INSTALLED_PASS`, a stanje B1162 `ROLLED_BACK` (ili ga nema) (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1163 niste ručno mijenjali ništa u `vendor/` ni u `apps/cms/current`. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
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

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1163 (novi partial se briše) i nikad ne dira `vendor/`.

## Izvještaj

Fajl se zove `<broj>-B1165-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1131 od B1163), osim ako već postoji veći. Uspjeh je `B1165_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1165 prihvata samo to stanje ili stanje koje ne postoji; svaka druga faza B1162 je `HOLD` bez izmjena. Izvještaji 1129 i 1130 nisu obavezni, a ako postoje moraju završiti sa `HOLD...`. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Proba radi na pet mjesta, pa prozor do rezervne kopije računa 1000 s čekanja. Status `false` ili OPcache koji nije učitan i dalje vraćaju fajlove bez čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1165 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Tema (svijetla ili tamna) se postavlja prije prvog crtanja strane, pa nema treptanja. Ostalo nije vidljivo: legacy provjere su uklonjene iz komandi i iz stranice zdravlja sistema.

## Poznata ograničenja

`config/database.php` i `config/release.php` ostaju stari, a legacy komande ostaju na serveru kao siročad. Stari `legacy:check` zato prijavljuje `FAIL legacy SQL guard`, pa `app:release-check` u profilima `full`, `rc` i `stable` tu jednu provjeru prijavljuje kao neuspjeh dok se `config/` ne isporuči posebnim paketom. Legacy sesija ostaje read-only. `app:deployment-check --strict-legacy-grants` i dalje radi (opcija se ignoriše).

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1165_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1163. Pošaljite izvještaj.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Izvještaj ima `RECOVERY_NOTE` i blok komandi za ručno završavanje. Izvršite ga tačno kako je napisan.
6. Poslije `PASS` nikad ne pokrećete ponovo B1144 do B1165 ni njihova vraćanja. To važi i za B1162 i B1163 instalater i njihov `--rollback`.
