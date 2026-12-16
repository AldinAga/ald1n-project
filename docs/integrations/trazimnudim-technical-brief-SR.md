# Automatsko objavljivanje oglasa na trazimnudim.com: tehnički brief

Autor: Ald1n <https://ald1n.com>

Ovaj dokument šaljemo kolegi koji drži trazimnudim.com. Cilj je da se oglasi sa našeg sajta pojavljuju na vašem bez ručnog prepisivanja. Dio o našem sistemu opisuje ono što već radi. Dio o vašem API-ju je predlog i čeka vaš odgovor.

## 1. Šta želimo postići

Objavljujemo pod jednim vlasničkim nalogom na trazimnudim.com. Kad u našem CMS-u dodamo artikal, oglas treba da nastane sam. Kad artikal izmijenimo, oglas se ažurira. Kad ga skinemo ili se rasproda, oglas nestaje.

U podešavanjima CMS-a dodajemo opciju "Sinhronizuj sve artikle koji još nisu objavljeni", za prvo punjenje i za popravak ako nešto zapne.

Ne treba nam novi nalog ni poseban partnerski režim. Treba nam način da isti nalog koristimo preko API-ja.

## 2. Kako je rađen naš CMS

- Laravel 13, PHP, MariaDB.
- REST API na `/api/v1`. Prijava ide preko `POST /api/v1/auth/token`, a tokeni su Laravel Sanctum tokeni po korisniku. Token važi 30 dana i nosi samo ona ovlašćenja koja korisnik ima.
- Upravljanje katalogom ide preko `/api/v1/admin/catalog/...` i traži dozvolu za upravljanje artiklima. Slike artikla imaju svoje rute, uz dozvolu za upravljanje slikama.
- Slike u CMS-u: do 20 po artiklu, do 10 MB svaka, formati JPEG, PNG i WebP.

Polja artikla koja imamo i koja možemo poslati:

| Polje | Značenje |
|---|---|
| `sku` | Naša jedinstvena šifra, stabilna kroz život artikla |
| `naziv` | Naziv artikla |
| `brend` | Proizvođač (brend) |
| serija | Serija (linija) unutar brenda. Postoji u CMS-u, ali još nije u feedu |
| model | Naziv modela. Postoji u CMS-u, ali još nije u feedu |
| tip | Tip proizvoda. Postoji u CMS-u, ali još nije u feedu |
| `kategorija` | Prva aktivna kategorija artikla |
| `cena`, `valuta`, `cena_rsd` | Cijena u valuti artikla i preračunata u dinare |
| `kolicina` | Količina na lageru |
| `opis` | Opis kao običan tekst, najviše 5000 znakova |
| `specifikacije` | Objekat naziv polja i vrijednost (na primjer "Stanje uredjaja") |
| `slike`, `slike_webp` | Adrese fotografija u originalu i u WebP prikazu |

## 3. Postojeći izlazni feed

Već imamo feed napravljen za vas: `GET /feed/trazimnudim.json` na adresi našeg sajta.

Autentikacija: zaglavlje `Authorization: Bearer <token>`. Mi čuvamo samo SHA-256 otisak tokena, ne sam token. Bez ispravnog tokena odgovor je 401. Ako token nije podešen ili je prodavnica isključena, odgovor je 404 i ništa se ne otkriva.

Ograničenja: 20 zahtjeva u minuti po IP adresi. Najviše 500 artikala. Ako ih je više, feed vraća 503 (`feed_too_large`), nikad skraćenu listu, jer bi skraćena lista značila "skini oglase".

Feed sadrži samo artikle koji su javno vidljivi u našoj prodavnici, imaju cijenu veću od nule, imaju lager i bar jednu fotografiju. Nema nabavnih cijena, provizija ni podataka o ljudima.

Struktura odgovora:

```json
{
  "verzija": 1,
  "generisano": "2026-12-16T10:00:00+00:00",
  "ukupno": 1,
  "artikli": [
    {
      "sku": "ABC-123",
      "naziv": "Primjer artikla",
      "brend": "Brend",
      "kategorija": "Kategorija",
      "stanje": "Novo",
      "cena": 120.0,
      "valuta": "EUR",
      "cena_rsd": 14100,
      "na_lageru": true,
      "kolicina": 3,
      "opis": "Običan tekst bez markup-a.",
      "specifikacije": { "Stanje uredjaja": "Novo" },
      "slike": ["https://nas-sajt.example/katalog/slika/101"],
      "slike_webp": ["https://nas-sajt.example/katalog/slika/101?r=display"],
      "url": "https://nas-sajt.example/katalog/primjer-artikla",
      "azurirano": "2026-12-15T18:30:00+00:00",
      "ig_slajdovi": ["https://nas-sajt.example/ig/ABC-123/1.jpg"]
    }
  ]
}
```

Adrese u primjeru su ilustracija. `cena_rsd` može biti prazno ako kurs nije dostupan.

Polje `ig_slajdovi` sadrži javne slike veličine 1080x1350 piksela (JPEG), do 10 po artiklu: gotovi slajdovi sa fotografijom, nazivom i cijenom. Dostupne su bez tokena, na adresi `/ig/{sku}/{n}.jpg`. Ako ih želite koristiti kao naslovnu sliku oglasa, već su spremne. Polje je prazno ako artikal nema slajdova.

Taj feed je za čitanje. Za pisanje na vaš sajt nam treba ono što slijedi.

## 4. Šta tražimo od vas

1. Token za API (ili način da ga sami napravimo u vlasničkom nalogu), vezan za vlasnički nalog, sa pravom samo na oglase tog naloga.
2. Tri radnje: kreiranje, izmjena i skidanje oglasa. Skidanje bi nam najviše odgovaralo kao arhiviranje, da se oglas može vratiti.
3. Spisak polja koja vaša forma traži, sa obaveznim i opcionim, i dozvoljenim vrijednostima.
4. Kategorije: spisak sa identifikatorima. Mi pravimo mapu naše kategorije u vašu kategoriju, pa trebamo stabilne ID-eve ili slug-ove.
5. Uslovi: dozvoljene vrijednosti za stanje (novo, polovno i slično) i način na koji ih šaljemo.
6. Limiti: najveći broj oglasa na nalogu, najveći broj slika po oglasu, dozvoljeni formati i veličina slike, najveća dužina naslova i opisa, i limit zahtjeva u minuti.
7. Slike: da li prihvatate adresu slike (mi bismo poslali javnu adresu, vi je preuzmete), ili direktan upload. Preferiramo adresu.
8. Idempotentnost: da oglas možemo da nađemo po našem `externalId`, a to je naš SKU. Isti zahtjev poslat dvaput ne smije napraviti dva oglasa.
9. Da li se oglasi automatski gase nakon roka (isteku), i kako ih produžavamo preko API-ja.
10. Okruženje za probu (sandbox) ili test nalog, da ne probamo na živim oglasima.

## 5. Predloženi ugovor

Ovo je naš predlog. Ako vam odgovara drugačije, prilagodićemo se.

Zaglavlja na svakom zahtjevu: `Authorization: Bearer <token>`, `Content-Type: application/json`.

Kreiranje ili izmjena (isti poziv, po `externalId`):

```
PUT /api/v1/ads/{externalId}
```

Zahtjev:

```json
{
  "externalId": "ABC-123",
  "title": "Primjer artikla",
  "description": "Običan tekst.",
  "categoryId": 123,
  "condition": "new",
  "price": 120.0,
  "currency": "EUR",
  "quantity": 3,
  "brand": "Brend",
  "attributes": { "Stanje uredjaja": "Novo" },
  "images": [
    "https://nas-sajt.example/ig/ABC-123/1.jpg"
  ],
  "sourceUrl": "https://nas-sajt.example/katalog/primjer-artikla"
}
```

Odgovor (201 pri kreiranju, 200 pri izmjeni):

```json
{
  "id": "98765",
  "externalId": "ABC-123",
  "status": "active",
  "url": "https://trazimnudim.example/oglas/98765",
  "updatedAt": "2026-12-16T10:00:03+00:00"
}
```

Skidanje:

```
DELETE /api/v1/ads/{externalId}
```

Odgovor 200 sa `"status": "removed"`, ili 404 ako oglas ne postoji. Naš klijent 404 pri skidanju tretira kao uspjeh.

Greške tražimo u jednom obliku: HTTP kod i JSON sa poljima `error` (kratka šifra) i `message`. Za nevažeća polja polje `fields` sa nazivom polja i razlogom. Za previše zahtjeva kod 429 i zaglavlje `Retry-After`.

Šta mi nudimo zauzvrat:

- Pouzdan SKU kao `externalId` za svaki artikal. SKU se ne mijenja dok artikal postoji.
- Slike unaprijed pripremljene u dimenzijama 1080x1350 (`ig_slajdovi`) i originalne fotografije, na javnim adresama koje vi samo preuzmete.
- Poštujemo vaše limite zahtjeva: šaljemo redom, sa pauzom, sa ponovnim pokušajem poslije 429 ili 5xx.
- Skidamo oglas čim artikal nestane sa lagera ili iz javnog kataloga.
- Link nazad na naš sajt u oglasu (`sourceUrl`), ako vaša forma to dozvoljava.

## 6. Bezbjednost

- Token ne šaljite mailom u čistom tekstu. Predajte ga kroz vaš siguran kanal (menadžer lozinki, dijeljenje sa istekom ili poruka koja se briše poslije čitanja). Ako takvog kanala nemate, dogovorićemo jedan.
- Mi token čuvamo samo na serveru, u konfiguraciji koja nije u repozitorijumu, i nikad u logovima.
- Token da vrijedi samo za vlasnički nalog i samo za oglase. Najbolje sa rokom trajanja, uz mogućnost opoziva i zamjene bez prekida rada.
- Sve ide preko HTTPS-a.
- Ako sumnjamo da je token procurio, javljamo odmah i tražimo zamjenu. Isto tražimo i od vas.
- Naš feed ne sadrži nabavne cijene, provizije ni lične podatke. Isto očekujemo i na vašoj strani: u zahtjevima šaljemo samo ono što je već javno na našem sajtu.

## 7. Šta je pretpostavka

Sve u odjeljcima 2 i 3 postoji u našem kodu. Odjeljak 4 su pitanja za vas. Odjeljak 5 je izmišljen predlog, bez ičega što znamo o vašem sistemu: putanje, nazivi polja, oblik greške i `externalId` su naša pretpostavka. Opcija u podešavanjima CMS-a i automatsko slanje pri dodavanju artikla još nisu napravljeni. Rade tek kad dobijemo vaš odgovor, jer cijeli oblik zavisi od njega.

## 8. Šta nam treba od vas

Odgovor na tačke iz odjeljka 4, makar i kratak, i token po dogovorenom kanalu. Kad to dobijemo, sklapamo vezu i prvo je probamo na jednom artiklu.
