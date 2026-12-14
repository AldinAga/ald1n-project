# Plan: generator Instagram slajdova u CMS-u (PHP)

Autor: Ald1n <https://ald1n.com>. Stanje: plan, kod nije pisan. Grana `feat/ig-slides`, worktree `D:\Claude\Ald1n-Project\wt-igslides`.

## Status (12.12.2026)
- Ispravke po bezbjednosnom pregledu i pregledu koda (isti dan): memorija i ograničenje piksela (16 MP, isto u listi slajdova, ruti i feedu), `Cache-Control: public, max-age=0, must-revalidate` uz ETag/304, upozorenja u logu kad keš ne može da se piše, 503 (bez keširanja) kad server ne može da nacrta slajd, jednokratno traženje fotografija po artiklu, otisak keša koji prati rotacije, listu poster-artikala, značku tipa i podešavanja crtanja, `--clean` samo unutar `storage/app` (bez simboličkih linkova, uz brisanje zaostalih privremenih fajlova), ista tamna navlaka u GD i Imagick putu, očuvana providnost PNG-a. Slajdovi i dalje rade kad je prodavnica ugašena (odluka vlasnika). CI se prati; Imagick put nije pokretan.
- Koraci 1 i 2 gotovi (izviđanje, `IgSlideRenderer`). Koraci 3 i 4 napisani u grani `feat/ig-slides`: ruta `/ig/{sku}/{n}.jpg`, limiter `ig-slides`, keš na disku sa bravom, komanda `ig:slides`, polje `ig_slajdovi` u feedu i testovi (`IgSlideRouteTest`). Slajdovi rade uvijek, bez obzira na prekidač prodavnice.
- Nije mjereno: vrijeme crtanja na hostu (`php artisan ig:slides {sku} --force` ispisuje ms po slajdu), Imagick put, Cloudflare i Meta preuzimači.
- Odluke vlasnika (13.12.2026, v2): monitor, tastatura i miš imaju poseban tip i značku PERIFERIJA (ključne riječi u `config/ig_slides.php`, shortcut: stvarne vrijednosti `product_types` nisu potvrđene iz repoa); slajd 2 je tabela SPECIFIKACIJE (do 8 redova), a za artikal bez ijedne specifikacije se preskače, pa fotografije slijede odmah iza slajda 1. Verzija dizajna je 2, pa se stari keš (v1) crta ponovo. Broj slajdova u ruti i u `ig_slajdovi` dolazi iz iste funkcije (`slideCount`).

## Cilj
Kad skripta za objavu traži slike za artikal, CMS sam pravi gotove JPEG slajdove 1080x1350 i daje ih na javnoj adresi. Nema skidanja, prerade na računaru ni otpremanja. Novi artikal u CMS-u je odmah spreman za objavu.

## Zašto u CMS-u
- Server nema Python (`python3: command not found`, a AGENTS.md ga i zabranjuje). Ima PHP 8.4 sa GD i Imagick.
- CMS već ima potrebna polja: `brand_id`, `product_line_id` (serija), `model_name`, `product_type_id`, cenu, fotografije i specifikacije. Dizajn više ne pogađa brend i model iz naziva.

## Adrese
- `GET https://cms.ald1n.com/ig/{sku}/{n}.jpg` vraća slajd `n` (1 do 10), `image/jpeg`.
- Slajd 1: naslovni dizajn. Slajd 2: specifikacije (preskače se kad ih nema). Ostali slajdovi do 10: cela fotografija uklopljena u 4:5 sa zamućenom pozadinom iste slike. Ako je artikal na listi poster-artikala, slajd 1 je gotov poster uklopljen u 4:5.
- Feed (`/feed/trazimnudim.json`) dobija polje `ig_slajdovi` sa gotovim adresama, pa lokalna skripta samo čita listu i ne mora da zna ništa o slikama.

## Pravila i bezbednost
- Daje samo artikle koji su na lageru i imaju fotografiju; sve ostalo 404. `n` van raspona 404. Šifra se proverava u bazi, nema putanja iz zahteva (nema path traversal).
- Ograničenje zahteva po IP adresi (kao feed) i brava protiv istovremenog crtanja istog slajda.
- Keš u `storage/app/ig-slides/{sku}/{n}-{otisak}.jpg`. Otisak sadrži vreme izmene artikla i verziju dizajna, pa promena cene ili slike odmah pravi novi slajd, a stari se čiste.
- Izvor fotografija je isti kao katalog (CMS disk); nikakvi spoljni linkovi se ne učitavaju (nema SSRF).
- Bez prijave, jer Instagram mora da preuzme link. Sadržaj je isti kao javni katalog.

## Crtanje (Imagick, GD kao rezerva)
- Pozadina i staklene površine iz Cobalt tokena (`ald1n-tokens.css`), gradijent naslova, kartica fotografije sa zaobljenjem, traka specifikacija, ikone Instagram i TikTok.
- Font: Segoe UI se ne sme kopirati na server. Koristi se otvoreni font (Inter, SIL OFL) u `resources/fonts/` sa fajlom licence. Izgled slova će se malo razlikovati od dosadašnjih primera.
- Logotipi brendova su unapred rasterizovani PNG (Simple Icons, CC0) u `resources/ig/logos/`. AP znak je `assets/brand/ap-logo-emblem.png`.
- EXIF orijentacija se primenjuje automatski. Ručna rotacija i lista poster-artikala idu u konfiguraciju (`config/ig_slides.php`) dok se ne odluči da li dobijaju polje u bazi.
- Tip uređaja (OFFICE, GAMING, WORKSTATION, KOMPONENTA, PUNJAČ, PERIFERIJA) dolazi iz `product_type`. Pre kodiranja se proveravaju stvarne vrednosti i pravi tabela preslikavanja.

## Koraci
1. **Izviđanje (oko 1 sat):** model proizvoda, tipovi, gde stoje fotografije, kako izgledaju postojeći feed i testovi. Rezultat je tabela polja i spisak vrednosti tipova.
2. **Jezgro crtanja (3 do 4 sata):** servis koji iz artikla pravi naslovni i obične slajdove. Test sa uporednim snimcima za laptop, punjač, RAM i gaming desktop.
3. **Ruta, keš, zaštita (1 do 2 sata):** kontroler, throttle, brava, čišćenje keša, Artisan komanda za zagrevanje (`ig:slides {sku}`), polje `ig_slajdovi` u feedu.
4. **Testovi (1 do 2 sata):** 404 za artikal bez lagera, loš `n`, loša šifra; JPEG tip i dimenzije 1080x1350; keš se obnavlja pri promeni cene; bez putanje iz zahteva. Pokretanje na CI sa MariaDB-om.
5. **Pregled i PR (1 sat):** draft PR, CHANGELOG, beleška u `docs/operations`, pregled koda i bezbednosni pregled, bez objave.
6. **Puštanje na server:** po pravilima AGENTS.md (jedan skript u `incoming/`, bez `python3`, bez process substitution, `bash -n` pre isporuke). Vlasnik pokreće komandu, javne adrese se proveravaju posle.
7. **Lokalna skripta:** `instagram_publish.py` čita `ig_slajdovi` iz feeda umesto `IG_MEDIA_BASE_URL`; stari folder `public_html/ig-media` se briše tek uz vlasnikovo izričito "da".

Ukupno oko 8 do 11 sati rada u više sesija.

## Šta nije poznato i proverava se pre objave prvog artikla
- Da li Cloudflare propušta Meta preuzimače na `cms.ald1n.com`. Provera spolja sa korisničkim agentima `facebookexternalhit` i `meta-externalagent`. Ako blokira, slajdovi idu preko `ald1n.com` (to već radi, proveren 200).
- Da li je Imagick na serveru dovoljno nov za zamućenje i tekst sa TTF fontom; probna slika pre punog razvoja.
- Opterećenje: crtanje jednog naslovnog slajda treba da traje do 2 sekunde, a Meta preuzima slike pri objavi. Meri se na serveru.
- Da li poster-artikli i ručne rotacije treba da dobiju polje u administraciji ili ostaju u konfiguraciji.

## Gotovo je kada
Za bilo koji artikal na lageru adresa `/ig/{sku}/1.jpg` vraća ispravan naslovni slajd, `instagram_publish.py --publish` objavljuje carousel bez ijednog ručnog otpremanja, testovi prolaze na CI, a vlasnik je pregledao izgled na primerima.
