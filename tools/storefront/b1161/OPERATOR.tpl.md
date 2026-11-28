# B1161: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1160 (izvještaj 1127, 8641 fajl, 602 rute, `origin/main` 993e38fa) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajl ({{NEW}} novih, {{MOD}} izmijenjen), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Composer je na serveru već nadogradio Symfony pakete. Paket ne dira `vendor/`: pinuje novo stanje tih fajlova u lanac i usklađuje `composer.lock` sa ciljnim commitom.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1161-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1161-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1161-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1161-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1127-B1160-INSTALLER-*.md` sa `EXIT=0`, a stanje B1160 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije Composera niste ručno mijenjali ništa u `vendor/`. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1161-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajla na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje ostavlja `composer.lock` kakav je bio na početku instalacije i nikad ne dira `vendor/`.

## Izvještaj

Fajl se zove `<broj>-B1161-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se 1128, osim ako već postoji veći. Uspjeh je `B1161_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1161 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Ništa vidljivo. Symfony nadogradnja je već aktivna na serveru od trenutka kad je Composer završio. Instalater provjerava pinovane putanje u `vendor/` i zatim upisuje ciljni `composer.lock`, ili ga ostavlja ako je već ciljni.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1161_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: `composer.lock` je vraćen. Pošaljite izvještaj.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajl je instaliran, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Izvještaj ima `RECOVERY_NOTE` i blok komandi za ručno završavanje. Izvršite ga tačno kako je napisan.
6. Poslije `PASS` nikad ne pokrećete ponovo B1144 do B1161 ni njihova vraćanja.
