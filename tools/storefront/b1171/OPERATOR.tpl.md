# B1171: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1169 (izvještaj 1138, {{TREE_BEFORE}} fajlova, 602 rute, `origin/main` 3a082216) i briše {{DELETED}} fajlova koje je vlasnik odlučio ukloniti. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Izvor je `origin/main` {{SRC8}}. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Paket ne šalje nijedan fajl aplikacije, nema migracija, ne dira `config/`, `composer.json`, `composer.lock`, `.env` ni `vendor/`. Briše se tačno ovo:

{{DELETE_LIST}}

Dva prazna foldera ostaju iza toga i uklanjaju se: `public/assets/js/vendor/liquid-glass-web` i `public/assets/js/vendor`. `MANIFEST-SHA256.txt` i ostalih {{ORPHANS_LEFT}} fajlova koji su ostali na serveru (orphani) se ne diraju.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1171-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1171-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1171-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1171-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1138-B1169-INSTALLER-*.md` sa `EXIT=0`, a stanje B1169 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1169 niste ručno mijenjali ništa u `vendor/`, `config/` ni u `apps/cms/current` i niste pokretali Composer. Jedini izuzetak je feed za trazimnudim koji je već na hostu (izvještaj 1139): paket ga usvaja kao drugu pinovanu osnovicu (stablo 8696 prije i 8691 poslije, rute 603) i ne mijenja nijedan od ta pet fajlova; čisto stanje B1169 (8694 i 8689, rute 602) je također dopušteno, svako treće stanje je `HOLD`. PR 379 (B1170) se ne koristi. Svaki ostali fajl koji se razlikuje od pina zaustavlja preflight; to važi i za pet fajlova za brisanje (svaki ima pinovan SHA-256) i za folder `liquid-glass-web` (u njemu smiju biti samo tri pinovana fajla).
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Instalacija ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom. Pokrećete je vi, ručno.
6. Za vrijeme instalacije (oko 10 minuta) ne koristite prijavu pomoću passkey-a i ne koristite aplikaciju. Passkey greška `User authentication required` pada u Laravel log skoro svaki dan, a instalater svaku novu liniju greške u logu računa kao neuspjeh i vraća fajlove. Tako je B1169 pri prvom pokušaju sam vraćen.

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1171-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1171-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1171-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1171-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{DELETED}} fajlova sa istim bajtovima (privatna kopija u folderu stanja) i pravi prazne foldere ponovo.

## Izvještaj

Fajl se zove `<broj>-B1171-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1139, `HOLD` prvog pokušaja B1171 bez izmjena; lanac se i dalje vezuje za izvještaj 1138 od B1169), osim ako već postoji veći. Uspjeh je `B1171_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## Kako se briše

Za svaki fajl instalater provjeri SHA-256 iz pina, pa ga jednim `rename` pomjeri u privatni folder stanja (isti disk), bez kopiranja. Fajl koji nije običan fajl, ima link na putanji, ima drugi sadržaj ili nije na očekivanom mjestu zaustavlja instalaciju prije izmjene. Folder se uklanja samo ako je prazan. Vraćanje vraća fajl istim bajtovima, modom i vremenom, i ne prepisuje ništa što već postoji. Prekinuto vraćanje ista komanda nastavlja.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1171 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 6 proba. Prozor do rezervne kopije zato računa `6 × 10 × 20 s = 1200 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Ako je prozor do zakazane rezervne kopije kraći od toga, preflight odbija start. Stvarno trajanje B1171 na produkciji nije izmjereno; očekuje se oko 10 minuta.

## Šta se mijenja za korisnike

Ništa. Uklonjena je komanda `app:release-integrity` (nijedan kod je ne poziva, a nije u rasporedu) i dvije vrste neupotrebljavanih statičnih fajlova (stari `ald1n-liquid-glass-r3.js` i vendor biblioteka `liquid-glass-web`). Provjera prije paketa potvrđuje da ih nijedna šablona ni kod ne spominje.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu, registraciju i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1171_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1169 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.** Ako je uzrok bio nova linija greške u logu (passkey), pogledajte izvještaj prije novog pokušaja.
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su obrisani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan. Blok za svaki obrisani fajl provjeri kopiju u folderu stanja i vrati je pomoću `ln` (ne prepisuje postojeće); kada ispiše `B1171_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom; očekuje se `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED` ili `PASS_ROLLED_BACK_BY_OWNER`.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. U ovom stanju ne izvršavajte blok iz `RECOVERY_NOTE`. Izvještaj navodi uzrok (`blockers`). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1169, vraćanja B1144 do B1169, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1171 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`).
