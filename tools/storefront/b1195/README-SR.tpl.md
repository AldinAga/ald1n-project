# B1195 – vrijeme uplate i isporuke u vremenskoj zoni aplikacije (PR 524): {{FILES}} fajla, bez nove rute i migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1194 (izvještaj {{CHAIN_REPORT}}, stablo {{TREE_BEFORE}} fajlova, {{ROUTES}} ruta, {{RAN}} migracija) i na produkciju donosi PR 524 iz `apps/cms/current` (izvor `origin/main` {{SRC8}}, `{{SRC}}`). Aplikacije šalju vrijeme uplate i isporuke u UTC. Server ga sada prije upisa pretvara u vremensku zonu aplikacije (`config('app.timezone')`).

Već upisani redovi se ne mijenjaju i ne ispravljaju.

Fajlova je {{FILES}}: {{NEW}} novih i {{MOD}} izmijenjenih. Spisak:

{{FILE_LIST}}

Grupe: {{GROUPS}}. Nema nove rute, rasporeda, migracije, izmjene `composer.lock` ni `vendor/`, a `config/`, `bootstrap/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Fajlovi se upisuju jedan po jedan (grupa B): instalater svaki prvo napiše u privremeni fajl, provjeri SHA-256, zadrži mod i grupu i njime zamijeni stari. `php -l` se na hostu za ova dva fajla ne pokreće. Prije prvog upisa pravi privatnu kopiju svakog fajla koji mijenja. Poslije upisa slijedi provjera: `/up`, `/login` i `/pravne-informacije` moraju vratiti 200, uz uključenu prodavnicu i `/katalog` i prvi proizvod, a `GET /tema` 405; svaki zahtjev ima rok 25 s. Ako provjera padne, instalater čeka puni hold i ponavlja je jednom. Tek drugi pad vraća fajlove; odgovor 429 se ne računa kao pad. `--rollback` i automatsko vraćanje poslije greške vraćaju {{MOD}} stara fajla bajt po bajt. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: {{TREE_BEFORE}} prije, {{TREE}} poslije.
- Rute: {{ROUTES}} prije, {{ROUTES_AFTER}} poslije. Migracije: {{RAN}} prije i poslije.
- Očekivani izvještaj je {{NEXT_REPORT}}: `docs/operations/{{NEXT_REPORT}}-B1195-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1194: izvještaj {{CHAIN_REPORT}} (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i oba fajla koja se mijenjaju na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije {{RAN}} izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, poslije B1194, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1194, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1195-operator.zip` i `b1195-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1195-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1195-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1195-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1195-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1195-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest {{FILES}} koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija, broj ruta {{ROUTES}} prije i poslije, `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak (i tokom prihvatanja), greška poslije koraka (potpuno vraćanje). Samo ponašanje vremena pokrivaju testovi CMS-a iz PR 524, ne ovaj workflow.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1194 (B1194 još nije instaliran kada je paket napravljen); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- vrijeme uplate i isporuke sa pravog uređaja na produkciji;
- izmjene u `main` poslije `{{SRC8}}` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1195/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1195-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
