# Google Play: Data safety i brisanje naloga (izdanje play3)

Radni materijal za obrazac Data safety u Play Console. Nije pravni savet; pravna pitanja su na kraju.

Oznake: **[kod]** potvrđeno u kodu na `main` (d4f79859, 15.12.2026; putanje su u zagradama), **[odluka vlasnika]** navedeno u zadatku ili planu `docs/plans/account-deletion-plan-SR.md`, **NIJE POTVRĐENO** nije provjereno iz koda (stanje Play Console, izdanja u prodavnici, hosta).

Kamera/skener parkirani, nisu u izdanju (vidi docs/parked-features/camera-barcode.md). Data safety obrazac se popunjava BEZ kamere i bez slika sa uređaja.

## Brisanje naloga (Play zahteva oba) [kod]

Rok mirovanja je 30 dana, na jednom mjestu: `config/account_deletion.php`, varijabla `ACCOUNT_DELETION_GRACE_DAYS`, podrazumijevano 30 (ranije 14; zahtjevi zakazani prije izmjene zadržavaju svoj rok, **NIJE POTVRĐENO** u kodu, navedeno u planu). Isti rok važi za samouslužno i administratorsko brisanje. Ekran u aplikaciji ima rok upisan kao konstantu 30 (`DELETION_GRACE_DAYS`), pa se uz promjenu varijable mora promijeniti i aplikacija.

### 1. Samouslužno brisanje u aplikaciji
- Put: Nalog, Bezbednost, Brisanje naloga (ekran `account/delete`, dugme "Brisanje naloga" u `account/security.tsx`).
- API: `POST /api/v1/account/deletion` (ograničenje `api-sensitive`), `GET` za stanje, `DELETE` za poništavanje iz prijavljene sesije (`routes/api.php`).
- Korisnik potvrđuje lozinkom ili Google ID tokenom izdatim u posljednjih 5 minuta (`UserDeletionService::assertGoogleIdentity`). Pokušaji lozinke dijele budžet sa promjenom lozinke.
- Odmah: nalog se blokira, opozivaju se sesije, tokeni, uređaji i restore kredencijali, počinje rok mirovanja i šalje se e-pošta sa linkom za poništavanje. Ako ta e-pošta ne može da se pošalje, zahtjev se poništava (503). Aplikacija poslije uspjeha traži ponovnu prijavu.
- Nalog sa administratorskom ulogom ili sa aktivnim radom (porudžbine, zaduženja) može da pokrene brisanje samo ako postoji drugi aktivni SuperAdministrator koji preuzima rad.

### 2. Javna stranica `/brisanje-naloga`
- URL za polje "Delete account URL" u Play Console: `https://cms.ald1n.com/brisanje-naloga` (rute u `routes/web.php`, bez prijave).
- Tok: unos e-pošte, link za potvrdu važi 60 minuta, poslije potvrde počinje rok mirovanja, poništavanje linkom iz e-pošte. Odgovor je isti bez obzira da li nalog postoji; forma ima Turnstile kad je uključen.
- Stranica navodi "Ald1n aplikaciji" i put u aplikaciji. **NIJE POTVRĐENO**: da li se to poklapa sa nazivom aplikacije ili developera kako ga prikazuje Play.
- Prijavljeni korisnik na webu (`POST /account/deletion`) uz lozinku, osim naloga napravljenog Google prijavom koji nikad nije imao lozinku (`needsPassword`).

### 3. Administratorsko povlačenje naloga
- Samo SuperAdministrator (inače 403), ne može sebe ni drugog SuperAdministratora, i ne može nalog koji je već blokiran ili povučen (422; to uključuje nalog sa aktivnim zahtjevom za brisanje) (`UserRetirementService::retire`, `execute`).
- Traži razlog (5 do 500 znakova) i lozinku administratora; ograničenje `admin-write`. API: `GET` i `POST /api/v1/admin/users/{user}/retirement`, web: `/admin/users/{user}/retirement`. Aplikacija (`admin/users/[id]`) uz to traži kucanje `OBRISI`; to je zaštita samo u aplikaciji, server traži razlog i lozinku.
- Povlačenje je odmah i nepovratno: nalog se blokira i dobija `retired_at`, porudžbine i aktivna zaduženja prelaze na administratora. U istoj transakciji upisuje se zahtjev sa izvorom `admin` i rokom iz konfiguracije (`scheduleAdminAnonymization`). Ako tabela zahtjeva ne postoji, povlačenje se poništava (503), da lični podaci ne ostanu.
- Bez e-pošte osobi i bez linka za poništavanje. Pregled posljedica vraća `personal_data_erased_after_days`, a odgovor povlačenja `anonymization_after_days`.
- Poslije roka ista dnevna komanda anonimizuje podatke. Ako su otvorene provizije ili zaduženja, zahtjev ostaje `waiting_obligations`, a obavještavaju se SuperAdministratori (bez ličnih podataka).

### 4. Anonimizacija poslije roka
- Dnevna komanda `app:account-deletions-process` u 04:20 (`routes/console.php`). **NIJE POTVRĐENO** iz koda da `schedule:run` radi na produkciji; plan bilježi da je vlasnik potvrdio cron svake minute (13.12.2026).
- Ako je nalog u međuvremenu vraćen u upotrebu (nije blokiran), brisanje se ne izvršava i zahtjev se zatvara kao poništen.
- Briše se ili prazni: ime (postaje "Obrisan"), korisničko ime i e-pošta (zamjenski `deleted_<id>`), telefon, adresa, grad, poštanski broj, lozinka (nasumična), veza sa Google nalogom, passkey i restore podaci, uređaji i push redovi, sesije, obavještenja u aplikaciji; u `security_events` IP, user agent, `context_json` i `request_id`; u `audit_logs` IP i user agent, a za zapise o samom nalogu i stare i nove vrijednosti, metapodaci i naslov (ostaju zapisi o brisanju i povlačenju); isto u `legacy_audit_logs`.
- Ostaje, bez veze sa imenom: porudžbine, provizije, garancije, razgovori, CRM bilješke i dokumenta vezani za anonimizovani red korisnika, te audit zapisi o radnjama bez IP-a i uređaja. Razlog: računovodstvene i druge zakonske obaveze i poslovna istorija (tekst na `/brisanje-naloga`); **NIJE POTVRĐENO** koji tačno zakonski rok čuvanja važi (pitanje 3 niže).
- `UserDeletionService::anonymize` ne mijenja tabelu `orders`. Ime i adresa primaoca upisani u samoj porudžbini zato ostaju (vidi pitanje 4 niže). Plaćanja i uplate nisu dirani tim kodom; **NIJE POTVRĐENO** pojedinačno po tabelama.
- Administratorska izmjena naloga zadržava IP administratora u audit zapisu (forenzika), što je namjerno u kodu.
- `login.failed` događaji za ime ili e-poštu obrisanog naloga čiste se preko `login_hash`.

### 5. Šta ne pokriva ovaj dokument
- Nalog `pending` (npr. nov Google nalog koji čeka aktivaciju) ne može da se prijavi u aplikaciju, pa mu ostaje samo web stranica (iz plana).
- Aplikacija je samo na srpskom; ekran brisanja nema EN/DE.

## Koraci za vlasnika u Play Console (nije izvršeno ovim PR-om)

1. App content, Data safety: u odjeljku o brisanju podataka označiti da korisnik može zatražiti brisanje naloga i podataka i unijeti `https://cms.ald1n.com/brisanje-naloga`. Provjeriti da URL otvara stranicu bez greške iz anonimnog pregledača.
2. Odgovore u tabeli ispod prenijeti u obrazac, bez kamere i bez slika sa uređaja. Pitanja označena u tabeli ostaju za vlasnika.
3. Navesti u obrascu da se dio podataka zadržava (porudžbine, provizije, garancije, audit bez ličnih podataka) i zašto, te uskladiti isti tekst u politici privatnosti (link mora biti isti u Play Console i u aplikaciji).
4. Provjeriti da izdanje u prodavnici (versionCode 31, runtime play3) sadrži ekran `account/delete`. **NIJE POTVRĐENO**: instalirani paket nije provjeren; ako ga nema, ide novi native build ili OTA prema pravilima iz AGENTS.md.
5. Provjeriti na hostu da `schedule:run` radi i da postoji tabela `account_deletion_requests`. **NIJE POTVRĐENO** iz koda.
6. Provjeriti da je trenutno upisano u Play Console (link za brisanje, obrazac Data safety, njegov status). **NIJE POTVRĐENO**: u ovom radu nije bilo pristupa Play Console, pa se ne zna šta je upisano ni da li je obrazac poslat ili odobren.
7. Pravila Play politike (rokovi sprovođenja, tačan broj dana za izvršenje) provjeriti na https://support.google.com/googleplay/android-developer/answer/13327111; plan je to pregledao 13.12.2026, ali ne navodi tačan broj dana.

## Data safety odgovori

Svi podaci se šalju preko HTTPS-a (šifrovanje u prenosu) [kod: `apiUrl` je `https://cms.ald1n.com/api/v1`]. Korisnik može zatražiti brisanje (tačka iznad).

| Podatak (Play kategorija) | Prikuplja se | Dijeli se | Obavezno / opciono | Svrha | Izvor |
|---|---|---|---|---|---|
| Ime, e-pošta, telefon, adresa | Da | Ne | Obavezno (nalog) | Funkcionalnost aplikacije, upravljanje nalogom | [kod] |
| ID korisnika (nalog, Google identifikator) | Da | Ne | Obavezno za nalog; Google ID samo ako se prijavljuje Google nalogom | Funkcionalnost, upravljanje nalogom, bezbednost | [kod] |
| Expo push token, `installation_id` (Device or other IDs) | Da | **Da, Expo** (Expo Push Service, uz Google FCM odnosno Apple APNs za isporuku) | Opciono: šalje se tek kad korisnik dozvoli obaveštenja; isključivanje u aplikaciji | Funkcionalnost (obaveštenja) | [kod] push-service.ts; "dijeli" [odluka vlasnika] |
| Naziv uređaja, verzija aplikacije, build, platforma, jezik, vremenska zona | Da | Ne | Obavezno (prijava uređaja) | Funkcionalnost, bezbednost | [kod] push-service.ts |
| Aktivnost u aplikaciji: audit log, evidencija prijava (IP, user agent) | Da | Ne | Obavezno | Bezbednost, sprečavanje prevara | [kod/politika] |
| Tačna ili približna lokacija | Ne (nema koda ni permission-a za lokaciju) | Ne | - | - | [kod]; PROVJERITI (vlasnik) da se ne dodaje pre izdanja |
| Kontakti, SMS, finansijski podaci kartice | Ne | Ne | - | - | PROVJERITI (vlasnik) |

## Dozvole i SDK-ovi (play3)

| Stavka | Stanje | Napomena |
|---|---|---|
| Push (`expo-notifications`) | Već u kodu [kod] | Android 13+ traži `POST_NOTIFICATIONS`; PROVJERITI (vlasnik) u manifestu. |
| Google prijava (`react-native-nitro-google-signin`) | Već u kodu [kod] | Google obrađuje sopstvene podatke tokom prijave; mi dobijamo identifikator i e-poštu. |
| `expo-updates` (OTA) | Već u kodu [kod] | PROVJERITI (vlasnik): Expo prima podatke o uređaju pri provjeri ažuriranja; odlučiti da li se prijavljuje u obrascu kao dijeljenje. |
| Reklame, analitika, crash reporting | Nema u `package.json` | PROVJERITI (vlasnik): potvrditi da nijedan SDK ne prikuplja podatke. |

## Predlog dopune politike privatnosti (nacrt, nije objavljeno)

Politika živi u `apps/cms/current/app/Support/PublicLegalTemplates.php` (`PRIVACY`) i uređuje se u administraciji. Već pokriva: podatke mobilne aplikacije, Expo push token, Google prijavu, brisanje naloga sa rokom mirovanja iz `account_deletion.grace_days` (30 dana; šablon ga čita iz rezervisanog mjesta `{{rok_brisanja_naloga}}`) i Expo kao primaoca. Šablon se ne mijenja zbog izdanja play3. Predlog:

- Rečenicu da aplikacija ne snima zvuk i ne koristi lokaciju (samo ako se potvrdi).
- Link na politiku privatnosti mora biti isti u Play Console i u aplikaciji.

## Pitanja za pravnu provjeru

1. Da li je Expo obrađivač ili zaseban rukovalac, i da li je potreban ugovor o obradi? Da li "dijeljenje" push tokena Expo-u i dalje treba označiti u Data safety ako je obrađivač?
2. Država obrade Expo-a, Googlea (FCM) i hostinga, i osnov prenosa van Srbije (čl. 63. do 65.).
3. Rokovi čuvanja po vrsti zapisa (porudžbine, reklamacije, audit log, `security_events`). Kod danas prazni `context_json` pri anonimizaciji (ranija verzija ovog dokumenta je pogrešno navodila da ostaje), pa pitanje ostaje samo za rokove.
4. Da li zadržavanje imena i adrese primaoca u porudžbini posle brisanja naloga ispunjava Playov zahtev za brisanje podataka.
5. Usklađenost teksta politike privatnosti sa odgovorima u Data safety i sa deklaracijom o dozvolama (POST_NOTIFICATIONS).
6. Da li je potrebno posebno obaveštenje za maloletnike (ako ciljna grupa aplikacije to dozvoljava).
