# B1167 – čišćenje CMS-a: brisanje 5 fajlova poslije B1169

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1169 (izvještaj 1138, 8694 fajlova, 602 ruta, izvor `3a082216`) i dovodi produkciju na `origin/main` 0b55fbc0 (`0b55fbc0d304ab04abbd27c4b1c6628515e0b830`). Ne šalje nijedan fajl aplikacije. Vendor se ne mijenja, nema migracija i Composer se na serveru ne pokreće.

## Šta se briše

Vlasnik je odlučio da se ukloni tačno ovo:

- `app/Console/Commands/ReleaseIntegrityCommand.php`
- `public/assets/js/ald1n-liquid-glass-r3.js`
- `public/assets/js/vendor/liquid-glass-web/LICENSE`
- `public/assets/js/vendor/liquid-glass-web/geometry.js`
- `public/assets/js/vendor/liquid-glass-web/liquid-glass.js`

Poslije toga se uklanjaju i dva prazna foldera: `public/assets/js/vendor/liquid-glass-web` i `public/assets/js/vendor`. Folder `liquid-glass-web` smije sadržavati samo tri pinovana fajla; ako u njemu ima bilo čega drugog, instalacija staje prije izmjene.

Šta ostaje: `MANIFEST-SHA256.txt` se ne mijenja (njegov SHA-256 je pinovan i provjerava se prije i poslije). Ostalih 25 orphana (fajlovi koje je izvor obrisao, a koji su na serveru ostali) se ne diraju. Komanda `app:release-integrity` nestaje sa fajlom, a ništa je ne poziva.

Stablo: 8694 fajlova prije, 8689 poslije. Rute ostaju 602, a broj izvršenih migracija 80. Ovo važi za stanje hosta kakvo je poslije B1169; za stanje sa feedom vidi sljedeći odjeljak.

## Feed za trazimnudim na hostu (B1167b)

Prvi pokušaj (izvještaj 1139, `HOLD_PREFLIGHT_BLOCKED`, bez ijedne izmjene) je stao zato što je host već imao feed za trazimnudim (PR 374). Feed je na host uklopljen ručno; nijedan naš instalater ga nije isporučio. Zato se na hostu razlikuju tri fajla od onoga što B1169 pretpostavlja (`app/Providers/AppServiceProvider.php`, `routes/web.php`, `config/services.php`), postoje dva fajla više (`app/Services/AdFeedService.php`, `app/Http/Controllers/AdFeedController.php`) i ruta je jedna više.

B1167b te fajlove samo usvaja kao drugu pinovanu osnovicu i nikad ih ne piše. Instalater prihvata tačno dva stanja i nijedno treće:

- čisto stanje B1169: tri fajla imaju digeste iz B1169, feed fajlova nema, stablo 8694 prije i 8689 poslije, rute 602;
- stanje hosta sa feedom: svih pet fajlova ima pinovane digeste iz izvještaja 1139, stablo 8696 prije i 8691 poslije, rute 603 prije i poslije.

Miješano stanje, treći digest bilo kojeg od pet fajlova, feed fajl koji fali ili se razlikuje, ili feed fajl na čistom stablu završava sa `HOLD` bez izmjene. Preflight u izvještaju ispisuje koja osnovica je nađena (`hostBaseline`). Ruta feeda se ne računa kao nova ruta ovog paketa.

PR 379 (B1170) više nije potreban i ne koristi se. Raniji pokušaj ostavlja stanje `HOLD_PREFLIGHT_BLOCKED`; novo pokretanje ga prihvata i ponavlja preflight. Izvještaj ovog pokušaja je 1140.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ona ide van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom.

Za vrijeme instalacije (oko 10 minuta) ne koristite prijavu pomoću passkey-a i ne koristite aplikaciju. Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan, a instalater svaku novu liniju greške u logu računa kao neuspjeh. To je pri prvom pokušaju izazvalo vraćanje B1169. Ako se to ipak desi, instalacija se vraća na stanje poslije B1169 i može se pokrenuti ponovo.

## Zabrana ponovnog pokretanja ranijih paketa

Ne pokrećite ponovo B1161, B1163, B1164, B1165, B1166, B1168 ni B1169, ni njihov `--rollback`. Svi su instalirani i ponovno pokretanje ili vraćanje bi diralo fajlove koje je kasniji sloj već zamijenio. Isto važi za sve starije pakete. `--rollback` za B1167 smijete pokrenuti samo kada ga izvještaj nudi.

## Redoslijed

1. Preflight, samo čitanje: izvještaj 1138 i stanje B1169, `APP_URL` tačno `https://cms.ald1n.com`, migracije bez čekanja, SHA-256 svakog fajla za brisanje, sadržaj foldera `liquid-glass-web`, `MANIFEST-SHA256.txt`, prozor rezervne kopije. Bilo koja razlika znači `HOLD` bez izmjene.
2. Svaki fajl se jednim `rename` pomjera u privatni folder stanja (isti disk, bez kopiranja), pa se uklanjaju prazni folderi, najdublji prvi.
3. Prijem: rute, komanda `app:release-integrity` više ne postoji, stablo od 8689 fajlova, `MANIFEST-SHA256.txt` nepromijenjen, javne strane.

Bez migracija nema rezervne kopije baze. Vraćanje je povratak fajlova iz privatnog foldera (`PASS_ROLLED_BACK_BY_OWNER`): istim bajtovima, modom i vremenom, a prazni folderi se prave ponovo sa starim modom i grupom.

## Prije pokretanja provjerite sami

1. Postavite `b1167-operator.zip` i `b1167-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1167-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1167-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `1138-B1169-INSTALLER-*.md` sa `B1169_FINAL=PASS_INSTALLED_B1169_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1169_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja moraju biti oni iz koordinatora. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1169-coordinator.php`, `b1169-payload.php`, `b1169-app-check.php`, `b1168-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1169 niste ništa ručno mijenjali u `vendor/`, `config/` ni u `apps/cms/current` (osim feeda za trazimnudim opisanog gore), i niste pokretali Composer.

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1167-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1167-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje 1140 (na serveru su izvještaji do 1138). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih 5 fajlova iz privatnog foldera, obrnutim redom, i pravi prazne foldere ponovo. Fajl koji na putanji već postoji se ne prepisuje, a izvještaj ga imenuje. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prijava tada nije dokazana (alat se ne prijavljuje): prijavite se i otvorite dashboard. Istu komandu poslije toga ne ponavljajte, jer bi to bila nova instalacija.
- Prijem koji ne može da se ocijeni završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1167-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s). Jedno pokretanje pravi najviše 6 proba, pa prozor do rezervne kopije računa `6 × 10 × 20 s = 1200 s` čekanja. Cijeli prozor instalater sam izračuna i upiše u izvještaj kao `requiredWindowSeconds`.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema).

## Poznata ograničenja

1. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
2. Cloudflare se ne dira.
3. Provjera greške u Laravel logu broji svaku novu liniju greške, pa tuđa greška u istom prozoru (passkey) obara instalaciju; zato gornje upozorenje.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1167/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Zadani prethodnik je `tools/storefront/b1169/Payload.php`, zadani izvještaj je 1138. `--ship-vendor` i `--ship-config` se odbijaju, jer B1167 ne šalje nijedan fajl. Workflow `b1167-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
