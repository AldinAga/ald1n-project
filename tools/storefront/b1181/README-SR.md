# B1181 – izmjene iz PR 462 (ekran Integracije): 8 fajlova (3 nova, 5 izmijenjenih), pet novih ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1180 (izvještaj 1152, stablo 8770 fajlova, 610 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 462 (izvor `origin/main` cd45fb9e, `cd45fb9e21d9ddabb529d4e2392a3c6acca16366`): novi ekran Integracije u administraciji (Podešavanja, Integracije) za izdavanje i opoziv MCP pristupa i za adresu feeda oglasa. Novi su `IntegrationsController.php`, `AdFeedTokenService.php` i `integrations.blade.php`; izmijenjeni su `SettingsService.php`, `AdFeedController.php`, `AppServiceProvider.php`, `routes/web.php` i `settings/index.blade.php`.

Fajlova je 8: 3 novi i 5 izmijenjenih. Spisak:

- `app/Http/Controllers/Admin/IntegrationsController.php` (novi, grupa A)
- `app/Services/AdFeedTokenService.php` (novi, grupa A)
- `resources/views/admin/settings/integrations.blade.php` (novi, grupa A)
- `app/Services/SettingsService.php` (izmijenjen, grupa B)
- `app/Http/Controllers/AdFeedController.php` (izmijenjen, grupa C)
- `app/Providers/AppServiceProvider.php` (izmijenjen, grupa D)
- `routes/web.php` (izmijenjen, grupa E)
- `resources/views/admin/settings/index.blade.php` (izmijenjen, grupa F)

Grupe: A 3, B 1, C 1, D 1, E 1, F 1. Nema migracije, izmjene `composer.lock` ni `vendor/`. Dodaje se pet administratorskih ruta (`GET /admin/settings/integrations`, `POST` i `DELETE /admin/settings/integrations/mcp`, `POST` i `DELETE /admin/settings/integrations/feed`). Nijedan fajl iz `config/`, `bootstrap/`, `composer.*` ni `.env` ne ulazi u paket. Ništa se ne briše, `.env` se ne dira. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Ekran Integracije sam piše u bazu tek kad ga administrator koristi, ne pri instalaciji.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa A su novi fajlovi, grupe B do F izmijenjeni (servis, kontroler feeda, provajder, rute, pogled). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 5 starih fajlova bajt po bajt i uklanjaju 3 nova fajla. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8770 prije, 8773 poslije (3 nova fajla).
- Rute: 610 prije, 615 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1153: `docs/operations/1153-B1181-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1180: izvještaj 1152 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije unaprijed pinovan jer izvještaj u trenutku izrade paketa nije postojao, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 8 fajlova na pinovanim pre-digestima. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1180, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1181-operator.zip` i `b1181-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1181-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1181-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1181-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1181-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1181-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 8 koraka, `HOLD` bez izmjene (strani digest, strani fajl na novoj putanji, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija sa učitavanjem novih klasa, `php artisan list` sa `ads:sync` i `ig:slides`, pet novih imenovanih ruta u `route:list` (ukupno 615 umjesto 610), `GET /admin/settings/integrations` bez prijave ne vraća grešku servera (preusmjerenje ili odbijanje), MCP koji i poslije instalacije odgovara 404 dok `MCP_ENABLED` nije postavljen, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak na pet tačaka, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1180 mimo izvještaja 1152 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- rad ekrana Integracije sa prijavljenim administratorom na pravom hostu (izdavanje i opoziv pristupa; fixture ne izdaje pristupne ključeve);
- stvarni MCP pozivi sa uključenim `MCP_ENABLED` i `MCP_WRITE_ENABLED` (paket ih ne uključuje);
- izmjene u `main` poslije `cd45fb9e` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1181/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1181-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
