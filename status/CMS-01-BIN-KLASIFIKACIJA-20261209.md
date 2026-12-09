# CMS-01: klasifikacija skripti u apps/cms/current/bin

Autor: Ald1n, https://ald1n.com

Osnova: `origin/main` `e78b0001` (PR 350), 9.12.2026. Ništa nije obrisano ni izmijenjeno; ovo je samo popis i preporuka. Brisanje je odluka vlasnika.

## Rezime

U `apps/cms/current/bin` ima 44 fajla. Klasifikacija:

| Klasa | Broj | Značenje |
|---|---|---|
| KEEP_REFERENCED | 37 | Zove ih workflow, `composer.json`, `AGENTS.md`, PHPUnit test ili `static-check.php`. Brisanje lomi gejt ili CI. |
| PORTED_SAFE_TO_DELETE | 3 | PHPUnit port postoji i pokriva istu provjeru; nijedan gejt ih ne poziva. |
| PORTABLE_TO_PHPUNIT | 4 | Nema referenci iz gejtova, ali PHPUnit ekvivalent ne postoji ili je samo djelimičan. Prvo portovati, pa brisati. |
| UNKNOWN | 0 | |

Po istom pravilu su ranije uklonjene 12 neupotrebljivanih skripti (PR 293) i tri portovane skripte (PR 312).

## Kako je provjereno

Za svaki fajl je pretražen cio repo (`git grep -F <ime>`), izvan same `bin` mape, po ovim mjestima:

- `.github/workflows` (25 workflowa zove `static-check.php`; tri workflowa zovu i druge skripte);
- `apps/cms/current/composer.json` (skripte `lint`, `autoload:check` i 20 `smoke:*`);
- `apps/cms/current/tests` (PHPUnit);
- `tools/storefront/b1154` do `b1166` (paketi instalatera);
- `AGENTS.md`, `docs/`, `apps/cms/current/docs`, `CHANGELOG.md`, `UPGRADE-*`;
- `bin/static-check.php` (zove se samo lokalno: provjerava `is_file` i `str_contains` nad drugim skriptama).

Kolona "Pozivaoci" navodi samo žive pozivaoce. Istorijski tragovi (UPGRADE dokumenti, `docs/operations/*`, stari instalater paketi koji nose sadržaj fajla) nisu pozivaoci i ne sprečavaju brisanje.

Dvije napomene o gejtu:

- `static-check.php` je kanonski puni gejt prema `AGENTS.md`. On ima ugrađen spisak obaveznih fajlova (`is_file`, red 109) i provjerava sadržaj mnogih smoke skripti (`str_contains`). Brisanje bilo koje od tih skripti zahtijeva izmjenu `static-check.php` u istom PR-u.
- `static-check.php` provjerava i da `composer.json` ima sve `smoke:*` skripte (red 120).

## Tabela

Oznake: SC = referencirano iz `static-check.php`; CJ = skripta u `composer.json`; WF = workflow; INST = fajl nose instalater paketi `tools/storefront/b11xx` (istorijski sadržaj payload-a, nije živ poziv).

| # | Fajl | Čemu služi | Ko ga poziva | PHPUnit ekvivalent | Klasa |
|---|---|---|---|---|---|
| 1 | admin-orders-index-ux-smoke.php | Izvorni ugovor liste admin narudžbina (bez baze). | Niko živ. INST b1156 do b1166 (u b1166 je u `BIN_SHIPPED_ALL`). | `tests/Unit/AdminOrdersIndexUxContractTest.php` (u zaglavlju piše "Port of", 35 tvrdnji). | PORTED_SAFE_TO_DELETE |
| 2 | autoload-check.php | Provjera da su svi razredi učitljivi. | CJ `autoload:check`; SC (obavezan fajl); UPGRADE dokumenti. | Nema. | KEEP_REFERENCED |
| 3 | batch515-order-amendment-contract.php | Ugovor izmjene narudžbine (baza), za produkciju bez PHPUnita. | Samo komentar u `tests/Feature/OrderAmendmentTest.php` ("production deployment intentionally uses bin/batch515-..."). Nijedan gejt ga ne zove. | `OrderAmendmentTest.php` (dev/CI strana istog ugovora). | KEEP_REFERENCED (vidi napomenu 1) |
| 4 | brand-manager-v0.9-smoke.php | Izvorni ugovor Brand Managera kroz Laravel, Mobile i OpenAPI. | Niko živ. INST b1158. | `tests/Unit/BrandManagerContractTest.php` ("Port of", 33 tvrdnje). | PORTED_SAFE_TO_DELETE |
| 5 | catalog-card-action-smoke.php | Izvorni ugovor kartice u katalogu (bulk forma, `form=` pridruživanje, CSRF/PATCH). | Niko živ. INST b1158. | Nema. `CatalogCobaltContractTest` pokriva CSS, ne i ove Blade provjere (pretraga `catalog-bulk-operation-form` u testovima: 0 pogodaka). | PORTABLE_TO_PHPUNIT |
| 6 | catalog-detail-smoke.php | Smoke detalja kataloga. | CJ `smoke:catalog-detail`; SC. | `CatalogDetailBladeContractTest`, `CatalogDetailPageTest` (paralelni, nije port). | KEEP_REFERENCED |
| 7 | catalog-settings-integrity-hotfix-smoke.php | Smoke hotfixa integriteta kataloških postavki. | CJ `smoke:catalog-settings-hotfix`; SC. | `CatalogSettingsIntegrityHotfixContractTest` (paralelni). | KEEP_REFERENCED |
| 8 | catalog-settings-product-data-smoke.php | Smoke kataloških postavki i podataka proizvoda. | CJ `smoke:catalog-settings`; SC. | `CatalogSettingsProductDataContractTest` (paralelni). | KEEP_REFERENCED |
| 9 | cms-v2.1.4-smoke.php | Smoke izdanja 2.1.4. | CJ `smoke:v2.1.4`; SC. | `CmsV214ContractTest` (paralelni). | KEEP_REFERENCED |
| 10 | cms-v2.1.5-smoke.php | Smoke izdanja 2.1.5. | CJ `smoke:v2.1.5`; SC; `docs/RELEASE-CHECK.md`. | `CmsV215ContractTest` (paralelni). | KEEP_REFERENCED |
| 11 | cms-v2.1.6-smoke.php | Smoke izdanja 2.1.6. | CJ `smoke:v2.1.6`; SC. | `PerformanceDataQualityContractTest` (SC ga vezuje uz ovaj smoke). | KEEP_REFERENCED |
| 12 | cms-v2.2.0-smoke.php | Smoke izdanja 2.2.0 (podiže Laravel, čita bazu). | CJ `smoke:v2.2.0`; SC; `DEPLOY-COMMANDS.txt`, `PRODUCTION-CHECKLIST.md`, `README.md`. | Nema. | KEEP_REFERENCED |
| 13 | commission-percentage-policy-smoke.php | Provjera provizije 10% (kalkulator plus izvorni markeri). | Niko živ. INST b1156 do b1166 (u b1166 je u `BIN_SHIPPED_ALL`). | Kalkulator: `tests/Unit/CommissionCalculatorTest.php`. Markeri u izvoru: `tests/Unit/CommissionPercentagePolicyContractTest.php`. | PORTED_SAFE_TO_DELETE (vidi napomenu 2) |
| 14 | customer-portal-2-smoke.php | Smoke portala kupaca 2.0. | CJ `smoke:customer-portal-2`; SC. | `CustomerPortal2ContractTest`, `CustomerPortal2Test` (paralelni). | KEEP_REFERENCED |
| 15 | delivery-note-smoke.php | Generiše PDF otpremnicu. | SC (obavezan fajl, `str_contains` nad sadržajem). | Nema direktnog; `BusinessDocumentPdfServiceTest` pokriva servis. | KEEP_REFERENCED |
| 16 | detail-pages-doctor-smoke.php | Smoke doktora detalj-stranica. | CJ `smoke:detail-pages`; SC. | `DetailPagesDoctorContractTest` (paralelni). | KEEP_REFERENCED |
| 17 | domain-smoke.php | Marker `COMMISSION_PERCENTAGE_POLICY_V0_7` (domenska provjera provizije). | `tests/Unit/CommissionPercentagePolicyContractTest.php` (red 27 čita njegov sadržaj). | Sam test ga čita; nije zamijenjen. | KEEP_REFERENCED |
| 18 | ips-qr-pdf-smoke.php | PDF sa NBS IPS QR kodom. | WF `b797-pdf-qa.yml` (red 68); SC. | `OrderEmailsIpsWarrantyTest` (paralelni). | KEEP_REFERENCED |
| 19 | management-report-smoke.php | Smoke PDF upravljačkog izvještaja. | SC (obavezan fajl, `is_file`). | Nema. | KEEP_REFERENCED |
| 20 | notifications-inbox-ux-smoke.php | Izvorni ugovor inboxa obavještenja (`notifications/index.blade.php`), bez baze. | Niko živ. INST b1157 do b1166 (u b1166 je u `BIN_SHIPPED_ALL`). | Nema (u testovima ne postoji test inboxa; `MobilePushPhase3BTest` je drugi sloj). | PORTABLE_TO_PHPUNIT |
| 21 | order-cost-snapshot-smoke.php | Smoke snimka troškova narudžbine. | CJ `smoke:order-cost`; SC. | `OrderCostSnapshotRepairContractTest` (paralelni). | KEEP_REFERENCED |
| 22 | order-operational-purge-smoke.php | Provjera brisanja operativnih podataka narudžbina: kolone, ruta `admin.orders.purge`, "deploy nije obrisao nijednu narudžbinu" (podiže Laravel, čita bazu). | Samo komentar u `PurgeContractsTest`. | `tests/Unit/PurgeContractsTest.php` portuje samo statični dio. Dio koji čita bazu i rute nije portovan, iako zaglavlje testa tvrdi da ga pokriva feature suita; poklapanje nije potvrđeno. | PORTABLE_TO_PHPUNIT |
| 23 | pdf-serbian-latin-smoke.php | PDF sa ugrađenim TrueType i ToUnicode za srpsku latinicu. | WF `b797-pdf-qa.yml` (red 69). | `SimplePdfWriterSerbianLatinTest` (paralelni). | KEEP_REFERENCED |
| 24 | pdf-smoke.php | Osnovni PDF smoke. | SC (obavezan fajl). | `BusinessDocumentPdfServiceTest` (paralelni). | KEEP_REFERENCED |
| 25 | pdf797-layout-smoke.php | Sintetička matrica rasporeda PDF-a (bez Laravela i baze), ulaz za geometrijsku provjeru. | WF `b797-pdf-qa.yml` (red 66, a Python provjera čita njegov izlaz). | `PdfLayout797Test` (paralelni). | KEEP_REFERENCED |
| 26 | php-lint.php | Brzi lint svih PHP fajlova. | `AGENTS.md`; CJ `lint`; SC (obavezan fajl, `str_contains`). | Nema. | KEEP_REFERENCED |
| 27 | product-announcement-smoke.php | Smoke najava proizvoda. | CJ `smoke:product-announcements`; SC. | `ProductAnnouncementContractTest` (paralelni). | KEEP_REFERENCED |
| 28 | product-media-ux-smoke.php | Smoke medija proizvoda. | CJ `smoke:product-media`; SC. | `ProductMediaUxContractTest` (paralelni). | KEEP_REFERENCED |
| 29 | product-save-regex-hotfix-smoke.php | Smoke hotfixa regexa pri snimanju proizvoda. | CJ `smoke:product-save`; SC. | `ProductSaveRegexHotfixContractTest` (paralelni). | KEEP_REFERENCED |
| 30 | product-type-page-render-hotfix-smoke.php | Smoke hotfixa prikaza stranice tipa proizvoda. | CJ `smoke:v2.1.4.1`; SC. | `ProductTypePageRenderHotfixContractTest` (paralelni). | KEEP_REFERENCED |
| 31 | product-variant-smoke.php | Zaštita da u aktivnom CMS-u nema ostataka Product Variants. | SC (red 760, `str_contains` nad sadržajem). | `ProductVariantsMigrationContractTest`, `ProductVariantsUiContractTest` (paralelni). | KEEP_REFERENCED |
| 32 | rc-hardening-smoke.php | Smoke RC ojačavanja. | CJ `smoke:rc`; SC. | `ReleaseCandidateHardeningContractTest` (paralelni). | KEEP_REFERENCED |
| 33 | release-check-smoke.php | Smoke `app:release-check`. | CJ `smoke:release`; SC. | `ReleaseCheckContractTest`, `ReleaseCheckCommandTest` (paralelni). | KEEP_REFERENCED |
| 34 | smart-product-smoke.php | Smoke pametnog upravljanja proizvodima. | SC. | `SmartProductManagementUiContractTest`, `SmartProductManagementMigrationContractTest` (paralelni). | KEEP_REFERENCED |
| 35 | stable-hardening-smoke.php | Smoke stabilnog ojačavanja. | CJ `smoke:stable`; SC. | `StableReleaseContractTest` (paralelni). | KEEP_REFERENCED |
| 36 | stable-maintenance-smoke.php | Smoke stabilnog održavanja. | CJ `smoke:maintenance`; SC. | `StableMaintenanceContractTest` (paralelni). | KEEP_REFERENCED |
| 37 | static-check.php | Kanonski puni gejt CMS-a. | `AGENTS.md`; 25 workflowa; `tests/Unit/CommissionPercentagePolicyContractTest`; b1166 runtime manifest. | Nema (sam je gejt). | KEEP_REFERENCED |
| 38 | storage-capacity-total-smoke.php | Smoke ukupnog kapaciteta skladišta. | CJ `smoke:storage-capacity`; SC. | `StorageCapacityTotalContractTest` (paralelni). | KEEP_REFERENCED |
| 39 | theme-css-smoke.php | Provjera CSS varijabli teme. | SC. | `CmsVisualSpacingRegressionTest`, `LiquidGlassFoundationContractTest` (srodni, ne isti). | KEEP_REFERENCED |
| 40 | total-product-purge-contract-smoke.php | Provjera potpunog brisanja proizvoda: `product_id` nullable sa `ON DELETE SET NULL` (`information_schema`), ruta `admin.products.total-purge` (DELETE), akcija kontrolera. | Samo komentar u `PurgeContractsTest`. | `PurgeContractsTest` portuje samo statični dio; baza i rute nisu portovane. | PORTABLE_TO_PHPUNIT |
| 41 | ui794-render-smoke.php | Read-only CLI render smoke (podiže Laravel, čita bazu). | WF `b794-cms-ui-qa.yml` (red 96). | `UiRefinement794Test` (paralelni, istog workflowa). | KEEP_REFERENCED |
| 42 | ui794-summary-smoke.php | Sažetak UI 794 provjere. | WF `b794-cms-ui-qa.yml` (red 61). | `UiRefinement794Test` (paralelni). | KEEP_REFERENCED |
| 43 | v2.2.0-production-readiness-hotfix-smoke.php | Smoke hotfixa spremnosti za produkciju 2.2.0. | CJ `smoke:v2.2.0-readiness`; `DEPLOY-COMMANDS.txt`, `PRODUCTION-CHECKLIST.md`, `PATCH-INSTRUCTIONS-V2.2.0-READINESS.txt`. | Nema. | KEEP_REFERENCED |
| 44 | warranty-pdf-smoke.php | Generiše PDF garantnog lista. | WF `b797-pdf-qa.yml` (red 67); SC. | `WarrantyTerms797Test` (paralelni). | KEEP_REFERENCED |

## Napomene

1. `batch515-order-amendment-contract.php`: jedini dokaz upotrebe je komentar u `OrderAmendmentTest.php` da produkcija koristi ovu skriptu jer produkcijski vendor nema PHPUnit. To se iz repozitorijuma ne može potvrditi. Prije bilo kakvog brisanja vlasnik treba reći da li se skripta još pokreće na hostu.
2. `commission-percentage-policy-smoke.php` izgleda zastarjela. Ona tvrdi da `usesManual(20, 'EUR', 1.99)` vraća `false` i da je `unitEur` 2.0, a `CommissionCalculatorTest` sada tvrdi `true` i 1.99. Skripta nije pokretana, pa je to zaključak iz čitanja koda, ne iz izvršavanja. Ako je tačno, skripta danas ne bi prošla.
3. Tri fajla (`admin-orders-index-ux-smoke`, `commission-percentage-policy-smoke` i `notifications-inbox-ux-smoke`) navodi instalater B1166 u `BIN_SHIPPED_ALL`. B1166 je spojen u `main`, a prema statusu od 8.12. nije bio instaliran na host. Instalater gradi stablo prema `main`, pa brisanje prije instalacije B1166 mijenja njegov paket. Brisanje treba uskladiti sa instalacijom B1166, uz GO vlasnika.
4. `static-check.php` ne poziva `admin-orders-index-ux-smoke`, `brand-manager-v0.9-smoke` ni `commission-percentage-policy-smoke`, pa njihovo brisanje ne traži izmjenu gejta.
5. 37 fajlova klase KEEP_REFERENCED ostaje dok se ne odluči o gejtu. Za većinu postoji paralelni PHPUnit contract test, ali to nije dokazan port (isti ugovor, druga provjera). Ako vlasnik želi smanjiti `bin`, sljedeći korak je porediti tvrdnje po fajlu i istovremeno ukloniti `smoke:*` skriptu iz `composer.json` i odgovarajuće provjere iz `static-check.php` (redovi 27, 30 do 99, 120, 344 do 1041).

## Preporučeni redoslijed

1. PR koji briše tri fajla klase PORTED_SAFE_TO_DELETE, nakon instalacije B1166 (napomena 3). Ne traži izmjenu `static-check.php`.
2. PR koji portuje `catalog-card-action-smoke`, `notifications-inbox-ux-smoke` i dinamički dio purge skripti (feature test na migriranoj bazi) i tek zatim briše četiri fajla.
3. Odluka vlasnika o 37 referenciranih: ostaviti, ili ići u veći PR koji ih ukida zajedno sa `composer.json` i `static-check.php`.
