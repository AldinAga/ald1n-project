# Plan: brisanje korisnika u Android aplikaciji

Autor: Ald1n <https://ald1n.com>. Stanje: izviđanje, kod nije pisan. Datum izviđanja: 13.12.2026, grana `main`.

## Glavni nalaz
Najveći dio ovoga već postoji na `main`. Zahtjev "dodati opciju za brisanje korisnika" zato nije gradnja od nule. Ovaj plan opisuje šta postoji, šta fali i šta vlasnik treba da odluči prije nego što se išta piše.

## Šta već postoji

Brisanje vlastitog naloga (korisnik):
- API: `GET`, `POST` i `DELETE /api/v1/account/deletion`. Zahtjev traži ponovnu provjeru identiteta: lozinku ili Google ID token izdat u posljednjih 5 minuta. Ograničenje 5 po minuti, a pokušaji lozinke dijele budžet sa promjenom lozinke.
- Tok: zahtjev blokira nalog odmah, opoziva sesije, uređaje i restore kredencijale, pa počinje rok mirovanja od 14 dana. U roku se zahtjev poništava linkom iz e-pošte. Po isteku dnevna komanda `app:account-deletions-process` (04:20) povlači nalog i anonimizuje ga.
- Anonimizacija briše ime, e-poštu, telefon, adresu, vezu sa Google nalogom, push token, uređaje i sesije, obavještenja, IP i user agent iz audita. Narudžbe, provizije, garancije, razgovori i CRM ostaju vezani za anonimizovan red korisnika.
- Obaveze blokiraju brisanje (status `waiting_obligations`): otvorene provizije, potvrđena zaduženja, otvoreni slučajevi naplate. Nalog osoblja traži drugog aktivnog SuperAdministratora koji preuzima rad. Jedini SuperAdministrator ne može da se obriše.
- Web: javna stranica `/brisanje-naloga` bez prijave (potvrda e-poštom, poništavanje linkom) i `POST /account/deletion` za prijavljenog korisnika.
- Aplikacija: ekran `account/delete` (Nalog, Bezbednost, Brisanje naloga). Upozorenje, lozinka ili Google potvrda, dugme "Obriši nalog". Poslije uspjeha aplikacija traži ponovnu prijavu.
- Testovi: `AccountDeletionTest` (55 metoda). Dokument za Play Console: `docs/google-play-data-safety.md`.

Brisanje tuđeg naloga (administrator):
- API: `GET /api/v1/admin/users/{user}/retirement` (pregled posljedica) i `POST .../retirement` sa potvrdom `OBRISI`. Ograničenje `admin-write`.
- Samo SuperAdministrator. Ne može sebe i ne može drugog SuperAdministratora. Odbija nalog koji je već blokiran.
- Ekran u aplikaciji: `admin/users/[id]` sa pregledom brojeva (narudžbe, provizije, garancije, razgovori, zaduženja) i unosom potvrde.
- Posljedice: nalog se blokira i dobija `retired_at`, porudžbine i aktivna zaduženja prelaze na SuperAdministratora, istorija ostaje vezana za korisnika. Red se ne briše fizički.

Finansijski podaci ne nestaju ni u jednom toku. Anonimizacija je već odabrana, a tvrdo brisanje se ne koristi.

## Šta fali ili nije jasno

1. Administratorsko "brisanje" ne anonimizuje lične podatke. `retire` ostavlja ime, e-poštu i telefon u redu korisnika. Samouslužno brisanje ih briše. Dva toka daju različit ishod za istu osobu. Ako administrator briše nalog zbog zahtjeva te osobe (e-pošta, telefon), podaci ostaju.
2. Završno brisanje zavisi od dnevnog zadatka. U HANDOFF-u `schedule:run` u cPanel Cron Jobs stoji kao NIJE POTVRĐENO. Ako ne radi, korisnici ostaju blokirani poslije 14 dana i podaci se ne brišu. To je najvažnija provjera.
3. Nalog u statusu `pending` (npr. nov Google nalog koji čeka aktivaciju) ne može da se prijavi, pa ne dolazi do ekrana u aplikaciji. Za njega ostaje samo web stranica `/brisanje-naloga`.
4. Jezici: aplikacija je danas samo na srpskom. U `package.json` postoji `expo-localization`, ali ne i biblioteka prevoda, pa tekstovi su ugrađeni u ekrane. Verzije SR/EN/DE nisu moguće bez uvođenja prevoda u cijelu aplikaciju. Ne radi se samo za ovaj ekran.
5. Politika privatnosti i rokovi čuvanja: u `google-play-data-safety.md` na kraju stoje otvorena pitanja o rokovima čuvanja audita, `security_events` i imena primaoca u narudžbi poslije brisanja.

## Google Play: šta je potvrđeno
Izvor: https://support.google.com/googleplay/android-developer/answer/13327111 (pregledano 13.12.2026).
- Politika važi za aplikacije koje omogućavaju kreiranje naloga, u aplikaciji ili kroz tok koji aplikacija otvara van sebe.
- Takva aplikacija mora da ima put za brisanje naloga i povezanih podataka u aplikaciji, uočljiv (npr. u postavkama naloga), i web link gdje korisnik traži brisanje bez povratka u aplikaciju. Web link se upisuje u Play Console u obrascu Data safety. Dozvoljeno je da aplikacija umjesto punog toka vodi na web resurs.
- Web stranica mora da radi bez greške, da navede naziv aplikacije ili developera kako stoji u prodavnici i da brisanje bude lako pronaći.
- Podaci se mogu zadržati iz razloga bezbjednosti, sprječavanja prevare ili zakonskih obaveza, ali to treba jasno reći korisniku (npr. u politici privatnosti).
- Politika kaže da se zahtjev izvrši "u razumnom roku"; tačan broj dana ne navodi.

## Nije potvrđeno
- Da li aplikacija u prodavnici (versionCode 31, runtime play3) sadrži ekran `account/delete`. Kod je na `main`, `google-play-data-safety.md` ga vezuje za izdanje play3, ali instalirani paket nije provjeren.
- Da li je u Play Console upisan web link `https://cms.ald1n.com/brisanje-naloga` i da li je obrazac Data safety odobren.
- Da li na produkcionom hostu postoji tabela `account_deletion_requests` i da li se komanda izvršava. Instalater B1157 je postavio pogled, ali stanje tabele nije provjereno u ovom izviđanju.
- Da li stranica `/brisanje-naloga` sadrži naziv aplikacije kako ga prikazuje Play.
- Da li politika privatnosti u administraciji navodi zadržane podatke i rokove.
- Tačan trenutni zahtjev i rokovi sprovođenja Play politike poslije 31.5.2024. Stranica ih opisuje u prošlom i budućem vremenu bez trenutnog datuma.
- Da li se pravila Play politike primjenjuju na ovu aplikaciju kao "kreiranje naloga". Nalozi osoblja prave se u administraciji, ali Google prijava u aplikaciji može da otvori novi nalog, pa se opreznije računa da važi.

## Predlog izmjena

Backend (CMS):
- Provjeriti kroz test šta se dešava kad administrator pokrene brisanje naloga koji ima aktivan zahtjev za brisanje. Danas: odbija se kao "već blokiran".
- Novi endpoint ili proširenje postojećeg: `POST /api/v1/admin/users/{user}/retirement` sa opcijom `anonymize` (podrazumijevano da), koja poslije povlačenja poziva istu anonimizaciju kao samouslužni tok (`UserDeletionService`). Isti `Gate`, isto ograničenje `admin-write`, ista potvrda `OBRISI`.
- Politika: samo SuperAdministrator, nikad sebe, nikad posljednjeg SuperAdministratora, nikad nalog sa otvorenim obavezama (isti `openObligations` kao u samouslužnom toku).
- Pregled posljedica proširiti poljem koje kaže da li će lični podaci biti obrisani.
- Testovi: administrator briše običnog korisnika (podaci anonimizovani, narudžbe ostaju), odbijanje SuperAdministratora, odbijanje uz otvorene provizije, nema promjena kad potvrda fali, audit zapis bez ličnih podataka.
- Ako se uvede rok mirovanja i za administratorsko brisanje, koristi se postojeća tabela zahtjeva (bez migracije), izvor `admin`.

Mobilna aplikacija:
- Ekran `admin/users/[id]`: dodati prekidač "Obriši i lične podatke" (podrazumijevano uključen), uz tekst šta ostaje a šta nestaje, dvostepenu potvrdu (kucanje `OBRISI`) i upozorenje da je radnja nepovratna.
- Poruke grešaka: preslikati odgovore `422` i `403` u razumljive rečenice (nema drugog SuperAdministratora, otvorene provizije, nalog već povučen).
- Ekran `account/delete`: dodati stanje "zahtjev je zakazan" sa datumom brisanja i dugmetom za poništavanje, ako se aplikacija otvori dok je nalog još upotrebljiv (poništavanje iz prijave već postoji kroz `DELETE /account/deletion`).
- Prevod: bez promjene dok se ne odluči o jezicima cijele aplikacije.

OTA ili novi build:
- Sve gore navedeno su TypeScript izmjene bez novih native modula, pa ide kao OTA na runtime `1.0.0-m17-sdk58-play3`, uz uobičajene provjere (typecheck, validator, `eas update:view`). Novi native build ne treba.
- Ako se pokaže da instalirani paket nema ekran `account/delete` (vidi "Nije potvrđeno"), tada je potreban novi native build sa novim `versionCode`, koji ima svoja pravila (16 KiB provjera, odobrenje po gradnji).

Redoslijed:
1. Potvrde bez koda: `schedule:run`, tabela `account_deletion_requests`, Play Console link, paket u prodavnici.
2. Odluke vlasnika (dolje).
3. CMS: administratorska anonimizacija, testovi, OpenAPI u sve tri kopije, instalater.
4. Mobilna aplikacija: ekran administratora, poruke grešaka, OTA.
5. Ažurirati `google-play-data-safety.md` i politiku privatnosti ako se rokovi promijene.

## Otvorena pitanja za vlasnika
1. Anonimizacija ili samo deaktivacija: kad administrator "obriše" nalog, treba li da se obrišu i lični podaci (kao kod samouslužnog brisanja), ili je dovoljno blokiranje uz zadržano ime i e-poštu?
2. Rok čekanja: treba li administratorsko brisanje odmah ili uz rok (14 dana kao sada, ili 30), uz mogućnost poništavanja?
3. Ko sve smije da briše: samo SuperAdministrator (kao danas), ili i Administrator za obične korisnike? Smije li korisnik sa ulogom podagenta da briše svoj nalog sam, i kada ima otvorene provizije?
4. Da li je `schedule:run` zaista u cPanel Cron Jobs? Bez toga završno brisanje ne radi.
5. Da li treba aplikacija na engleskom i njemačkom, ili ostaje samo srpski?

## Odluke vlasnika (13.12.2026) i stanje backenda

Odluke:
1. Administratorsko brisanje anonimizuje lične podatke kao samouslužno brisanje (ne samo deaktivacija).
2. Rok čekanja je 30 dana, na jednom mjestu (`config/account_deletion.php`, `ACCOUNT_DELETION_GRACE_DAYS`), za samouslužno i administratorsko brisanje.
3. Administratorsko brisanje smije samo SuperAdministrator (obični Administrator dobija 403).
4. `schedule:run` je potvrđen na hostu (cron svake minute), pa dnevna komanda `app:account-deletions-process` (04:20) radi završno brisanje.

Šta backend radi poslije izmjene:
- `POST /api/v1/admin/users/{user}/retirement` (i web ruta) i dalje odmah povlači nalog (blokada, `retired_at`, prenos porudžbina i zaduženja). Uz to upisuje zahtjev u `account_deletion_requests` sa izvorom `admin` i rokom iz konfiguracije. Po isteku roka ista komanda kao kod samouslužnog brisanja anonimizuje lične podatke. Bez migracije.
- Otvorene provizije i zaduženja drže zahtjev u statusu `waiting_obligations`. Vlasnika (SuperAdministratora) obavještava jednom, osobi ne šalje e-poštu.
- Poništavanja nema: povučen nalog se ne vraća, pa za administratorski tok nema linka za poništavanje. Samouslužni tok zadržava poništavanje linkom iz e-pošte.
- Pregled posljedica vraća `personal_data_erased` i `personal_data_erased_after_days`; odgovor povlačenja vraća `anonymization_after_days`.
- Tekstovi (e-pošta, `/brisanje-naloga`, poruke API-ja, šablon politike privatnosti) čitaju rok iz konfiguracije. Zahtjevi zakazani prije izmjene zadržavaju rok od 14 dana.

Ostaje mobilnoj aplikaciji: ekran `admin/users/[id]` (tekst o anonimizaciji i roku iz `personal_data_erased_after_days`, poruke za 403 i 422), tekst na ekranu `account/delete` (danas piše 14 dana) i klijent `endpoints.ts`.
