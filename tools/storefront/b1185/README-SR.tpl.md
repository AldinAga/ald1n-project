# B1185 – izmjene iz PR 477 (IP adresa posjetioca iza Cloudflarea): {{FILES}} fajla ({{NEW}} novi, {{MOD}} izmijenjen), bez ruta, bez migracije

Autor: Ald1n <https://ald1n.com>

## Šta paket radi

Paket nastavlja lanac poslije B1184 (izvještaj {{CHAIN_REPORT}}, stablo {{TREE_BEFORE}} fajlova, {{ROUTES}} ruta, {{RAN}} migracija) i na produkciju donosi izmjene u `apps/cms/current` iz spojenog PR-a 477 (izvor `origin/main` {{SRC8}}, `{{SRC}}`). Sajt je iza Cloudflarea, pa je TCP peer uvijek Cloudflare server, a pravi posjetilac je u zaglavlju `X-Forwarded-For`. Novi fajl `config/trustedproxy.php` nosi Cloudflare opsege (IPv4 i IPv6) i opcionu listu `TRUSTED_PROXIES_EXTRA`. Izmijenjeni `bootstrap/app.php` vjeruje zaglavljima `X-Forwarded-For` i `X-Forwarded-Proto` samo kad peer pripada tim opsezima. `X-Forwarded-Host` se nikad ne prihvata. Direktan poziv na origin sa lažnim `X-Forwarded-For` zadržava svoju pravu adresu.

Fajlova je {{FILES}}: {{NEW}} novi i {{MOD}} izmijenjen. Spisak:

{{FILE_LIST}}

Grupe: {{GROUPS}}. Nema migracije, izmjene `composer.lock` ni `vendor/` i nema nove rute. Od `config/` ulazi samo `config/trustedproxy.php`, od `bootstrap/` samo `bootstrap/app.php`; `routes/`, `composer.*` i `.env` ne ulaze u paket. Ništa se ne briše. Test, `CHANGELOG.md` i ostala dokumentacija iz PR-a 477 ne idu na host. Composer se na serveru ne pokreće.

## Prekidači ostaju kakvi jesu

Instalater ne postavlja `TRUSTED_PROXIES_EXTRA`, `MCP_ENABLED`, `MCP_WRITE_ENABLED` ni `AD_SYNC_ENABLED` i ne piše u `.env`. Na `/mcp` se pri instalaciji šalje samo GET bez tokena; očekuje se 401 (ili 404 kada je MCP isključen), nikad 200.

## Provjera zaštite od lažnog zaglavlja

Prije upisa `bootstrap/app.php` instalater u posebnom CLI procesu učita kopiju novog fajla nad živim stablom i pusti četiri izmišljena zahtjeva kroz `TrustProxies` tog fajla: peer iz Cloudflare IPv4 opsega i peer iz IPv6 opsega pokazuju prosljeđenu adresu, peer van opsega zadržava svoju adresu uprkos lažnom `X-Forwarded-For`, a lažni `X-Forwarded-Host` se ne prihvata. Ista provjera se ponavlja poslije upisa nad živim fajlom. U smoke provjerama oba stanja (staro i novo) `GET /up` sa lažnim `X-Forwarded-For` mora odgovoriti isto kao običan `GET /up` (isti status 200, isti tip sadržaja, bez preusmjerenja). `/up` ne ispisuje IP adresu, pa taj red dokazuje samo da se ponašanje ne mijenja; da se lažna adresa ignoriše dokazuju CLI provjera i test `TrustedProxyClientIpTest` iz PR-a 477.

## Prije pokretanja: keš konfiguracije

Preflight daje `HOLD` ako postoji `bootstrap/cache/config.php`: sa kešom konfiguracije novi fajl `config/trustedproxy.php` se ne bi učitao. Ako taj fajl postoji, prije pokretanja izvršite:

```
cd ~/ald1n-project/apps/cms/current && php artisan config:clear
```

pa tek onda pokrenite instalater. Instalater taj keš ne briše sam. Isto važi za keš ruta.

## Red upisa i vraćanje

Oba fajla se prvo pripreme u privatnim privremenim fajlovima (digest, `php -l`, mod). Prije prvog upisa instalater pravi privatnu kopiju svakog fajla koji mijenja. Redoslijed je: grupa A (`config/trustedproxy.php`, bez dejstva dok ga niko ne čita), zatim potpuno mjerenje čekanja i CLI provjera, pa grupa E (`bootstrap/app.php`). Odmah poslije grupe E provjerava se `/up` i `/katalog` sa kratkim rokom; ako ne odgovore 200, fajlovi se vraćaju. `--rollback` i automatsko vraćanje poslije greške vraćaju {{MOD}} stari fajl bajt po bajt i uklanjaju {{NEW}} novi. Baza se ne dira ni u jednom koraku. Poslije upisa instalater poziva `queue:restart` (i poslije vraćanja). Rezultat vraćanja na zahtjev je `PASS_ROLLED_BACK_BY_OWNER`, a automatskog `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`.

## Brojke

- Stablo: {{TREE_BEFORE}} prije, {{TREE}} poslije ({{NEW}} novi fajl).
- Rute: {{ROUTES}} prije, {{ROUTES_AFTER}} poslije. Migracije: {{RAN}} prije i poslije.
- Očekivani izvještaj je {{NEXT_REPORT}}: `docs/operations/{{NEXT_REPORT}}-B1185-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje poslije B1184: izvještaj {{CHAIN_REPORT}} (`INSTALLED_PASS`, `EXIT=0`, tačno jedan id stanja koji se poklapa sa živim pokazivačem i sa `state.json`; SHA-256 tog izvještaja nije pinovan, pa se vezuje pri izvršenju), pet fajlova baseline-a na tačnim digestima, `MANIFEST-SHA256.txt` nepromijenjen i `bootstrap/app.php` na pinovanom pre-digestu, dok `config/trustedproxy.php` ne smije postojati. Sve ostalo je `HOLD` bez ijedne izmjene, uključujući strani fajl na putanji novog fajla, oštećen ili nestao član paketa, keš konfiguracije ili ruta i skup migracija koji nije {{RAN}} izvršenih.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno, van prozora rezervne kopije (02:30 svaki dan, 03:10 nedjeljom). Alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom i ne počinje dok neka rezervna kopija traje.

## Šta se ne pokreće

Ne pokrećite B1144 do B1184, ni njihov `--rollback`, ni Composer na serveru. Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj.

## Koraci na hostu (cPanel terminal)

1. Postavite `b1185-operator.zip` i `b1185-operator.zip.sha256` u početni folder naloga.
2. Provjerite sumu. Mora da ispiše `b1185-operator.zip: OK`:

   ```
   cd ~ && sha256sum -c b1185-operator.zip.sha256
   ```

3. Ako postoji `bootstrap/cache/config.php`, izvršite `php artisan config:clear` (vidi gore).
4. Raspakujte:

   ```
   unzip -o ~/b1185-operator.zip -d ~/ald1n-project
   ```

5. Pokrenite instalater, jednom naredbom:

   ```
   bash ~/ald1n-project/incoming/b1185-installer.sh
   ```

6. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1185-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om, pravom MariaDB 10.11 i pravim Laravelom, bez hosta): digesti svakog od {{FILES}} koraka, `HOLD` bez izmjene (strani digest, oštećen član, keš ruta i konfiguracije, skup migracija), instalacija po grupama A i E sa CLI provjerom povjerenih proksija, broj ruta {{ROUTES}} prije i poslije, `GET /up` sa lažnim `X-Forwarded-For` jednak običnom `GET /up`, `GET /mcp` bez tokena (401 ili 404, nikad 200), `.env` nepromijenjen, vraćanje tačnih bajtova i uklanjanje novog fajla, prekid i nastavak, greška poslije koraka (potpuno vraćanje). Ponašanje opsega dokazuje i test `TrustedProxyClientIpTest` u CI-ju nad pravim Laravelom.

Nije provjereno:

- bajtovi fajlova na hostu poslije B1184 mimo izvještaja {{CHAIN_REPORT}} i lanca digesta u repou (host se ne dira); ako se host razlikuje, instalater staje sa `HOLD`;
- ponašanje OPcache-a i PHP-FPM radnika na pravom hostu (fixture koristi `php -S`);
- stvarna IP adresa posjetioca iza Cloudflarea na hostu (Cloudflare se u fixture-u samo simulira) i da li je lista opsega u `config/trustedproxy.php` još tačna: Cloudflare je povremeno mijenja, pa je treba uporediti sa `https://www.cloudflare.com/ips-v4` i `https://www.cloudflare.com/ips-v6`;
- izmjene u `main` poslije `{{SRC8}}` nisu u paketu.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1185/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1185-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
