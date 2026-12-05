# B1165 – bezbjednosne izmjene i dva config fajla sa pinovanim digestima ({{FILES}} fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1164 (izvještaj {{CHAIN_REPORT}}, 8667 fajlova, 602 rute, izvor `1d4e2d2a`) i dovodi produkciju na `origin/main` {{SRC8}} (`{{SRC}}`). B1162 je vraćen (izvještaji 1129 i 1130) i ostaje sporedna grana lanca.

## Šta se mijenja

- PR 305 do 308 i PR 315: zaštita CSV izvoza od formula, ekstenzija dokaza uplate i isporuke iz sadržaja fajla, opseg dobavljača u portalu kupaca, vlasništvo rasporeda izvještaja u API-ju i isporuka samo u ime kreatora. Fajlova: {{FILES}} (grupe {{GROUPS}}), novih: {{NEW}}, izmijenjenih: {{MOD}}.
- PR 297: `config/database.php` (bez `legacy` konekcije) i `config/release.php` (bez `legacy` i `release_integrity` provjera). Oba idu sa pinovanim digestima (`--ship-config`): prije instalacije na serveru moraju biti tačno bajtovi koje je B1164 ostavio (`8e84717d…` i `39ff8e03…`), poslije instalacije su `df6c8983…` i `9a5fb91b…`. Svaka druga putanja u `config/`, `composer.json` ili `.env` i dalje zaustavlja generator, paket i preflight.
- Fajlovi obrisani na `main` ostaju na serveru sa svojim bajtovima: {{ORPHANS}} ({{ORPHAN_LIST}}).
- `vendor/` se ne dira. Pinovi iz B1160 i B1161 važe i dalje, novih nema (promijenjenih fajlova u `vendor/` za ovaj paket: {{HOST_FILES}}).
- Migracije: {{MIGRATIONS}}. Broj izvršenih migracija ostaje {{RAN_AFTER}}.
- Rute: generator očekuje {{ROUTES_AFTER}} (razlika {{ROUTE_DELTA}}). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima {{TREE}} fajlova. Provjera prevodi {{VIEWS}} Blade prikaza.

## Redoslijed

1. Preflight, samo čitanje: izvještaj {{CHAIN_REPORT}} i stanje B1164, stanje B1162 (mora biti `ROLLED_BACK` ili ga nema), `APP_URL` tačno `https://cms.ald1n.com`, 80 migracija izvršeno i nijedna na čekanju, digest svakog fajla koji se mijenja (i oba config fajla), svaki pinovani fajl u `vendor/`, prozor rezervne kopije.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1165.
3. Grupe redom, poslije svake grupe provjera da sajt radi.
4. Prijem: stilovi, rute, izvorni markeri i ponovno stablo od {{TREE}} fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`): novi fajlovi se brišu, ostali (i oba config fajla) dobijaju bajtove iz B1164.

## Lanac i pinovi izvještaja 1132

`Payload.php` nosi SHA-256 izvještaja 1132 i id stanja `~/.ald1n-b1164-state/<id>`. Dok izvještaj 1132 ne postoji, oba pina su nule (`CHAIN_PINS_FILLED=false`) i instalater uvijek staje sa `B1164_REPORT_PINS_NOT_FILLED_IN` prije bilo koje izmjene. Kada se izvještaj arhivira na `main`, generator se pokreće ponovo sa `--chain-report` (komanda ispod) i upisuje prave pinove.

## Prije pokretanja provjerite sami

1. Postavite `b1165-operator.zip` i `b1165-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1165-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1165-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `{{CHAIN_REPORT}}-B1164-INSTALLER-*.md` sa `B1164_FINAL=PASS_INSTALLED_B1164_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1164_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1164-coordinator.php`, `b1164-payload.php`, `b1164-app-check.php`, `b1163-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1164 niste ništa ručno mijenjali u `vendor/`, `config/` ni u `apps/cms/current`. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1165-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1165-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1165-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje {{NEXT_REPORT}} (na serveru su izvještaji do {{CHAIN_REPORT}}). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih {{FILES}} fajlova na bajtove iz B1164, obrnutim redom.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1165-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s). Proba se pokreće na pet mjesta, pa prozor do rezervne kopije računa `5 × 10 × 20 s = 1000 s` čekanja.
- Status `false`, OPcache koji nije učitan ili bilo koja druga greška vraćaju fajlove kao i ranije, bez čekanja.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema). Svaka druga faza je `HOLD` bez izmjena.
- Poslije B1165 nikad ne pokrećite B1162, B1163 ni B1164 instalater ni njihov `--rollback`.

## Poznata ograničenja

1. Legacy komande, modeli i servisi obrisani na `main` ostaju na serveru kao siročad iz B1164. Novi `config/release.php` ih ne poziva, a raspored (`routes/console.php`) ih ne pokreće.
2. Smoke skripte iz `bin/` obrisane u PR 312 i `.env.example` ne idu sa paketom; to nisu runtime fajlovi.
3. Fajlovi `vendor/composer/` zavise od Composer builda. CI ih upoređuje kao INFO i pinuje izmjerene vrijednosti, a tačne pinove sa servera provjerava tek preflight na produkciji.
4. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
5. Cloudflare se ne dira.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1165/generate.php <ciljni SHA> --ship-config config/database.php=8e84717dc4f0990b96b1da58d278c1ef136f5aa4890b102024ac019557cc58eb --ship-config config/release.php=39ff8e0323ae3132845e65e3f7432ed10c65de9d498cfd4f8e75f35cab6f111b
```

Kada izvještaj 1132 postoji na `main`, dodajte `--chain-report docs/operations/1132-B1164-INSTALLER-<datum>-<vrijeme>.md` da se upišu pinovi. Generator piše `Payload.php` i ovaj README. Workflow `b1165-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
