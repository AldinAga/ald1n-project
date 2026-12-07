# B1166 – dizajn: Laravel 13.40.0 na 13.44.1 u produkciji

Autor: Ald1n <https://ald1n.com>

Status: vlasnik je izabrao putanju B; instalater je implementiran u grani `codex/laravel-13441-installer` i prolazi CI. Ništa nije pokrenuto na serveru, ništa nije spojeno ni isporučeno. PR 335 (`4c264836`) je promijenio samo `apps/cms/current/composer.lock` i pin u `b1104-cms-security-lock.yml`. Od izvora B1165 (`33375c57`) do `main` (`17918c4a`) jedina promjena u `apps/cms/current` je taj `composer.lock`.

## 1. Šta su B1160 i B1161 uradili (putanja A)

Vlasnik je pokrenuo Composer na serveru (`composer install --no-dev --no-scripts`). Instalater tada ne isporučuje `vendor/`: generator uzima `host-state.tsv` (putanja, stari SHA-256, novi SHA-256, `ABSENT` za nepostojeći fajl) i upisuje ga u `Payload.php::HOST_STATE`. Provjera aktivnog stabla i dalje hešira svaki fajl, ali za te putanje očekuje novi digest. Isporučuje se samo `composer.lock`.

- B1160: 5256 bajta `host-state.tsv`, webauthn-lib 5.3.17.
- B1161: 132 fajla (`host-state.tsv`, 133 reda sa zaglavljem), Symfony paketi, `composer.lock` 24591d62.
- B1163, B1164 i B1165 nose oba host-state-a dalje, bez novih.

Ograničenje putanje A: traži Composer na dijeljenom serveru (zabranjeno bez GO vlasnika), a digesti stižu tek poslije njegovog izvršenja, pa paket ne može da se pripremi unaprijed.

## 2. Šta se tačno mijenja u `vendor/`

Zaključani `composer.lock` mijenja samo `laravel/framework` (v13.40.0 `1449bf24` na v13.44.1 `8a8c4a84`). Nijedan tranzitivni paket se ne mijenja: `league/uri` (zahtjev `^7.6`) je već 7.8.1, `content-hash` lock-a je isti (`efafbf6d…`), pa se ni sufiks autoloadera ne mijenja.

Poređenje dva zipball-a (zaključani dist URL-ovi) fajl po fajl, SHA-256:

| | fajlova |
|---|---|
| 13.40.0 | 1941 |
| 13.44.1 | 1955 |
| novih | 14 |
| izmijenjenih | 110 |
| obrisanih | 0 |

Nova (14): `Broadcasting/Broadcasters/Ably2Broadcaster.php`, `Console/Scheduling/ScheduledTaskSkipReason.php`, `Database/Events/MigrationFailed.php`, `Foundation/Cloud/LineFormatter.php`, `Foundation/Console/stubs/view-component.inline.stub`, `Foundation/Http/Concerns/InteractsWithModels.php`, `JsonSchema/Rules/{DistinctArrayItems,MatchesAnyOf,MatchesEnum,RejectEmptyString}.php`, `JsonSchema/ValidationRules.php`, `Queue/Attributes/RetryFor.php`, `Support/UndefinedValue.php`, `View/RawTemplate.php` (sve pod `vendor/laravel/framework/src/Illuminate/`).

Izmijenjeni (110): 108 u `src/Illuminate/` (Database 22, Support 13, Foundation 13, Console 7, Validation 6, Queue 6, ostalo po 1 do 4) plus `composer.json` i `.agents/setup` paketa.

Pored toga se mijenja `vendor/composer/installed.json`. Preostala tri Composer fajla (`installed.php`, `autoload_classmap.php`, `autoload_static.php`) se razlikuju u zapisima, vidi tačku 4.

Ukupno za isporuku: 124 fajla framework-a, `vendor/composer/installed.json` i `composer.lock` (obični payload fajl kao u B1161, ciljni SHA-256 `aa29a097…`, pre `24591d62…`). Stablo poslije instalacije: 8672 plus 14 novih = 8686.

## 3. Može li paket da isporuči vendor bajtove (preporuka: da, putanja B)

Dokazano lokalno (Windows, PHP 8.4.24, Composer 2.10.2, jedan pokušaj, bez servera): `composer install --no-dev --no-scripts --prefer-dist -o` nad lock-om 24591d62 daje bajtove koji se poklapaju sa B1161 `host-state.tsv`:

- 129 od 132 fajla identično, uključujući `vendor/composer/installed.json`, `autoload_files.php` i `autoload_psr4.php`.
- 3 se ne poklapaju: `installed.php`, `autoload_classmap.php`, `autoload_static.php`. Uzrok nije izolovan. Kandidati su stablo `app/` na serveru (zaostali fajlovi obrisani na `main` ulaze u optimizovani classmap), root zapis u `installed.php` i okruženje (Windows). Do dokaza se ta tri fajla smatraju nereproducibilnim.
- Fajlovi iz Composer-a su isti kao u zipball-u: svih 1938 koje je Windows uspio da napiše (3 nisu zbog MAX_PATH) su bajt-identični zipball-u.

Zaključak: framework fajlovi i `installed.json` se mogu isporučiti kao bajtovi koje CI generiše iz lock-a, bez Composera na serveru. To je mala izmjena po obimu podataka (125 fajlova), ali ne mala izmjena koda (tačka 5).

Pre-digesti su digesti 13.40.0 zipball-a, izvedeni u CI i ne atestirani sa servera. To je bezbjedno jer instalater prije prve izmjene poredi svaki fajl na serveru sa lancem manifesta: ako se i jedan bajt razlikuje, kraj je `HOLD` bez izmjena. `installed.json` pre je B1161 novi digest `3f00af49…` iz `host-state.tsv`.

## 4. Šta ostaje nedirnuto i posljedice

`installed.php`, `autoload_classmap.php` i `autoload_static.php` ostaju kakvi jesu (B1161 pinovi, `HOST_STATE` se ne mijenja).

- `Composer\InstalledVersions` i `installed.php` i dalje javljaju 13.40.0 za `laravel/framework`. Aplikacija ga ne koristi (`app/`, `bootstrap/`, `config/`, `routes/` nemaju `InstalledVersions`, nema ni teksta `13.40`). Verziju prijavljuje konstanta u izvoru framework-a, koja će biti nova.
- 13 novih PHP klasa nije u classmap-u. `composer.json` ima `optimize-autoloader: true`, a ne `classmap-authoritative` (`autoload_real.php` nema `setClassMapAuthoritative`), pa autoloader za promašaj classmap-a ide na PSR-4 pravilo `Illuminate\` i nalazi klase. Cijena je jedan pogodak u fajl sistemu po klasi, jednom po procesu.
- Kad vlasnik jednom bude dao GO za Composer na serveru, ta tri fajla se uskladi putanjom A u posebnom paketu.

## 5. Preporučeni pristup i tačno ponovno korišćenje iz B1165

Novi paket B1166 je kopija direktorijuma `tools/storefront/b1165` (isti obrazac kao B1164 na B1165), lančan na izvještaj 1134.

Ponovno se koristi bez izmjena logike:
- `generate.php` (`--chain-report docs/operations/1134-B1165-INSTALLER-20261206-231728.md` upisuje `CHAIN_REPORT_SHA256` i `CHAIN_STATE_ID`; `--prev-payload` je B1165 `Payload.php`; baza je `33375c57`, diff `apps/cms/current` daje samo `composer.lock`).
- `Payload.php` šema, `HOST_STATE` (B1160, B1161 ostaju, novih nema), `EXCLUDED_FILES`, `GUARDS`.
- Koordinator: lanac pinova, preflight (APP_URL, 80 migracija, B1162 `ROLLED_BACK`, prozor rezervne kopije), privatne kopije prije izmjene, grupe sa provjerom sajta poslije svake, rollback obrnutim redom, OPcache čekanje (B1163), jedan konačni izvještaj `docs/operations/1135-B1166-INSTALLER-*.md`.
- `make-operator-package.php`, `operator-wrapper.sh`, `operator-entry.php`, `OPERATOR.tpl.md`, `README-SR.tpl.md`, workflow kao `b1166-installer.yml`.
- Obrazac `--ship-config`: allowlist u koordinatoru plus pinovani pre/post digesti plus provjera u generatoru. Za vendor isti obrazac, nova allowlista `SHIP_VENDOR`.

Novo (to je razlog zašto ovo nije mala izmjena `generate.php`):
1. `generate.php --ship-vendor <tsv>`: tsv (`path`, `pre`, `post`) se commituje u `tools/storefront/b1166/vendor-ship.tsv` i kopira obrazac `host-state.tsv`. Dozvoljene putanje samo `vendor/laravel/framework/**` i `vendor/composer/installed.json`, ništa drugo (`FORBIDDEN_PATH` ostaje).
2. Izvor bajtova: `package.php` danas čita samo `git show <commit>:apps/cms/current/<path>`. `vendor/` nije u gitu (`apps/cms/current/.gitignore` ima `/vendor/`). Workflow mora u CI-ju da uradi `composer install --no-dev --no-scripts -o` nad ciljnim lock-om, provjeri svaki isporučeni fajl protiv `vendor-ship.tsv` (post) i tek onda ih preda `package.php`. Isto za stari lock (pre). Time CI dokazuje reproducibilnost, a tsv je jedini pin.
3. Koordinator: `STEPS` tip za vendor putanje (nove prve, pa izmijenjene, `installed.json` posljednji da se ne pojavi verzija prije fajlova), `php -l` svih 124 PHP fajlova prije prve izmjene (postojeći obrazac prije grupe D), stablo 8672 na 8686.
4. Fixture (`coordinator-fixture.php`): vendor scenariji (tačka 7).

Procjena: kopija i prilagodba lanca na 1134 je mehanička (oko 700 KB koda se kopira), a stvarni novi kod je ograničen na tačke 1 do 4. Ipak je to nov instalater sa novim vendor putem, i zato mu treba pun CI krug (b1165-installer.yml ima 850 redova) i nezavisan pregled prije nego što se išta nudi vlasniku.

## 6. Rizici

1. Prozor nekonzistentnog framework-a: instalater ne koristi maintenance mode (gate traži da on nije aktivan). Ublažavanje: nove datoteke prve (inertne), zatim izmijenjene u fiksnom redu. Svaka grupa se prvo cijela upiše u privremene fajlove pored cilja (`php -l`, digesti još jednom), pa ide jedna kratka petlja atomskih preimenovanja; vraćanje radi isto, obrnutim redom. Odmah poslije svake grupe, u oba smjera, prvi zahtjev je proba koja izbacuje iz OPcache-a sve keširane skripte release stabla (`opcache_invalidate` po fajlu; `opcache_reset` ostaje zabranjen) i provjerava djelimično instalirano stablo. Jedno pokretanje pravi najviše `6 + 2 × 2 = 10` proba (provjere svježine poslije instalacije se ponove kada prijem ne može da se ocijeni), a prozor rezervne kopije rezerviše `10 × 10 × 20 s = 2000 s` OPcache čekanja. Cijeli prozor je 9396 s (2 h 36 min) uz zadržavanje od 600 s i 18396 s (5 h 6 min) uz podrazumijevanih 2400 s. Vraćanje grupe sa ijednim stranim fajlom ne počinje (nula preimenovanja). Prekinuto vraćanje ista komanda nastavlja, a proba grupe je vezana za zapisanu oznaku da je grupa dirana i još nije probana. Poznato ograničenje: ako vraćanje stane zbog greške usred petlje jedne grupe, već vraćeni fajlovi te grupe ostaju bez probe do sljedećeg pokretanja iste komande. Ostatak rizika je jedan zahtjev u sekundama prozora koji dotakne dva različita izmijenjena fajla. Odluka vlasnika: prihvatiti ili tražiti poseban prozor sa niskim saobraćajem.
2. Pre digest nije atestiran sa servera (tačka 3). Fail-closed, ali znači da prvi pokušaj može završiti sa `HOLD` ako server nije bajt-identičan zipball-u. Preflight je samo čitanje, bez izmjena.
3. Nereproducibilna tri Composer fajla (tačka 4): funkcionalno bezopasno uz PSR-4, ali instalirani metapodaci ostaju 13.40.0.
4. `composer.lock` na serveru mora biti `24591d62…` (B1161 stanje). Ako je drugačiji, preflight staje.
5. Javni repozitorijum: tekst PR-a i izvještaja opisuje samo odbrambenu promjenu (nadogradnja zavisnosti), bez koraka napada i bez detalja savjeta.
6. Rollback vraća bajtove iz privatnih kopija (fajlovi) i briše 14 novih fajlova; `composer.lock` i `vendor/` ostaju usklađeni jer se vraćaju zajedno u istom koraku (za razliku od B1161, gdje se `vendor/` nikad nije vraćao).

## 7. Plan provjere

1. Generator: `--check` ne piše ništa i pada ako `Payload.php` nije tačan izlaz (kao B1165). Negativni testovi: putanja izvan allowliste (npr. `vendor/symfony/**`), tsv red bez promjene, post digest koji ne odgovara CI buildu, nedostajući fajl.
2. CI reproducibilnost: build starog lock-a mora dati svih 129 B1161 digesta (dokazano lokalno, ponoviti na Linuxu, ubuntu-24.04, isti PHP 8.4); build novog lock-a mora dati `vendor-ship.tsv` post digeste i tačno 14 novih, 110 izmijenjenih, 0 obrisanih.
3. Fixture koordinatora (kao B1165): srećna putanja, tamper jednog pinovanog fajla prije starta (HOLD, nula izmjena), prekid usred vendor grupe i rollback na tačne bajtove, ponovno pokretanje poslije prekida, rollback komanda.
4. Aplikacija na novom vendor-u u CI-ju: 602 rute, 16 Blade prikaza se prevodi, 80 migracija, `php artisan about` i PHPUnit nad 13.44.1 (PR 335 CI već pokriva lock; ovdje se dokazuje da fixture sa isporučenim bajtovima daje isti rezultat).
5. Skeniranje skripti: bez `<(`, `>(`, `/dev/fd`, `python3`; `bash -n`; prvi host korak je samo preflight (dry-run), kako traži AGENTS.md.
6. Host (vlasnik, ne sada): jedan preflight, pa instalacija, pa izvještaj 1135. Kriterijum prijema: stablo 8686, 602 rute, sajt i API zdravi.

## 8. Odluke vlasnika

Sve odluke ispod su donesene (putanja B, tri Composer fajla ostaju stara, kratki mješoviti prozor prihvaćen). Ostaje GO za instalaciju na serveru.

Odluke vlasnika:
1. Putanja B (isporučiti vendor bajtove, preporuka) ili putanja A (GO za Composer na serveru, pa pinovi iz `host-state.tsv`).
2. Prihvata li se da `installed.php`, `autoload_classmap.php` i `autoload_static.php` ostaju stari do kasnijeg GO za Composer.
3. Prozor instalacije i prihvatanje rizika 1 iz tačke 6.
4. Potvrda da B1165 ostaje instalacija sa kojom se lanac nastavlja (izvještaj 1134) i da B1162 do B1164 instalateri ostaju zabranjeni.

Nije provjereno: stvarni digesti vendor fajlova na serveru; ponašanje na Linux CI-ju (lokalni test je na Windows-u); stvarno trajanje prozora.
