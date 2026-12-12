# B1171 – IG slajdovi za trazimnudim: 18 fajlova (15 novih, 3 izmijenjenih)

Autor: Ald1n <https://ald1n.com>

Generator popunjava ovaj dokument na osnovu `README-SR.tpl.md`.

## Šta paket radi

Paket nastavlja lanac poslije B1167b (izvještaj 1140, stablo 8691 fajlova, 603 ruta) i na produkciju donosi generator Instagram slajdova iz PR 381, izvor `origin/main` 36711444 (`367114449aec29bf720119c8cce9556e3e63a61e`).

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
- Očekivani izvještaj je 1141: `docs/operations/1141-B1171-INSTALLER-<datum>-<vrijeme>.md`.

## Koji host se prihvata

Instalater prihvata samo stanje B1167b: izvještaj 1140 (`B1167_FINAL=PASS_INSTALLED...`, `INSTALLED_PASS`, `EXIT=0`) sa pinovanim SHA-256 i pinovanim id-om stanja, pet pinovanih fajlova baseline-a (tri host digesta za provider, rute i `config/services.php`, dva za feed), pet obrisanih fajlova iz B1167 odsutno, `MANIFEST-SHA256.txt` nepromijenjen, komanda `app:release-integrity` ne postoji, a nijedan od 15 novih putanja ne postoji.

Sve ostalo završava sa `HOLD` bez ijedne izmjene: čisto B1169 stablo (B1167b nije instaliran), treći digest provider-a, ruta ili `config/services.php`, fajl koji fali, fajl sa drugim bajtovima, miješano stanje, pokvaren font ili logo u paketu, tuđi fajl na novoj putanji. Instalater prije prvog upisa čita svih 18 članova paketa i poredi ih sa digestima, pa oštećen `zip` staje u preflightu.

## Ko pokreće i kada

Instalaciju pokreće vlasnik, ručno. Ne pokreće se u prozoru rezervne kopije (02:30 svaki dan, 03:10 nedjeljom); alat odbija start ako se potreban prozor preklapa sa zakazanom kopijom.

Oko 10 minuta ne koristite prijavu pomoću passkey-a ni aplikaciju. Passkey greška `User authentication required` upisuje se u Laravel log skoro svaki dan, a instalater svaku novu liniju greške u logu računa kao neuspjeh i vraća fajlove.

## Šta se ne pokreće

Ne pokrećite B1161, B1163, B1164, B1165, B1166, B1168, B1169 ni B1167, ni njihov `--rollback`. Svi su instalirani i ponovno pokretanje bi diralo fajlove koje je kasniji sloj već zamijenio. Isto važi za sve starije pakete.

Poslije `HOLD` ili vraćanja pokrenite istu komandu najviše još jednom, pošto pročitate izvještaj. Ponavljanje bez čitanja izvještaja nema smisla.

## Koraci na hostu (cPanel terminal, nalog `icaffeco`)

1. Postavite `b1171-operator.zip` i `b1171-operator.zip.sha256` u `/home/icaffeco/`.
2. Provjerite sumu. Mora da ispiše `b1171-operator.zip: OK`:

   ```
   cd /home/icaffeco && sha256sum -c b1171-operator.zip.sha256
   ```

3. Raspakujte:

   ```
   unzip -o /home/icaffeco/b1171-operator.zip -d ~/ald1n-project
   ```

4. Pokrenite instalater:

   ```
   bash ~/ald1n-project/incoming/b1171-installer.sh
   ```

5. Vraćanje fajlova (samo ako izvještaj to nudi):

   ```
   bash ~/ald1n-project/incoming/b1171-installer.sh --rollback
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
php tools/storefront/b1171/generate.php <ciljni SHA>
```

Generator piše `Payload.php` i ovaj README. Workflow `b1171-installer.yml` pada ako `Payload.php` nije tačno izlaz generatora (`--check`).
