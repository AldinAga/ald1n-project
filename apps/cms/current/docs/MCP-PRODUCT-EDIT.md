# MCP: izmjena postojećih artikala

Četiri alata za pisanje uz postojeće `product_create`, `product_images_add` i `set_product_status`. Važe ista pravila kao za sve alate za pisanje: samo SuperAdministrator, token sa sposobnošću `mcp:write`, `MCP_WRITE_ENABLED=true`, dvostepena potvrda (pregled pa `confirm_token`, važi 5 minuta, jednokratan, vezan za tačne argumente), zajednička dnevna kapa od 200 potvrđenih poziva i audit zapis kanala `mcp` sa nazivom alata. Pregled nikad ništa ne mijenja.

## Zastarjela izmjena (version)

`product_update`, `product_specifications_set` i `product_archive` traže `version`: to je `updated_at` artikla u sekundama, `catalog_get` ga vraća kao `version`. Ako je artikal u međuvremenu izmijenjen, alat vraća grešku 409, i pri pregledu i pri potvrdi. Slike (`product_images_manage`) se adresiraju po id-u slike, pa nemaju `version`.

## catalog_get i catalog_search

`catalog_get` vraća `version` i `specification_fields`: sva aktivna polja tipa artikla, popunjena i prazna, sa `data_type`, `unit`, `required`, `value`, `allowed_values` (ponuđene vrijednosti za izbor, odvojene sa ` | `), `calculated` (izvedeno polje, ne zadaje se ručno), `depends_on` i `disks` (redovi diskova). `catalog_search` sa `status: "archived"` vraća arhivirane artikle; `catalog_get` ih takođe vidi.

## product_update

`product_id`, `version` i bar jedno od: `name`, `description`, `model`, `brand`, `product_line`, `product_type`, `sku`, `ean`, `supplier_code`, `low_stock_threshold`. Mijenjaju se samo poslata polja; pregled vraća staro i novo po polju. Brend, serija i tip se biraju kao u `product_create` (postojeći ili novi, pregled to navodi). Promjena brenda bez nove serije uklanja seriju. Promjena tipa prebacuje kategoriju na kategoriju novog tipa i briše vrijednosti polja koja novi tip nema (pregled ih navodi). Naziv se postavlja ručno i regeneriše se slug. Cijena, lager i status se mijenjaju postojećim alatima. Prazan tekst se ignoriše: polje se ovim alatom ne može obrisati.

Alat ne koristi `ProductAdminService::update` jer web forma pri snimanju upisuje zadane vrijednosti i ponovo upisuje sve specifikacije.

## product_specifications_set

`product_id`, `version`, `specifications` (objekat naziv polja: vrijednost; `null` briše polje). Mijenjaju se samo poslata polja, ostala ostaju netaknuta (zadane vrijednosti tipa se ne primjenjuju, postojeći opis detalja polja se čuva). Provjere su iste kao pri kreiranju: broj, cijeli broj, true/false, raspon, ponuđene vrijednosti. Za polje sa ponuđenim izborom pogrešna vrijednost vraća spisak dozvoljenih. Zavisna polja se provjeravaju prema roditeljskom polju.

Diskovi: polje `Tip diska` prima tekst (`"NVMe SSD 512 GB + HDD 1 TB"`), objekat ili niz objekata `{"type": "NVMe SSD", "capacity_gb": 512, "display_unit": "GB"}` (najviše 8). Alat upisuje tekst i redove diskova i računa polje `Ukupan kapacitet diskova` iz redova, kao admin (512 GB daje ukupno 512, a 512 GB + 1 TB daje 1536). Izvedeno polje se ne zadaje ručno. `null` na polju diskova briše i izvedeno ukupno.

## product_images_manage

`product_id`, `action` i:

- `set_primary` sa `image_id`: slika postaje glavna;
- `order` sa `image_ids`: tačna lista svih id-eva slika artikla u željenom redoslijedu; glavna slika uvijek ostaje prva (pregled prikazuje stvarni rezultat);
- `delete` sa `image_id`: briše zapis, fajl i izvedene verzije nepovratno; zadnja slika aktivnog artikla se ne briše, a ako se briše glavna, sljedeća postaje glavna; legacy slike se ne brišu;
- `rename` sa `image_id` i `alt`: CMS nema polje alt, pa tekst postaje ime fajla.

## product_archive

`product_id`, `version`. Arhivira artikal (status `archived`, nije javno vidljiv, istorija i podaci ostaju).

Trajno brisanje: `permanent: true` uz `confirm` koji je tačno jednak SKU artikla; `confirm` se šalje u oba poziva (pregled i potvrda). Radi samo kad artikal nema narudžbi, ulaza robe, popisa lagera ni kretanja lagera osim početnog (ista pravila kao web). Pregled navodi šta se briše: artikal, slike (i fajlovi) i vrijednosti specifikacija. Brisanje je nepovratno. Vraćanje iz arhive se radi u administraciji.

## notify i status

`product_create` ima `status` (`draft` ili `active`; bez njega je artikal aktivan kad je spreman, inače nacrt) i `notify` (default `false`). `set_product_status` ima `notify` (default `false`). Aktivacija šalje push i e-mail obavještenja o novom artiklu samo uz `notify: true`; sa `false` je `announcement_count` uvijek 0. Pregled navodi hoće li se obavještenja slati i kome: broj korisnika sa uključenim push obavještenjima i je li e-mail uključen u postavkama (`product_email_new_items_enabled`) uz broj aktivnih korisnika sa e-mail adresom. Web forma se ne mijenja i obavještava kao i do sada.

## Slike

Slika koja prelazi ograničenje (preko 5 MB ili preko 8000 px po strani) se više ne odbija: server je smanji na 1600 px duže strane kao JPEG, a pregled kaže šta je smanjeno (`smanjeno`). Granice ulaza: do 20 MB i do 12000 px po strani; veće se odbija. Ostala pravila ostaju: tip iz bajtova, SSRF zaštita za URL, rok preuzimanja, i zbir base64 slika u jednom pozivu (`MCP_IMAGE_CALL_MAX_BYTES`, default 5 MB), pa se veći ulazi šalju kao URL.

## Nije urađeno

- `image_upload_url` (jednokratni upload): traži novu rutu i tabelu za tokene, što ne spada u ovu izmjenu bez migracije.
- Vrijednost `Windows 11 Pro` bez verzije za polje Operativni sistem: ponuđene vrijednosti su šifarnik u bazi (`specification_options`), ne kod. Da bi se dodala, treba dodati opciju u administraciji kataloga (ili migracijom podataka). Alat prima samo vrijednosti iz šifarnika i u grešci navodi koje su.
- Vraćanje iz arhive kroz MCP i brisanje polja praznim tekstom u `product_update`.
