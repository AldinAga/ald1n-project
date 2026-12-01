# B1164 – Talas 2: modeli, servisi i admin CSS (16 fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1161 (izvještaj 1128, 8666 fajlova, 602 rute, izvor `fffd817f`) i dovodi produkciju na `origin/main` 0958f2f2 (`0958f2f225ed5a7737eb1e2f432e150a84646bcc`).

## Šta se mijenja

- Čišćenje iz PR 285 i 289: uklonjene mrtve relacije u modelima, sitne izmjene u servisima i skraćen `public/assets/css/ald1n-admin.css`. Fajlova: 16 (grupe B6 C10), novih: 0, izmijenjenih: 16.
- `bin/static-check.php` ide sa paketom jer ga je raniji paket već isporučio. Dva smoke alata iz `bin/` (`rc-hardening-smoke.php`, `stable-hardening-smoke.php`) nijedan raniji paket nije isporučio, pa ostaju kakvi jesu na serveru.
- Fajlovi obrisani na `main` ostaju na serveru sa svojim bajtovima: 3 (`app/Console/Commands/AuthDoctorCommand.php.backup`, `app/Console/Commands/ReleaseIntegrityCommand.php`, `app/Models/IdempotencyKey.php`).
- `vendor/` se ne dira. Pinovi iz B1160 i B1161 važe i dalje, novih nema (promijenjenih fajlova u `vendor/` za ovaj paket: 0).
- Migracije: nema. Broj izvršenih migracija ostaje 80.
- Rute: generator očekuje 602 (razlika 0). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima 8666 fajlova, isto koliko i prije.

## Redoslijed

1. Preflight, samo čitanje: izvještaj 1128 i stanje B1161, `APP_URL` tačno `https://cms.ald1n.com`, 80 migracija izvršeno i nijedna na čekanju, digest svakog fajla koji se mijenja, svaki pinovani fajl u `vendor/`, prozor rezervne kopije.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1164.
3. Grupa B (servisi), pa provjera da sajt radi. Grupa C (`bin/static-check.php`, admin CSS, pa modeli koji gube metode), pa ista provjera.
4. Prijem: stilovi, rute, izvorni markeri i ponovno stablo od 8666 fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`).

## Prije pokretanja provjerite sami

1. Postavite `b1164-operator.zip` i `b1164-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1164-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1164-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `1128-B1161-INSTALLER-*.md` sa `B1161_FINAL=PASS_INSTALLED_B1161_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1161_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja `~/.ald1n-b1161-state/<id>` moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1161-coordinator.php`, `b1161-payload.php`, `b1161-app-check.php`, `b1160-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1161 niste ništa ručno mijenjali u `vendor/` ni u `apps/cms/current`. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1164-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1164-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1 (očekuje se 1130, jer na serveru postoji izvještaj 1129 od B1162). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih 16 fajlova na bajtove iz B1161, obrnutim redom.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## B1162 i restart OPcache-a (izvještaj 1129)

B1162 je isti paket. Na produkciji je prijem pao sa `OVERLAY_OPCACHE_STATUS_UNAVAILABLE`, fajlovi su vraćeni, a kraj je bio `B1162_FINAL=HOLD_ROLLBACK_INCOMPLETE` jer je i provjera poslije vraćanja dobila isti odgovor. Najvjerovatniji uzrok je restart OPcache-a koji je u tom trenutku bio na čekanju.

- B1164 koristi svoju probu (`b1164-probe.php`). Ona javlja i `restartPending`, `restartInProgress` i `cacheFull`. Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s, linije `OVERLAY_OPCACHE_RESTART_WAIT` i `OVERLAY_OPCACHE_RESTART_RESULT` u izvještaju). Prolazi tek kad OPcache ponovo radi.
- Status `false`, OPcache koji nije učitan ili bilo koja druga greška vraćaju fajlove kao i ranije, bez čekanja.
- Stanje `~/.ald1n-b1162-state` se samo čita. Prihvata se bilo koja faza B1162 (i `ROLLBACK_INCOMPLETE`) dok svih 16 fajlova ima bajtove iz B1161 i dok nijedan B1162 radnik ne drži svoj lock. Izvještaj `1129-B1162-INSTALLER-*.md` nije obavezan; ako postoji, mora biti tačno jedan i njegov posljednji `B1162_FINAL` mora biti `HOLD...`.
- Poslije B1164 nikad ne pokrećite B1162 instalater ni njegov `--rollback`: B1162 vraćanje bi vratilo istih 16 fajlova na stanje iz B1161.

## Poznata ograničenja

1. `config/release.php` nije u paketu: generator ne isporučuje ništa iz `config/` (`--exclude config/release.php`). Na serveru ostaje stari `config/release.php` i, kao fajl obrisan na `main`, stari `app/Console/Commands/ReleaseIntegrityCommand.php`. To je dosljedno: stari profil `rc`/`stable` i dalje traži provjeru `release_integrity`, a komanda `app:release-integrity` postoji. Nova verzija iz PR 289 stiže tek kad se `config/` isporuči posebnim paketom.
2. `MANIFEST-SHA256.txt` nije dio runtime stabla i ne isporučuje se.
3. `bin/rc-hardening-smoke.php` i `bin/stable-hardening-smoke.php` ostaju stare verzije (vidi gore). To su ručni alati; aplikacija ih ne učitava.
4. Fajlovi `vendor/composer/` zavise od Composer builda. CI ih upoređuje kao INFO i pinuje izmjerene vrijednosti, a tačne pinove sa servera provjerava tek preflight na produkciji.
5. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
6. Cloudflare se ne dira; admin CSS ide pod novim `?v=` pa čišćenje keša nije potrebno.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1164/generate.php <ciljni SHA> --base fffd817f90b4f0288d14f4aa621743111b88db34 --chain-report docs/operations/1128-B1161-INSTALLER-20261129-004052.md --exclude config/release.php
```

Generator piše `Payload.php` i ovaj README. Workflow `b1164-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
