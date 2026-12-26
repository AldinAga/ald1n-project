# B1193 – zbir pošiljaka i podsjetnik za kašnjenje (PR 516): 9 fajlova, jedna nova API ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1192 (izvještaj 1165, stablo 8803 fajlova, 622 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz PR 516 (izvor `origin/main` 622a794d, `622a794de29921398daa0527b2d034204a06c5f3`): `GET /api/v1/admin/orders/shipping-summary` i komandu `app:shipment-overdue-reminders` (dnevno u 08:30, Europe/Belgrade).

**Pažnja: podsjetnik šalje poruke.** Komanda `app:shipment-overdue-reminders` radi svaki dan u 08:30 (Europe/Belgrade). Prvo pokretanje hvata sve već poslate, a nepotvrđene porudžbine starije od 2 dana i za svaku šalje obavještenje u aplikaciji, push i e-mail administratorima koji tu porudžbinu smiju otvoriti. Koliko takvih porudžbina ima na produkciji nije provjereno. Obavještenja su obavezna i ne mogu se isključiti u postavkama korisnika. Vraćanje paketa uklanja komandu, ali ne povlači poslate poruke. Komanda radi samo ako cron na hostu pokreće `schedule:run`.

Fajlova je 9: 1 novih i 8 izmijenjenih. Spisak:

- `app/Console/Commands/ShipmentOverdueRemindersCommand.php` (novi, grupa A)
- `app/Services/PushEventCategory.php` (izmijenjen, grupa B)
- `app/Services/MobilePushDispatcher.php` (izmijenjen, grupa B)
- `app/Services/OperationalNotificationService.php` (izmijenjen, grupa B)
- `app/Services/OrderIndexService.php` (izmijenjen, grupa B)
- `app/Services/OrderShipmentService.php` (izmijenjen, grupa B)
- `app/Http/Controllers/Api/V1/Admin/OrderController.php` (izmijenjen, grupa C)
- `routes/api.php` (izmijenjen, grupa E)
- `routes/console.php` (izmijenjen, grupa E)

Grupe: A 1, B 5, C 1, E 2. Novi fajl, biblioteke i kontroler idu prije ruta; `routes/api.php` i `routes/console.php` idu posljednji, poslije web probe koja potvrđuje učitavanje klasa. Nema migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi i dokumentacija (i `docs/openapi.yaml`) ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Grupe se upisuju redom A, B, C, E. Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju 8 starih fajlova bajt po bajt i brišu 1 novi. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8803 prije, 8804 poslije (1 novi fajl).
- Rute: 622 prije, 623 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1166: `docs/operations/1166-B1193-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1192: izvještaj 1165 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1192, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1193-operator.zip` i `b1193-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1193-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1193-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1193-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1193-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1193-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest 9 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija svih grupa, broj ruta 622 prije i 623 poslije, 401 na novoj ruti, komanda na listi i u rasporedu, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1192 mimo izvještaja 1165 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- broj porudžbina koje će prvo pokretanje podsjetnika obuhvatiti, stvarno slanje push i e-mail poruka i cron na hostu;
- izmjene u `main` poslije `622a794d` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1193/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1193-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
