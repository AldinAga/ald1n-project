# B1167 – dizajn: uklanjanje zaostalog `ReleaseIntegrityCommand.php` sa servera

Autor: Ald1n <https://ald1n.com>

Status: samo dizajn. Nema koda instalatera, ništa nije pokrenuto na serveru, ništa nije instalirano. Baza dizajna je `origin/main` `746708ee`, a B1166 je u njemu kao PR 344 (vendor bajtovi Laravela 13.44.1) i još nije instaliran na serveru. Sve što piše o stanju servera poslije B1166 je očekivanje iz `tools/storefront/b1166/README-SR.md` i `Payload.php`, ne provjera.

## 1. Zašto B1167 postoji

PR 289 (`0958f2f2`) je na `main` uklonio komandu `app:release-integrity` i `MANIFEST-SHA256.txt`. Instalateri B1163 do B1166 ne brišu ništa na serveru (pravilo vlasnika: nema brisanja na hostu), pa je `app/Console/Commands/ReleaseIntegrityCommand.php` ostao kao zadržani orphan. Njegov pin je `e951da1943a5144d052bc21513c2754392bccb0a71612c909d46e12d0d915e4e`:

- `tools/storefront/b1164/Payload.php` red 121 (`ORPHANS_ALL`).
- `tools/storefront/b1165/Payload.php` red 236 (`ORPHANS_ALL`).
- `tools/storefront/b1166/Payload.php` red 291 (`ORPHANS_ALL`). Tu je `ORPHANS` prazan, pa se fajl na serveru čuva samo preko pinovanog stabla.

Posljedica na serveru: `php artisan list` i dalje prijavljuje mrtvu komandu `app:release-integrity`, a stablo ima jedan fajl koji `main` ne poznaje. Šteta je mala, ali svaki naredni instalater mora da nosi taj pin dalje.

## 2. Baza lanca

B1167 se ne smije pokrenuti prije nego što je B1166 instaliran. Uslovi, svi provjereni u preflightu, samo čitanjem:

1. Postoji tačno jedan izvještaj `1135-B1166-INSTALLER-*.md` sa `B1166_FINAL=PASS...`, `INSTALLED_PASS` i `EXIT=0`. Njegov SHA-256 i id stanja idu u `Payload.php` kao `CHAIN_REPORT_SHA256` i `CHAIN_STATE_ID`, isti obrazac kao B1166 prema izvještaju 1134.
2. Stablo ima 8686 fajlova, 602 rute, 80 izvršenih migracija, `composer.lock` `aa29a097…`.
3. `~/.ald1n-b1162-state` je `ROLLED_BACK` ili ga nema (kao u B1166).
4. `APP_URL` je tačno `https://cms.ald1n.com`.

Ako B1166 završi sa `HOLD`, B1167 se ne priprema dalje. Ako B1166 završi sa vraćanjem na 13.40.0, B1167 dobija bazu 8672 umjesto 8686 i njegov paket se pravi iznova, jer su pinovi lanca drugi.

## 3. Šta se tačno mijenja

Obavezno, jedan fajl:

- `app/Console/Commands/ReleaseIntegrityCommand.php` (pre digest `e951da19…`, post: fajla nema). Novi tip koraka `delete`.

Posljedice za pinove, izvedene iz tog jednog koraka:

- Stablo poslije instalacije ima 8685 fajlova (8686 minus 1). Prolazi kroz isti izvedeni račun kao `installedTreeFiles()`: broj se računa, ne kuca dvaput.
- `ORPHANS_ALL` u novom `Payload.php` ima 23 reda (24 minus ovaj).
- Provjera stabla (`LeanGates::verifyTree`) poredi stablo sa manifestom. Novi manifest je B1166 manifest bez ovog unosa; `applied()` mora da zna za `delete` i da odbije brisanje putanje koja nema tačno taj pre digest.
- Rute (602), migracije (80), `composer.lock` i vendor ostaju kakvi jesu. Nema izmjene `config/`, nema migracija, nema rezervne kopije baze.

Neobavezno, odluka vlasnika (tačka 9): host `MANIFEST-SHA256.txt`. Generator B1162 do B1166 tu putanju izuzima jer je izvan runtime korijena (`generate.php`, komentar uz `EXCLUDED_FILES`), pa o njoj lanac ne zna ništa: ni da li postoji na serveru, ni njen digest. Digest se ne može pinovati iz CI-ja. Zato je preporuka da je B1167 ne dira, osim ako vlasnik pokrene jednu samo-čitajuću komandu koja ispiše postoji li fajl i njegov SHA-256 (ista logika kao `host-state.tsv` u B1160). Bez tog dokaza korak se ne piše.

## 4. Šta se dešava sa pinovima u B1164 i B1165

Ništa se u njima ne mijenja. Njihovi `Payload.php` fajlovi su izlaz generatora i CI pada ako se ručno izmijene (`--check`). Oni su istorijski i ostaju u repozitoriju kao dokaz, kao B1162 do B1164 poslije B1166.

- B1166 `Payload.php` je `--prev-payload` za B1167 generator. Generator iz njega prepisuje `ORPHANS_ALL`, uklanja jedan red i ne dira ostalo.
- B1164, B1165 i B1166 instalateri su poslije B1167 zabranjeni. To uključuje i njihove `--rollback` komande: stablo od 8685 fajlova ne odgovara njihovim manifestima, pa bi završili sa `HOLD` bez izmjena. To je ponašanje koje želimo (fail-closed), ali README B1167 mora to izričito da kaže.
- B1166 `README-SR.md` i `DESIGN-SR.md` se ne diraju. B1167 README nosi rečenicu da se od B1167 računa 8685.

## 5. Kako se briše (dizajn koraka `delete`)

Nema prvog brisanja bez traga. Redoslijed u koordinatoru:

1. Preflight: digest fajla je `e951da19…`, nije link, nije izmijenjen, nijedan drugi fajl iz tog direktorijuma nije dirnut (stablo 8686 sa B1166 manifestom).
2. Kopija fajla u privatni prostor B1167 (isti obrazac kao privatne kopije u B1166), provjera digesta kopije.
3. Umjesto `unlink` odmah: `rename` u privatni prostor B1167 (isti fajl sistem, atomski, nema prozora bez fajla i bez kopije).
4. `opcache_invalidate($putanja, true)` za taj jedan fajl kroz probu koja radi preko web zahtjeva (kao B1163/B1166 `OverlayProbe`). `opcache_reset` ostaje zabranjen.
5. Provjere poslije: `php artisan list` ne sadrži `app:release-integrity`, `route:list` daje 602, `/`, `/katalog` i `/api/v1/` rute odgovaraju kao prije, stablo 8685.
6. Jedan konačni izvještaj `docs/operations/<broj>-B1167-INSTALLER-*.md`. Očekivani broj je 1136 ako je 1135 izvještaj B1166 (najveći postojeći plus 1).

Nova je samo grana `delete`, oko 100 linija koda, ali je to prvi korak u lancu koji nešto uklanja. Zato mu treba poseban negativni test: pogrešan pre digest, putanja izvan allowliste (dozvoljena je samo ta jedna), simbolički link na toj putanji, fajl već odsutan (idempotentno ponavljanje), prekid između kopije i rename-a.

## 6. Vraćanje

`--rollback` vraća fajl iz privatnog prostora na `app/Console/Commands/ReleaseIntegrityCommand.php`: provjera digesta `e951da19…`, `rename` natrag, `opcache_invalidate` za taj fajl, stablo 8686. Prekinuto vraćanje ista komanda nastavlja. Ako je privatni prostor izgubljen, vraćanje staje sa `HOLD` i traži fajl iz repozitorija: bajtovi su dostupni u gitu na `main` prije `0958f2f2` (`git show 0958f2f2^:apps/cms/current/app/Console/Commands/ReleaseIntegrityCommand.php`), što se provjerava digestom, ne povjerenjem.

Rollback B1167 ne diraj B1166 stanje: poslije njega stablo je opet 8686 i vrijedi B1166 manifest.

## 7. Pravila za server

- Prvi korak na hostu je isključivo preflight (dry-run): samo čitanje, bez ijedne izmjene, sa izvještajem koji kaže šta bi se promijenilo. Instalacija je zasebna komanda, tek poslije pregleda tog izvještaja.
- CloudLinux (Unlimited.rs): skripte samo pod `/home/icaffeco/ald1n-project/incoming`, izvještaji samo pod `docs/operations`, bez `<(`, `>(`, `/dev/fd`, `python3`; `bash -n` i statička provjera prije isporuke; terminal se čisti na početku; jedna komanda `bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh`, bez ručnog `sha256sum`.
- Composer se na serveru ne pokreće. B1167 ne dira `vendor/`, `composer.lock`, `config/` ni `.env`.
- OPcache: samo `opcache_invalidate` po fajlu kroz probu, nikad `opcache_reset`. Čekanje na `OVERLAY_OPCACHE_RESTARTING` kao u B1163 (do 10 × 20 s po probi). Jedno pokretanje pravi malo proba (preflight, poslije brisanja, poslije eventualnog vraćanja), pa je prozor rezervne kopije mnogo kraći od B1166.
- Instalater ne prijavljuje korisnika, ne šalje poštu, ne dira Storefront prekidač i ne dira WordPress sajtove na istom nalogu.
- Ne brisati `~/.ald1n-stage` ni `incoming/` fajlove ranijih paketa (pinovani su u preflightu).
- Pokretati van prozora rezervne kopije (02:30 dnevno, 03:10 nedjeljom), kao i B1166.

## 8. Procjena rizika

Ukupno nizak. Fajl je mrtav kod: `main` ga nigdje ne poziva, a komanda se registruje samo skeniranjem direktorijuma. Pravi rizik je procesni, ne funkcionalni.

1. Prvo brisanje u lancu: nova grana koda u koordinatoru koji je velik (oko 300 KB). Ublažavanje: `rename` u privatni prostor umjesto `unlink`, negativni testovi iz tačke 5, nezavisan pregled prije nego što se paket nudi vlasniku.
2. Stara pravila "nema brisanja na hostu" (B1156 do B1166) moraju biti izričito promijenjena odlukom vlasnika, jer je ovo izuzetak sa jednim fajlom.
3. Zaostala referenca na komandu (npr. stari cron ili `config/release.php` iz B1165 koji i dalje traži provjeru `release_integrity`). Prije implementacije provjeriti: `rg ReleaseIntegrity` i `release-integrity` u `app/`, `routes/`, `config/`, `bootstrap/` i cron unosima. Za ovaj dizajn je pretraga cijelog stabla prekinuta zbog vremena, pa to nije dokazano.
4. Optimizovani classmap (B1161 pinovi, zastario) može da sadrži unos za ovu klasu. Unos prema nepostojećem fajlu je bezopasan dok se klasa ne traži; komande se učitavaju skeniranjem direktorijuma. Dokazati u fixture-u.
5. B1166 mora prvi da prođe. Cijeli lanac B1167 zavisi od 8686 i izvještaja 1135.

## 9. Otvorena pitanja za vlasnika

1. Dozvoljava li se prvo brisanje fajla na hostu (izuzetak od pravila "nema brisanja") samo za ovaj jedan fajl, uz privatnu kopiju?
2. `MANIFEST-SHA256.txt`: da li postoji na serveru? Ako da, pokrenuti jednu samo-čitajuću komandu za digest, pa tek onda ući u B1167. Bez toga se ne dira.
3. Ostaje 23 zadržana orphana u `ORPHANS_ALL` (10 starih CSS/Blade fajlova, `AuthDoctorCommand.php.backup`, `IdempotencyKey.php` i 11 legacy fajlova iz PR 297). Čisti li se samo `ReleaseIntegrityCommand.php`, ili isti paket nosi i ostale mrtve fajlove? Preporuka: samo ovaj jedan, ostalo kasnije i zasebno.
4. Samostalan mali paket ili spajanje sa prvim sljedećim većim overlay-em sa `main` (od `17918c4a` do danas ima izmjena u `apps/cms/current`)? Preporuka: samostalan, jer je mali, brzo se vraća i ne miješa nove izmjene aplikacije.
5. Prozor instalacije i potvrda da B1166 mora da bude `INSTALLED_PASS` (izvještaj 1135) prije bilo čega.

## 10. Plan provjere (kad dođe red na implementaciju)

1. Generator: `--check` pada ako `Payload.php` nije tačan izlaz. Negativni testovi iz tačke 5.
2. Fixture koordinatora (kao B1166): srećna putanja, tamper pre digesta (`HOLD`, nula izmjena), prekid između kopije i rename-a, ponovno pokretanje, rollback, ponovljeni rollback.
3. Skeniranje skripti (tačka 7) i `bash -n`.
4. Provjera da `app/` bez fajla učitava aplikaciju: 602 rute, 80 migracija, PHPUnit nad cijelim `main` stablom (komanda ne postoji ni u testovima).
5. Host (vlasnik, ne sada): jedan preflight, pa instalacija, pa izvještaj 1136. Kriterijum prijema: stablo 8685, 602 rute, sajt i API zdravi, komande `app:release-integrity` nema u `artisan list`.

Nije provjereno: stvarno stanje servera poslije B1166 (nije instaliran); postoji li `MANIFEST-SHA256.txt` na serveru; sve reference na komandu van `app/` i `routes/`; ponašanje na Linux CI-ju.
