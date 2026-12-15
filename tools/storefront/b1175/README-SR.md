# B1175 – UX paketi poslije B1174: 75 fajlova (11 novih, 64 izmijenjenih) i jedna migracija

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1174 (izvještaj 1145, stablo 8734 fajlova, 606 ruta, 80 migracija) i na produkciju donosi sve UX izmjene koje su u `main` ušle poslije B1174 (PR 398 do 423, izvor `origin/main` 3f908ccf, `3f908ccfe87b7b32e0366e4232f3c712e937e9f5`):

- tri nove administratorske strane (nenaplaćene uplate, povučeni korisnici i izmjena proizvoda u katalogu) sa 606 na 609 ruta;
- zajednički rječnik akcija (`config/action_vocabulary.php`), nove komponente i izmijenjeni pogledi, stilovi i skripte;
- pisanje izvora radnje u audit zapis: kolona `audit_logs.channel` (web, mobilna aplikacija, MCP, konzola).

Fajlova je 75, po grupama: A 11, B 6, C 16, E 1, F 41. Vendor i `composer.lock` se ne mijenjaju, Composer se na serveru ne pokreće, `.env` se ne dira i ništa se ne briše. Testovi, dokumentacija i alati ne idu na host (3 pomoćna bin skripta koje su u repou, a ne u runtime paketu, ostaju vani).

## Migracija

Paket nosi tačno jednu migraciju: `2026_12_14_000001_add_channel_to_audit_logs`. Ona dodaje jednu kolonu `audit_logs.channel`, nullable, bez podrazumijevane vrijednosti. To je ograničena `ALGORITHM=INSTANT` izmjena na MariaDB 10.11, bez prepisivanja tabele i bez zaključavanja redova.

Redoslijed je ovakav:

1. Prije prvog upisa provjeravaju se preduslovi. Kolona i red u tabeli `migrations` ne smiju postojati, baza mora biti MariaDB 10.11 a tabela InnoDB, rezervna kopija ne smije biti u toku, a start se odbija u prozoru 02:30 svaki dan i 03:10 nedjeljom. Ako bilo šta od toga ne stoji, rezultat je `HOLD` bez ijedne izmjene.
2. Zamjenjuju se fajlovi, grupu po grupu, uz provjeru sajta poslije svake grupe.
3. Tek kad su svi fajlovi na mjestu pravi se svježa rezervna kopija baze (`app:backup-create`) i provjerava se (`app:backup-verify`). Bez provjerene kopije migracija se ne pokreće.
4. Pokreće se jedna naredba, samo za taj fajl: `php artisan migrate --force --realpath --path=<fajl migracije>`. Nikad cijeli `migrate`, nikad `fresh`, `refresh`, `rollback` ni `reset`.
5. Provjerava se da kolona postoji i da je nullable, da ima 81 izvršenih migracija i nijednu na čekanju, pa da `/login` i `/katalog` rade.

Prekid poslije početka migracije (npr. pad sesije) istom komandom ide samo naprijed: ponovo provjerava stanje i završava migraciju i provjere. Generičko vraćanje se tada ne pokreće.

## Ne koristite aplikaciju dok instalacija traje

Instalacija traje oko 10 minuta. U tom vremenu ne koristite administraciju ni prijavu (ni passkey). Razlog je redoslijed: nove biblioteke upisuju `channel` u svaki audit zapis, a kolona se dodaje tek poslije svih fajlova. U tom kratkom razmaku radnja koja piše audit zapis (prijava, izmjena narudžbe, izmjena proizvoda) može da padne. Javne strane i prijava gostiju rade. Alat to ne mjeri; fixture samo provjerava da `/up` i `/login` rade u svakoj tački.

## Vraćanje i šta ostaje

`--rollback` i automatsko vraćanje poslije greške vraćaju sve izmijenjene fajlove bajt po bajt i brišu nove fajlove i foldere koje je instalacija napravila.

Ako je migracija već bila pokrenuta, kolona `audit_logs.channel` ostaje u bazi. Ništa se ne briše iz baze (nema `down`, nema `DROP`). Fajl migracije takođe ostaje na mjestu, tako da stablo ima jedan fajl više od 8734. Kolona je nullable i samo dodaje podatak, pa stari kod radi uz nju bez izmjena. Rezultat tada nije `PASS_ROLLED_BACK_BY_OWNER` nego `PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD` (vraćanje na zahtjev) ili `HOLD_ROLLED_BACK_SCHEMA_AHEAD` (automatsko vraćanje). Svako sljedeće pokretanje ovog instalatera tada daje `HOLD_SCHEMA_AHEAD` i ništa ne mijenja: za novi pokušaj treba novi instalater.

Ako greška nastane prije migracije, vraćanje je potpuno: fajlovi, folderi i baza ostaju kao prije (`HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`).

## Instalacija ne uključuje ništa novo

Instalater ne mijenja `.env`, ne postavlja nijedan prekidač i ne mijenja stanje prodavnice. MCP ostaje onakav kakav je poslije B1174.

## Fajlovi (75)

- `app/Http/Controllers/Admin/PendingPaymentsController.php` (novi, grupa A)
- `app/Http/Controllers/Admin/ProductInlineUpdateController.php` (novi, grupa A)
- `app/Http/Requests/ProductInlineUpdateRequest.php` (novi, grupa A)
- `app/Support/StatusTone.php` (novi, grupa A)
- `config/action_vocabulary.php` (novi, grupa A)
- `public/assets/js/catalog-inline-edit.js` (novi, grupa A)
- `resources/views/admin/payments/pending.blade.php` (novi, grupa A)
- `resources/views/admin/users/retired.blade.php` (novi, grupa A)
- `resources/views/dashboard/partials/system-status.blade.php` (novi, grupa A)
- `resources/views/layouts/partials/confirm-dialog.blade.php` (novi, grupa A)
- `database/migrations/2026_12_14_000001_add_channel_to_audit_logs.php` (novi, grupa A)
- `app/Models/AuditLog.php` (izmijenjen, grupa B)
- `app/Services/AuditLogger.php` (izmijenjen, grupa B)
- `app/Services/OrderIndexService.php` (izmijenjen, grupa B)
- `app/Services/ProductAdminService.php` (izmijenjen, grupa B)
- `app/Services/SystemHealthService.php` (izmijenjen, grupa B)
- `app/Services/UserRetirementService.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Admin/AuditLogController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/OrderController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/StockMovementController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/SystemHealthController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/UserController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/CartController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/CatalogController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/DashboardController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/OrderController.php` (izmijenjen, grupa C)
- `bin/notifications-inbox-ux-smoke.php` (izmijenjen, grupa C)
- `bin/static-check.php` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin-catalog.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-admin.css` (izmijenjen, grupa C)
- `public/assets/css/ald1n-tokens.css` (izmijenjen, grupa C)
- `public/assets/js/cart-ui.js` (izmijenjen, grupa C)
- `public/assets/js/ux-runtime.js` (izmijenjen, grupa C)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/layouts/app.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/orders/partials/row-action.blade.php` (izmijenjen, grupa F)
- `resources/views/partials/cart-add-control.blade.php` (izmijenjen, grupa F)
- `resources/views/partials/correlated-specification-filters.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/after-sales/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/audit/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/brands/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/commissions/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/customer-portal/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/customer-portal/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/field-operations/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/field-operations/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/field-operations/teams.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/inventory/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/orders/archived.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/orders/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/orders/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/products/archived.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/products/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/receivables/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/receivables/show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/reports/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/reports/subagent-sales.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/service-parts/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/service-parts/purchase-requests.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/service-parts/purchase-show.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/service-parts/suppliers.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/settings/system-health.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/stock/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/retirement-preview.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/warranties/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/warranties/show.blade.php` (izmijenjen, grupa F)
- `resources/views/cart/index.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/index.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/show.blade.php` (izmijenjen, grupa F)
- `resources/views/commissions/index.blade.php` (izmijenjen, grupa F)
- `resources/views/dashboard/index.blade.php` (izmijenjen, grupa F)
- `resources/views/orders/index.blade.php` (izmijenjen, grupa F)
- `resources/views/warranties/index.blade.php` (izmijenjen, grupa F)
- `resources/views/warranties/show.blade.php` (izmijenjen, grupa F)

Pet fajlova baseline-a (`AppServiceProvider.php`, `routes/web.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) provjerava se prije prvog upisa. Instalater ne piše četiri od njih. Peti, `routes/web.php`, ovaj paket zamjenjuje (nove rute), pa mu je pre-digest pinovan na bajtove sa hosta poslije B1174. Fajl `public/assets/css/ald1n-tokens.css` je jedini javni stil koji ne dolazi iz odobrenog izvora: generator je dokazao da razlika prema bazi samo dodaje `--a1-*` varijable, bez uklonjene linije.

## Brojke

- Stablo: 8734 prije, 8745 poslije (11 novih fajlova, uključujući fajl migracije).
- Rute: 606 prije, 609 poslije. Brojanje je iz koda (`route:list`), ne procjena.
- Migracije: 80 prije, 81 poslije.
- Očekivani izvještaj je 1146: `docs/operations/1146-B1175-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1174: izvještaj 1145 (`B1174_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, svih 64 izmijenjenih fajlova na pinovanim pre-digestima, i nijedna od 11 novih putanja ne postoji.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje bez B1174, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, tuđi fajl na novoj putanji ili na putanji migracije, kolona `channel` ili red migracije koji već postoje. Instalater prije prvog upisa čita svih 75 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom, i ne počinje dok neka rezervna kopija traje.

Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan. Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove, a ista poruka bez Webauthn izuzetka takođe.

## Šta se ne pokreće

Ne pokrećite B1144 do B1174, ni njihov `--rollback`. Svi su instalirani (B1171 je vraćen, a B1174 je instalirao svoje fajlove), a ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1175-operator.zip` i `b1175-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1175-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1175-operator.zip.sha256
   ```

3. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1175-operator.zip -d ~/ald1n-project
   ```

4. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1175-installer.sh
   ```

5. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1175-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): 75 koraka, pinovani digesti, `HOLD` bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, tuđi fajl na novoj putanji i na putanji migracije, kolona već tu, red migracije već tu, oba), čist put sa rezervnom kopijom i jednom migracijom, kolona nullable i `/login` i `/katalog` rade poslije, vraćanje tačnih bajtova uz kolonu koja ostaje, prekid i nastavak prije migracije (vraćanje) i oko nje (nastavak naprijed), greška prije migracije (potpuno vraćanje) i poslije nje (fajlovi nazad, kolona ostaje), poznata passkey linija prolazi dok svaka druga greška ne prolazi, `.env` je nepromijenjen. Baseline stanje poslije B1174 fixture slaže ručno iz git blobova izvora B1172, B1173 i B1174, jer pravi B1174 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1174 mimo izvještaja 1145 i lanca digesta u repou (host se ne dira);
- razmak između zamjene biblioteka i migracije: ne mjeri se koji bi zapisi tada pali;
- trajanje migracije i rezervne kopije na produkcijskoj bazi (očekuje se nekoliko sekundi za kolonu, a kopija zavisi od veličine baze);
- prijavljene strane i POST tokovi (alat se ne prijavljuje);
- izmjene u `main` poslije `3f908ccf` nisu u paketu.

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1175/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1175-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
