# B1167: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1168 (izvještaj 1136, 8692 fajla, 602 rute, `origin/main` 5c9b1f29) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Paket uvodi istek rezervacije lagera za javne porudžbine (24 h bez uplate i potvrde), ograničenja pokušaja prijave i registracije i odbijanje provizije bez stope. Šalje se jedan config fajl, `config/public_storefront.php`, sa pinovanim digestom prije i poslije. Vendor se ne mijenja, `composer.lock` ostaje isti, a ostali `config/`, `composer.json` i `.env` se ne diraju.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1167-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1167-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1167-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1167-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1136-B1168-INSTALLER-*.md` sa `EXIT=0`, a stanje B1168 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1168 niste ručno mijenjali ništa u `vendor/`, `config/` ni u `apps/cms/current` i niste pokretali Composer. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1167-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajlova na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1168 (dva nova fajla se brišu). Otkazivanja koja je komanda isteka rezervacija već izvršila poslije instalacije se ne poništavaju.

## Izvještaj

Fajl se zove `<broj>-B1167-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1136 od B1168), osim ako već postoji veći. Uspjeh je `B1167_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## Raspored i prvi prolaz isteka

Komanda `app:expire-public-reservations` ide u raspored svakog sata u minutu 25. Instalater je ne pokreće. Da li na produkciji radi cron `schedule:run` svakog minuta, nije potvrđeno: vlasnik provjerava cPanel Cron Jobs. Kad raspored radi, prvi prolaz poslije instalacije obuhvata i javne porudžbine koje već postoje: otkazuje nove, neplaćene javne porudžbine bez uplate i isporuke kojima je rezervacija lagera starija od 24 h, uz obavezan razlog, a lager se vraća jednom. Interne, plaćene, potvrđene i poslate porudžbine se ne diraju. Prvi prolaz zato može odjednom da otkaže više starih rezervacija.

## Kako se piše

Za svaki fajl instalater piše privremeni fajl pored cilja, provjerava digest i PHP sintaksu, pa ga jednim preimenovanjem postavlja na mjesto, uz kopiju starog fajla. Prije grupa sa provjerom ide proba koja izbacuje iz OPcache-a sve skripte release stabla (`opcache_invalidate` po fajlu, nikad `opcache_reset`). Vraćanje radi isto obrnutim redom, a novi fajlovi se brišu. Ako je ijedan fajl stran (ni novi, ni stari bajtovi), vraćanje tog fajla ne počinje i izvještaj ga imenuje. Prekinuto vraćanje ista komanda nastavlja.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1167 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba: preflight, tri poslije instalacije (proba sa invalidacijom i dvije provjere svježine) i dvije na kraju vraćanja. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1167 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Javne rezervacije lagera ističu poslije 24 h bez uplate i potvrde (kad raspored radi). Prijava i registracija dobijaju ograničenja broja pokušaja. Porudžbina sa proviziom bez stope se odbija. Ostalo ostaje kako je bilo.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1167_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1168 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.**
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan. Blok za svaki stari fajl prvo obriše eventualni zaostali privremeni fajl, kopira staru kopiju pored cilja, postavi mod i grupu, provjeri sha256 kopije i tek onda je jednim `mv` preimenuje preko cilja, pa fajl nikad nije djelimično upisan. Prije svakog `mv` i svakog brisanja novog fajla blok provjerava da cilj ima novi ili stari sadržaj; ako nema, blok staje (`TARGET_NOT_NEW_OR_OLD`) i ništa od tog fajla ne dira. Kada blok ispiše `B1167_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom; očekuje se `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED` ili `PASS_ROLLED_BACK_BY_OWNER`.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. U ovom stanju ne izvršavajte blok iz `RECOVERY_NOTE`. Izvještaj navodi uzrok (`blockers`, na primjer artisan proces koji radi ili rezervna kopija u toku). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1167, vraćanja B1144 do B1168, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1167 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`), na primjer ako nešto poslije prijave ne radi.
