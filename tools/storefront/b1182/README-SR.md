# B1182 – izmjene iz PR 467 (jednostupčani raspored stranica brisanja naloga): 4 fajla (0 nova, 4 izmijenjena), bez ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1181 (izvještaj 1153, stablo 8773 fajlova, 615 ruta, 81 migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 467 (izvor `origin/main` 4182507f, `4182507fca6cac6436d0d1b2f915722ba616ecb8`): stranice za brisanje naloga (`/brisanje-naloga`, stranica potvrde i stranica poništavanja) dobijaju jednostupčani raspored. Izmijenjeni su stilski fajl `public/assets/css/ald1n-public-storefront.css` i prikazi `show.blade.php`, `result.blade.php` i `token.blade.php` u `resources/views/public-shop/account-deletion/`. Svi postoje na hostu; nijedan nije nov.

Fajlova je 4: 0 novih i 4 izmijenjenih. Spisak:

- `public/assets/css/ald1n-public-storefront.css` (izmijenjen, grupa C)
- `resources/views/public-shop/account-deletion/result.blade.php` (izmijenjen, grupa F)
- `resources/views/public-shop/account-deletion/show.blade.php` (izmijenjen, grupa F)
- `resources/views/public-shop/account-deletion/token.blade.php` (izmijenjen, grupa F)

Grupe: C 1, F 3. Nema migracije, izmjene `composer.lock` ni `vendor/`, nema nove rute i nema nove PHP klase. Svi fajlovi su dio javne prodavnice, pa je svaki pinovan u `STOREFRONT_DIGESTS` sa SHA-256 iz izvora PR-a 467. Nijedan fajl iz `config/`, `bootstrap/`, `routes/`, `composer.*` ni `.env` ne ulazi u paket. Ništa se ne briše, `.env` se ne dira. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Stranica za brisanje naloga se pri instalaciji samo otvara (GET), nikad se ne šalje zahtjev za brisanje.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod), a zatim se upisuju jednom brzom petljom: grupa C je stilski fajl, grupa F su tri prikaza. Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. `--rollback` i automatsko vraćanje poslije greške vraćaju 4 starih fajlova bajt po bajt; novih fajlova nema (0). Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja), da radnici reda učitaju stvarni kod. Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: 8773 prije, 8773 poslije (nijedan novi fajl).
- Rute: 615 prije, 615 poslije. Migracije: 81 prije i poslije.
- Očekivani izvještaj je 1154: `docs/operations/1154-B1182-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1181: izvještaj 1153 (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svih 4 fajlova na pinovanim pre-digestima. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji fajla koji se mijenja, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije 81 izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1181, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1182-operator.zip` i `b1182-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1182-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1182-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1182-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1182-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1182-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od 4 koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija po grupama C i F, `php artisan list` sa `ads:sync` i `ig:slides`, broj ruta 615 prije i poslije, `GET /brisanje-naloga` vraća 200 u oba stanja, stilski fajl se servira sa SHA-256 iz paketa, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1181 mimo izvještaja 1153 i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- izgled stranica za brisanje naloga u pregledačima na pravim uređajima (fixture provjerava bajtove i odgovor 200, ne izgled);
- stvarni MCP pozivi sa uključenim `MCP_ENABLED` i `MCP_WRITE_ENABLED` (paket ih ne uključuje);
- izmjene u `main` poslije `4182507f` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1182/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1182-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
