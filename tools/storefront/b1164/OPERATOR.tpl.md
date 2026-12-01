# B1164: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1161 (izvještaj 1128, 8666 fajlova, 602 rute, `origin/main` fffd817f) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Mijenjaju se modeli, nekoliko servisa, `bin/static-check.php` i admin CSS (PR 285 i 289). `vendor/`, `config/` i `composer.lock` ostaju kakvi jesu.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1164-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1164-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1164-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1164-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1128-B1161-INSTALLER-*.md` sa `EXIT=0`, a stanje B1161 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1161 niste ručno mijenjali ništa u `vendor/` ni u `apps/cms/current`. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1164-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajlova na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1161 i nikad ne dira `vendor/`.

## Izvještaj

Fajl se zove `<broj>-B1164-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se 1130 (izvještaj 1129 je B1162 HOLD), osim ako već postoji veći. Uspjeh je `B1164_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## B1162 i restart OPcache-a

B1162 (isti paket) je vraćen, izvještaj 1129 (`HOLD_ROLLBACK_INCOMPLETE`): proba je dobila `OVERLAY_OPCACHE_STATUS_UNAVAILABLE`, najvjerovatnije zbog restarta OPcache-a na čekanju. B1164 tada vidi `OVERLAY_OPCACHE_RESTARTING`, čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Status `false` ili OPcache koji nije učitan i dalje vraćaju fajlove bez čekanja. Stanje B1162 se prihvata u bilo kojoj fazi dok su svi fajlovi bajtovi iz B1161 i dok B1162 ne radi; izvještaj 1129 nije obavezan.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1164 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Ništa vidljivo. Uklonjene su mrtve relacije u modelima i neiskorišćeni stilovi admin panela. Admin CSS dobija novi `?v=`, pa keš Cloudflare-a ne treba čistiti.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1164_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1161. Pošaljite izvještaj.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Izvještaj ima `RECOVERY_NOTE` i blok komandi za ručno završavanje. Izvršite ga tačno kako je napisan.
6. Poslije `PASS` nikad ne pokrećete ponovo B1144 do B1164 ni njihova vraćanja. To važi i za B1162 instalater i njegov `--rollback`: vratio bi istih {{FILES}} fajlova na stanje iz B1161.
