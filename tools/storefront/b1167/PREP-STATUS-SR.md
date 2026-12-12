# B1167 – stanje pripreme (WIP, bez koda instalatera)

Autor: Ald1n <https://ald1n.com>

Ovaj fajl bilježi ono što je provjereno prije pisanja koda i šta je ostalo. Dizajn je u `DESIGN-SR.md`. Ništa nije pokrenuto na hostu.

## Provjereno

- Baza je `origin/main` `fe3fcc79`. Host je poslije B1169: izvještaj 1138 (`docs/operations/1138-B1169-INSTALLER-20261211-111839.md`), SHA-256 `BD307F2990967D8B388A82204BA00D8CA26E7004C0B157BFE3775884107F2AE6`, `B1169_FINAL=PASS_INSTALLED_B1169_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `EXIT=0`.
- Id stanja B1169 iz izvještaja: `44a05b474bcb684dfc91d467ca918748` (`~/.ald1n-b1169-state/<id>`).
- Stablo prije: 8694 fajla (`verifiedFiles` u izvještaju), 602 rute, 80 migracija. Stablo poslije: 8694 minus 5 obrisanih = 8689. Broj se u kodu računa iz stvarnog stanja, ne upisuje dvaput.
- Digesti tri vendor fajla na `ef3f927b` (osnova B1134 runtime manifesta) i na `main` su isti: `liquid-glass-web/LICENSE` `5a2ca216…`, `geometry.js` `3427113d…`, `liquid-glass.js` `35b6ae3f…`. To je provjera nad git blobovima. Poređenje sa stvarnim `runtime-manifest.json` ide u CI koraku koji ga ponovo gradi (workflow B1169, korak "Rebuild the inert runtime bundle"); ako se razlikuju, nose se digesti iz manifesta.
- `ald1n-liquid-glass-r3.js`: na `ef3f927b` `3a40e01d…`, na `main` `758c1185…` (B1158 ga je izmijenio). Pre digest za host je `758c1185…`.
- `ReleaseIntegrityCommand.php` je već uklonjen na `main` (PR 289); četiri FE-05 fajla na `main` još postoje. Zasebni PR koji ih skida sa `main` nije napravljen; instalater to ne treba, jer se digesti čitaju iz `Payload.php`, ali dizajn 11.6 ga navodi prije generisanja paketa.
- Workflow B1169 reaguje samo na push na granu `b1169-cms-installer` (paths `.github/workflows/b1169-installer.yml`, `tools/storefront/b1169/**`). Za B1167 isto vrijedi: grana `b1167-cms-installer`, kopija `b1167-prep`.
- Odluke vlasnika 2026-12-11: izuzetak od "nema brisanja" samo za `ReleaseIntegrityCommand.php` i četiri FE-05 fajla (plus prazni folderi iza njih); `MANIFEST-SHA256.txt` (`115afe66a1363167521cdb5e18f8bae6de58a855d59a5a9d35a4a8d95f0ddd8b`) se ne briše i ne mijenja, samo se provjerava da je ostao nepromijenjen; 23 orphana ostaju; `runtime-directories.json` se ne mijenja; samostalan paket; instalaciju radi vlasnik van prozora rezervne kopije.

## Šta je ostalo (nije urađeno)

1. Kopija `tools/storefront/b1169` u `b1167` sa preimenovanjem klasa i fajlova, i dodavanje sloja B1169 u koordinator: `b1169Plan`, `b1169Manifest`, `b1169Facts` za izvještaj 1138, `B1169_REPORT_PATTERN`, `earlierIdle` za `~/.ald1n-b1169-state`, `hostManifest` nad B1169 manifestom (oko 240 pominjanja B1168 u 11 fajlova i 89 u workflowu).
2. Novi tip koraka `delete` u koordinatoru: `plan()`, `applied()` (briše unos samo uz tačan pre digest), `classify`, privatna kopija sa provjerom digesta, `rename` u privatni prostor umjesto `unlink`, `rmdir` praznih foldera `public/assets/js/vendor/liquid-glass-web` pa `public/assets/js/vendor` (samo ako su prazni), nastavak prekinute instalacije, `--rollback` koji vraća tačne bajtove i ponovljeni rollback bez izmjena.
3. Preflight i prijem: `MANIFEST-SHA256.txt` ostao nepromijenjen, `artisan list` bez `app:release-integrity`, 602 rute, stablo iz stvarnog stanja.
4. `generate.php` sa `DELETIONS`, `TREE_FILES_BEFORE/AFTER`, `FOLDERS_REMOVED`; `package.php`, `operator-wrapper.sh`, `README-SR.md` (zabrana B1161 do B1169 uključujući `--rollback`; savjet da se za vrijeme instalacije ne koristi prijava passkey-em ni aplikacija).
5. Fixture sa negativnim testovima iz dizajna 11.7(5): neočekivan fajl u `vendor/liquid-glass-web`, pogrešan pre digest, symlink na putanji, fajl već odsutan (idempotentno), prekid između kopije i rename-a, ponovljeni rollback.
6. Workflow `b1167-installer.yml` (svih osam postojećih pinova `runtime-directories.json` plus pinovi B1167), CI petlja do potpuno zelenog PR-a, preuzimanje operator paketa.

## Stanje WIP (2026-12-12)

Uradeno: merge origin/main (PR 377); u tools/storefront/b1167 su samo preimenovane kopije B1169 alata (B1169 u B1167, bez izmjena logike). NIJE uradeno: sloj B1169 kao prethodnik, korak delete, Payload/generate, fixture, workflow b1167-installer.yml, README. Ovo NIJE upotrebljivo kao instalater.

Dopuna (2026-12-12): faze 2, 3a i 3b su uradene (payload, paket, fixture, workflow). Ovaj WIP opis iznad je zastario; CI petlja faze 4 je u toku.


Dopuna (2026-12-12, B1167b): prvi pokušaj na hostu je stao u HOLD_PREFLIGHT_BLOCKED bez izmjena (izvještaj 1139). Feed za trazimnudim je na host uklopljen ručno; B1167b ga usvaja kao drugu pinovanu osnovicu (stablo 8696 -> 8691, rute 603) uz čisto stanje B1169 (8694 -> 8689, rute 602). Workflow reaguje na granu b1167b-cms-installer. PR 379 (B1170) se ne koristi.
