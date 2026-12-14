# Plan: MCP server za CMS (upravljanje CMS-om preko AI-ja)

Autor: Ald1n <https://ald1n.com>. Stanje: plan i izviđanje, kod nije pisan, ništa nije postavljeno. Datum izviđanja: 13.12.2026, grana `main`.

## Cilj
Vlasnik želi da kompletnim CMS-om može upravljati preko AI asistenta (Claude i slični klijenti). Asistent treba da čita artikle, narudžbe, zalihe, provizije i izvještaje, a kasnije i da mijenja podatke. Sve to uz iste dozvole koje ima korisnik čijim tokenom radi.

## Šta CMS već ima (izviđanje)
- Javni API je `routes/api.php`, prefiks `/api/v1`, oko 270 ruta. OpenAPI opis ima 229 putanja i postoji u tri identične kopije.
- Prijava: `POST /api/v1/auth/token` (lozinka, ograničenje 10 po minuti po IP-u i 5 po minuti po prijavi), `POST /api/v1/auth/google`, ponovni ulazak preko restore kredencijala (passkey).
- Tokeni su Sanctum, važe 30 dana. Administrator i SuperAdministrator dobijaju sposobnosti `['*']`. Ostali korisnici dobijaju spisak dozvola svoje grupe. Kupac dobija prazan spisak i ionako ne smije na API.
- Dozvole: ruta nosi `permission:<naziv>`. `RequirePermission` provjerava i Gate i `tokenCan`. Zato token izdat sa užim spiskom sposobnosti zaista ima uže pravo. Danas ga niko ne izdaje; mobilna aplikacija uvijek dobija pun spisak korisnika.
- `Gate::before` daje administratoru i SuperAdministratoru sve dozvole osim onih koje su izričito samo za SuperAdministratora (SMTP, rezervne kopije, automatizacija, globalne novčane postavke).
- Ograničenja zahtjeva: `admin-write` 60 po minuti po korisniku, `exports` 5 po minuti i 40 na sat, `uploads` 10 po minuti, `api-sensitive` 5 po minuti, `orders` 10 po minuti i 100 na sat. Dnevnog ograničenja pisanja nema.
- Audit: `AuditLogger` upisuje radnju, korisnika, staru i novu vrijednost, IP i user agent. Tabela `audit_logs` nema kolonu za izvor radnje. Oznaka `ai` može ići u `metadata_json` bez migracije.
- Greške API-ja imaju jedinstven oblik (`ApiErrorResponse`) i `request_id`.

## Šta admin web radi, a API ne nudi
Zaključak je po nazivu kontrolera, ne po svakoj akciji. Prije faze 2 treba uraditi tačan spisak ruta.
- Uvoz artikala (`ProductImportController`) i status artikla (`ProductStatusController`).
- Izvještaj prodaje po podagentima (`SubagentSalesReportController`).
- Javni pravni tekstovi, javne postavke trgovca i pristup javnim narudžbama.
- SMTP postavke i postavke izgleda sajta (izgled ima API, SMTP nema).
SMTP i ostale postavke samo za SuperAdministratora ne ulaze u MCP ni u jednoj fazi.

## Dvije arhitekture

### (a) Tanak sloj nad postojećim API-jem (preporuka)
MCP server ne zna ništa o bazi. Svaki alat je jedan ili dva poziva postojećih ruta sa tokenom korisnika. Prednosti:
- Iste dozvole, ista ograničenja, isti audit i isti `request_id` kao mobilna aplikacija.
- Svaka ispravka sigurnosti u API-ju automatski važi i za MCP.
- Šeme alata mogu da se izvedu iz OpenAPI opisa.

### (b) Direktan pristup bazi (odbačeno)
- Zaobilazi dozvole, tenant ograničenja (`OrderAccessService`, `applyManagedScope`) i pravila poslovnih servisa (provizije, garancije, zalihe, kursne liste).
- Piše u tabele mimo transakcija i mimo audita, pa novac i zalihe mogu da se raziđu.
- Zahtijeva vezu na bazu sa računara vlasnika, što host ne dozvoljava i ne treba da dozvoli.
- Svaka promjena šeme lomi alate. Nema nijedne prednosti koja se ne može dobiti preko API-ja.

## Hosting: gdje živi MCP server
Host je cPanel zajednički server. Dugotrajan proces nije moguć. Specifikacija MCP-a (Streamable HTTP, verzija 2025-06-18) ne traži SSE: server na zahtjev smije da vrati običan JSON, a GET na istu adresu smije da vrati 405. Zahtijeva provjeru zaglavlja `Origin` i autentifikaciju.

Opcija 1, lokalni stdio server na računaru vlasnika (preporuka za fazu 1):
- Mali Node ili PHP proces koji klijent pokreće sam i koji zove HTTPS API. Token stoji u lokalnoj konfiguraciji klijenta.
- Ništa se ne mijenja na hostu, nema novog javnog ulaza, nema instalatera.
- Radi samo sa računara na kojem je podešen.

Opcija 2, krajnja tačka `/mcp` u samom Laravelu:
- Bez procesa u pozadini, jedan POST po poruci, odgovor je JSON. Radi i sa telefona i iz web klijenata.
- Traži novi kontroler, rutu, provjeru `Origin`, sopstveni limiter i novu sigurnosnu površinu na javnom domenu. Ide kroz instalater i vlasnikov SSH korak.
- Novi composer paket ne dolazi u obzir bez pregleda: na hostu se composer ne pokreće, a `vendor` je zaključan. Ručno napisan JSON-RPC sloj (inicijalizacija, spisak alata, poziv alata) je mali, ali je naš kod koji treba testirati.

Preporuka: fazu 1 i 2 raditi kao stdio server (opcija 1), pa tek kad vlasnik potvrdi da traži pristup sa telefona ili iz Claude weba, graditi `/mcp` (opcija 2) koristeći isti skup alata.

## Alati po domenama
Imena su radna. Svaki alat mapira na postojeću rutu.

Faza 1, samo čitanje (10 alata):
1. `catalog_search`: pretraga artikala (`GET /admin/catalog/products`).
2. `catalog_get`: jedan artikal sa slikama i specifikacijama.
3. `orders_list`: lista narudžbi sa filterima (`GET /admin/orders`).
4. `orders_get`: jedna narudžba, plaćanja, isporuka, dokumenti.
5. `customers_list`: kupci i korisnici portala (`GET /admin/customer-portal`).
6. `inventory_list`: zalihe i `stock_movements` (`GET /admin/inventory`, `/admin/stock-movements`).
7. `commissions_list`: provizije sa statusima (`GET /admin/commissions`).
8. `reports_management`: upravljački izvještaj (`GET /admin/reports/management`).
9. `receivables_list`: potraživanja (`GET /admin/receivables`).
10. `audit_events_list`: revizija (`GET /admin/audit-events`), samo za one koji imaju `security.view`.

Faza 2, pisanje artikala i zaliha (uz potvrdu):
- `catalog_update`, `catalog_create`, `catalog_archive`, `catalog_name_preview`, `catalog_bulk_preview` pa `catalog_bulk_execute`.
- `stock_adjust`, `inventory_receipt`, `inventory_count`.
- Trajno brisanje artikla (`purge`, `total-purge`) se ne izlaže.

Faza 3, narudžbe i uplate (uz potvrdu):
- `orders_status`, `orders_accept`, `orders_deadlines`, `orders_internal_note`.
- `payments_record`, `payments_verify`, `payments_reject`, `payments_void`.
- `commissions_transition`, `commissions_reverse`, `commissions_bulk_pay`.
- Ne izlaže se: izmjena kursa, bankovni računi, korisnici i grupe, rezervne kopije, automatizacija, trajno čišćenje narudžbi (`purge`), povlačenje naloga.

Postavke (`system-settings`, `settings/modules`) ostaju van MCP-a u svim fazama, osim čitanja modula u fazi 1 ako vlasnik to traži.

## Sigurnosni model
1. Poseban token po korisniku i po klijentu, sa nazivom koji počinje sa `mcp:`. Izdaje se u administraciji, ne preko lozinke u klijentu. Sposobnosti su izričit spisak (faza 1 samo `*.view`, `reports.view`, `stock.view`), nikad `*`.
2. Isti korisnik, ista uloga, iste dozvole. Alat koji korisnik ne smije da koristi vraća 403 iz API-ja.
3. Rok trajanja tokena je kraći od mobilnog (predlog 7 dana, obnovljivo) i može da se opozove u listi sesija (`/me/sessions`).
4. MCP server nikad ne vraća tajne: nema alata koji čita `.env`, SMTP lozinku, tokene, bankovne podatke za plaćanje ili kodove. Odgovori API-ja koji ih ne sadrže ostaju takvi. Prije faze 1 treba proći kroz odgovore deset alata i potvrditi da u njima nema tajni.
5. Destruktivne i novčane akcije rade u dva koraka: alat prvo vraća pregled posljedica i jednokratnu potvrdu, a tek drugi poziv sa tom potvrdom izvršava. Potvrda važi 5 minuta, vezana je za token i za tačno te parametre. Isti obrazac već postoji u adminu (pregled povlačenja naloga, pregled grupne izmjene artikala).
6. Svaki upis nosi oznaku `ai` u `metadata_json` zapisa audita, uz naziv tokena. Postojeća zaglavlja zahtjeva nose oznaku klijenta; oznaku postavlja MCP sloj, a CMS je prihvata samo od tokena sa nazivom `mcp:`. Kolona u bazi (`channel`) bi bila čistija, ali je migracija na živoj tabeli i traži MariaDB pravila iz AGENTS.md. Odluka u fazi 2.
7. Ograničenja: čitanje do 60 po minuti po tokenu, pisanje do 10 po minuti, dnevna kapa pisanja (predlog 200 po tokenu) kao novi limiter. Kad se kapa potroši, alati za pisanje vraćaju jasnu grešku do sutra.
8. Ograničenje po ulozi: faza 1 i 2 samo uloge koje već imaju te dozvole; faza 3 predlog je samo SuperAdministrator.
9. Provjera ruta bez `permission:` middleware-a. Neke admin rute (npr. kuriri) provjeru rade unutar kontrolera. Prije izlaganja svake rute alatom provjeriti da joj kontroler zaista provjerava ulogu, jer ograničenje tokena po sposobnostima ne važi tamo.
10. Prekidač: postavka `mcp_enabled` (podrazumijevano isključena) i brz način da se svi `mcp:` tokeni opozovu jednom komandom.
11. Zapis svakog poziva alata (naziv, parametri bez osjetljivih polja, rezultat, trajanje) u poseban dnevnik na računaru vlasnika za stdio varijantu.

## Faze i procjena veličine
Procjene su okvirne i važe za jednu osobu.
- F0, priprema (1 do 2 dana): tačan spisak ruta po domenama, pregled odgovora deset alata na tajne, odluka gdje ide oznaka `ai`, izdavanje tokena sa užim sposobnostima u administraciji.
- F1, samo čitanje, 10 alata (3 do 4 dana): stdio server, konfiguracija za Claude, testovi protiv OpenAPI opisa, tabela "alat, ruta, dozvola".
- F2, pisanje artikala i zaliha (4 do 5 dana): dvostepena potvrda, oznaka `ai`, dnevna kapa, testovi odbijanja bez potvrde.
- F3, narudžbe i uplate (5 do 7 dana): samo SuperAdministrator, pregled posljedica prije svake novčane akcije, ručna provjera na probnoj narudžbi.
- F4, opcionalno, `/mcp` u Laravelu (4 do 6 dana, uključujući instalater).
Nijedna faza ne dira mobilnu aplikaciju. API se ne mijenja osim novog limitera, naziva tokena i oznake u auditu, a to su male CMS izmjene koje idu kroz uobičajen instalater.

## Rizici
- Pogrešna izmjena preko AI-ja: ublažava dvostepena potvrda, kapa pisanja i audit sa oznakom `ai`. Ostaje rizik da korisnik potvrdi bez čitanja.
- Prekomjerna prava tokena ako se izda `*`. Mjera: administracija ne smije da izda `mcp:` token sa `*`.
- Ruta bez provjere dozvole unutar kontrolera (tačka 9).
- Curenje tokena iz lokalne konfiguracije klijenta. Mjera: kratak rok i opoziv.
- Odgovori sa ličnim podacima kupaca idu trećoj strani (dobavljaču AI modela). Ovo je pitanje privatnosti i politike privatnosti, ne samo tehnike.
- Nova javna površina `/mcp` (samo opcija 2).
- Mobilna aplikacija i web oslanjaju se na isti API, pa promjena API-ja radi MCP-a mora ostati unazad kompatibilna.

## Nije potvrđeno
- Da li postojeći odgovori deset alata faze 1 sadrže tajne ili suvišne lične podatke. Nije pregledano.
- Tačan spisak admin akcija koje API nema (zaključak je po nazivu kontrolera).
- Da li zaglavlje ili naziv tokena može čisto da stigne u `AuditLogger` bez izmjene svih poziva; moguće je da treba mali presretač.
- Da li je `schedule:run` u cPanel Cron Jobs (za MCP nije potrebno, ali utiče na dnevne zadatke).
- Da li Claude klijenti vlasnika podržavaju daljinski MCP server sa tokenom u zaglavlju; stdio je sigurna varijanta.
- Izvor specifikacije transporta: https://modelcontextprotocol.io/specification/2025-06-18/basic/transports

## Otvorena pitanja za vlasnika
1. Ko će koristiti MCP: samo ti kao SuperAdministrator, ili i saradnici sa užim ulogama?
2. Treba li pristup samo sa tvog računara (stdio), ili i sa telefona i iz web klijenata (`/mcp`)?
3. Da li se pisanje podataka u fazi 3 (uplate, provizije, status narudžbe) uopšte dozvoljava AI-ju, ili AI samo priprema, a ti potvrđuješ u adminu?
4. Smiju li podaci kupaca (ime, adresa, telefon) da se šalju AI modelu, i da li to treba da stoji u politici privatnosti?
5. Kolika je dnevna kapa pisanja i koji je rok tokena koji ti odgovara?

## Odluke vlasnika 13.12.2026 i stvarno stanje faze 1
Odluke zamjenjuju preporuke iznad gdje se razlikuju (ova sekcija ima prednost).

1. Korisnik: samo vlasnik (SuperAdministrator). Token se izdaje samo njemu.
2. Pristup: računar i telefon, zato `/mcp` krajnja tačka u samom Laravelu (opcija 2), ne stdio. Preporuka iz odjeljka o hostingu je time zamijenjena.
3. Pisanje: AI smije pisati, ali tek u kasnijim fazama i uz dvostepenu potvrdu. Faza 1 je samo čitanje; arhitektura (registar alata, oznaka čitanje/pisanje, potpisana potvrda, dnevna kapa) je spremna, a nijedan alat za pisanje ne postoji.
4. Lični podaci kupaca SMIJU ići AI dobavljaču po odluci vlasnika. To je GDPR i pravno pitanje: NIJE PRAVNO PROVJERENO. Prije produkcije treba provjeriti politiku privatnosti i ugovor s dobavljačem AI modela. Prekidač `MCP_REDACT_PII=true` odmah pseudonimizuje sve odgovore (samo "kupac #ID", brojevi narudžbi, iznosi, statusi). Tajne ne izlaze ni u jednom režimu.
5. Defaulti koje vlasnik može promijeniti u `.env`: rok tokena 30 dana (`MCP_TOKEN_TTL_DAYS`, nije konačna odluka), dnevna kapa pisanja 200 po tokenu (`MCP_WRITE_DAILY_CAP`, potvrđeno).

### Šta je izgrađeno u fazi 1
- Autentikacija: namjenski Sanctum token, naziv `mcp:*`, sposobnost `mcp:read` (nikad `*`), samo aktivan SuperAdministrator, hash u bazi, rok iz konfiguracije. Izdavanje `php artisan mcp:token <email>` (ispisuje jednom, ne bilježi), opoziv `php artisan mcp:revoke`. Običan API token ne radi na `/mcp`, a MCP token ne radi na `/api/v1`.
- Zaštita: prekidač `MCP_ENABLED` (default isključen, ruta tada daje 404), HTTPS u produkciji, provjera `Origin` (bez CORS-a), 60 zahtjeva u minuti po tokenu, ograničenje neuspjelih prijava po IP-u.
- Protokol: JSON-RPC 2.0 preko Streamable HTTP, odgovor je običan JSON (bez SSE; GET daje 405). Metode `initialize`, `ping`, `tools/list`, `tools/call`. Bez novog composer paketa.
- Alati (samo čitanje, svaki iza Gate dozvole kao web): `catalog_search`, `catalog_get`, `orders_list`, `orders_get`, `customers_list`, `inventory_list`, `stock_movements_list`, `commissions_list`, `reports_management`, `receivables_list`, `audit_events_list`. Postavke ostaju van MCP-a (kao u planu).
- Privatnost: svaki odgovor prolazi kroz jedan redaktor sa allowlistom polja po alatu (default-deny). Nova kolona na modelu ne izlazi dok se ne doda u allowlistu. Slobodan tekst (napomene, reference, komentari) vraća samo dužinu. Bankovni računi, dokazi o uplati, IP adrese, hashevi i tokeni ne mogu ući u allowlistu (konstruktor baca izuzetak). Nabavne cijene se ne vraćaju.
- Revizija: svaki poziv upisuje `mcp.tool_call` u `audit_logs` sa `source=mcp` u `metadata_json`, nazivom alata i argumentima (tajna polja zamijenjena, tekst skraćen). Ako se revizija ne upiše, podaci se ne vraćaju.
- Kasnije faze pisanja: alat dobija oznaku pisanja, token mora imati `mcp:write`, `MCP_WRITE_ENABLED=true`, prvi poziv vraća pregled posljedica i potpisanu potvrdu (važi 5 minuta, vezana za token i tačne argumente), drugi poziv sa potvrdom izvršava uz dnevnu kapu. Alati za pisanje primaju ID-eve, ne imena.

### Nije potvrđeno u fazi 1
- Pravna ocjena slanja ličnih podataka AI dobavljaču.
- Da li se Claude desktop i mobilna aplikacija povezuju sa tokenom u zaglavlju na živom hostu (provjera na produkciji nakon instalacije).
- Podrazumijevani upravljački izvještaj može sadržati više polja nego što alat propušta; alat vraća samo navedene zbirne brojke.
