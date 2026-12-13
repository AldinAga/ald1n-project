# Audit PHP ovisnosti CMS-a i poznatih sigurnosnih upozorenja

Autor: Ald1n <https://ald1n.com>. Stanje na dan 13.12.2026, samo čitanje: nije mijenjan `composer.json`, `composer.lock` ni kod, na hostu ništa nije pokretano.

Repozitorijum je javan. Dokument zato navodi samo paket, verziju, oznaku savjeta, ozbiljnost i da li je kod CMS-a koji koristi paket dostižan. Opisa napada i mjesta u kodu nema.

## Kako je rađeno
- Izvor: `apps/cms/current/composer.json` i `composer.lock` sa `origin/main` (`57076b26`, 12.12.2026). Lock ima 95 paketa za produkciju i 31 za razvoj.
- Alat: Composer 2.10.2 i PHP 8.4.24 na radnom računaru, u izdvojenoj kopiji (samo `composer.json` i `composer.lock`, bez `vendor`). Naredbe: `composer audit --locked`, `composer outdated --locked`, `composer check-platform-reqs --lock`.
- Upotreba paketa u kodu provjerena je pretragom (`git grep`) nad `apps/cms/current` na `origin/main`.
- Savjeti su snimak od 13.12.2026 (najnoviji prijavljen 07.12.2026). Novi se pojavljuju bez najave, pa audit treba ponoviti prije svakog planiranog podizanja.
- Što nije moglo da se provjeri, označeno je kao "nije potvrđeno".

## Rezultat jednim pogledom
- `composer audit --locked`: izlaz 1, 22 savjeta u 6 paketa. Ozbiljnost: 18 srednjih, 4 niska, nijedan visok ni kritičan. Napuštenih paketa nema.
- Pet paketa je u produkcijskom dijelu (`laravel/framework`, `guzzlehttp/guzzle`, `guzzlehttp/psr7`, `league/commonmark`, `nesbot/carbon`), jedan samo u razvoju (`laravel/pint`).
- Nijedan savjet nije potvrđen kao dostižan na način koji traži hitnu akciju. Četiri savjeta za `laravel/framework` (validacija) pogađaju funkcije koje CMS koristi. Četiri zavise od podešavanja hosta koje odavde ne vidimo.
- U lock-u nema: `intervention/image`, Imagick omotača, `dompdf`, `mpdf`, `tcpdf`, `fpdf`, `phpmailer`. Pošta ide preko `symfony/mailer` 8.1.12. PDF dokumente crta sam CMS (vlastiti servisi, bez paketa za PDF).

## Savjeti po paketu
Verdikt: "dostižno" znači da CMS koristi funkciju na koju se savjet odnosi. "Nije dostižno" znači da je ne koristi. "Nije potvrđeno" znači da odgovor zavisi od nečega što nismo mogli provjeriti.

### laravel/framework v13.44.1 (ispravka 13.46.0, najnovije 13.46.0), 10 srednjih
| Savjet | Tema | Verdikt |
|---|---|---|
| GHSA-4829-mfp9-g3rr | upiti nad relacijama | nije dostižno (CMS te pozive ne koristi) |
| GHSA-ghf7-h74p-xxrm | Vite oznake | nije dostižno (CMS ne koristi Vite) |
| GHSA-mgcq-m6gm-6rf9 | zaglavlja proxyja i generisane adrese | nije potvrđeno |
| GHSA-584h-q53v-xhgf | zaglavlja proxyja i generisane adrese | nije potvrđeno |
| GHSA-hr84-34m6-4g4j | određivanje IP adrese | nije potvrđeno |
| GHSA-fm9p-5jp3-v552 | provjera preusmjeravanja | nije potvrđeno |
| GHSA-95r9-r7qm-3h5q | poruke validacije | dostižno (CMS ima 42 pravila sa zamjenskim oznakama u ključevima) |
| GHSA-c7rh-m4h3-jw44 | pravilo `distinct` | dostižno (10 pravila) |
| GHSA-jrc9-gpx2-4p3r | pravilo `distinct` | dostižno |
| GHSA-w89r-9vfr-qfrm | pravilo `distinct` | dostižno |

Četiri savjeta o proxyju, IP adresi i preusmjeravanju: u kodu nema podešavanja povjerenih proxyja, pa ishod zavisi od `.env` i mrežnog puta na hostu. CMS dodatno fiksira izvor generisanih adresa iz `APP_URL`; da li to pokriva i ove savjete, nije potvrđeno.

### guzzlehttp/guzzle 7.16.1 (ispravka 7.17.4, najnovije 7.18.0) i guzzlehttp/psr7 2.13.2 (ispravka 2.13.4, najnovije 2.13.7)
| Savjet | Ozbiljnost | Verdikt |
|---|---|---|
| GHSA-q8h8-pjjq-cq2h | srednja | nije potvrđeno |
| GHSA-hpvq-6rrx-pc47 | srednja | nije potvrđeno |
| GHSA-jwvc-hj95-82hh (psr7) | srednja | nije potvrđeno |
| GHSA-q8xj-qg45-4pvq | niska | nije potvrđeno |
| GHSA-fhrc-5gm6-wm85 | niska | nije potvrđeno |
| GHSA-gqx6-m769-3x35 | niska | nije potvrđeno |

CMS ne uvozi Guzzle direktno, koristi ga preko Laravel `Http` fasade na 7 mjesta. Odredišta su fiksne adrese ili vrijednosti iz konfiguracije (provjereno za tri od njih). Opcije proxyja se u kodu ne postavljaju. Proxy promjenljive okruženja i konfiguracijske vrijednosti na hostu nisu provjerene. Praktična dostižnost je niska.

### league/commonmark 2.10.7 (ispravka iznad 2.10.8, najnovije 2.10.12)
GHSA-jj45-w5cj-2hc8 (srednja), GHSA-8q9g-2c37-97xp (srednja), GHSA-h4px-59g8-q37c (niska). CMS ne poziva Markdown direktno; paket stiže preko Laravel mejl šablona. Nije potvrđeno da li u njih ulazi tekst koji unosi korisnik.

### nesbot/carbon 3.13.1 (ispravka iznad 3.15.1, najnovije 3.15.2)
GHSA-2v85-79j8-g549 (CVE-2026-141398, srednja), GHSA-5m4p-gmwq-gpww (CVE-2026-140253, srednja). CMS koristi jednu od zahvaćenih funkcija samo sa fiksnim formatom, a drugu ne koristi. Nije dostižno iz koda CMS-a. Unutrašnja upotreba u frameworku nije potvrđena.

### laravel/pint v1.29.3 (samo razvoj; ispravka 1.32.2, najnovije 1.32.3)
GHSA-x3fj-vxgr-g763 (srednja). Paket je u `require-dev`. Da li je instaliran u produkcijskom `vendor` na hostu: nije potvrđeno.

Napomena uz "ispravka iznad X": za `league/commonmark` i `nesbot/carbon` savjet navodi zahvaćene verzije "do uključivo" 2.10.8 odnosno 3.15.1. Najnovija izdanja (2.10.12 i 3.15.2) nisu zahvaćena prema podacima savjeta; tačan broj prve ispravljene verzije nije posebno provjeren.

## Koliko su ključni paketi iza najnovije stabilne (ista major linija)
Prema `composer outdated --locked`:

| Paket | U lock-u | Najnovije | Napomena |
|---|---|---|---|
| `laravel/framework` | 13.44.1 | 13.46.0 | 2 manja izdanja, sadrži ispravke savjeta |
| `laravel/sanctum` | 4.3.2 | 4.5.0 | bez savjeta |
| `laravel/passkeys` | 0.2.1 | 0.3.0 | izdanje 0.x, ograničenje `^0.2.1` ga ne dozvoljava; bez savjeta |
| `web-auth/webauthn-lib` | 5.3.18 | 5.3.19 | bez savjeta |
| `web-auth/cose-lib` | 4.8.2 | 4.9.0 | bez savjeta |
| `symfony/mailer` | 8.1.12 | 8.2.1 | bez savjeta |
| `symfony/http-kernel` | 8.1.13 | 8.2.1 | bez savjeta |
| `symfony/http-foundation` | 8.2.0 | 8.2.1 | bez savjeta |
| `monolog/monolog` | 3.10.0 | 3.13.0 | bez savjeta |
| `league/flysystem-local` | 3.31.0 | 3.35.3 | bez savjeta |
| `phpunit/phpunit` (razvoj) | 12.5.31 | 12.5.48 | linija 13 je novi major i ne treba |

Skoro svi paketi u lock-u imaju novije izdanje u istoj liniji; većina Symfony komponenti je na 8.1.x dok je 8.2.1 izašao. Nijedna Symfony komponenta nema savjet u ovom auditu. U naslovu PR 363 (B1168) stoji podizanje WebAuthn vendora; da li pokriva 5.3.19 i da li je instalirano na produkciji, nije provjereno.

## Podrška za PHP 8.4
- `composer.json` traži `php ^8.4`. U lock-u 20 paketa `symfony/*` (među njima `console`, `http-foundation`, `http-kernel`, `mailer`, `routing`, `translation`) traži `>=8.4.1`; ostalih 16 su polyfill i ugovori sa nižim pragom. Najniža verzija PHP-a je dakle 8.4.1, ne 8.4.0.
- Nijedan paket u lock-u nema gornju granicu ispod 8.4. Najuža ograničenja su `8.1 - 8.5` (`nette/schema`), `8.2 - 8.5` (`nette/utils`) i `^8.2|^8.3|^8.4|^8.5` (`dragonmantank/cron-expression`).
- `composer check-platform-reqs --lock` na PHP 8.4.24: sve stavke uspješne (`ctype` i `mbstring` dolaze iz polyfilla).
- Nije potvrđeno: tačna verzija PHP-a i skup ekstenzija na produkcijskom hostu. Provjera je rađena na radnom računaru.

## Preporuka po paketu (redoslijed podizanja)
1. `laravel/framework` 13.44.1 do 13.46.0: podići. Najviše savjeta (10): četiri dostižna, četiri zavise od podešavanja hosta, dva nisu dostižna.
2. `guzzlehttp/guzzle` 7.16.1 do 7.18.0: podići u istom lock-u. Niska dostižnost.
3. `guzzlehttp/psr7` 2.13.2 do 2.13.7: podići zajedno sa Guzzleom.
4. `league/commonmark` 2.10.7 do 2.10.12: podići u istom lock-u, ne hitno.
5. `nesbot/carbon` 3.13.1 do 3.15.2: podići u istom lock-u, ne hitno; dostižnost nije potvrđena.
6. `laravel/pint` 1.29.3 do 1.32.3: samo razvoj; podići kad se lock ionako dira, a prije toga provjeriti da li je u produkcijskom `vendor`.
7. `laravel/passkeys` 0.2.1 do 0.3.0: ne treba sada. Bez savjeta, a 0.x izdanje može mijenjati API; čekati pregled promjena.

Ostalo što zaostaje bez savjeta (Sanctum, Symfony, Monolog, Flysystem, WebAuthn) ne treba podizati zbog sigurnosti. Može u isti lock, po odluci vlasnika.

## Kako se podiže, i kad
Svako podizanje vendora traži poseban instalater sa pinovanim `composer.lock`, isto kao ranije za PR 356 (`5c9b1f29`). Composer se na hostu ne pokreće. Instalater se izrađuje tek po odluci vlasnika. Ovaj audit ništa od toga ne pokreće.

Prije izrade instalatera: ponoviti `composer audit --locked` na tadašnjem lock-u, provjeriti proxy podešavanje na hostu i pokrenuti testove za ograničenja zahtjeva, validaciju i preusmjeravanja.

## Nije potvrđeno
- Produkcijski `.env` (proxy podešavanja), PHP verzija i ekstenzije na hostu.
- Da li produkcija koristi tačno ovaj lock.
- Koja pravila validacije su dostupna bez prijave.
- Da li korisnički tekst ulazi u Markdown mejlove.
- Tačan broj prve ispravljene verzije za `league/commonmark` i `nesbot/carbon`.
