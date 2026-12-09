# B1168: uputstvo za operatera

Autor: Ald1n <https://ald1n.com>

Paket nastavlja lanac poslije B1166 (izvještaj 1135, 8686 fajlova, 602 rute, `origin/main` 17918c4a) i dovodi produkciju na `origin/main` {{SRC8}}: {{FILES}} fajlova ({{NEW}} novih, {{MOD}} izmijenjenih), migracije: {{MIGRATIONS}}. Poslije instalacije: {{TREE}} fajlova i {{ROUTES_AFTER}} ruta. Instalater je u grani `{{BRANCH}}` (PR {{PR}}), CI je zelen (run {{RUN}}), a paket je napravljen iz tih bajtova.

Paket podiže biblioteke web-auth/webauthn-lib (5.3.17 na 5.3.18), spomky-labs/pki-framework (1.6.4) i spomky-labs/cbor-php (3.5.0) bez Composera na serveru, i nosi izmjene aplikacije spojene poslije B1166 (PR 353, 355, 357, 358, 361 i 362). Šalju se `composer.lock`, fajlovi tih triju paketa iz `vendor-ship.tsv`, `vendor/composer/installed.json` i fajlovi aplikacije, svaki sa pinovanim digestom prije i poslije. `installed.php`, `autoload_classmap.php` i `autoload_static.php` ostaju kakvi jesu. `config/`, `composer.json` i ostatak `vendor/` se ne diraju.

## Šta se šalje na server

Dva fajla, oba u `/home/icaffeco`:

| Fajl | Veličina | SHA-256 |
| --- | --- | --- |
| `b1168-operator.zip` | {{ZIP_BYTES}} bajtova | `{{ZIP_SHA}}` |
| `b1168-operator.zip.sha256` | {{SHA_FILE_BYTES}} bajtova | sadrži gornji zbir |

Ništa drugo se ne šalje i ništa na serveru se ne briše.

## Prije pokretanja

1. Provjerite zbir. Komanda mora da ispiše `b1168-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1168-operator.zip.sha256
   ```

2. Mora da postoji tačno jedan izvještaj `1135-B1166-INSTALLER-*.md` sa `EXIT=0`, a stanje B1166 mora biti `INSTALLED_PASS` (SHA-256 izvještaja i id stanja su ugrađeni u paket). Ako nešto fali ili se razlikuje, instalater staje sa `HOLD` prije bilo koje izmjene.
3. Poslije B1166 niste ručno mijenjali ništa u `vendor/`, `config/` ni u `apps/cms/current` i niste pokretali Composer. Svaki fajl koji se razlikuje od pina zaustavlja preflight.
4. Prodavnica je uključena, saobraćaj mali, `APP_URL` je `https://cms.ald1n.com`.
5. Alat odbija pokretanje ako se potreban prozor preklapa sa zakazanom rezervnom kopijom (02:30 svaki dan, 03:10 nedjeljom).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1168-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1168-installer.sh
```

Radnik radi odvojeno od SSH sesije. Ako sesija padne, instalacija se nastavlja; pratite izvještaj komandom `tail -f` na fajlu iz sljedećeg odjeljka. Posljednja linija izvještaja je `EXIT=0` za uspjeh.

Vraćanje fajlova na zahtjev:

```
bash /home/icaffeco/ald1n-project/incoming/b1168-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1168-installer.sh --rollback --ignore-schedule
```

Druga komanda zaobilazi samo provjeru prozora rezervne kopije i koristi se isključivo za vraćanje. Vraćanje vraća svih {{FILES}} fajlova na bajtove iz B1166 (webauthn-lib 5.3.17; novi vendor fajlovi i novi fajlovi aplikacije se brišu).

## Izvještaj

Fajl se zove `<broj>-B1168-INSTALLER-<datum>-<vrijeme>.md` i nalazi se u `docs/operations`. Broj je najveći postojeći broj izvještaja plus 1 (wrapper ga računa sam, iz `docs/operations` na serveru i iz `origin/main`); očekuje se {{NEXT_REPORT}} (posljednji je izvještaj 1135 od B1166), osim ako već postoji veći. Uspjeh je `B1168_FINAL=PASS_...` i `EXIT=0`, uz {{TREE}} fajlova i {{ROUTES_AFTER}} ruta.

## Kako se pišu vendor fajlovi

Za svaku grupu instalater prvo upiše sve nove bajtove u privremene fajlove pored cilja, provjeri PHP sintaksu i još jednom provjeri digeste na serveru. Tek tada ide jedna kratka petlja preimenovanja, uz kopiju svakog starog fajla. Za vrijeme te petlje framework je kratko mješavina dvije verzije; vlasnik je taj prozor prihvatio. Ako digest ne odgovara prije petlje, ništa se ne preimenuje. Ako se fajl promijeni za vrijeme petlje, instalater staje i vraća fajlove koje je već preimenovao.

Prvi zahtjev poslije svake grupe je proba koja izbacuje iz OPcache-a sve skripte release stabla (`opcache_invalidate` po fajlu, nikad `opcache_reset`). Tek poslije nje dolaze pauza i provjera sajta.

Vraćanje radi isto, obrnutim redom: za grupu B se stari bajtovi iz privatnih kopija prvo upišu pored cilja, pa ide jedna kratka petlja preimenovanja, pa proba. Zatim pauza (oko 125 s), pa grupa A (novi fajlovi se brišu), pa opet proba, i tek onda `view:clear` i CLI provjere. Ako je u grupi ijedan fajl stran (ni novi, ni stari bajtovi), vraćanje te grupe ne počinje: nijedan fajl grupe se ne preimenuje i izvještaj imenuje taj fajl. Ako je vraćanje prekinuto, ista komanda ga nastavlja i proba grupe se izvrši i kada su svi njeni fajlovi već vraćeni.

Poznato ograničenje: ako vraćanje stane zbog greške usred petlje jedne grupe, fajlovi te grupe koji su već vraćeni ostaju bez probe do sljedećeg pokretanja iste komande.

## B1162 i restart OPcache-a

B1162 je vraćen (izvještaji 1129 i 1130, stanje `ROLLED_BACK`). B1168 prihvata samo to stanje ili stanje koje ne postoji. Kada proba vidi `OVERLAY_OPCACHE_RESTARTING`, instalater čeka 20 s i ponavlja probu najviše 10 puta (oko 200 s). Jedno pokretanje može da napravi najviše 10 proba: preflight, jedna poslije upisa svake od dvije vendor grupe, tri poslije instalacije (proba sa invalidacijom i dvije provjere svježine, jer se provjere bez ograničenja ponove kada prijem ne može da se ocijeni), jedna poslije vraćanja svake grupe i dvije na kraju vraćanja. Prozor do rezervne kopije zato računa `10 × 10 × 20 s = 2000 s` čekanja.

## Trajanje i prozor

Instalater računa najgori slučaj i upisuje ga u izvještaj kao `requiredWindowSeconds`. Paket nema migracija, pa nema ni rezervne kopije baze. Uz izmjereno zadržavanje od 600 s i posljednju rezervnu kopiju od 300 s to je 9396 s (2 h 36 min); uz zadržavanje od 2400 s je 18396 s (5 h 6 min) i tada preflight odbija start.

- Provjera obuhvata {{VIEWS}} Blade prikaza (`VIEW_COMPILE_CHECK`). Trajanje zabilježeno u CI provjeri je {{VIEW_SECONDS}}.
- Stvarno trajanje B1168 na produkciji nije izmjereno.

## Šta se mijenja za korisnike

Vidljive su izmjene aplikacije iz PR-ova 353, 355, 357, 358, 361 i 362 (pregled je u PR-u B1168). Biblioteke za prijavu bez lozinke (webauthn) dobijaju novu verziju. Fajl `installed.json` se isporučuje, a `installed.php` ostaje kakav jeste do sljedećeg odobrenog Composera.

## Poslije instalacije

Otvorite naslovnu, katalog, prijavu i administraciju i provjerite da rade. Poznati rizici redoslijeda: {{HAZARDS}}

## Šta ako padne (FAIL)

1. Ne pokrećite ništa drugo i ne brišite ništa. Pročitajte posljednje linije izvještaja (`B1168_FINAL=...`).
2. `HOLD_PREFLIGHT_BLOCKED`: ništa nije promijenjeno. Otklonite navedeni uzrok pa ponovite istu komandu. `TREE_MISMATCH_PATHS` imenuje fajlove koji se ne slažu sa pinom.
3. `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: fajlovi su vraćeni na stanje iz B1166 i alat je provjerio javne strane. Prijavu alat ne provjerava, jer se nikad ne prijavljuje: prijavite se sami i otvorite dashboard. Pošaljite izvještaj. **NE ponavljajte komandu poslije `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`: to bi bila nova instalacija.**
4. `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`: fajlovi su instalirani, a provjera nije završena. Ista komanda ponavlja provjeru.
5. `HOLD_ROLLBACK_INCOMPLETE`: vraćanje je stalo na pola. Otklonite uzrok iz izvještaja i pokrenite istu komandu još jednom; ona prvo ponavlja vraćanje. Samo ako i tada padne, izvršite blok komandi iz `RECOVERY_NOTE` tačno kako je napisan. Blok za svaki stari fajl prvo obriše eventualni zaostali privremeni fajl, kopira staru kopiju pored cilja, postavi mod i grupu, provjeri sha256 kopije i tek onda je jednim `mv` preimenuje preko cilja, pa fajl nikad nije djelimično upisan. Prije svakog `mv` i svakog brisanja novog fajla blok provjerava da cilj ima novi ili stari sadržaj; ako nema, blok staje (`TARGET_NOT_NEW_OR_OLD`) i ništa od tog fajla ne dira. Kada blok ispiše `B1168_MANUAL_RECOVERY_BLOCK_DONE`, sačekajte 2 minuta i pokrenite istu komandu još jednom; očekuje se `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED` ili `PASS_ROLLED_BACK_BY_OWNER`. Ako ručni blok stane usred grupe A dok proba grupe B još čeka, ponovljena komanda pada na probi grupe B (`OVERLAY_WEB_TREE_CONTENT`) dok se blok ne ponovi do kraja.
6. `HOLD_ROLLBACK_NOT_STARTED` ili `HOLD_RESUMED_ROLLBACK_NOT_STARTED`: vraćanje nije ni počelo i ovo pokretanje nije mijenjalo fajlove. U ovom stanju ne izvršavajte blok iz `RECOVERY_NOTE`. Izvještaj navodi uzrok (`blockers`, na primjer artisan proces koji radi ili rezervna kopija u toku). Kada uzrok nestane, pokrenite istu komandu još jednom. Ako je uzrok `SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_...`, pokrenite vraćanje sa `--rollback --ignore-schedule`.
7. Poslije `PASS` ne pokrećite ponovo instalaciju B1144 do B1168, vraćanja B1144 do B1166, niti Composer, dok vlasnik to ne odobri. `--rollback` za B1168 smijete pokrenuti kada ga izvještaj nudi (`ROLLBACK_IF_NEEDED`), na primjer ako nešto poslije prijave ne radi.
