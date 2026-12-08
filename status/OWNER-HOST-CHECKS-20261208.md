# Provjere na hostu i spremnost mobilne aplikacije, 2026-12-08

Autor: Ald1n (https://ald1n.com)
Baza: `origin/main` 17918c4a (arhiva izvještaja 1134, B1165 instalacija PASS)

Ovaj dokument ne mijenja ništa na hostu. Svaka komanda ispod samo čita, osim jedne napomene kod dry-runa provizija (upisuje CSV). Komande se pokreću u cPanel terminalu, nalog `icaffeco`, iz foldera:

```bash
cd /home/icaffeco/ald1n-project/apps/cms/current
php -v | head -1
```

Očekivano je PHP 8.4.x. Ako `php` ispiše drugu verziju, stani i javi; ne mijenjaj PHP selektor. NIJE PROVJERENO koja je podrazumijevana verzija u cPanel terminalu.

U repou nema lozinki ni ključeva i ovdje ih nema. Izlaz komandi koji sadrži brojeve narudžbi ili imena kupaca ne lijepi u javni repo ni u javni PR.

Oznaka NIJE PROVJERENO znači da tvrdnju nisam mogao potvrditi čitanjem koda ili izvještaja u repou.

## Pregled

| # | Stavka | Šta se provjerava | Najvjerovatniji ishod |
|---|--------|-------------------|-----------------------|
| 1 | MOB-06 | Koje verzije aplikacije su u upotrebi | Server ne čita zaglavlje, verzije se vide u tabeli `mobile_devices` |
| 2 | CMS-02 | Dry-run `commissions:fix-norate` | Lista predloga i CSV, ništa se ne upisuje u bazu |
| 3 | CMS-03 | Da li se stara baza `icaffeco_cms` još čita | Ne, baza je obrisana 2026-12-01 |
| 4 | Cloudflare | Purge starog `?v=202611141` | Nije hitno, stranice taj URL više ne koriste |
| 5 | Backup | Offsite kopija `20261128-100713-manual-3b846b` | Vjerovatno je već rotiran, provjeri prije svega |

## 1. MOB-06: zaglavlje X-Mobile-Client

Šta kod radi. Aplikacija šalje `X-Mobile-Client: ald1n-mobile/<verzija>` na tri vrste zahtjeva (`apps/mobile/current/src/lib/api/client.ts`, linije 62, 135, 200). Verzija je `nativeApplicationVersion`, za Build 31 to je `1.0.0`. Promjena je u mainu od 2026-11-29 (PR 291), prije Builda 31. Raniji buildovi su slali čvrsto upisanu vrijednost (CHANGELOG kaže `0.4.0`).

Šta server radi. U `apps/cms/current/app` ništa ne čita to zaglavlje (pretraga po `Mobile-Client` bez rezultata). Zato zaglavlje nema posljedica za rad sistema, a upotrebu možeš pratiti samo preko logova web servera ako ih format loga bilježi, ili preko tabele uređaja.

### 1a. Verzije koje aplikacije same prijavljuju (preporučeno)

Aplikacija pri registraciji uređaja šalje `app_version` i `build_number` (`push-service.ts`, linije 55 i 56), a server ih čuva u `mobile_devices`.

```bash
php artisan tinker --execute='echo json_encode(App\Models\MobileDevice::query()->whereNull("revoked_at")->selectRaw("platform, app_version, build_number, COUNT(*) AS n, MAX(last_seen_at) AS last_seen")->groupBy("platform","app_version","build_number")->orderByDesc("last_seen")->limit(20)->get(), JSON_PRETTY_PRINT), PHP_EOL;'
```

Očekivano: JSON lista. Red `app_version` `1.0.0`, `build_number` `31` je Build 31. Stariji `build_number` (29, 30) znači da se neko nije ažurirao. Prazna lista znači da nijedan uređaj nije registrovan za push, ne da aplikaciju niko ne koristi.

Šta dalje: ako je većina na 31, nema radnje. Ako je ostao značajan broj na starijem buildu, javi mi brojeve, pa odlučimo da li ih tjerati na ažuriranje.

### 1b. Logovi web servera (samo ako ti treba zaglavlje, ne samo verzija)

Gdje su logovi: u repou nema zapisa o putanji logova na hostu. NIJE PROVJERENO. Vlasnik ih nalazi ovako: cPanel, Metrics, Raw Access (preuzimanje arhiviranih logova domene `cms.ald1n.com`), ili u terminalu:

```bash
ls -d ~/logs ~/access-logs 2>/dev/null
ls -lh ~/logs 2>/dev/null | tail -n 15
```

Kad nađeš fajl za `cms.ald1n.com`, vidi koje klijente API dobija (kolona User-Agent, šesto polje u combined formatu):

```bash
zgrep -h '/api/v1/' ~/logs/IME_FAJLA.gz 2>/dev/null | awk -F'"' '{print $6}' | sort | uniq -c | sort -rn | head -n 15
```

`IME_FAJLA` zamijeni stvarnim imenom iz `ls` izlaza. Ako fajl nije gzip, koristi `grep` umjesto `zgrep`.

Očekivano: User-Agent aplikacije, ne zaglavlje `X-Mobile-Client`. Standardni combined format loga ne bilježi proizvoljna zaglavlja zahtjeva, a da li je format ovdje prilagođen NIJE PROVJERENO. Ako zaglavlje ne vidiš u logu, to nije greška aplikacije; koristi 1a.

## 2. CMS-02: dry-run `commissions:fix-norate`

Pročitano: `apps/cms/current/app/Console/Commands/FixNoRateCommissionsCommand.php`. Komanda je na hostu od B1160, a B1165 ju je dopunio zaštitom od CSV formula.

Dry-run je podrazumijevano ponašanje. Postoji opcija `--apply`; ona se ovdje ne koristi i ne smije se pokrenuti bez posebne odluke vlasnika.

```bash
php artisan commissions:fix-norate; echo "RC=$?"
```

Šta komanda radi u dry-runu: čita provizije u statusu `pending` ili `approved`, bez isplate, na porudžbinama bez kursa EUR/RSD. Ništa ne upisuje u bazu. Jedini upis je CSV u `storage/app/reports/commissions-fix-norate-dry-run-<datum>.csv`. CSV sadrži brojeve narudžbi, nemoj ga slati u javni repo.

Očekivani izlaz:

- prva linija `DRY-RUN (ništa se ne menja)`;
- `N provizija odgovara uslovu i može se ispraviti.`;
- tabela predloga (kolone Narudžba, Provizija, Stavka, Klasa, Trenutni snimak EUR, Predloženi iznos EUR, Kurs, Izvor kursa, Akcija);
- opcionalno tabela već isplaćenih pogođenih provizija (samo pregled);
- sažetak `Provizija pregledano: ... | greške: ... | ukupno povećanje: ... EUR | ...` i linija `CSV: <putanja>`;
- `RC=0` ako nema grešaka, `RC=1` ako ih ima.

Šta dalje:

- `N = 0` i `RC=0`: nema što ispravljati, CMS-02 je zatvoren.
- `N > 0`: pošalji mi samo sažetak (brojeve iz posljednje linije), bez tabele i CSV-a. Pregledamo klasu B (provizija iz kursa) i klasu A (artikal ima ručnu proviziju, računa se današnja ručna vrijednost, to je procjena i traži tvoju odluku).
- Pregled klase A, i dalje bez upisa:

```bash
php artisan commissions:fix-norate --include-manual; echo "RC=$?"
```

- Već isplaćene pogođene provizije komanda nikad ne mijenja; to se rješava ručno, kroz korekciju.
- Upis (`--apply`) se priprema tek poslije tvog odobrenja konkretnih brojeva. Komanda pri upisu traži potvrdu u terminalu, ali ta potvrda nije zamjena za odluku.

## 3. CMS-03: da li se stara baza `icaffeco_cms` još čita

Šta je već urađeno (iz repoa):

- AGENTS.md i `000-LATEST.md`: baza `icaffeco_cms` je izvezena i obrisana 2026-12-01.
- PR 297 (CMS-03) je uklonio konekciju `legacy` iz `config/database.php`, promjenljive `LEGACY_DB_*` iz `.env.example`, komande `Legacy*` i `CatalogSync*`, servise `LegacyReadOnlyGuard` i `LegacyUserRecoveryService` i provjere iz health i release koda.
- B1164 (Report 1132 i 1133 PASS) je tu izmjenu instalirao, a B1165 (Report 1134 PASS) je nad njom.
- Iz produkcijskog koda su ostale samo promjenljive `LEGACY_MEDIA_BASE_URL` i `LEGACY_MEDIA_ROOT`. One služe za medijske fajlove starog sajta, ne za bazu.
- Instalater ne briše fajlove koji su u mainu obrisani. Zato na hostu mogu ostati 11 starih fajlova: `Alpha2CleanupCommand`, `LegacyCatalogDiffCommand`, `LegacyCatalogSyncCommand`, `LegacyCheckCommand`, `LegacyDatabaseInfoCommand`, `LegacyImportCommand`, `CatalogSyncRun`, `CatalogSyncState`, `CatalogSyncService`, `LegacyReadOnlyGuard`, `LegacyUserRecoveryService` (lista iz Reporta 1132). Ne pokreći ih.

Provjere, sve samo čitanje.

3a. Koja baza je aktivna i da li postoji konekcija `legacy`:

```bash
php artisan tinker --execute='echo DB::connection()->getDatabaseName(), PHP_EOL, json_encode(array_keys(config("database.connections"))), PHP_EOL;'
```

Očekivano: ime aktivne baze (po `.env.example` to je `icaffeco_lrvl`; vrijednost na hostu NIJE PROVJERENO) i lista konekcija bez `legacy`. Ako `legacy` postoji u listi, `config/database.php` na hostu nije kao na mainu; javi mi, ne diraj fajl.

3b. Da li baza `icaffeco_cms` još postoji:

```bash
php artisan tinker --execute='echo json_encode(DB::select("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE ?", ["icaffeco\\_cms%"])), PHP_EOL;'
```

Očekivano: `[]`. Isto vidiš u cPanel, MySQL Databases: ne smije biti `icaffeco_cms` na listi. Ako vidiš red, baza nije obrisana ili je ponovo kreirana; javi mi.

3c. Da li `.env` još upućuje na staru bazu (ispisuje samo brojeve, ne vrijednosti):

```bash
grep -c 'icaffeco_cms' .env
grep -c '^LEGACY_DB_' .env
```

Očekivano: `0` i `0`. Ako je drugi broj veći od nule, redovi `LEGACY_DB_*` su ostali u `.env` i ništa ih ne čita; čišćenje `.env` je zasebna odluka, ne radi to sada.

3d. Koji kod na hostu još pominje staru bazu:

```bash
grep -rIlE "icaffeco_cms|connections\.legacy|connection\(.legacy.\)" app config routes bootstrap database 2>/dev/null
```

Očekivano: ništa, ili samo fajlovi sa gornje liste od 11. Bilo koji drugi fajl u listi je neočekivan, javi mi putanju.

Zaključak: ako 3a, 3b i 3d daju očekivano, stara baza se ne čita, jer ni konekcija ni baza više ne postoje. CMS-03 se tada zatvara.

## 4. Cloudflare: purge za `ald1n-public-storefront.css?v=202611141`

Kontekst iz repoa. Parametar `?v=202611141` je upisan u `layout.blade.php` 2026-11-14 (B1153). PR 332 ga je 2026-12-04 zamijenio vrijednošću `filemtime` fajla, a B1165 je to instalirao. Stranice javne prodavnice zato više ne traže `?v=202611141` nego `?v=<vrijeme izmjene fajla>`, pa nova verzija CSS-a stiže bez purgea. Cloudflare je taj stari URL keširao (Report 1119 bilježi `cf-cache-status: HIT`). Purge nije hitan; služi samo da stari URL ne servira zastarjeli sadržaj onome ko ga još ima u kešu preglednika, mailu ili starom linku.

Koraci u Cloudflare dashboardu, bez API ključeva. Tačne nazive menija NIJE PROVJERENO jer ne vidim dashboard; dolje je uobičajen put:

1. Prijavi se na dash.cloudflare.com i izaberi sajt (zonu) koja sadrži `cms.ald1n.com`.
2. Otvori Caching, pa Configuration, pa Purge Cache.
3. Izaberi Custom Purge, vrstu URL.
4. Upiši tačno, sa upitnim dijelom:

```text
https://cms.ald1n.com/assets/css/ald1n-public-storefront.css?v=202611141
```

5. Potvrdi Purge. Ne biraj Purge Everything: isprazni keš cijele zone, a na računu su i drugi sajtovi.

Provjera prije i poslije (na tvom računaru ili u cPanel terminalu):

```bash
curl -sI 'https://cms.ald1n.com/assets/css/ald1n-public-storefront.css?v=202611141' | grep -i -E '^(HTTP|cf-cache-status|age|last-modified)'
```

Očekivano prije purgea: `cf-cache-status: HIT` i `age` veći od nule. Prvi zahtjev poslije purgea: `MISS` ili `EXPIRED`, drugi `HIT` s malim `age`.

Da je sadržaj aktuelan, uporedi hash tijela s fajlom u mainu:

```bash
curl -s 'https://cms.ald1n.com/assets/css/ald1n-public-storefront.css?v=202611141' | sha256sum
```

Očekivano: `6c6dd2a99abb1073fbaf560a8cfce659184db7c73945425ea75901fbf185f4bb`. To je SHA-256 fajla na mainu 17918c4a i isti hash je Report 1134 potvrdio za instalirani fajl. Drugačiji hash prije purgea znači da je Cloudflare držao staru verziju; poslije purgea mora biti jednak.

## 5. Offsite kopija backupa `20261128-100713-manual-3b846b`

Iz Reporta 1127 (B1160): backup ima id 214, veličina 1050080340 B (oko 1 GB), status VERIFIED, pa je aplikacija upozorila da ga treba kopirati van servera prije sljedećeg noćnog backupa.

Važno iz koda (`BackupService::prune`): aplikacija čuva samo dva najnovija provjerena backupa i briše starije poslije svakog novog. Raspored (`routes/console.php`) pravi dnevni backup u 02:30 i sedmični nedjeljom u 03:10. Od 28.11. je prošlo dovoljno noći da je backup 214 skoro sigurno već obrisan, ako scheduler radi. To NIJE PROVJERENO. Zato prvo provjeri šta postoji.

Putanja backupa je zadata promjenljivom `BACKUP_PATH` u `.env`, a podrazumijevano je `storage/app/backups` (`config/backup.php`). Stvarnu vrijednost na hostu NIJE PROVJERENO i ne upisujem je ovdje.

5a. Spisak backupa u bazi (samo čitanje):

```bash
php artisan tinker --execute='echo json_encode(App\Models\BackupRun::query()->orderByDesc("id")->limit(6)->get(["id","backup_key","backup_type","status","size_bytes","started_at","backup_path"]), JSON_PRETTY_PRINT), PHP_EOL;'
```

Očekivano: do dva reda sa `status` `completed`. Ako nema reda s ključem `20261128-100713-manual-3b846b`, taj backup je rotiran i ne može se kopirati. Tada kopiraj najnoviji `completed` backup istim postupkom; stanje od 28.11. (prije migracija B1160) postoji samo ako je kopija već napravljena ranije, što NIJE PROVJERENO.

5b. Provjera da je backup čitljiv i ispravan (zamijeni `ID` brojem iz 5a):

```bash
php artisan app:backup-verify --run=ID; echo "RC=$?"
```

Komanda je samo čitanje. Prva linija ispisuje `Backup: <putanja>`; to je folder koji kopiraš. Očekivano: linije `PASS`, `RC=0`. Linija `WARN` o starijoj verziji aplikacije je očekivana za backup iz B1160 i nije kvar.

5c. Veličina i hash (u folderu iz 5b; zamijeni `PUTANJA`):

```bash
du -sh PUTANJA
grep database_sha256 PUTANJA/manifest.json
sha256sum PUTANJA/database.sql.gz
```

Očekivano: dva hasha su ista. U folderu su `manifest.json`, `database.sql.gz` i `files/`.

5d. Preuzimanje, bez lozinki u komandama:

1. Preuzmi cijeli folder backupa na svoj računar preko postojeće FileZilla SFTP sesije ili cPanel File Managera. Ne pravi arhivu na hostu: to bi bio upis, a ovaj dokument je samo za čitanje.
2. Na računaru provjeri hash: `Get-FileHash .\database.sql.gz -Algorithm SHA256` i uporedi s `database_sha256` iz `manifest.json`.
3. Folder sadrži bazu i privatne fajlove, pa ga prije Drivea šifruj (7-Zip AES-256 ili gpg) uz lozinku koju čuvaš u password manageru. Lozinku ne šalji u chat ni u repo. Koji alat imaš na računaru NIJE PROVJERENO.
4. Otpremi šifrovanu arhivu u svoj Google Drive, u folder kojem pristup imaš samo ti, i provjeri da je veličina u Driveu jednaka veličini fajla.
5. Ne briši ništa na hostu i ne pokreći `app:backup-create` zbog ovoga. Pravila u AGENTS.md: backup se ne pravi i ne briše usput.

Šta dalje: javi mi samo ID backupa, veličinu i da je hash jednak. Ne treba mi sadržaj.

---

# Poglavlje B: spremnost mobilne aplikacije

Samo čitanje koda. OTA i Play nisu pokrenuti.

## Polazna tačka

- Zadnje objavljeno: Google Play Build 31 (versionCode 31), objavljen 2026-12-01; runtime `1.0.0-m17-sdk58-play3`; Expo SDK 58, React Native 0.88.
- Zadnji OTA: grupa `7bb0622b-f4dd-4498-bee8-f29a089e4ce6`, commit `97bfb635` (2026-11-30, PR 295, `File.write` mora čekati `await`).
- Tačan commit iz kojeg je napravljen Build 31 nije zapisan u repou, a repo nema git tagova za buildove (jedini tagovi su arhivski). NIJE PROVJERENO. Za poređenje koristim `97bfb635`. To je pouzdano jer `package.json` nije mijenjan između 2026-11-28 (PR 277) i 2026-12-05 (PR 337), dakle native zavisnosti Builda 31 i commita 97bfb635 su iste.

## Razlika `97bfb635` do `origin/main` u `apps/mobile`

53 fajla, +1322 / -972 linija. Od toga 26 fajlova u `src/`, ostalo su testovi, skripte, dokumentacija, OpenAPI, lock i obrisani `error_log`.

### JS-only, može OTA

Sve izmjene u `src/` uvoze samo module koji su već u binarnom Builda 31. Provjerio sam sve nove `import` linije: `expo-notifications`, `expo-file-system`, ostalo su interni fajlovi. Nema novog native modula.

- PR 269: u admin formama artikla "Interne napomene" je preimenovano u "Napomene".
- PR 313: poruka zaključanog naloga zavisi od uloge; uloga i status su samo za čitanje pri izmjeni sopstvenog naloga.
- PR 309 i 322: pravila upravljanja nalozima po ulozi, `can_manage` u grupama, status poziva, opoziv telefona pri promjeni lozinke.
- PR 321 i 326: podešavanja koja utiču na novac (bankovni računi, kurs, e-mailovi narudžbi, Turnstile, dokumenti) mijenja samo SuperAdministrator; ekrani i API klijent su prilagođeni.
- PR 323 (bezbjednost aplikacije): čišćenje privatnih fajlova iz keša (`file-cache-cleanup.ts`), URL API-ja mora biti HTTPS (HTTP samo u razvoju), pravilo ponavljanja upita (`query-retry.ts`), `auth-provider` koristi `expo-notifications`.
- PR 330: zajednička `apiErrorMessage` u četiri admin ekrana.

Server strana ovih izmjena je u CMS izvoru `33375c57`, koji je B1165 instalirao (sve gore navedene PR-ove sam provjerio kao pretke tog commita). Na hostu zato nema nedostajućeg API-ja za ove ekrane.

### Traži novi native build, ili posebnu odluku prije OTA

`package.json` je u PR 337 podigao zavisnosti koje imaju native Android kod, a binarni Builda 31 ima stare:

| Paket | Build 31 | main |
|-------|----------|------|
| expo | 58.1.0 | 58.1.1 |
| expo-file-system | 58.0.15 | 58.0.16 |
| expo-notifications | 58.1.10 | 58.1.11 |
| expo-router | 58.0.33 | 58.0.34 |
| expo-modules-core (tranzitivno) | 58.2.0 | 58.2.1 |

`expo-modules-core`, `expo-file-system` i `expo-notifications` imaju native kod. OTA izgrađen iz maina nosi novi JS tih paketa uz stari native kod u instaliranoj aplikaciji. Radi se o patch verzijama, ali da li je native API u njima mijenjan NIJE PROVJERENO jer nisam čitao njihove changelogove. `runtimeVersion` je statičan niz (`1.0.0-m17-sdk58-play3`), ne otisak (fingerprint) native koda, pa EAS neće zaustaviti takav OTA; neslaganje bi se pokazalo tek na uređaju.

Uz to je Metro u lock fajlu 0.87.1 na 0.88.1 (`@expo/metro` 58.1.0). To mijenja način pravljenja JS paketa, nije native, ali je neprovjereno na uređaju.

Izmjena `app.config.js` je samo provjera niza `~58.1.1` umjesto `~58.1.0`. Dozvole, plugini, paket i runtime nisu mijenjani.

Opcije, odluka je tvoja:

1. OTA iz grane u kojoj su `package.json`, `package-lock.json` i provjera u `app.config.js` vraćeni na stanje `97bfb635`, a `src/` je s maina. Tada binarni i JS ostaju usklađeni. Zahtijeva pripremu te grane i novu provjeru (typecheck, validator).
2. Čekati sljedeći native build koji sadrži PR 337, pa tek tada slati sve izmjene. Ovo je bezbjednije i jednostavnije, ali ekrani iz PR 321, 322 i 323 ne stižu korisnicima dok ne izađe taj build.

Preporuka: opcija 1 ako ti ekrani za SuperAdministratora i bezbjednosne izmjene trebaju brzo, opcija 2 inače. Svaki native build traži provjeru 16 KiB (AGENTS.md, pravilo 0E) i vlastito odobrenje; bez toga je HOLD.

## Edge-to-edge

U repou nema dokumentovane napomene o zastarjelom edge-to-edge API-ju koja bi se odnosila na Build 31. Nalazi se samo komentar u `screen.tsx` (ScrollView na Androidu može ostati pune visine) i raniji izvještaj da je Android native izvor pripremljen za API 36 i edge-to-edge. Zato napomenu o deprecated API-ju ne dajem. Ako je Play Console prijavio upozorenje, ono nije u repou i treba mi tekst iz Play Consolea.

## Šta nije provjereno

- Tačan commit Builda 31 (nema taga ni zapisa).
- Da li su patch izdanja `expo-modules-core`, `expo-file-system` i `expo-notifications` mijenjala native API.
- Ponašanje aplikacije na uređaju s main JS paketom nad starim native kodom.
- CMS na mainu ima `composer.lock` noviji od instaliranog (PR 335, Laravel 13.44.1, bezbjednosne zakrpe). B1165 je instaliran iz `33375c57`, prije tog PR-a. Ovo nije dio zadatka, samo bilješka; instalacija traži novi paket, ne `composer` na hostu.
