# B1164 – uklanjanje legacy klastera, tema bez treptanja i sitne izmjene (35 fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1163 (izvještaj 1131, 8666 fajlova, 602 rute, izvor `0958f2f2`) i dovodi produkciju na `origin/main` 1d4e2d2a (`1d4e2d2ac1771e7bd4eea01eb2e801fbd1f21f76`). B1162 je vraćen (izvještaji 1129 i 1130) i ostaje sporedna grana lanca.

## Šta se mijenja

- PR 293, 294, 296, 297 i 298: četiri komande (`AuthDoctor`, `DeploymentCheck`, `ReleaseCheck`, `ResetUserPassword`), `AppServiceProvider`, `SystemHealthService`, `bin/static-check.php` i prikazi koji sada uključuju novi `layouts/partials/theme-bootstrap.blade.php`. Fajlova: 35 (grupe A1 B5 C1 D1 F27), novih: 1, izmijenjenih: 34.
- `AppServiceProvider` više ne postavlja SQL čuvar na `legacy` konekciju, a `DeploymentCheck` i `SystemHealthService` više ne provjeravaju legacy bazu.
- Fajlovi obrisani na `main` ostaju na serveru sa svojim bajtovima: 11 (`app/Console/Commands/Alpha2CleanupCommand.php`, `app/Console/Commands/LegacyCatalogDiffCommand.php`, `app/Console/Commands/LegacyCatalogSyncCommand.php`, `app/Console/Commands/LegacyCheckCommand.php`, `app/Console/Commands/LegacyDatabaseInfoCommand.php`, `app/Console/Commands/LegacyImportCommand.php`, `app/Models/CatalogSyncRun.php`, `app/Models/CatalogSyncState.php`, `app/Services/CatalogSyncService.php`, `app/Services/LegacyReadOnlyGuard.php`, `app/Services/LegacyUserRecoveryService.php`).
- `vendor/` se ne dira. Pinovi iz B1160 i B1161 važe i dalje, novih nema (promijenjenih fajlova u `vendor/` za ovaj paket: 0).
- Migracije: nema. Broj izvršenih migracija ostaje 80.
- Rute: generator očekuje 602 (razlika 0). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima 8667 fajlova (jedan novi fajl). Provjera prevodi 28 Blade prikaza, među njima i novi partial.

## Redoslijed

1. Preflight, samo čitanje: izvještaj 1131 i stanje B1163, stanje B1162 (mora biti `ROLLED_BACK` ili ga nema), `APP_URL` tačno `https://cms.ald1n.com`, 80 migracija izvršeno i nijedna na čekanju, digest svakog fajla koji se mijenja, svaki pinovani fajl u `vendor/`, prozor rezervne kopije.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1164.
3. Grupe redom (novi partial prije prikaza koji ga uključuju, servisi i komande, `bin/static-check.php`, provider, pa prikazi), poslije svake grupe provjera da sajt radi.
4. Prijem: stilovi, rute, izvorni markeri i ponovno stablo od 8667 fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`): novi partial se briše, ostali fajlovi dobijaju bajtove iz B1163.

## Prije pokretanja provjerite sami

1. Postavite `b1164-operator.zip` i `b1164-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1164-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1164-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `1131-B1163-INSTALLER-*.md` sa `B1163_FINAL=PASS_INSTALLED_B1163_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1163_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja `~/.ald1n-b1163-state/<id>` moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1163-coordinator.php`, `b1163-payload.php`, `b1163-app-check.php`, `b1161-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1163 niste ništa ručno mijenjali u `vendor/` ni u `apps/cms/current`. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1164-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1164-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1164-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje 1132 (na serveru su izvještaji do 1131). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih 35 fajlova na bajtove iz B1163, obrnutim redom.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1164-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s, linije `OVERLAY_OPCACHE_RESTART_WAIT` i `OVERLAY_OPCACHE_RESTART_RESULT` u izvještaju). Prolazi tek kad OPcache ponovo radi.
- Proba se pokreće na pet mjesta (preflight, invalidacija poslije instalacije i poslije vraćanja, svježina poslije vraćanja i poslije instalacije). Prozor do rezervne kopije zato računa `5 × 10 × 20 s = 1000 s` čekanja (pravilo `5*OPCACHE_RESTART_WAIT(200)` u izvještaju).
- Status `false`, OPcache koji nije učitan ili bilo koja druga greška vraćaju fajlove kao i ranije, bez čekanja.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema). Svaka druga faza je `HOLD` bez izmjena (`B1162_STATE_<faza>_NOT_ROLLED_BACK`), kao i B1162 radnik koji drži svoj lock. Izvještaji `1129-B1162-*.md` i `1130-B1162-*.md` nisu obavezni; ako postoje, po svakom broju tačno jedan, i njegov posljednji `B1162_FINAL` mora biti `HOLD...`.
- Poslije B1164 nikad ne pokrećite B1162 ni B1163 instalater ni njihov `--rollback`.

## Poznata ograničenja

1. `config/database.php` i `config/release.php` nisu u paketu (`--exclude`): generator ne isporučuje ništa iz `config/`. Na serveru ostaju stara `legacy` konekcija (sesija je i dalje read-only kroz `SET SESSION TRANSACTION READ ONLY`) i stari profili provjera.
2. Legacy komande, modeli i servisi obrisani na `main` ostaju na serveru kao siročad (`app/Console/Commands/Alpha2CleanupCommand.php`, `app/Console/Commands/LegacyCatalogDiffCommand.php`, `app/Console/Commands/LegacyCatalogSyncCommand.php`, `app/Console/Commands/LegacyCheckCommand.php`, `app/Console/Commands/LegacyDatabaseInfoCommand.php`, `app/Console/Commands/LegacyImportCommand.php`, `app/Models/CatalogSyncRun.php`, `app/Models/CatalogSyncState.php`, `app/Services/CatalogSyncService.php`, `app/Services/LegacyReadOnlyGuard.php`, `app/Services/LegacyUserRecoveryService.php`). Komande se i dalje registruju (`legacy:check`, `legacy:import`, `legacy:catalog-sync`, `legacy:catalog-diff`, `legacy:database-info`, `app:alpha2-cleanup`), ali ih raspored (`routes/console.php`) ne pokreće i nijedan fajl na `main` ih ne poziva; siročad koriste samo jedna drugu i model `User`.
3. Pošto `AppServiceProvider` više ne postavlja SQL čuvar, stari `legacy:check` prijavljuje `FAIL legacy SQL guard`. Stari `config/release.php` ga poziva u profilima `full`, `rc` i `stable`, pa `app:release-check` u tim profilima prijavljuje tu jednu provjeru kao neuspjeh dok se `config/` ne isporuči posebnim paketom. Profili `quick` i `standard` ga ne pozivaju.
4. Stari `config/release.php` prosljeđuje `--strict-legacy-grants` komandi `app:deployment-check`. Nova komanda prihvata tu opciju i ignoriše je, pa `app:release-check --strict` i dalje radi.
5. `.env.example` i obrisani alati iz `bin/` koje nijedan raniji paket nije isporučio ne idu sa paketom; to nisu runtime fajlovi.
6. Fajlovi `vendor/composer/` zavise od Composer builda. CI ih upoređuje kao INFO i pinuje izmjerene vrijednosti, a tačne pinove sa servera provjerava tek preflight na produkciji.
7. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
8. Cloudflare se ne dira.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; `legacy:*` komande na produkciji; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1164/generate.php <ciljni SHA> --base 0958f2f225ed5a7737eb1e2f432e150a84646bcc --chain-report docs/operations/1131-B1163-INSTALLER-20261130-190946.md --exclude config/database.php --exclude config/release.php
```

Generator piše `Payload.php` i ovaj README. Workflow `b1164-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
