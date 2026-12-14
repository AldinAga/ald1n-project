# Passkey greška u logu: uzrok i prijedlog

Autor: Ald1n <https://ald1n.com>. Baza `origin/main` 57076b26. Popravka iz odjeljka 4 je primijenjena u zasebnom PR-u (grana `fix/restore-credential-uv`); host nije dirnut. Putanje su relativne na korijen repozitorija.

## 1. Šta je nađeno

U produkcijskom logu skoro svaki dan od 26.11.2026 (1 do 14 puta) stoji `User authentication required.` kao `AuthenticatorResponseVerificationException` (code 0), uz `userId:2`.

To nije korisnički prekid i nije istekao challenge. To je kvar: registracija Android Restore Credential-a ne uspijeva nikad. Aplikacija je ponavlja pri svakoj prijavi i pri svakom startu, pa greška stiže svaki dan.

## 2. Dokaz iz koda

Poruka dolazi iz biblioteke, ne iz naše aplikacije. `web-auth/webauthn-lib` 5.3.18 (`composer.lock`), `src/CeremonyStep/CheckUserVerification.php`. Korak baca tu poruku samo kad su opcije tražile `userVerification: required`, a authenticator nije postavio UV zastavicu.

Zašto je to registracija, ne prijava:

- `userId:2` znači da je zahtjev bio autentifikovan. Prijavni dio (`GET /auth/restore/options`, `POST /auth/restore/verify`) je javan, `apps/cms/current/routes/api.php:73-78`. Registracija je iza `auth:sanctum`, `routes/api.php:93-98`.
- Opcije za prijavu već traže `discouraged`, `apps/cms/current/app/Http/Controllers/Api/V1/RestoreCredentialController.php:82-88`, pa ta provjera tamo ne može pasti.
- Opcije za registraciju dolaze iz `Laravel\Passkeys\Actions\GenerateRegistrationOptions` (`RestoreCredentialController.php:32` i `:40`). Ta klasa (`laravel/passkeys`, commit a76656ad iz `composer.lock`) u `authenticatorSelection()` postavlja `USER_VERIFICATION_REQUIREMENT_REQUIRED`.
- Android Restore Credentials se stvaraju bez provjere korisnika. Naš unit test to već kaže: `apps/cms/current/tests/Unit/RestoreCredentialWebAuthnCeremonyTest.php:39-40` (zastavice UP, BE, BS, bez UV).
- Registraciju završava `$store(...)` u `RestoreCredentialController.php:74`. Tu pada provjera.

Zašto se ponavlja svaki dan:

- `apps/mobile/current/src/features/auth/restore-credentials.ts:40-57`: `SYNC_KEY` se upisuje tek poslije uspjeha (`:52`), a greška se guta (`:53-56`).
- `apps/mobile/current/src/features/auth/auth-provider.tsx:102` (prijava tokenom) i `:143` (start aplikacije) zovu `ensureRestoreCredential()`.
- Rezultat: isti korisnik, isti neuspjeh, više puta dnevno.

Zašto testovi to nisu uhvatili: test pravi vlastite opcije za registraciju sa `discouraged` (`RestoreCredentialWebAuthnCeremonyTest.php:162-174`). Kontroler u produkciji koristi `required`. Test ne provjerava ono što radi produkcija.

## 3. Šta vraća server danas

Izuzetak niko ne hvata. Ne pada pod `ValidationException` ni pod `HttpExceptionInterface`, pa ga preuzima zadnji renderer u `apps/cms/current/bootstrap/app.php` i vraća `500 server_error`. Aplikacija taj odgovor guta, korisnik ništa ne vidi.

Zato "isti 4xx kao prije" ne stoji: prije je bio 500.

## 4. Odluka

Log nivo se ne spušta. Spuštanje na WARNING sakrilo bi kvar: restore prijava za sve korisnike Androida ne radi, jer nijedan credential nije registrovan.

Odluka vlasnika (13.12.2026): primijeniti popravku. Primijenjeno u grani `fix/restore-credential-uv`: nova klasa `App\Services\RestoreCredentialRegistrationOptions` nasljeđuje `GenerateRegistrationOptions` i preklapa samo `authenticatorSelection()` (`userVerification: discouraged`, `residentKey: required`, bez preferencije za attachment, kao u biblioteci); `RestoreCredentialController::registrationOptions()` prima tu klasu. Nema novih ruta ni migracija. Popravka se isporučuje zasebnim instalaterom.

Prijedlog popravke, kako je bio napisan prije odluke: u `registrationOptions()` tražiti `discouraged` za korisničku verifikaciju, kao što `authenticationOptions()` već radi. Android pri registraciji ne može dati UV, a prijava ga ionako ne traži, pa `required` pri registraciji ne štiti ništa, samo blokira registraciju.

Skica, bez kopiranja u produkciju prije odluke:

- `$options = $generate($user);` zamijeniti kopijom opcija sa `AuthenticatorSelectionCriteria::create(userVerification: DISCOURAGED, residentKey: REQUIRED)`. Sva ostala polja (`rp`, `user`, `challenge`, `pubKeyCredParams`, `attestation`, `excludeCredentials`, `timeout`) ostaju ista.
- Ili mala klasa koja nasljeđuje `GenerateRegistrationOptions` i preklapa javnu metodu `authenticatorSelection()`.
- Dokaz bez baze: u `RestoreCredentialWebAuthnCeremonyTest` koristiti prave opcije iz `GenerateRegistrationOptions` i zastavice bez UV. Prije popravke test mora pasti sa porukom `User authentication required.`, poslije popravke mora proći.
- Opciono, u aplikaciji: ne pokušavati ponovo pri svakom startu, nego npr. najviše jednom dnevno.

Sigurnosna logika (potpis, origin, challenge, brojač, backup zastavica) se ne dira. Mijenja se samo jedan parametar, UV zahtjev pri registraciji.

## 5. Rizik

- Popravka mijenja zahtjev za UV pri registraciji. To je sigurnosni parametar; vlasnik je odlučio 13.12.2026.
- Kad registracija počne uspijevati, prvi put će raditi i restore prijava na Androidu. To je nova putanja koja do sada u produkciji nije radila, pa je poslije izdanja treba pratiti.
- Postojeći korisnici moraju ponovo proći registraciju. Aplikacija to radi sama pri sljedećem startu, jer `SYNC_KEY` nikad nije upisan.

## 6. Šta nije provjereno

- Stvarna UV zastavica u neuspjelim zahtjevima. Log je ne bilježi, pa je zaključak izveden iz koda i iz teksta greške.
- Zašto je prvi zapis baš 26.11.2026. Modul je dodan 06.10.2026 (`42f4207e`); nije provjereno kad je izdanje aplikacije sa restore koda stiglo do korisnika ni kad je uključen `restore_credentials.enabled` na hostu.
- Da `userId:2` ima samo jedan Android uređaj. Nije provjereno na hostu.
- Testovi i `php -l` lokalno: nema `vendor` direktorija ni MariaDB-a u ovom worktree-u, pa ništa nije pokrenuto osim čitanja izvora biblioteka preko GitHub API-ja.
- Ništa nije pokrenuto na hostu.
