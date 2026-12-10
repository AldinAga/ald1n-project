# B1169 – istek rezervacija javnih porudžbina i izmjene aplikacije poslije B1168 ({{FILES}} fajlova)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

Paket nastavlja lanac poslije B1168 (izvještaj {{CHAIN_REPORT}}, 8692 fajla, 602 rute, izvor `5c9b1f29`) i dovodi produkciju na `origin/main` {{SRC8}} (`{{SRC}}`). Vendor se ne mijenja i Composer se na serveru ne pokreće.

## Šta se mijenja

- Dva nova fajla aplikacije: komanda `app:expire-public-reservations` i servis `PublicReservationExpiryService` (javna rezervacija lagera ističe poslije 24 h bez uplate i potvrde).
- Pet izmijenjenih fajlova: `OrderService` (provizija bez stope se odbija), `AppServiceProvider` (ograničenja pokušaja prijave i registracije), `routes/console.php` (zakazan prolaz), `routes/web.php` (registracija koristi novo ograničenje) i `config/public_storefront.php` (novi ključ `reservation_ttl_hours`, podrazumijevano 24).
- `config/public_storefront.php` je jedini config fajl koji paket šalje. Njegov digest prije (bajtovi sa servera) i poslije su pinovani u koordinatoru. Svaki drugi `config/`, `composer.json`, `.env` i svaka `vendor/` putanja se odbija.
- Ukupno {{FILES}} fajlova (grupe {{GROUPS}}), novih: {{NEW}}, izmijenjenih: {{MOD}}. Migracija nema ({{MIGRATIONS}}), broj izvršenih migracija ostaje {{RAN_AFTER}}.
- Orfani (fajlovi koje je izvor obrisao, a paket ih ne briše): {{ORPHANS}}, {{ORPHAN_LIST}}. Ostaju na serveru i ne utiču na rad aplikacije.
- Rute: generator očekuje {{ROUTES_AFTER}} (razlika {{ROUTE_DELTA}}). CI broji rute na pokrenutoj aplikaciji.
- Očekivano stablo poslije instalacije ima {{TREE}} fajlova.

## Šta radi prvi prolaz komande

Instalater komandu `app:expire-public-reservations` nikad ne pokreće; provjerava samo da je registrovana, da je u rasporedu (svakog sata u minutu 25) i da config ključ postoji. Prolaz pokreće Laravel raspored, ne instalater.

Prvi prolaz je prvi minut 25 poslije instalacije, i to samo ako raspored radi (vidi sljedeći odjeljak). On obuhvata i javne porudžbine koje već postoje. Otkazuje svaku javnu (retail) porudžbinu koja je nova, nije plaćena, nema uplate ni isporuke, ima rezervisan lager, a rezervacija je starija od 24 h. Otkazivanje ide kroz običan tok otkazivanja sa obaveznim razlogom ("Rezervacija je istekla…"), lager se vraća jednom, a statusi i obavještenja prate običan otkaz. Interne, plaćene, potvrđene i poslate porudžbine se ne diraju. Prvi prolaz zato može odjednom da otkaže više starih neplaćenih rezervacija; jedna greška ne zaustavlja ostale, a prolaz se svakog sata ponavlja.

## Raspored (scheduler): nije potvrđeno

Da li na produkciji svakog minuta radi `php artisan schedule:run`, ovaj paket ne može da dokaže i ne provjerava. Repozitorijum to samo propisuje: `apps/cms/current/docs/RELEASE-CHECK.md` (cron `* * * * * cd /home/icaffeco/cms.ald1n.com && php artisan schedule:run ...`) i `apps/cms/current/docs/ARCHITECTURE.md` ("Jedini hosting cron je `artisan schedule:run` svakog minuta"). Izvještaji B1166 i B1168 ne spominju cron. Stanje: nije potvrđeno, vlasnik provjerava cPanel Cron Jobs (mora postojati jedan unos svakog minuta). Bez njega rezervacije ne ističu, a ostatak paketa radi normalno.

## Redoslijed

1. Preflight, samo čitanje: izvještaj {{CHAIN_REPORT}} i stanje B1168, `APP_URL` tačno `https://cms.ald1n.com`, migracije bez čekanja, digest svakog fajla koji se mijenja (uključujući config), prozor rezervne kopije. Bilo koji drugačiji digest znači `HOLD` bez ijedne izmjene.
2. Kopija svakog fajla koji se mijenja u privatni prostor B1169.
3. Instalacija po grupama ({{GROUPS}}): svaki fajl se piše pored cilja, provjeri i jednim preimenovanjem postavlja na mjesto. Prije grupa sa provjerom (provajder i rute) ide proba koja izbacuje release stablo iz OPcache-a (`opcache_invalidate` po fajlu, bez `opcache_reset`) i pauza.
4. Prijem: stilovi, rute, izvorni markeri, čitanje stanja (ograničenje registracije, komanda, raspored, config ključ) i ponovno stablo od {{TREE}} fajlova.

Bez migracija nema rezervne kopije baze ni koraka migracije. Vraćanje je običan povratak fajlova (`PASS_ROLLED_BACK_BY_OWNER`): dva nova fajla se brišu, ostalih pet dobija bajtove iz B1168.

## Prije pokretanja provjerite sami

1. Postavite `b1169-operator.zip` i `b1169-operator.zip.sha256` u `/home/icaffeco`. Komanda mora da ispiše `b1169-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1169-operator.zip.sha256
   ```

2. Postoji tačno jedan izvještaj `{{CHAIN_REPORT}}-B1168-INSTALLER-*.md` sa `B1168_FINAL=PASS_INSTALLED_B1168_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, `B1168_PHASE="INSTALLED_PASS"` i `EXIT=0`. Njegov SHA-256 i id stanja moraju biti oni iz `Payload.php`. Inače je kraj `HOLD` bez izmjena.
3. Pomoćni fajlovi ranijih paketa su u `incoming/` nepromijenjeni (`b1168-coordinator.php`, `b1168-payload.php`, `b1168-app-check.php`, `b1166-coordinator.php` i stariji). Ako nešto fali ili je izmijenjeno, kraj je `HOLD_CODE=PACKAGE_FILE_INTEGRITY` bez izmjena.
4. Poslije B1168 niste ništa ručno mijenjali u `vendor/`, `config/` ni u `apps/cms/current`, i niste pokretali Composer. Svaki drugačiji fajl zaustavlja preflight (`TREE_MISMATCH_PATHS` imenuje prve putanje).

## Komande (cPanel terminal, nalog `icaffeco`)

```
unzip -o /home/icaffeco/b1169-operator.zip -d ~/ald1n-project
bash /home/icaffeco/ald1n-project/incoming/b1169-installer.sh
bash /home/icaffeco/ald1n-project/incoming/b1169-installer.sh --rollback
bash /home/icaffeco/ald1n-project/incoming/b1169-installer.sh --rollback --ignore-schedule
```

Prva raspakuje, druga instalira, treća i četvrta vraćaju fajlove. Izvještaj je `docs/operations/<broj>-B1169-INSTALLER-<datum>-<vrijeme>.md`; broj je najveći postojeći plus 1, pa se očekuje {{NEXT_REPORT}} (na serveru su izvještaji do {{CHAIN_REPORT}}). Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća svih {{FILES}} fajlova na bajtove iz B1168, obrnutim redom: stari bajtovi iz privatnih kopija se pišu pored cilja i preimenuju na mjesto, novi fajlovi se brišu, a poslije toga idu proba koja invalidira release stablo, `view:clear` i CLI provjere. Fajl sa stranim sadržajem (ni novi ni stari bajtovi) se ne prepisuje, a izvještaj ga imenuje. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prijava tada nije dokazana (alat se ne prijavljuje): prijavite se i otvorite dashboard. Istu komandu poslije toga ne ponavljajte, jer bi to bila nova instalacija.
- Prijem koji ne može da se ocijeni (npr. stalni 429) završava sa `HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED`; ista komanda ponavlja samo prijem.
- Vraćanje ne poništava otkazivanja koja je komanda već izvršila poslije instalacije: otkazane porudžbine i vraćen lager ostaju kakvi jesu.

## B1162 i restart OPcache-a

- Instalater koristi svoju probu (`b1169-probe.php`). Kada je OPcache uključen, učitan i status čitljiv, a restart je na čekanju ili u toku, proba vraća `OVERLAY_OPCACHE_RESTARTING`.
- Ako je to jedina greška, instalater čeka 20 s i ponavlja probu, najviše 10 puta (oko 200 s). Broje se izvršavanja: jedno pokretanje pravi najviše 6 proba (preflight, tri poslije instalacije, dvije na kraju vraćanja), pa prozor do rezervne kopije računa `6 × 10 × 20 s = 1200 s` čekanja. Cijeli prozor instalater sam izračuna i upiše u izvještaj kao `requiredWindowSeconds`; ako je prozor do zakazane rezervne kopije prekratak, preflight odbija start.
- Stanje `~/.ald1n-b1162-state` se samo čita i mora biti `ROLLED_BACK` (ili ga nema).
- Poslije B1169 nikad ne pokrećite B1162 do B1168 instalater ni njihov `--rollback`.

## Poznata ograničenja

1. Raspored (cron) nije potvrđen; vidi odjeljak iznad.
2. Alat nikad ne prijavljuje korisnika, pa strane iza prijave provjerava vlasnik.
3. Alat ne pokreće komandu isteka rezervacija i ne mjeri koliko će prvi prolaz otkazati porudžbina.
4. Cloudflare se ne dira.

## Šta NIJE provjeravano ovim alatom

Prijavljene strane i POST tokovi; slanje pošte; PDF; stvarno trajanje na produkciji; rad cron rasporeda na produkciji.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1169/generate.php <ciljni SHA> --base 5c9b1f295101e4e50c5716fbd47a3e8163b6af50 --prev-payload tools/storefront/b1168/Payload.php --chain-report docs/operations/1136-B1168-INSTALLER-20261210-091809.md --ship-config config/public_storefront.php=0cfbc864a3d44822a9d14e80f6252e84eb208c9da5a25d5fe6989e4cad789818
```

Generator piše `Payload.php` i ovaj README. Workflow `b1169-installer.yml` čita sve iz `Payload.php` i pada ako on nije tačno izlaz generatora (`--check`).
