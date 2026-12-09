# Otvorene provjere za vlasnika, osvježeno 2026-12-09

Autor: Ald1n (https://ald1n.com)
Baza: `origin/main` e78b0001 (stanje 9.12.: B1166 instaliran, MOB-07 i OTA završeni)

Fajl zadržava ime iz 8.12., ali sadrži samo ono što je stvarno otvoreno. Ništa ovdje ne mijenja host. U repou nema lozinki ni ključeva. Izlaz koji sadrži brojeve narudžbi ili imena kupaca ne lijepi u javni repo ni u javni PR.

Oznaka NIJE PROVJERENO znači da tvrdnju nisam mogao potvrditi iz repoa. Izvještaj 1135 (instalacija B1166) nije u repou, pa se ovdje oslanjam na `docs/HANDOFF-CURRENT.md` i `status/STATUS-20261208.md`.

## Šta je već zatvoreno (ne treba ništa raditi)

- B1166 (Laravel 13.44.1) je instaliran 9.12., izvještaj 1135.
- CMS-02: dry-run `commissions:fix-norate` nije našao nijednu narudžbu za ispravku. Zatvoreno.
- CMS-03: stara baza `icaffeco_cms` provjerena na hostu, zatvoreno.
- MOB-06: `X-Mobile-Client` nosi stvarnu verziju (PR 291). Builda 30 i 31 su još na oko 11 uređaja; nema radnje.
- MOB-07: stari v1.5 gate uklonjen (PR 348).
- OTA je objavljen: production, Android, grupa `84450405`, commit `d45ef2e2`. Povratna tačka je grupa `7bb0622b`.
- Raniji poglavlje B (OTA ili novi native build) je riješeno: Build 32 je objavljen, a OTA je izašao.

## Otvorene stavke

| # | Stavka | Ko | Šta |
|---|--------|----|-----|
| 1 | OTA na Build 32 | vlasnik | Provjera na uređaju |
| 2 | Offsite kopija backupa 227 | vlasnik | Preuzimanje, hash, šifrovan Drive |
| 3 | Prijava i dashboardi | vlasnik | Ručna provjera po ulogama |
| 4 | `staging.numanovic.com` | vlasnik | Mapiranje u cPanelu |
| 5 | CMS-01 i B1167 | vlasnik | Odluke |

## 1. OTA grupa 84450405 na uređaju s Buildom 32

Brojač preuzimanja je odmah poslije objave bio 0. Kod ne može da pokaže da li je neki uređaj stvarno preuzeo update; to se vidi samo na uređaju ili u EAS-u.

1. Na telefonu s Buildom 32 potpuno zatvori aplikaciju (ne samo minimizuj).
2. Otvori je, sačekaj nekoliko sekundi da preuzme update, zatvori je ponovo i otvori treći put.
3. Prođi kratki obilazak: prijava, lista artikala, jedna narudžba, podešavanja.
4. U EAS dashboardu (projekat `ald1n-mobile`, kanal `production`) provjeri da brojač preuzimanja grupe `84450405` više nije 0.

Ako se aplikacija ruši ili ekran ne radi, javi mi i ne radi ništa dalje; povratna tačka je grupa `7bb0622b`, a republish radim ja uz tvoj GO.

## 2. Offsite kopija backupa 227

Aplikacija čuva samo dva najnovija provjerena backupa (`BackupService::prune`), pa se backup 227 briše čim se naprave dva novija. Kopiraj ga prije toga. Putanja na hostu (`BACKUP_PATH`) i da li je 227 još tu NIJE PROVJERENO.

U cPanel terminalu, nalog `icaffeco`:

```bash
cd /home/icaffeco/ald1n-project/apps/cms/current
php artisan tinker --execute='echo json_encode(App\Models\BackupRun::query()->orderByDesc("id")->limit(6)->get(["id","backup_key","status","size_bytes","started_at","backup_path"]), JSON_PRETTY_PRINT), PHP_EOL;'
php artisan app:backup-verify --run=227; echo "RC=$?"
```

Očekivano: red s `id` 227 i status `completed`, a verify ispiše `PASS` i `RC=0`. Prva linija verifya (`Backup: <putanja>`) je folder koji kopiraš. Ako 227 nema u listi, kopiraj najnoviji `completed` backup i javi mi koji je to id.

Hash i veličina, u tom folderu (zamijeni `PUTANJA`):

```bash
du -sh PUTANJA
grep database_sha256 PUTANJA/manifest.json
sha256sum PUTANJA/database.sql.gz
```

Dva hasha moraju biti ista. Zatim:

1. Preuzmi cijeli folder preko postojeće FileZilla SFTP sesije ili cPanel File Managera. Ne pravi arhivu na hostu.
2. Na računaru uporedi hash: `Get-FileHash .\database.sql.gz -Algorithm SHA256`.
3. Folder sadrži bazu i privatne fajlove, pa ga prije Drivea šifruj (7-Zip AES-256 ili gpg), a lozinku čuvaj u password manageru. Ne šalji je u chat ni u repo.
4. Otpremi šifrovanu arhivu u Drive folder kojem pristup imaš samo ti i provjeri da je veličina ista.
5. Ne briši ništa na hostu i ne pokreći `app:backup-create` zbog ovoga.

Javi mi samo ID backupa, veličinu i da su hashevi jednaki.

## 3. Ručna provjera prijave i dashboarda

Poslije B1166 (nova verzija Laravela) niko nije ručno prošao prijavu po ulogama. Provjera ide u pregledniku, bez komandi.

1. Prijavi se na `https://cms.ald1n.com` kao SuperAdministrator, pa kao jedna uloga bez admin prava (ako imaš test nalog).
2. Provjeri da se dashboard učita bez greške i da su brojke pune (narudžbe, provizije, artikli).
3. Otvori Artikli, Narudžbe i Podešavanja; jedan PDF (dokument narudžbe) mora se otvoriti.
4. Odjavi se i prijavi ponovo. Prijava na mobilnoj aplikaciji je dio stavke 1.

Ako vidiš grešku 500, prazan dashboard ili vraćanje na prijavu, javi mi tačan ekran i vrijeme. Ne šalji snimke s imenima kupaca u javni repo.

## 4. `staging.numanovic.com`: mapiranje u cPanelu

Domena treba da pokazuje na svoj folder u cPanelu. Tačan folder i trenutno stanje DNS-a NIJE PROVJERENO, jer to nije u repou. Nije dio Ald1n sistema; ne diraj druge sajtove na računu.

1. cPanel, Domains: provjeri da `staging.numanovic.com` postoji i koji mu je Document Root.
2. Ako ga nema, dodaj subdomenu s odvojenim folderom (ne `public_html` glavnog sajta).
3. U DNS zoni provjeri da zapis za `staging` vodi na ovaj server.
4. Otvori `https://staging.numanovic.com`: stranica se mora učitati s važećim certifikatom.

Javi mi Document Root i šta preglednik prikaže.

## 5. Odluke

**CMS-01.** U `apps/cms/current/bin` ostaje 40 skripti (15 je već uklonjeno ili portovano u PHPUnit). Ostatak čeka tvoju odluku šta se s njima radi. Bez odluke ih ne diram.

**B1167.** Dizajn je u `tools/storefront/b1167/DESIGN-SR.md` (PR 345, dopuna FE-05 u PR 349). Briše zaostali `ReleaseIntegrityCommand.php` i FE-05 fajlove. Pitanja za tebe su u sekciji 9 tog fajla. Ništa nije implementirano ni instalirano; instalacija traži tvoj GO.
