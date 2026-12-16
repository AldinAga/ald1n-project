# B1177 – CMS izmjene poslije B1176 (PR 436 do 439): 33 fajlova (0 novih, 33 izmijenjenih), jedna nova ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1176 (izvještaj 1148, stablo 8748 fajlova, 609 ruta, 81 migracija) i na produkciju donosi runtime izmjene koje su u `main` ušle poslije izvora B1176 (izvor `origin/main` 238a533b, `238a533b6e1bd8a20bef2b44512c8d09ce5504a7`):

- PR 436: stranica Stanje sistema dostupna samo SuperAdminu (`SystemHealthController`, navigacija u `layouts/app.blade.php`);
- PR 437: dugme Naruči odmah u katalogu i na stranici artikla (`catalog/index`, `catalog/show`, `partials/cart-add-control`);
- PR 438: SuperAdmin vraća povučeni nalog (nova ruta `admin.users.restore`, `UserController`, `UserRetirementService`, `User`, pogledi korisnika);
- PR 439: rječnik „Artikal“ i tekst povlačenja naloga (servisi rječnika i artikala, pogledi rječnika, forme artikla, izvještaji, garancije), plus oznaka u `config/release.php`.

Fajlova je 33, po grupama: B 13, C 2, E 1, F 17. Nema migracije, nema novih fajlova, a ruta je jedna nova: `POST /users/{user}/restore` (rute idu 609 → 610). Konfiguracija se mijenja u jednom fajlu, `config/release.php` (samo oznaka u tekstu, pinovan par digesta prije i poslije). `vendor/` i `composer.lock` se ne diraju, ništa se ne briše. Composer se na serveru ne pokreće, `.env` se ne dira.

Šta je isključeno iz paketa i zašto: testovi, dokumentacija, `CHANGELOG.md` i bin alati za provjeru nisu runtime fajlovi aplikacije, pa na host ne idu. Isključen je i jedan fajl izloga, `resources/views/public-shop/order.blade.php` (naslov „Proizvodi“ postaje „Artikli“): putanje izloga idu samo uz posebno odobrenje vlasnika, pa ostaje na hostu kakav je (1). Fajlove `AppServiceProvider.php`, `config/services.php`, `AdFeedService.php` i `AdFeedController.php` ovaj paket ne mijenja. `routes/web.php` mijenja samo za tu jednu rutu.

## MCP pisanje ostaje isključeno

Instalater ne postavlja `MCP_ENABLED` ni `MCP_WRITE_ENABLED` i ne piše u `.env`. Dok vlasnik sam ne uključi prekidač u `.env`, `/mcp` odgovara kao i prije (404) i nijedan alat ne piše.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta: nova ruta ne bi bila vidljiva uz stari keš, pa preflight tu `HOLD`-uje.

## Vraćanje

`--rollback` i automatsko vraćanje poslije greške vraćaju svih 33 izmijenjenih fajlova bajt po bajt, uključujući `routes/web.php` i `config/release.php`. Baza se ne dira ni u jednom koraku (nema migracije, nema rezervne kopije baze u ovom paketu). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Fajlovi (33)

- `app/Models/User.php` (izmijenjen, grupa B)
- `app/Services/AfterSalesActionService.php` (izmijenjen, grupa B)
- `app/Services/BrandManagerService.php` (izmijenjen, grupa B)
- `app/Services/CatalogDictionary.php` (izmijenjen, grupa B)
- `app/Services/CatalogDictionaryManagerService.php` (izmijenjen, grupa B)
- `app/Services/DataQualityService.php` (izmijenjen, grupa B)
- `app/Services/OrderAmendmentService.php` (izmijenjen, grupa B)
- `app/Services/ProductBulkService.php` (izmijenjen, grupa B)
- `app/Services/ProductImportService.php` (izmijenjen, grupa B)
- `app/Services/ProductTemplateService.php` (izmijenjen, grupa B)
- `app/Services/ProductTypeCategoryService.php` (izmijenjen, grupa B)
- `app/Services/UserRetirementService.php` (izmijenjen, grupa B)
- `config/release.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Admin/SystemHealthController.php` (izmijenjen, grupa C)
- `app/Http/Controllers/Admin/UserController.php` (izmijenjen, grupa C)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/layouts/app.blade.php` (izmijenjen, grupa F)
- `resources/views/partials/cart-add-control.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/brands/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/dictionary/fields.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/dictionary/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/dictionary/product-type.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/products/clone.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/products/form.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/reports/management.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/retired.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/users/retirement-preview.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/warranties/index.blade.php` (izmijenjen, grupa F)
- `resources/views/admin/warranties/show.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/index.blade.php` (izmijenjen, grupa F)
- `resources/views/catalog/show.blade.php` (izmijenjen, grupa F)
- `resources/views/warranties/show.blade.php` (izmijenjen, grupa F)

Četiri fajla baseline-a (`AppServiceProvider.php`, `config/services.php`, `AdFeedService.php`, `AdFeedController.php`) provjeravaju se prije prvog upisa i instalater ne piše nijedan od njih. `routes/web.php` je peti fajl baseline-a i jedini koji se ovdje mijenja, sa pinovanim pre-digestom iz sloja B1175.

## Brojke

- Stablo: 8748 prije, 8748 poslije (0 novih fajlova).
- Rute: 609 prije, 610 poslije. Brojanje je iz koda (`route:list`), ne procjena.
- Migracije: 81 prije, 81 poslije.
- Očekivani izvještaj je 1149: `docs/operations/1149-B1177-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1176: izvještaj 1148 (`B1176_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet fajlova baseline-a na tačnim digestima, pet fajlova obrisanih u B1167b odsutno, `MANIFEST-SHA256.txt` nepromijenjen, svih 33 izmijenjenih fajlova na pinovanim pre-digestima. Izvještaji 1146 i 1147 (B1175) poznati su i ne smetaju, ali ne zamjenjuju 1148.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: stanje bez B1176, čisto B1169 stablo, treći digest bilo kog fajla, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren ili nestao član paketa, keš konfiguracije ili ruta, skup migracija koji nije 81 izvršenih. Instalater prije prvog upisa čita svih 33 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom, i ne počinje dok neka rezervna kopija traje.

Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan. Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove.

## Šta se ne pokreće

Ne pokrećite B1144 do B1176, ni njihov `--rollback`. Svi su instalirani (B1171 je vraćen), a ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1177-operator.zip` i `b1177-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1177-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1177-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1177-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1177-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1177-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): 33 koraka, pinovani digesti, `HOLD` bez izmjene (pogrešan digest, čisto B1169 stablo, nedostajući ili oštećeni član paketa, keš ruta i konfiguracije, skup migracija koji nije 81), čist put bez migracije, rute 609 prije i 610 poslije, migracije nepromijenjene, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak na četiri tačke, greška poslije koraka (potpuno vraćanje), poznata passkey linija prolazi dok svaka druga greška ne prolazi. Baseline stanje poslije B1176 fixture slaže ručno iz git blobova izvora B1172 do B1176, jer pravi B1176 zahtijeva pravi host.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1176 mimo izvještaja 1148 i lanca digesta u repou (host se ne dira);
- prijavljene strane i POST tokovi (alat se ne prijavljuje), pa ni stvarni rad dugmeta Naruči odmah i vraćanja naloga na produkciji;
- izmjene u `main` poslije `238a533b` nisu u paketu.

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1177/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1177-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
