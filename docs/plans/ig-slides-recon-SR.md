# Izviđanje: generator IG slajdova u CMS-u (korak 1)

Autor: Ald1n <https://ald1n.com>. Baza `origin/main` 0b55fbc0. Sve putanje su u `apps/cms/current/`. Kod nije pisan, host nije dirnut. Činjenice su iz koda; što se vidi samo u bazi na hostu, označeno je kao "provjeriti na hostu".

## 1. Model proizvoda

Model `app/Models/Product.php` (fillable: linije 16 do 22), tabela `products` (osnova `database/migrations/2026_07_21_000002_create_catalog_tables.php:126-158`).

| Potreba | Kolona / mjesto | Napomena |
|---|---|---|
| Marka | `brand_id` (nullable FK `brands`), relacija `brand()` | `brands.name`, `brands.slug` |
| Serija | `product_line_id` (nullable FK `product_lines`), relacija `line()` | `product_lines.brand_id`, `name`, `slug` |
| Model | `model_name` string(190), nullable, indeksirana (migracija `2026_08_04_000036...:31`) | može biti prazan |
| Tip | `product_type_id` (nullable FK `product_types`), relacija `type()` | vidi tačku 2 |
| SKU | `sku` string(100), `unique()` (migracija :131) | `slug` je takođe unique |
| Naziv | `name` string(190) | |
| Cijena | `price_amount` decimal(12,2) + `price_currency` enum `RSD` ili `EUR` | `PublicRetailCatalogService::priceRsd()` (:133) daje RSD (EUR se množi kursom `eur_rsd_rate`) |
| Lager | `stock_quantity` unsigned int, default 0; `low_stock_threshold` | "na lageru" = `stock_quantity > 0` (AdFeedService.php:30, PublicRetailCatalogService.php:55). Nema rezervacija na `products` (`reserved_quantity` postoji samo za servisne dijelove) |
| Status | `status` enum draft/active/inactive/archived, `deleted_at` | javno vidljivo: `scopePubliclyVisible` = `status='active'` i `deleted_at IS NULL` (Product.php:48) |
| Izmjena | `updated_at` (timestamps) | feed ga dodaje u select (AdFeedService.php:29) |
| EAN, šifra dobavljača | `ean`, `supplier_code` (kasnija migracija, kolone mogu izostati: `Product::hasIdentifierColumns()`) | nije potrebno za slajdove |

Važno za dizajn:
- `PublicRetailCatalogService::available()` (:22-30) bira samo `id, slug, sku, name, description, model_name, price_amount, price_currency, stock_quantity, brand_id, product_type_id, status, deleted_at, created_at` i filtrira `price_amount > 0`. **Ne bira `product_line_id`**; generator mora dodati `addSelect('product_line_id')` ili čitati model direktno.
- `updated_at` se mijenja pri izmjeni samog artikla. Zamjena ili rotacija fotografije ne dira `products.updated_at` (mijenja red u `product_images`), zato otisak keša mora uključiti i slike (vidi tačku 3).

### Specifikacije
- Tabela `product_spec_values` (migracija :170-182): PK `(product_id, field_id)`, `value_text` string(1000), `value_number` decimal(18,4), `value_boolean`. Model `ProductSpecValue`, relacija `Product::specificationValues()`.
- Polje `specification_fields`: `name`, `slug` (unique), `data_type` text/integer/decimal/select/boolean, `unit`. Veza sa tipom i redoslijed: `product_type_fields` (`sort_order`, `is_required`, `show_in_summary`).
- Feed čita samo `value_text` i ključ je `field->name` (AdFeedService.php:66-71). Brojčana polja (`value_number`) feed zato ne prikazuje; traka specifikacija na slajdu mora odlučiti da li čita i `value_number`/`unit`. Primjer ključa: `Stanje uredjaja`. Slug polja snage: `snaga-napajanja`.
- Tačna imena polja za RAM, CPU, disk, ekran treba provjeriti na hostu (vidi pitanja).

## 2. product_type

Tabela `product_types`: `id`, `name`, `slug` (unique), `description`, `status`, `sort_order`, plus kasnije `category_id` (indeks `product_types_category_status_sort_index`, migracija `2026_08_04_000033...:18`) i `name_template`.

**Vrijednosti nisu u repou.** Nema seedera tipova (`database/seeders` ne sadrži `product_types`); tipove ručno pravi admin. Jedini slugovi fiksirani u kodu:

| slug | gdje |
|---|---|
| `desktop-racunar` | `2026_08_05_000037_place_desktop_power_supply_field_v2_1_5.php:11`, `CmsV215DoctorCommand.php:22` |
| `punjaci-za-laptopove` (naziv "Punjači za laptopove") | `2026_10_20_210000_add_laptop_chargers_catalog.php:13,63` |

Postojeća heuristika grupisanja po tekstu naziva tipa i kategorije: `BrandLineCatalogService::typeGroup()` (:301-322): punjac/charger vraća null, laptop/notebook vraća `laptop`, ssd, hdd, ram, monitor, gpu, maticna, cpu, psu, case, cooling, keyboard, mouse, headset, `desktop` (desktop, workstation, radna stanica, all in one). Ista logika normalizacije: `ProductTypeCategoryService::canonicalKey()` (:231).

Prijedlog preslikavanja (potvrditi stvarnim nazivima s hosta):

| IG tip | Pravilo (po slugu ili normalizovanom nazivu tipa, ASCII, mala slova) |
|---|---|
| PUNJAČ | slug `punjaci-za-laptopove` ili naziv sadrži `punjac` (provjera prva, kao u typeGroup) |
| KOMPONENTA | grupe `ram, ssd, hdd, gpu, motherboard, cpu, psu, case, cooling` i monitor/tastatura/miš ako vlasnik želi (otvoreno pitanje) |
| WORKSTATION | desktop tip čiji naziv ili serija sadrži `workstation` / `radna stanica`, ili linija (Dell Precision, HP Z, Lenovo ThinkStation); **tip sam ne razlikuje**, treba pravilo po `product_lines.name` ili ručna lista |
| GAMING | nema tipa; mora iz serije (`product_lines.name`: npr. Legion, ROG, Nitro, Predator, Alienware, OMEN, Victus, TUF) ili ključne riječi u `name` ili iz konfiguracije |
| OFFICE | podrazumijevano za laptop i desktop koji nisu GAMING ni WORKSTATION |

Zaključak: PUNJAČ i KOMPONENTA se mogu izvesti iz `product_type`; GAMING/WORKSTATION/OFFICE traže pravilo po seriji, što ide u `config/ig_slides.php` (lista serija po klasi) dok vlasnik ne odluči o polju u bazi.

Read-only upit za host (samo čitanje, bez izmjena; pokretati ga treba vlasnik/host):

```sql
SELECT pt.id, pt.slug, pt.name, pt.status, c.name AS kategorija,
       COUNT(p.id) AS artikala,
       SUM(p.stock_quantity > 0 AND p.status = 'active' AND p.deleted_at IS NULL) AS na_lageru
FROM product_types pt
LEFT JOIN categories c ON c.id = pt.category_id
LEFT JOIN products p ON p.product_type_id = pt.id
GROUP BY pt.id ORDER BY pt.sort_order, pt.name;

SELECT b.name AS marka, pl.name AS serija, COUNT(p.id) AS artikala
FROM products p
JOIN product_lines pl ON pl.id = p.product_line_id
JOIN brands b ON b.id = p.brand_id
WHERE p.status = 'active' AND p.deleted_at IS NULL AND p.stock_quantity > 0
GROUP BY b.name, pl.name ORDER BY b.name, pl.name;
```

## 3. Fotografije

- Model `ProductImage` (`app/Models/ProductImage.php`), tabela `product_images`: `product_id`, `file_path`, `storage_disk` (`legacy` ili `public`, default `legacy`), `original_filename`, `mime_type`, `file_size`, `file_hash` (sha256, nullable), `rotation_degrees`, `sort_order`, `is_primary` (migracije `2026_07_21_000002:184-197` i `2026_07_22_000004:20-21`).
- Diskovi (`config/filesystems.php:5-8`): `local` = `storage/app/private`, `public` = `storage/app/public`. Slike artikla su na disku `public` pod `products/{product_id}/...` ili na `legacy` korijenu (`config('services.legacy_media.root')`, podputanja `uploads/products/`).
- Jedini siguran način da se dobije fajl: `PublicProductImageFiles::original($image, $productId)` (`app/Support/PublicProductImageFiles.php:32-81`). Zahtijeva da `file_path` počne sa `products/{id}/` (public) odnosno `uploads/products/` (legacy), odbija `..`, rješava `realpath` i provjerava granice. Generator slajdova mora koristiti ovo, ne sastavljati putanje.
- Redoslijed "prve": `Product::images()` = `orderByDesc('is_primary')`, `orderBy('sort_order')`, `orderBy('id')` (Product.php:59). `PublicProductImages::gallery()` (:58-72) vraća do 12 fotografija, primarna prva, preskače redove čiji fajl ne postoji ili MIME nije jpeg/png/webp. `PublicProductImages::card()` je prva upotrebljiva.
- Rotacija: `rotation_degrees` je samo evidencija; rotiranje fajla se **ugrađuje u sam fajl** (`ProductImageService.php:196-210`, upisuje novi `file_hash`). Ručna rotacija u konfiguraciji iz plana najvjerovatnije nije potrebna, jer admin već rotira u CMS-u (potvrditi s vlasnikom).
- EXIF: original se ne mijenja pri otpremi; za prikaz `ProductImageDerivativeService::exifOrientation($path)` (:247) čita EXIF (vrijednosti 5 do 8 znače zakrenuto za 90 stepeni, `PublicProductImages.php:91-95`). Imagick put: `normalizeImagickOrientation()` (:199-241); GD put: `orientGd()` (:287). Dakle EXIF se primjenjuje pri pravljenju WebP derivata, ali **ne** pri posluživanju originala: generator slajdova mora sam primijeniti orijentaciju (isti pomoćnici su `public static`, mogu se pozvati: `exifOrientation`, `orientGd`).
- Derivati: WebP `thumbnail` (512 px) i `display` (1600 px) u disku `public`, putanje `ProductImageDerivativeService::relativePaths()` (:20); `PublicProductImageFiles::derivative()`.
- Potpisani URL `/media/p/{image}/{rendition}?v=&s=`:
  - ruta `routes/web.php:175-185`, ime `media.product.signed`, `rendition` iz `ProductMediaUrl::RENDITIONS = ['original','display','thumbnail']`, bez sesije i kolačića, **bez throttle middleware-a**;
  - kontroler `app/Http/Controllers/SignedProductMediaController.php`: validira potpis (`ProductMediaUrl::valid`, HMAC iz `APP_KEY`, `Support/ProductMediaUrl.php:31-64`), traži red po id-u, 404 ako artikal nije aktivan/draft/inactive ili je obrisan (linije 47, 72-74), ako rendition ne postoji vraća original, `Cache-Control: private, max-age=604800, immutable` za tekuću verziju, ETag i 304;
  - loši potpisi se broje po IP-u (120/min, samo log), `rejected()` :145.
  - Zaključak: `/ig/{sku}/{n}.jpg` ne treba preko tog URL-a; servis čita fajl direktno kroz `PublicProductImageFiles`, a potpisana ruta je dobar **obrazac** (bez sesije, jedna vrsta 404, `X-Content-Type-Options`, `Cross-Origin-Resource-Policy: cross-origin`, ETag/304).

## 4. Feed #374

- Ruta: `routes/web.php:84-85`, `GET /feed/trazimnudim.json`, `AdFeedController@trazimnudim`, middleware `throttle:ad-feed`, ime `ad-feed.trazimnudim`.
- Limiter: `app/Providers/AppServiceProvider.php:351-352`, `Limit::perMinute(20)->by('ad-feed|'.$request->ip())`; svaki zahtjev se broji (i pogrešni tokeni).
- Kontroler (`app/Http/Controllers/AdFeedController.php`): 404 ako `services.ad_feed.trazimnudim_token_sha256` nije 64 hex znaka (`config/services.php:33-35`, env `AD_FEED_TRAZIMNUDIM_TOKEN_SHA256`), 404 ako `PublicStorefrontStateService::isOpen()` nije true, 401 bez ispravnog Bearer tokena (`hash_equals` nad sha256, token se nikad ne prima u URL-u), 503 `feed_too_large` ako ima više od 500 artikala, inače 200 sa `Cache-Control: private, no-store, max-age=0`, `X-Robots-Tag`, `nosniff`.
- Servis `app/Services/AdFeedService.php::build()`: `PublicRetailCatalogService::available()` + `stock_quantity > 0`, relacije brand, images, categories, specificationValues.field, `orderBy('id')`, limit 500. Artikal bez upotrebljive fotografije se izbacuje.
- Oblik odgovora:

```json
{ "verzija": 1, "generisano": "ISO8601", "ukupno": 0,
  "artikli": [ { "sku": "", "naziv": "", "brend": "", "kategorija": null,
    "stanje": null, "cena": 0.0, "valuta": "RSD|EUR", "cena_rsd": null,
    "na_lageru": true, "kolicina": 0, "opis": "", "specifikacije": {},
    "slike": ["https://.../katalog/slika/ID"], "slike_webp": ["...?r=display"],
    "url": "https://.../katalog/slug", "azurirano": "ISO8601" } ] }
```

  Svi apsolutni URL-ovi se grade iz `config('app.url')`, nikad iz zaglavlja (AdFeedService.php:103). Napomena: feed je **iza tokena**, a slajdovi bi bili javni; polje je samo lista adresa, ne otkriva ništa što javni katalog već ne pokazuje.
- Mjesto za `ig_slajdovi`: u `AdFeedService::item()` (return niz, :82-99) kao novo polje, npr. `'ig_slajdovi' => list<string>` (apsolutni `.../ig/{sku}/{n}.jpg`, n od 1 do broja slajdova). Verzija `verzija` ostaje 1 (polje je aditivno), ali partner `trazimnudim` mora ignorisati nepoznata polja (potvrditi). Alternativa je zasebna lista, da se partnerski ugovor ne mijenja.
- Test obrazac `tests/Feature/AdFeedTrazimnudimTest.php`: `RefreshDatabase`, `seed(CoreAccessSeeder::class)`, `withoutMiddleware(ThrottleRequests::class)`, `config()->set('public_storefront.enabled', true)`, `config()->set('app.url', 'https://cms.example.test')`, token hash u konfiguraciji, `SettingsService::putMany(['public_storefront_open' => '1', 'eur_rsd_rate' => '117.78'], null)`, `Storage::fake('public')`, `withToken(...)->getJson(URL)`; testovi: OFF bez hasha, pogrešan/predug token, prekoračen limit stavki, lažni Host zaglavlje, storefront OFF vraća 404, dozvoljena polja.

## 5. Postojeći IG/poster artefakti, fontovi, tokeni

- U `apps/cms/current` nema ničega za Instagram, poster, slajdove ili `ig-media` (pretraga ig, instagram, poster, carousel, ig-media, IG_MEDIA, instagram_publish). Spominje se samo u ovom planu i u `tools/storefront/b11xx` instalaterima (nepovezano).
- `instagram_publish.py` i `IG_MEDIA_BASE_URL` nisu u repou (lokalna skripta vlasnika); njen ugovor treba vidjeti u koraku 7.
- Tokeni: `public/assets/css/ald1n-tokens.css` postoji (npr. `--a1-surface-page`, `--a1-surface-solid`, `--a1-text-primary/secondary/tertiary`, `--a1-accent-link`, `--a1-accent-soft`; tamna i svijetla tema); generiše ih `scripts/generate-ald1n-tokens.mjs` iz `packages/tokens`. Za Imagick treba prepisati hex vrijednosti u konfiguraciju ili ih pročitati iz CSS-a pri izgradnji (ne parsirati CSS pri svakom zahtjevu).
- Fontovi: `resources/fonts/` sadrži samo `DejaVuSans.ttf`, `DejaVuSans-Bold.ttf` i `DEJAVU-LICENSE.txt` (koristi ih PDF, `Services/Pdf/SimplePdfWriter.php:500`). **Inter** ne postoji u repou; treba ga dodati zajedno sa OFL licencom, ili za prvu verziju koristiti DejaVu (ima ćirilicu i dijakritike).
- `resources/ig/` ne postoji. **`assets/brand/ap-logo-emblem.png` ne postoji nigdje u repou** (ni na korijenu, ni u CMS-u). Jedini logotipi u repou su u mobilnoj aplikaciji: `apps/mobile/current/assets/brand/ald1n-mark.svg`, `ald1n-v2-logo.png`, `ald1n-v2-logo.svg`. Treba da vlasnik pošalje `ap-logo-emblem.png` (ili odluči da se koristi postojeći znak).
- CMS ima servis za logotipe sajta (`Services/SiteLogoAssetService.php`, ruta `/site-assets/{file}`); to su logotipi koje admin otprema, nisu stabilan izvor za slajd.

## 6. Imagick i GD u CI-ju i u composer.json

- `composer.json` ne navodi nijedan `ext-*` i nema biblioteke za obradu slika (nema `intervention/image`, `spatie/image` ni slično). Zahtjevi: `php ^8.4`, `laravel/framework ^13.8`, `laravel/passkeys`, `laravel/sanctum`, `laravel/tinker`. Dodavanje biblioteke bi mijenjalo `composer.lock` (pravilo AGENTS.md: samo uz `composer audit --locked`, host nikad ne pokreće composer); nova zavisnost se ne preporučava.
- Kod već ima dvostruki put: `ProductImageDerivativeService::supported()` (:35) = `Imagick` ILI (`gd` + `imagewebp`); Imagick prvi, GD kao rezerva.
- CI: radni tokovi koriste `shivammathur/setup-php`, PHP 8.4, ekstenzije `mbstring,pdo_mysql,pdo_sqlite,dom,curl,fileinfo,openssl,tokenizer,xml,xmlwriter,intl,gd,zip,bcmath` (`cms-full-verification.yml:55-56`, MariaDB 10.11.19). **`imagick` se ne pojavljuje ni u jednom workflow-u (0 pogodaka).** Dakle CI testira samo GD put. Posljedice: (a) test crtanja na CI mora raditi sa GD (FreeType za `imagettftext` dolazi sa setup-php GD buildom, ali provjeriti `gd_info()['FreeType Support']` u probnom koraku), (b) ako se Imagick odabere kao glavni put, workflow treba `imagick` dodati u listu ekstenzija ili imati uporedni test samo za GD, (c) zamućenje i zaobljenje u GD traže ručnu implementaciju (`imagefilter` GAUSSIAN_BLUR, maska za uglove), što je sporije; mjeriti.
- Provjeriti na hostu: `php -m` (imagick, gd), `gd_info()` (FreeType, WebP, JPEG), `Imagick::getVersion()`, `memory_limit`, `ini_get('max_execution_time')` u kontekstu PHP-FPM.

## 7. Obrazac za novu javnu rutu bez prijave

- Postojeći uzorci u `routes/web.php`: javni katalog u grupi `Route::name('public-shop.')` (:87-) sa `throttle:public-shop-browse`/`public-shop-images`; feed iznad nje (:84); potpisani mediji (:175-185) i site-assets (:149-163) s `->withoutMiddleware([EncryptCookies, AddQueuedCookiesToResponse, StartSession, ShareErrorsFromSession, ValidateCsrfToken, PreventRequestForgery])` da odgovor nema `Set-Cookie`. `/ig/{sku}/{n}.jpg` treba isti `withoutMiddleware` blok (inače kolačić razbija keš i Meta preuzimač).
- Limiteri: `AppServiceProvider.php`, `RateLimiter::for(...)` (:347-366 za javne). Novi limiter npr. `ig-slides` po IP-u; slika se kešira 1 godinu, ali Meta i CDN dolaze s malo adresa, pa ne smije biti pretjerano strog (obrazac iz kontrolera: ne ograničavati ispravne zahtjeve, samo brojati loše).
- Provjera "prodavnica uključena": `app(PublicStorefrontStateService::class)->isOpen()` (AdFeedController.php:24) i `abort_unless(..., 404)`. Isto i `public_storefront.enabled` u testovima. Slajdovi su javna reprezentacija kataloga, pa ima smisla isto pravilo kao medij: kad je prodavnica OFF, 404 (potvrditi s vlasnikom: Instagram objava ne smije ovisiti o prekidaču?).
- Odgovori sa 404: jedna vrsta 404 za sve greške, `Cache-Control: no-store, max-age=0`, `X-Content-Type-Options: nosniff`, `X-Robots-Tag: noindex, nofollow, noarchive` (SignedProductMediaController).
- Brava: `Cache::lock('naziv:'.$kljuc, $sekunde)` + `$lock->get()`, u `finally` `release()` (`Admin/ProductImportController.php:56-66`, `Services/OperationalAutomationService.php:52`). Podrazumijevani keš je `file` (`config/cache.php:6`, `CACHE_STORE`), a `file` driver podržava brave (`lock_path`). Za crtanje se koristi blokirajuća varijanta `lock->block(seconds)` pa drugi zahtjev čeka gotov fajl umjesto da crta dvaput.
- Keš `storage/app/ig-slides/`: nov direktorij, nije pod `public` (ne smije biti dostupan preko `/storage`). Pisanje atomski (`temp` pa `rename`), čišćenje starih otisaka istog SKU-a.

## 8. AGENTS.md: što dotiče ovaj posao

- Python je zabranjen u operativnim skriptama; generator je čisti PHP. Isporuka na host: jedan skript u `/home/icaffeco/ald1n-project/incoming/`, jedna komanda `bash .../incoming/<skript>.sh --run`, izvještaj u `docs/operations/` sa sljedećim brojem, bez process substitution (`<(`, `>(`, `/dev/fd`), `bash -n` prije isporuke, `clear` na početku, privremeni fajlovi van radnog stabla. Vlasnik pokreće; ništa se ne pušta bez njegove komande.
- Javni repo: ništa osjetljivo u PR-u. Novi javni endpoint bez prijave: opis u PR-u samo kao odbrambena promjena.
- Laravel prema mobilnoj aplikaciji: nova ruta nije API ugovor; navesti "nije primjenjivo za Mobile" u izvještaju (AGENTS.md pravilo o parnosti).
- Svaka migracija na produkciji prolazi stroža pravila (MariaDB 10.11, INSTANT DDL). Ovaj plan ne traži novu kolonu ako poster-artikli i klasa ostanu u `config/ig_slides.php`; kolona za to bi tražila zasebnu odluku.
- Mutirajuće admin rute traže `throttle:admin-write`; nije relevantno jer su nove rute čitajuće.
- CSV, upload i tenant pravila ne dotiču ovaj posao.

## Otvorena pitanja

Blokiraju korak 2 (jezgro crtanja):
1. **Logotip**: `assets/brand/ap-logo-emblem.png` ne postoji u repou. Treba fajl od vlasnika (ili odluka da se koristi `ald1n-mark.svg` iz mobilne aplikacije, rasterizovan).
2. **Stvarni tipovi, serije i polja na hostu**: pokrenuti read-only upite iz tačke 2 i izlistati nazive `specification_fields` po tipu (`SELECT pt.slug, sf.name, sf.slug, sf.data_type, sf.unit, ptf.show_in_summary FROM product_type_fields ptf JOIN product_types pt ON pt.id=ptf.product_type_id JOIN specification_fields sf ON sf.id=ptf.field_id ORDER BY pt.slug, ptf.sort_order`). Bez toga se ne može potvrditi preslikavanje na OFFICE/GAMING/WORKSTATION/KOMPONENTA/PUNJAČ ni sadržaj trake specifikacija.
3. **Imagick/GD na hostu**: `php -m`, `gd_info()`, verzija Imagicka, `memory_limit`, vrijeme crtanja. Određuje glavni put crtanja; CI testira samo GD (nema `imagick` u workflow-ima).
4. **Font**: Inter + OFL licenca dodaju se u repo, ili u prvoj verziji ostaje DejaVu? (Inter treba skinuti i verifikovati licencu.)

Ne blokiraju, ali treba odluka:
5. Da li slajdovi ovise o prekidaču javne prodavnice (404 kad je OFF) kao feed i mediji?
6. Da li se `ig_slajdovi` dodaje u postojeći feed #374 (aditivno, partner mora ignorisati nepoznata polja) ili ide zasebna lista.
7. Lista poster-artikala i klasa GAMING/WORKSTATION: u konfiguraciji ili polje u administraciji (po planu: konfiguracija).
8. Ručna rotacija u konfiguraciji vjerovatno nije potrebna jer admin rotira fajl u CMS-u; potvrditi.
9. Cloudflare: da li propušta Meta preuzimače na `cms.ald1n.com` (provjera spolja, stoji u planu).
10. Šta Instagram skripta očekuje: dosadašnji ugovor `instagram_publish.py` (nije u repou) i da li `n` ide do 10 i za artikal sa manje fotografija (404 za višak ili kraći carousel).
