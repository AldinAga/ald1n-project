# B1161 – Symfony vendor pinovi i composer.lock ({{FILES}} fajl)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1160 (izvještaj 1127, 8641 fajl, 602 rute, `origin/main` 993e38fa) i dovodi produkciju na `origin/main` {{SRC8}} (`{{SRC}}`).

## Šta se mijenja

- Vlasnik je na serveru pokrenuo Composer i nadogradio Symfony pakete. Broj promijenjenih fajlova u `vendor/`: {{HOST_FILES}}. Paket ih ne isporučuje: njihovi digesti su pinovani u `Payload.php`, a provjera stabla ih hashira jedan po jedan.
- Jedini fajl paketa je `composer.lock` (grupe {{GROUPS}}, novih fajlova: {{NEW}}). Ako na serveru već stoji ciljni `composer.lock`, korak je `unchanged` i fajl se ne piše. Ako stoji `composer.lock` iz B1160, instalater upisuje ciljne bajtove.
- Composer se ne pokreće. `vendor/` se samo provjerava.
- Migracije: {{MIGRATIONS}}. Broj izvršenih migracija ostaje {{RAN_AFTER}}.
- Rute: generator očekuje {{ROUTES_AFTER}} (razlika {{ROUTE_DELTA}}). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima {{TREE}} fajlova: 8641 iz B1160 plus novi fajlovi iz `vendor/`.
- Fajlovi obrisani na `main` koji ostaju u stablu: {{ORPHANS}} ({{ORPHAN_LIST}}).

## Redoslijed

1. Preflight, samo čitanje: izvještaj 1127 i stanje B1160, `APP_URL` tačno `https://cms.ald1n.com`, 80 migracija izvršeno i nijedna na čekanju, svaki pinovani fajl u `vendor/`, početno stanje `composer.lock` (B1160 ili ciljno), prozor rezervne kopije.
2. Kopija `composer.lock` u privatni prostor B1161 (kad se fajl mijenja).
3. Grupa B: `composer.lock`, pa provjera da sajt radi.
4. Prijem: kompajliranje {{VIEWS}} prikaza, stilovi, rute i ponovno stablo od {{TREE}} fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajla (`PASS_ROLLED_BACK_BY_OWNER`).

## Prije pokretanja provjerite sami

1. Postavite `b1161-operator.zip` i `b1161-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1161-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1161-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `1127-B1160-INSTALLER-*.md` sa `B1160_FINAL=PASS_INSTALLED_B1160_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1160_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja `~/.ald1n-b1160-state/<id>` moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1160-coordinator.php`, `b1160-payload.php`, `b1160-app-check.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije Composera na serveru niste ništa ručno mijenjali u `vendor/`. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1161-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1161-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajl. Izvještaj je `docs/operations/<broj>-B1161-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1 (očekuje se 1128). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća `composer.lock` na stanje s početka instalacije. Ako je ciljni lock bio tu od početka, ostaje.
- `vendor/` se nikad ne vraća. Ako se lock vrati na B1160 verziju, `composer.lock` i `vendor/` se više ne slažu dok se ponovo ne instalira B1161.
- Greška prije kraja instalacije vraća fajl i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## Poznata ograničenja

1. Pinovi u `vendor/` dolaze iz liste koju je vlasnik napravio na serveru (`host-state.tsv`). Fajl koji je Composer obrisao nije u listi; ako se to desilo, preflight staje jer fajl iz manifesta fali.
2. Fajlovi `vendor/composer/` zavise od Composer builda. CI ih upoređuje kao INFO, a tačne pinove sa servera provjerava tek preflight na produkciji.
3. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
4. Cloudflare se ne dira i nije potrebno čišćenje keša.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1161/generate.php <ciljni SHA> --base 993e38fa73d9fcccb574c40afaa5217db65c5fed --chain-report docs/operations/1127-B1160-INSTALLER-20261128-100122.md --host-state tools/storefront/b1161/host-state.tsv
```

Generator piše `Payload.php` i ovaj README. Workflow `b1161-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
