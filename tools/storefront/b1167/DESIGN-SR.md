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

## 11. Dopuna: FE-05, uklanjanje `ald1n-liquid-glass-r3.js` i `vendor/liquid-glass-web/`

Odluka vlasnika (u chatu, dopuna dizajna): FE-05 ide u B1167. Samo dizajn, bez koda. Baza je ista kao gore (`main` `746708ee`), a sve o hostu je očekivanje, ne provjera.

### 11.1 Šta se briše i zašto je bezbjedno za aplikaciju

Četiri fajla, sva u `apps/cms/current/public/assets/js/`:

| Putanja | SHA-256 (bajtovi na `main`) |
|---|---|
| `ald1n-liquid-glass-r3.js` | `758c1185796e3b4ab831ae9caf59e4edad258738e102ecb56965844c0a777839` |
| `vendor/liquid-glass-web/LICENSE` | `5a2ca216f7082505d22e4edd29a3fe35f87ec416f9496abd9e06f4c3c26c5bad` |
| `vendor/liquid-glass-web/geometry.js` | `3427113da4a325db1970598199d76217c491eee98f7e0c48b71f8243e0828157` |
| `vendor/liquid-glass-web/liquid-glass.js` | `35b6ae3fb6f6a3ec4cc9f141c98a6fca89cc274494b12b0473f7d23eb935268b` |

Dokaz da je kod mrtav, iz pretrage `main` stabla: `app/` i `resources/` ne sadrže nijednu referenciju na `ald1n-liquid-glass-r3` ni na `liquid-glass-web/`; jedini uvoz je unutar samog `r3.js` (`import ... from './vendor/liquid-glass-web/liquid-glass.js'`). Testovi: `BackToTopContractTest` pominje `vendor/liquid-glass-web.css` (to je CSS orphan, drugi fajl, ostaje) a `liquid-glass-browser-smoke.cjs` samo komentar. U `public/assets/js/` ostaju `cart-ui.js`, `dictionary-sort-manager.js`, `product-media-manager.js`, `ux-runtime.js`, pa folder `public/assets/js/` ostaje; folder `vendor/` ispod njega nema drugog sadržaja na `main`.

### 11.2 Šta je u tom stanju na hostu

- `r3.js`: B1158 ga mijenja (`Payload.php` red 44 i 147: pre `3a40e01d…`, post `758c1185…`). Poslije B1158 nijedan payload ga ne dira (pretraga `tools/storefront`: samo B1158). Digest na `main` je identičan B1158 post digestu, pa je očekivani digest na hostu `758c1185…`.
- Tri vendor fajla: nijedan instalater ih ne mijenja. Njihov host digest dolazi iz osnovnog runtime manifesta B1134 (`runtime-manifest.json` u payloadu, izvor `ef3f927b`), koji nije u repozitoriju kao tekst. Digesti iz tabele su bajtovi sa `main`; u repozitoriju su poslednji put dirnuti u starim `vendor(cms): pin kwlck…` komitovima, pa se očekuje da su isti, ali to NIJE dokazano dok se ne uporedi sa manifestom. Generator B1167 mora to da provjeri i da stane ako se razlikuju.
- Nijedan od ova četiri fajla nije ni u jednom `ORPHANS`/`ORPHANS_ALL` do B1166 (to su CSS/Blade orphani i `ReleaseIntegrityCommand.php`). Dakle nisu "zadržani orphani", nego redovni fajlovi stabla od 8686 koje će B1167 prvi put obrisati po odluci vlasnika. `public/assets/css/vendor/liquid-glass-web.css` je zasebna stvar: ostaje među zadržanim orphanima i ne briše se (nije u odluci FE-05).

### 11.3 `runtime-directories.json` i njegov pin

- Red 43 je `"public/assets/js/vendor/liquid-glass-web"`. Fajl je pinovan na `1e790c20fb9712d416399975d6cbcce3be1bd2dc12ede59a95f2e1cc75ea7e3e`. Isti red `printf` pina nalazi se u svih osam workflowa: `b1158`, `b1160`, `b1161`, `b1162`, `b1163`, `b1164`, `b1165`, `b1166` (provjereno pretragom `.github/workflows`; `b1159` workflow ne postoji).
- Fajl opisuje direktorijume istorijskog B1134 runtime tara (`sourceCommit` `ef3f927b`, `runtimeTarSHA256` `be650042…`). Koordinator-fixture ga učitava samo da napravi kandidat stablo iz tog starog manifesta (`InstallFileOps::candidate($stage,$candidate,$manifest,$directories)`), a svi stari instalateri i njihovi fixture-i moraju i dalje da grade to stablo, uključujući ta tri fajla.
- Odluka: `runtime-directories.json` se NE mijenja. Izmjena bi slomila pin u svih osam workflowa istovremeno, a ništa ne dobija: red opisuje stanje iz kojeg lanac polazi, ne stanje poslije B1167. Direktorij na hostu se uklanja drugim putem (11.5).
- Ako bi vlasnik ipak tražio izmjenu: novi SHA-256 ide u svih osam workflowa u istom PR-u, sa jednim komitom, a B1167 workflow ga nosi od početka. Ne preporučuje se.

### 11.4 Šta instalateri od B1161 naviše očekuju u hostovom stablu

- B1161 do B1166 računaju očekivano stablo iz manifesta (`hostManifest()`, `applied()`, `installedTreeFiles()`), i provjera stabla poredi stvarno stablo sa tim manifestom: `activeTreeEqualsManifestPlusB1146…B1165` u B1166. Ta ista cjelina uključuje ova četiri fajla sa digestima iz 11.2. Brojevi: B1166 očekuje 8686 prije i poslije sebe; dodavanje B1167 mijenja to u 8686 − 1 (`ReleaseIntegrityCommand.php`) − 4 = 8681.
- Zato poslije B1167 svi stariji instalateri (B1161 do B1166, i njihovi `--rollback`) staju sa `HOLD` bez izmjena, jer stablo ima 8681 fajlova, a oni traže 8686 sa ovim fajlovima. To je ponašanje koje želimo (fail-closed) i isti princip kao u tački 4: B1167 README to izričito kaže.
- `Payload.php` fajlovi B1158 do B1166 su izlaz generatora; `--check` pada ako se ručno mijenjaju. Pinovi na `ald1n-liquid-glass-r3.js` u `b1158/Payload.php` (red 44 i 147) ostaju netaknuti kao istorijski dokaz. B1167 `Payload.php` dobija nova polja:
  - `DELETIONS`: lista od 5 putanja sa pre digestom (4 fajla iz tabele u 11.1 plus `ReleaseIntegrityCommand.php` iz tačke 3). `ORPHANS_ALL` ima 23 reda (24 minus `ReleaseIntegrityCommand.php`); ova četiri fajla nikad nisu bila u njemu.
  - `TREE_FILES_BEFORE=8686`, `TREE_FILES_AFTER=8681`.
  - `FOLDERS_REMOVED`: `public/assets/js/vendor/liquid-glass-web` i `public/assets/js/vendor` (samo ako su prazni, 11.5).
- Generator B1167 uzima `--prev-payload` B1166 i diff sa `main`; brisanje je novi tip koraka `delete` (već opisan u tački 5), sa pre digestom koji mora da se poklopi, inače `HOLD`.

### 11.5 Kako B1167 skida fajlove sa hosta bez lomljenja starih lanaca

Redoslijed koraka, svaki sa provjerom pre digesta i bez linkova:

1. Preflight (samo čitanje): stablo 8686, 602 rute, 80 migracija; digesti ova četiri fajla poklapaju se sa 11.1 i sa B1134 manifestom; nijedan nije link; `ReleaseIntegrityCommand.php` kao u tački 3 ovog dokumenta. Ako se bilo koji digest razlikuje: `HOLD`, nula izmjena.
2. Kopija sva četiri fajla u privatni prostor B1167 (kao `ReleaseIntegrityCommand.php` u tački 5), provjera digesta kopija.
3. `rename` u privatni prostor, ne `unlink`: prvo `ald1n-liquid-glass-r3.js` (uvoznik), pa `liquid-glass.js`, `geometry.js`, `LICENSE`. Redoslijed je važan samo za čitljivost greške: nijedna stranica ne učitava ove fajlove, pa nema prozora u kojem bi nešto pucalo.
4. `rmdir` za `public/assets/js/vendor/liquid-glass-web`, pa za `public/assets/js/vendor`, samo ako su prazni (`rmdir` odbija neprazan direktorijum, što je tražena zaštita). Ništa drugo se ne briše u tim folderima; ako se nađe neočekivan fajl, korak staje sa `HOLD` i ne dira ga.
5. OPcache: ovo su statički JS fajlovi, PHP ih ne kešira. `opcache_invalidate` je potreban samo za `ReleaseIntegrityCommand.php` (tačka 5). Cloudflare i browser keš: nijedna stranica ne referencira ove URL-ove, pa nema potrebe za purge-om; informativno se bilježi HTTP odgovor za `/assets/js/ald1n-liquid-glass-r3.js` poslije (očekuje se 404, ne gate).
6. Provjere poslije: stablo 8681, rute 602, `/`, `/katalog`, `/api/v1/` kao prije, i da nijedan Blade/CSS ne traži obrisane fajlove (već dokazano u 11.1 na izvoru, na hostu se provjerava `grep -rl` nad `resources/views`).
7. Jedan izvještaj, isti kao za `ReleaseIntegrityCommand.php`; jedan lanac koraka, jedno stanje u `~/.ald1n-b1167-state`.

Rollback: ista komanda `--rollback` vraća svih pet fajlova iz privatnog prostora (provjera digesta, `rename` natrag, `mkdir` roditelja ako ih nema, mode i grupa kao ostali fajlovi), stablo opet 8686. Ako je privatni prostor izgubljen: `HOLD`, bajtovi iz gita (`git show 746708ee:apps/cms/current/public/assets/js/...` za sva četiri fajla, i `0958f2f2^:` za `ReleaseIntegrityCommand.php`), uz provjeru digesta.

### 11.6 Šta se mijenja u repozitoriju (budući PR, ne ovaj dizajn)

- Brisanje četiri fajla iz `apps/cms/current/public/assets/js/` na `main` (zasebni PR, FE-05), prije nego što se generiše B1167 paket.
- Generator, `Payload.php`, koordinator i workflow `b1167-installer.yml` (sa svih osam postojećih `printf` pinova plus pinovima B1167, pa se provjerava da `runtime-directories.json` ostaje `1e790c20…`).
- `docs/operations/000-LATEST.md` i `AGENTS.md` tek poslije instalacije na hostu.
- U `apps/cms/current` nema drugih izmjena za FE-05. `UPGRADE-MANIFEST-SHA256.txt`/`UPGRADE-FILE-LIST.txt` ne pominju ova četiri fajla (provjereno), pa se ne diraju.

### 11.7 Rizici i otvorena pitanja za ovu dopunu

1. Host digest tri vendor fajla nije provjeren u odnosu na B1134 manifest (11.2). Prije pisanja koda: uporediti sa `runtime-manifest.json` iz B1134 payloada; ako se razlikuju, B1167 nosi te digeste, ne ove sa `main`.
2. Poslije B1167 stari lanac ne smije da se pokrene (11.4). README mora da kaže da je B1161 do B1166 zabranjen, uključujući `--rollback` istih.
3. Prvo brisanje `.js` fajlova i direktorijuma na hostu proširuje izuzetak iz pitanja 1 u tački 9: vlasnik za FE-05 dopušta brisanje četiri fajla i foldera koji ostanu prazni, pored jednog fajla `ReleaseIntegrityCommand.php`. Pravilo "nema brisanja na hostu" ostaje za sve ostalo (preporuka).
4. Ako vlasnik želi da `runtime-directories.json` ipak bude ažuriran (11.3), to postaje odvojen PR sa izmjenom pina u osam workflowa; preporuka je da se ne radi.
5. `tools/storefront/b1167/` je trenutno samo dizajn. Fixture za brisanje mora imati negativne testove: neočekivan fajl u `vendor/liquid-glass-web`, pogrešan pre digest, symlink na putanji, fajl već odsutan (idempotentno), prekid između kopije i rename-a.

Nije provjereno u ovoj dopuni: stvarno stanje hosta, digesti tri vendor fajla u B1134 manifestu, ponašanje na Linux CI-ju, i da li je pretraga `main` stabla za reference potpuna van `apps/cms/current/app`, `resources`, `tests`, `bin`, `public` i `tools/storefront`.
