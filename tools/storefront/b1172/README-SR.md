# B1172 – IG slajdovi za trazimnudim: 18 fajlova (15 novih, 3 izmijenjenih)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1167b (izvještaj 1140, stablo 8691 fajlova, 603 ruta) i na produkciju donosi generator Instagram slajdova iz PR 381, izvor `origin/main` 36711444 (`367114449aec29bf720119c8cce9556e3e63a61e`). Fajlovi i koraci su isti kao u B1171; razlika je samo u brojanju grešaka iz Laravel loga (vidi ispod).

B1171 je pokrenut dvaput i oba puta ništa nije ostalo instalirano: izvještaj 1141 je `HOLD_PREFLIGHT_BLOCKED` (prozor rezervne kopije, bez izmjena), a izvještaj 1142 je `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED` (jedna nova linija greške u logu, fajlovi vraćeni). Zato je host i dalje u stanju B1167b. B1172 ima svoj privatni prostor (`~/.ald1n-b1172-state`) i ne čita stanje B1171, pa ga zatvoreno stanje `ROLLED_BACK` ne blokira.

Isporučuje:

- renderer slajdova (PHP, GD i Imagick) sa fontovima Inter i dva PNG loga;
- rutu `GET /ig/{sku}/{n}.jpg` (naziv `ig-slides.show`);
- komandu `php artisan ig:slides`;
- polje `ig_slajdovi` u feedu za trazimnudim.

Slike se na hostu ne renderuju pri instalaciji. Instalater samo upiše fajlove i provjeri da su ruta i komanda registrovane. Prvi render nastaje kad neko otvori `/ig/{sku}/{n}.jpg` ili pokrene `ig:slides`.

Nema migracija, nema brisanja, vendor i `composer.lock` se ne mijenjaju, Composer se na serveru ne pokreće. `CHANGELOG.md` je u razlici izvora, ali se ne šalje (njegov digest na hostu nije poznat).

## Fajlovi (18)

- `app/Console/Commands/IgSlidesCommand.php` (novi, grupa A)
- `app/Http/Controllers/IgSlideController.php` (novi, grupa A)
- `app/Services/IgSlides/GdSlideCanvas.php` (novi, grupa A)
- `app/Services/IgSlides/IgDeviceType.php` (novi, grupa A)
- `app/Services/IgSlides/IgSlideCache.php` (novi, grupa A)
- `app/Services/IgSlides/IgSlideRenderer.php` (novi, grupa A)
- `app/Services/IgSlides/IgSlideUnavailable.php` (novi, grupa A)
- `app/Services/IgSlides/ImagickSlideCanvas.php` (novi, grupa A)
- `app/Services/IgSlides/SlideCanvas.php` (novi, grupa A)
- `config/ig_slides.php` (novi, grupa A)
- `resources/fonts/INTER-LICENSE-OFL.txt` (novi, grupa A)
- `resources/fonts/Inter-Bold.ttf` (novi, grupa A)
- `resources/fonts/Inter-Regular.ttf` (novi, grupa A)
- `resources/ig/ap-logo-emblem.png` (novi, grupa A)
- `resources/ig/ap-logo-source.png` (novi, grupa A)
- `app/Services/AdFeedService.php` (izmijenjen, grupa B)
- `app/Providers/AppServiceProvider.php` (izmijenjen, grupa D)
- `routes/web.php` (izmijenjen, grupa E)

Tri izmijenjena fajla (`AdFeedService.php`, `AppServiceProvider.php`, `routes/web.php`) imaju pinovane host digeste iz izvještaja 1140. `config/services.php` i `AdFeedController.php` instalater samo čita i nikad ne piše.

## Brojke

- Stablo: 8691 prije, 8706 poslije (15 novih fajlova).
- Rute: 603 prije, 604 poslije (jedna nova: `ig-slides.show`).
- Migracije: nema, broj izvršenih ostaje 80.
- Očekivani izvještaj je 1143: `docs/operations/1143-B1172-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje B1167b: izvještaj 1140 (`B1167_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet pinovanih fajlova baseline-a (tri host digesta za provider, rute i `config/services.php`, dva za feed), pet obrisanih fajlova iz B1167 odsutno, `MANIFEST-SHA256.txt` nepromijenjen, komanda `app:release-integrity` ne postoji, a nijedan od 15 novih putanja ne postoji.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: čisto B1169 stablo (B1167b nije instaliran), treći digest provider-a, ruta ili `config/services.php`, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren font ili logo u paketu, tuđi fajl na novoj putanji. Instalater prije prvog upisa čita svih 18 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom.

Oko 10 minuta ne koristite prijavu pomoću passkey-a ni aplikaciju. Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan i jednom je već srušila B1171 (izvještaj 1142). Instalater zato tu jednu poznatu liniju broji posebno: linija mora biti `ERROR` sa porukom `User authentication required.` i sadržati `Webauthn\Exception\AuthenticatorResponseVerificationException`. U izvještaju se vidi kao `knownPasskeyNoiseLines` (samo broj, bez sadržaja). Svaka druga nova linija `ERROR`, `CRITICAL`, `ALERT` ili `EMERGENCY` i dalje je neuspjeh i vraća fajlove, a ista poruka bez Webauthn izuzetka takođe.

## Šta se ne pokreće

Ne pokrećite B1161, B1163, B1164, B1165, B1166, B1168, B1169, B1167 ni B1171, ni njihov `--rollback`. Svi su instalirani i ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio. Isto važi za sve starije pakete.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj. Ponavljanje bez čitanja izvještaja nema smisla.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1172-operator.zip` i `b1172-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1172-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1172-operator.zip.sha256
   ```

3. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1172-operator.zip -d ~/ald1n-project
   ```

4. Pokrenite instalater:

   ```
   bash ~/ald1n-project/incoming/b1172-installer.sh
   ```

5. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1172-installer.sh --rollback
   ```

Radnik radi odvojeno od SSH sesije, a izvještaj pratite sa `tail -f`. Posljednja linija `EXIT=0` znači uspjeh.

## Vraćanje

- `--rollback` vraća tri izmijenjena fajla bajt po bajt, briše 15 novih fajlova (fontovi i PNG logoi uključeni) i foldere koje je instalacija napravila. Prekinuto vraćanje ista komanda nastavlja.
- Greška prije kraja instalacije sama vraća fajlove i završava sa `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`. Prekinutu instalaciju (npr. `kill`) istom komandom vraća na staro stanje.
- Ponovno pokretanje poslije uspjeha daje `PASS_ALREADY_INSTALLED` i ništa ne mijenja.

## Šta je provjereno, a šta nije

Provjere koje workflow radi prije isporuke (fixture sa pravim PHP-om i bazom, bez hosta): 18 koraka, pinovani digesti, `HOLD` slučajevi bez izmjene, bajt-za-bajt očuvanje fontova i PNG-ova kroz `zip`, vraćanje tačnih bajtova, ponovno pokretanje poslije `HOLD`-a.

Nije provjereno:

- render slike na hostu (GD/Imagick verzije i izgled slajdova);
- trajanje do 2 s po slici na produkciji;
- da li Cloudflare i Meta preuzimači prihvataju `/ig/{sku}/{n}.jpg`;
- prijavljene strane i POST tokovi (alat se ne prijavljuje).

Ovo za sada vrijedi kao informacija u izvještaju i ne blokira instalaciju.

## Kako se pravi paket za novi SHA

```
php tools/storefront/b1172/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1172-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
