# B1166 – Laravel 13.40.0 na 13.44.1, isporuka vendor bajtova ({{FILES}} fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1165 (izvještaj {{CHAIN_REPORT}}, 8672 fajla, 602 rute, izvor `33375c57`) i dovodi produkciju na `origin/main` {{SRC8}} (`{{SRC}}`). Composer se na serveru ne pokreće: bajtove nove verzije gradi CI, a instalater ih piše.

## Šta se mijenja

- `composer.lock`: `24591d62…` (Laravel 13.40.0) postaje `aa29a097…` (Laravel 13.44.1). To je jedina razlika u aplikaciji između `33375c57` i cilja.
- `vendor/laravel/framework`: fajlovi iz `vendor-ship.tsv`, svaki sa digestom prije (13.40.0, ili `ABSENT` za novi fajl) i poslije (13.44.1). Lista je pinovana u koordinatoru i generator, paket i preflight odbijaju svaku putanju van `vendor/laravel/framework/**` i `vendor/composer/installed.json`.
- `vendor/composer/installed.json` ide zadnji, odmah poslije `composer.lock`.
- `vendor/composer/installed.php`, `autoload_classmap.php` i `autoload_static.php` ostaju kakvi jesu (zastarjeli) dok vlasnik ne odobri pokretanje Composera. Novi fajlovi frameworka se učitavaju preko PSR-4 pravila, pa im classmap ne treba.
- Ukupno {{FILES}} fajlova (grupe {{GROUPS}}), novih: {{NEW}}, izmijenjenih: {{MOD}}. Config fajlova nema, migracija nema ({{MIGRATIONS}}), broj izvršenih migracija ostaje {{RAN_AFTER}}.
- Rute: generator očekuje {{ROUTES_AFTER}} (razlika {{ROUTE_DELTA}}). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima {{TREE}} fajlova.

## Redoslijed

1. Preflight, samo čitanje: izvještaj {{CHAIN_REPORT}} i stanje B1165, `APP_URL` tačno `https://cms.ald1n.com`, migracije bez čekanja, digest svakog fajla koji se mijenja (svih vendor fajlova iz liste, `composer.lock` i `installed.json`), prozor rezervne kopije. Bilo koji drugačiji digest znači `HOLD` bez ijedne izmjene.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1166.
3. Za svaku grupu: svi bajtovi se prvo upišu u privremene fajlove pored cilja, PHP fajlovi prođu `php -l`, digesti na serveru se provjere još jednom, pa tek onda ide jedna kratka petlja preimenovanja. U toj petlji framework je kratko mješavina 13.40.0 i 13.44.1; vlasnik je taj prozor prihvatio. Prvi zahtjev poslije petlje je proba koja izbacuje iz OPcache-a sve skripte release stabla (`opcache_invalidate` po fajlu, bez `opcache_reset`) i provjerava djelimično instalirano stablo (upisane grupe imaju nove bajtove, ostale stare). Tek onda dolaze pauza i provjera sajta.
4. Prijem: stilovi, rute, izvorni markeri i ponovno stablo od {{TREE}} fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`): novi fajlovi se brišu, ostali dobijaju bajtove iz B1165 (13.40.0).

## Prije pokretanja provjerite sami

1. Postavite `b1166-operator.zip` i `b1166-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1166-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1166-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `{{CHAIN_REPORT}}-B1165-INSTALLER-*.md` sa `B1165_FINAL=PASS_INSTALLED_B1165_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1165_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1165-coordinator.php`, `b1165-payload.php`, `b1165-app-check.php`, `b1164-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1165 niste ništa ručno mijenjali u `vendor/`, `config/` ni u `apps/cms/current`, i niste pokretali Composer. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1166-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1166-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1166-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1166-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1166-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje {{NEXT_REPORT}} (na serveru su izvještaji do {{CHAIN_REPORT}}). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih {{FILES}} fajlova na bajtove iz B1165 (13.40.0), obrnutim redom i grupu po grupu, isto kao instalacija: stari bajtovi iz privatnih kopija se prvo upišu pored cilja, pa ide jedna kratka petlja preimenovanja, pa proba koja invalidira release stablo. Proba poslije grupe B ide prije pauze od oko 125 s, a proba poslije grupe A prije `view:clear` i CLI provjera. Grupa sa ijednim stranim fajlom se ne vraća uopšte (nula preimenovanja, izvještaj imenuje fajl). Prekinuto vraćanje ista komanda nastavlja, uz probu grupe i kada su njeni fajlovi već vraćeni.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prijava tada nije dokazana (alat se ne prijavljuje): prijavite se i otvorite dashboard. Istu komandu poslije toga ne ponavljajte, jer bi to bila nova instalacija.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1166-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s). Broje se izvršavanja: jedno pokretanje pravi najviše `6 + 2 × 2 = 10` proba (preflight, tri poslije instalacije jer se provjere svježine ponove kada prijem ne može da se ocijeni, dvije na kraju vraćanja, plus jedna poslije upisa i jedna poslije vraćanja svake od dvije vendor grupe), pa prozor do rezervne kopije računa `10 × 10 × 20 s = 2000 s` čekanja. Cijeli prozor je 9396 s (2 h 36 min) uz zadržavanje od 600 s, odnosno 18396 s (5 h 6 min) uz podrazumijevanih 2400 s.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema).
- Poslije B1166 nikad ne pokrećite B1162 do B1165 instalater ni njihov `--rollback`.

## Poznata ograničenja

1. `installed.php`, `autoload_classmap.php` i `autoload_static.php` ostaju na 13.40.0 dok Composer ne bude odobren. `Composer\InstalledVersions` zato i dalje prijavljuje 13.40.0; verzija koju aplikacija koristi (`Application::VERSION`) je 13.44.1.
2. Vraćanje koristi istu kratku petlju preimenovanja kao instalacija, pa je prozor mješovitih verzija isti kratak u oba smjera.
3. Bajtovi `installed.json` zavise od verzije Composera. CI zato gradi oba vendor stabla Composerom 2.10.2, koji daje tačno bajtove sa servera (`3f00af49…`, pin iz B1161); Composer 2.11.1 piše drugačiji raspored. Digest poslije je build tog istog Composera.
4. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
5. Cloudflare se ne dira.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1166/generate.php <ciljni SHA> --base 33375c573c93f9f930bf555d13b55de36aaba55e --chain-report docs/operations/1134-B1165-INSTALLER-<datum>-<vrijeme>.md --ship-vendor tools/storefront/b1166/vendor-ship.tsv
```

Generator piše `Payload.php` i ovaj README. Workflow `b1166-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`). Isti workflow gradi oba vendor stabla Composerom (stari i novi `composer.lock`) i provjerava svaki red `vendor-ship.tsv`.
