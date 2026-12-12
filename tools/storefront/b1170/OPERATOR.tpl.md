# B1170: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1169 (izvještaj 1138, 8694 fajla, 602 rute, `origin/main` 3a082216) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Paket uvodi partnerski feed za trazimnudim.com: ruta `GET /feed/trazimnudim.json` sa popisom proizvoda, provjera tokena preko SHA-256 hasha i ograničenje 20 zahtjeva u minuti po IP adresi. Šalje se jedan config fajl, `config/services.php`, sa pinovanim digestom prije i poslije. Vendor se ne mijenja, `composer.lock` ostaje isti, a ostali `config/`, `composer.json` i `.env` se ne diraju. Instalater nikad ne dira `.env`.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1170-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1170-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1170-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1170-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1138-B1169-INSTALLER-*.md` sa `EXIT=0`, a stanje B1169 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1169 niste ručno mijenjali ništa u `vendor/`, `config/` ni u `apps/cms/current` i niste pokretali Composer. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).
6. Za vrijeme instalacije ne koristite prijavu passkey-em ni mobilnu aplikaciju. Passkey prijava upisuje u Laravel log poruku `User authentication required` (Webauthn), a instalater svaku novu liniju greške u logu računa kao neuspjeh (zbog toga je B1169 jednom morao da se vrati).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1170-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajlova na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1169 (dva nova fajla se brišu). Vraćanje ne dira `.env`: hash feeda koji ste već postavili ostaje u fajlu, a ruta feeda nestaje.

## Izvještaj

Fajl se zove `<broj>-B1170-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1138 od B1169), osim ako već postoji veći. Uspjeh je `B1170_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## Raspored i prvi prolaz isteka

Feed je poslije instalacije isključen: odgovara sa 404 dok vlasnik sam, preko SSH-a, ne postavi `AD_FEED_TRAZIMNUDIM_TOKEN_SHA256` (64 heksadecimalna znaka, SHA-256 tokena) u `.env`. Feed odgovara sa 404 i dok je prodavnica ISKLJUČENA (OFF). Instalater ne šalje zahtjev feedu sa tokenom, ne čita `.env` i ne ispisuje ni token ni hash; prijem samo čita rute, ograničenje i config ključ i dokazuje da bez hasha ruta vraća 404.

## Kako se piše

Za svaki fajl instalater piše privremeni fajl pored cilja, provjerava digest i PHP sintaksu, pa ga jednim preimenovanjem postavlja na mjesto, uz kopiju starog fajla. Prije grupa sa provjerom ide proba koja izbacuje iz OPcache-a sve skripte release stabla (`opcache_invalidate` po fajlu, nikad `opcache_reset`). Vraćanje radi isto obrnutim redom, a novi fajlovi se brišu. Ako je ijedan fajl stran (ni novi, ni stari bajtovi), vraćanje tog fajla ne počinje i izvještaj ga imenuje. Prekinuto vraćanje ista komanda nastavlja.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1170 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba: preflight, tri poslije instalacije (proba sa invalidacijom i dvije provjere svježine) i dvije na kraju vraćanja. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1170 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Partnerski feed je dostupan tek kad vlasnik postavi hash tokena i kad je prodavnica otvorena. Ostalo ostaje kako je bilo.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1170_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1169 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.**
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan. Blok za svaki stari fajl prvo obriše eventualni zaostali privremeni fajl, kopira staru kopiju pored cilja, postavi mod i grupu, provjeri sha256 kopije i tek onda je jednim `mv` preimenuje preko cilja, pa fajl nikad nije djelimično upisan. Prije svakog `mv` i svakog brisanja novog fajla blok provjerava da cilj ima novi ili stari sadržaj; ako nema, blok staje (`TARGET_NOT_NEW_OR_OLD`) i ništa od tog fajla ne dira. Kada blok ispiše `B1170_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom; očekuje se `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED` ili `PASS_ROLLED_BACK_BY_OWNER`.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. U ovom stanju ne izvršavajte blok iz `RECOVERY_NOTE`. Izvještaj navodi uzrok (`blockers`, na primjer artisan proces koji radi ili rezervna kopija u toku). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1170, vraćanja B1144 do B1169, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1170 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`), na primjer ako nešto poslije prijave ne radi.
