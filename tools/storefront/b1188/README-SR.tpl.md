# B1188 – izmjena iz PR 485 (pretraga u biblioteci polja specifikacije u adminu): {{FILES}} fajl ({{NEW}} novih, {{MOD}} izmijenjen), bez ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1187 (izvještaj {{CHAIN_REPORT}}, stablo {{TREE_BEFORE}} fajlova, {{ROUTES}} ruta, {{RAN}} migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 485 (izvor `origin/main` {{SRC8}}, `{{SRC}}`). PR 485 sužava pretragu u biblioteci polja specifikacije: umjesto cijelog teksta reda gleda samo naziv i slug polja. Izmijenjen je samo prikaz `resources/views/admin/dictionary/index.blade.php`.

Fajlova je {{FILES}}: {{NEW}} novih i {{MOD}} izmijenjen. Spisak:

{{FILE_LIST}}

Grupe: {{GROUPS}}. Nema PHP klase pod `app/`, pa nema ni provjere klasa. Nema migracije, izmjene `composer.lock` ni `vendor/`, nema nove rute, a `config/`, `bootstrap/`, `routes/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Testovi, `CHANGELOG.md` i ostala dokumentacija iz PR-a 485 ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Svi fajlovi se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l` za PHP, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Paket ima samo grupu F (jedan prikaz). Poslije svake grupe provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju {{MOD}} stari fajl bajt po bajt; novih fajlova nema ({{NEW}}). Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: {{TREE_BEFORE}} prije, {{TREE}} poslije ({{NEW}} novih fajlova).
- Rute: {{ROUTES}} prije, {{ROUTES_AFTER}} poslije. Migracije: {{RAN}} prije i poslije.
- Očekivani izvještaj je {{NEXT_REPORT}}: `docs/operations/{{NEXT_REPORT}}-B1188-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1187: izvještaj {{CHAIN_REPORT}} (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i svaki fajl koji se mijenja na pinovanom pre-digestu. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije {{RAN}} izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1187, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1188-operator.zip` i `b1188-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1188-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1188-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1188-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1188-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1188-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digest {{FILES}} koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija grupe F, broj ruta {{ROUTES}} prije i poslije, `GET /up` sa lažnim `X-Forwarded-For` jednak običnom `GET /up`, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova, prekid i nastavak, greška poslije koraka (potpuno vraćanje).

Nije provjereno:

- bajtovi fajlova na hostu poslije B1187 mimo izvještaja {{CHAIN_REPORT}} i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- rad pretrage u biblioteci polja specifikacije u pravom pregledaču poslije instalacije (fixture ne otvara admin stranice u pregledaču); treba je probati ručno;
- izmjene u `main` poslije `{{SRC8}}` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1188/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1188-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
