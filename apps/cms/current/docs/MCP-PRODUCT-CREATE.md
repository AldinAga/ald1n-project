# MCP: kreiranje artikala (faza 4)

Dva alata za pisanje, samo za SuperAdministratora, sa istim pravilima kao ostali alati za pisanje: token sa sposobnošću `mcp:write`, `MCP_WRITE_ENABLED=true`, dvostepena potvrda i zajednička dnevna kapa (200 potvrđenih poziva). Svaki potvrđeni poziv troši jedan upis iz kape.

## Kako AI treba da radi

1. `catalog_search` po nazivu, modelu i SKU. Ako artikal već postoji, ne kreirati novi.
2. `product_create` bez `confirm_token`. Odgovor je pregled i `confirm_token`, ništa nije izmijenjeno. Pregled u `will_create` navodi šta potvrda kreira: `novi brend: X`, `nova serija: Y`, `nova kategorija (tip artikla): Z`, ili `postojeći brend: X`. U `warnings` piše hoće li artikal biti aktivan ili nacrt i zašto.
3. Pokazati pregled vlasniku, pa ponoviti isti poziv sa istim argumentima i `confirm_token`. Token važi 5 minuta, jednokratan je i vezan za tačne argumente (uključujući slike).
4. Ako odgovor potvrde izostane, prije ponavljanja provjeriti `catalog_search`: bez zadanog `sku` ponovljeni poziv kreira drugi artikal.

Argumenti `product_create`: `name`, `brand`, `product_type`, `price_amount`, `price_currency` (RSD ili EUR) i `description` su obavezni. Opciono: `sku`, `product_line`, `model`, `stock_quantity` (default 0), `specifications` (objekat naziv polja: vrijednost) i `images`.

## Brend, serija i tip

Nazivi se porede bez razlike velikih i malih slova, dijakritika, razmaka i interpunkcije, pa su `HP`, `Hp` i `H.P.` isti brend. Postojeći zapis se koristi, a nepostojeći se kreira kroz iste servise kao admin (`BrandManagerService`, `CatalogDictionaryManagerService`), sve u jednoj transakciji sa artiklom. Tip artikla dobija automatsku sistemsku kategoriju. Postojeći brend ili serija se povezuju sa tipom ako veza ne postoji. Neaktivan zapis se ne koristi i ne duplira: alat traži da se aktivira u administraciji.

Specifikacije se preslikavaju na polja koja tip već ima (po nazivu ili slug-u). Polje koje tip nema se odbija sa spiskom dostupnih. Novi tip nema polja, pa uz njega `specifications` nije dozvoljen. Polja za diskove nisu podržana kroz MCP. Stanje (novo ili korišteno) nema posebnu kolonu: zadaje se kao specifikacija `Stanje` ako tip ima to polje, inače u opisu.

## Status i vidljivost

Artikal nastaje kao aktivan samo kad ima lager veći od nule, bar jednu sliku, cijenu veću od nule, sve obavezne specifikacije tipa i minimalnu kompletnost tipa. Inače nastaje kao nacrt (nije javno vidljiv), a razlozi su u pregledu. Pravila kataloga i feeda se ne mijenjaju. Nacrt se kasnije aktivira alatom `set_product_status`. Obavještenja o novom artiklu se pripremaju samo uz 
otify: true (default alse); status (draft ili ctive) zadaje da li artikal nastaje kao nacrt. Vidi docs/MCP-PRODUCT-EDIT.md.

## SKU

Bez `sku` šifru generiše CMS (npr. `HP-000123`). Zadani `sku` se pretvara u velika slova (dozvoljeno: `A-Z 0-9 . _ / -`). Identičan SKU, bez razlike velikih i malih slova, se odbija i greška navodi postojeći artikal. Sličan naziv je dozvoljen.

## Slike

Slika je objekat sa tačno jednim od `base64` ili `url`, plus opcioni `alt`. CMS nema posebno polje za alt: tekst se koristi samo za ime fajla.

- do 10 slika po artiklu, svaka do 5 MB nakon dekodiranja, samo JPEG, PNG i WebP; MIME i dimenzije (najviše 8000 x 8000) se provjeravaju iz bajtova, ne iz imena ni ekstenzije;
- prva slika je glavna; slike idu kroz isti `ProductImageService` kao u adminu (uklanjanje metapodataka, webp varijante, potpisane putanje);
- Slika koja prelazi ograničenje se sama smanji na 1600 px (JPEG), vidi docs/MCP-PRODUCT-EDIT.md; ipak je bolje smanjiti je prije slanja; zbir base64 slika u jednom pozivu je ograničen na 5 MB nakon dekodiranja (`MCP_IMAGE_CALL_MAX_BYTES`), jer tijelo zahtjeva ograničava PHP `post_max_size` na serveru (Laravel ga ne može podići za jednu rutu), a poziv se šalje dvaput (pregled i potvrda). Veće serije slati kroz `product_images_add`, nekoliko slika po pozivu;
- `product_images_add` (`product_id`, `images`) dodaje slike postojećem artiklu; postojeće se računaju u limit od 10, a status artikla se ne mijenja.

URL preuzimanje: samo `https` na portu 443, bez korisničkih podataka u URL-u, bez internih, loopback, privatnih, link-local i rezervisanih adresa (uključujući IPv4-mapirane, NAT64 i 6to4 oblike), sa provjerom svake adrese iz DNS-a i vezivanjem veze za provjerenu adresu. Preusmjeravanja se prate ručno (najviše 3) uz novu provjeru svakog koraka. Ograničenje veličine, rok od 8 sekundi (`MCP_IMAGE_FETCH_TIMEOUT`), bez kolačića i zaglavlja za prijavu. Pregled samo provjerava URL, a preuzimanje je tek pri potvrdi; ako ne uspije, ništa se ne kreira. Greške i dnevnik nikad ne sadrže URL ni base64, samo naziv hosta.

## Napomene o ograničenjima

- Preuzimanje slike sa URL-a prekida se čim tijelo pređe 5 MB, a cijeli poziv ima rok od 30 sekundi. Privremeni fajlovi stariji od sat vremena se brišu.
- Postojeći brend se ne mijenja: dodaje se samo veza sa tipom (i serijom).
- Cijena zaokružena na dvije decimale mora biti najmanje 0,01, inače artikal nastaje kao nacrt.
- Za novi tip pregled navodi i sistemsku kategoriju koja se vezuje ili reaktivira.

## Revizija

Svaki kreirani brend (`catalog.brand.created`), serija (`catalog.line.created`), tip (`catalog.dictionary.created`), artikal (`product.created`) i skup slika (`product.images.uploaded`) ostavlja audit zapis kanala `mcp`, uz zapis poziva alata (`mcp.tool_call`).
