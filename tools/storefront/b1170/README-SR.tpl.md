# B1170 – partnerski feed za trazimnudim.com ({{FILES}} fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1169 (izvještaj {{CHAIN_REPORT}}, 8694 fajla, 602 rute, izvor `3a082216`) i dovodi produkciju na `origin/main` {{SRC8}} (`{{SRC}}`). Vendor se ne mijenja i Composer se na serveru ne pokreće.

## Šta se mijenja

- Dva nova fajla aplikacije: `AdFeedController` i `AdFeedService`. Oni daju rutu `GET /feed/trazimnudim.json` sa popisom proizvoda za partnera.
- Tri izmijenjena fajla: `AppServiceProvider` (ograničenje `ad-feed`, 20 zahtjeva u minuti po IP adresi), `routes/web.php` (nova ruta) i `config/services.php` (novi ključ `ad_feed`).
- `config/services.php` je jedini config fajl koji paket šalje. Njegov digest prije (bajtovi sa servera) i poslije su pinovani u koordinatoru. Svaki drugi `config/`, `composer.json`, `.env` i svaka `vendor/` putanja se odbija.
- Promjena `.env.example` iz izvora ne ide na server. Instalater nikad ne dira `.env`.
- Ukupno {{FILES}} fajlova (grupe {{GROUPS}}), novih: {{NEW}}, izmijenjenih: {{MOD}}. Migracija nema ({{MIGRATIONS}}), broj izvršenih migracija ostaje {{RAN_AFTER}}.
- Orfani (fajlovi koje je izvor obrisao, a paket ih ne briše): {{ORPHANS}}, {{ORPHAN_LIST}}.
- Rute: generator očekuje {{ROUTES_AFTER}} (razlika {{ROUTE_DELTA}}). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima {{TREE}} fajlova.

## Feed je isključen dok vlasnik ne postavi hash

Poslije instalacije feed odgovara sa 404. To je namjerno i ispravno stanje. Feed se uključuje tek kad vlasnik sam postavi SHA-256 hash tokena u `.env` aktivnog izdanja, preko SSH-a:

```
AD_FEED_TRAZIMNUDIM_TOKEN_SHA256=<64 heksadecimalna znaka>
```

Token se ne čuva na serveru, samo njegov hash. Primjer: `TOKEN=$(openssl rand -hex 32); echo "$TOKEN"; printf '%s' "$TOKEN" | sha256sum | cut -d' ' -f1`. Prvi ispis je token za partnera (šalje se bezbjednim kanalom), drugi je hash za `.env`. Konfiguracija nije keširana, pa nije potrebna dodatna komanda.

Feed odgovara sa 404 i kad je prodavnica ISKLJUČENA (OFF), čak i sa ispravnim tokenom. Tek kad su hash postavljen i prodavnica otvorena, feed provjerava `Authorization: Bearer <token>` (pogrešan ili prazan token daje 401).

Instalater ne šalje nikakav zahtjev feedu sa tokenom, ne čita `.env` i ne ispisuje ni token ni hash. Prijem samo čita registrovane rute, ograničenje i config ključ, i dokazuje da bez hasha ruta vraća 404 (poziv kontrolera iz CLI-ja, bez HTTP zahtjeva).

## Prije i za vrijeme instalacije

- Pokrenite instalaciju van prozora rezervne kopije: svaki dan u 02:30, nedjeljom i u 03:10. Preflight odbija start ako je prozor prekratak.
- Za vrijeme instalacije ne koristite prijavu pomoću passkey-a ni mobilnu aplikaciju. Passkey prijava u Laravel log upisuje poruku `User authentication required` (Webauthn) skoro svaki dan. Instalater svaku novu liniju greške u logu računa kao neuspjeh, i zato je B1169 jednom morao da se vrati na prvom pokušaju. Brojanje grešaka nije mijenjano.
- Ne mijenjajte ništa u Cloudflare podešavanjima dok instalacija traje.

## Šta NIJE promijenjeno kod komande za rezervacije

Raniji paketi (komanda `app:expire-public-reservations` i njen raspored) ostaju kakvi jesu. Ovaj paket ih ne dira. Raspored (`schedule:run` svake minute) paket ne može da dokaže i ne provjerava; vlasnik provjerava cPanel Cron Jobs.

## Redoslijed

1. Preflight, samo čitanje: izvještaj {{CHAIN_REPORT}} i stanje B1169, `APP_URL` tačno `https://cms.ald1n.com`, migracije bez čekanja, digest svakog fajla koji se mijenja (uključujući config), prozor rezervne kopije. Bilo koji drugačiji digest znači `HOLD` bez ijedne izmjene.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1170.
3. Instalacija po grupama ({{GROUPS}}): svaki fajl se piše pored cilja, provjeri i jednim preimenovanjem postavlja na mjesto. Prije grupa sa provjerom (provajder i rute) ide proba koja izbacuje release stablo iz OPcache-a (`opcache_invalidate` po fajlu, bez `opcache_reset`) i pauza.
4. Prijem: stilovi, rute, izvorni markeri, čitanje stanja feeda (ruta, ograničenje, config ključ, 404 bez hasha) i ponovno stablo od {{TREE}} fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`): dva nova fajla se brišu, ostala tri dobijaju bajtove iz B1169.

## Prije pokretanja provjerite sami

1. Postavite `b1170-operator.zip` i `b1170-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1170-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1170-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `{{CHAIN_REPORT}}-B1169-INSTALLER-*.md` sa `B1169_FINAL=PASS_INSTALLED_B1169_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1169_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1169-coordinator.php`, `b1169-payload.php`, `b1169-app-check.php`, `b1168-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1169 niste ništa ručno mijenjali u `vendor/`, `config/` ni u `apps/cms/current`, i niste pokretali Composer. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje). Hash feeda u `.env` postavljate tek poslije uspješne instalacije.

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1170-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1170-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1170-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje {{NEXT_REPORT}} (na serveru su izvještaji do {{CHAIN_REPORT}}). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih {{FILES}} fajlova na bajtove iz B1169, obrnutim redom: stari bajtovi iz privatnih kopija se pišu pored cilja i preimenuju na mjesto, novi fajlovi se brišu, a poslije toga idu proba koja invalidira release stablo, `view:clear` i CLI provjere. Fajl sa stranim sadržajem (ni novi ni stari bajtovi) se ne prepisuje, a izvještaj ga imenuje. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prijava tada nije dokazana (alat se ne prijavljuje): prijavite se i otvorite dashboard. Istu komandu poslije toga ne ponavljajte, jer bi to bila nova instalacija.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.
- Vraćanje ne dira `.env`: ako ste hash već postavili, ostaje u fajlu, a ruta feeda nestaje.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1170-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s). Broje se izvršavanja: jedno pokretanje pravi najviše 6 proba (preflight, tri poslije instalacije, dvije na kraju vraćanja), pa prozor do rezervne kopije računa `6 × 10 × 20 s = 1200 s` čekanja. Cijeli prozor instalater sam izračuna i upiše u izvještaj kao `requiredWindowSeconds`; ako je prozor do zakazane rezervne kopije prekratak, preflight odbija start.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema).
- Poslije B1170 nikad ne pokrećite B1162 do B1169 instalater ni njihov `--rollback`.

## Poznata ograničenja

1. Raspored (cron) nije potvrđen; vlasnik provjerava cPanel Cron Jobs.
2. Alat nikad ne prijavljuje korisnika i ne zove feed sa tokenom, pa sadržaj feeda (stvarne cijene i slike) provjerava vlasnik sa partnerom, poslije postavljanja hasha.
3. Cloudflare se ne dira.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; sadržaj i veličina odgovora feeda sa ispravnim tokenom; stvarno trajanje na produkciji; rad cron rasporeda na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1170/generate.php <ciljni SHA> --base 3a082216cdae5f89203cd78768b3b6bbe158e441 --prev-payload tools/storefront/b1169/Payload.php --chain-report docs/operations/1138-B1169-INSTALLER-20261211-111839.md --ship-config config/services.php=f2fb1211dea21054e705bd54f866eacd6bb3daae4831e22b00fc9faa3a91b868
```

Generator piše `Payload.php` i ovaj README. Workflow `b1170-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
