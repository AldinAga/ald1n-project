# Provizija posle refundacije: automatski storno i void

Odluke vlasnika 24.11.2026 (prva verzija i ispravka) i 25.11.2026 (ponovna uplata vraća storno). Kod: `CommissionReversalService::reverseForRefund`, test: `tests/Feature/CommissionRefundStornoTest.php`.

## Gde se refundacija beleži

Refundacija je red u `order_payments` sa `entry_type = refund` i `status = verified`. Nastaje na dva mesta:

- `OrderPaymentService::record` (obrazac "Evidentiraj uplatu", web i API), tip "refund";
- `OrderPaymentService::recordAfterSalesRefundLocked`, kada se izvrši postprodajna radnja "refund".

Void refundacije ide kroz `OrderPaymentService::void`, a nova (ili naknadno verifikovana) uplata kroz `record` i `verify`. Sva mesta pozivaju isti metod u istoj transakciji, dok je porudžbina zaključana, posle promene uplate, a pre projekcije finansijskog stanja. Redosled je bitan: projekcija bi automatski odobrenu proviziju vratila na "Na čekanju", pa storno ne bi video da je bila "Za isplatu". Automatsko odobrenje (`CommissionAutoApprovalService`) pre prelaska u "Za isplatu" poziva isti metod, pa refundacija pa isporuka ne isplaćuje punu proviziju.

Redosled zaključavanja je uvek porudžbina, provizija, `commission_adjustments` (po id rastuće), `commission_debit_settlements`. Sva čitanja zbirova idu sa `lockForUpdate`. Obaveštenja (agent, SuperAdmin) šalju se tek posle commit-a (`DB::afterCommit`).

## Osnova je stvarno plaćeno

- plaćeno = min(bruto verifikovane uplate, `subtotal_rsd`)
- refundirani deo = plaćeno minus neto uplaćeno (uplate minus refundacije)
- storno = prvobitna provizija x refundirani deo / plaćeno

Prvobitna provizija je `total_eur` plus potvrđeni storno. Upisuje se samo razlika do svega što je već stornirano ili zaduženo, iz bilo kog izvora (povrat robe, ručni storno, otkazivanje), bez odbijenih redova i umanjeno za kredite. Zbir storna zato nikad ne prelazi prvobitnu proviziju.

Primeri (porudžbina 12.000 RSD, provizija 20,00 EUR):

- Plaćeno 6.000 i isporučeno, pa refundirano 6.000: refundirano je sve plaćeno, pa se stornira 20,00 EUR i provizija je `cancelled`.
- Isporučeno bez ijedne uplate: nema šta da se refundira, pa se ništa ne menja.
- Plaćeno 13.000, refundirano 1.000: to je povraćaj preplate. Osnova je 12.000, a neto uplaćeno i dalje 12.000, pa storna nema.

| Stanje provizije | Refundacija |
|---|---|
| Za isplatu (approved) | red `kind = reversal` umanjuje `total_eur`; na 0,00 EUR provizija je `cancelled`, bez duga |
| Isplaćena (paid, u isplatnom batch-u) | red `kind = debit`, `status = confirmed`; isplata se ne menja; prebija se iz sledeće isplate (`markPaidBulk`) |
| Na čekanju ili otkazana, a ranije stornirana refundacijom | nastavlja se po istom pravilu |
| Na čekanju, obična | storno istim pravilom (red `reversal`); i stara refundacija se uračunava kad provizija dospe |
| Na čekanju zbog kursa EUR/RSD | puna refundacija je samo otkazuje (bez reda u `commission_adjustments`); delimična se beleži u audit `commission.refund_reversal_skipped` |
| Porudžbina bez provizije | ništa |

Isplatni batch i status "paid" nastaju u istoj transakciji, pa ne postoji provizija koja je u batch-u, a nije isplaćena.

## Void refundacije vraća storno

Posle void-a ili nove uplate (odluka vlasnika 25.11.: ponovna uplata odmah vraća storno srazmerno, nikad iznad prvobitne provizije) cilj se ponovo izračuna. Ako je manji od već storniranog, vraća se razlika, ali samo ono što je stornirala refundacija. Storno povrata robe i ručni storno ostaju. Ručno otkazana provizija ostaje otkazana; na "Na čekanju" se vraća samo provizija koju je otkazala refundacija.

- **Neisplaćena:** `order_refund` redovi se umanjuju od najnovijeg; red koji padne na 0 dobija `status = rejected` i napomenu. `total_eur` raste. Provizija otkazana refundacijom vraća se na "Na čekanju", a projekcija odmah odlučuje da li je opet "Za isplatu".
- **Isplaćena, zaduženje još nije prebijeno (u batch-u):** umanjuje se neprebijeni deo zaduženja; na 0 je `rejected`.
- **Isplaćena, zaduženje je već prebijeno iz isplate,** ili je storno bio pre isplate: ništa isplaćeno se ne menja i poravnanja ostaju. Nastaje kredit agentu (`kind = credit`, `source = order_refund_void`, `confirmed`), a SuperAdmin dobija obaveštenje.
- **Provizija koja je čekala kurs i otkazana je punom refundacijom:** vraća se na "Na čekanju".
- **Otkazana porudžbina:** void ne vraća ništa.

Svaka promena upisuje audit (`commission.refund_storno_restored` po redu, `commission.refund_storno_returned` po proviziji, `commission.credit_recorded`, `commission.credit_consumed`) i `commission_status_history`. Dupli void ne radi ništa: `void` vraća već poništenu uplatu bez ponovnog izvršavanja, a i ponovni proračun daje razliku 0.

## Idempotentnost

- Ponovljena radnja ili ponovni poziv daju razliku 0 i ne upisuju ništa.
- Dve delimične refundacije zajedno daju tačno ceo iznos, bez greške zaokruživanja (i u trećinama: 6,67 + 6,66 + 6,67).
- Povrat robe pa refundacija za isti komad: refundacija ne dodaje storno. Refundacija pa povrat: povrat se preskače (postoji storno bez artikla), uz audit `commission.auto_reversal_skipped`.

## Šta nije okidač

"Pošiljka vraćena" (`OrderShipmentService::markReturned`) ne pomera novac i ne menja proviziju. Void obične (pozitivne) uplate ne menja neisplaćenu proviziju mimo pravila iznad; za isplaćenu vidi sledeći odeljak.

## Poništena uplata i ponovo otvorena isporuka posle isplate

Odluke vlasnika 01.12.2026 i 02.12.2026. Kod: `CommissionReversalService::syncLostCover`, test: `tests/Feature/CommissionVoidReopenLedgerTest.php`.

Kad je provizija već isplaćena, a uplata se poništi ili se isporuka ponovo otvori, isplata ostaje i upisuje se predlog zaduženja (`kind = debit`, `status = proposed`, `source = payment_void` ili `order_reopen`). SuperAdmin ga potvrđuje ili odbija na listi provizija, isto kao predlog posle povrata robe. Neisplaćena provizija se i dalje sama vraća na čekanje.

Osnova je vrednost porudžbine (`subtotal_rsd`), a ne plaćeni deo. Primer: račun 12.000 RSD, provizija 20,00 EUR, poništena uplata od 100 RSD daje predlog od 0,17 EUR.

Princip: zbir svih zaduženja zavisi od činjenica (plaćeno, isporučeno, vraćeno) i nikad ne prelazi isplaćenu proviziju. Na neisporučenoj porudžbini zbir ne zavisi od toga da li je predlog potvrđen pre ili posle refundacije, uz izuzetak naveden u ograničenjima (potvrda pre nove uplate). Na isporučenoj porudžbini redosled još utiče; i to je u ograničenjima. Sopstveno stanje se sabira na jednom mestu: potvrđena zaduženja odavde, minus krediti `lost_cover_restore`, plus otvoreni predlozi.

- **Porudžbina nije isporučena:** cilj = prvobitna provizija x nenaplaćeni deo računa, umanjeno za sve što je već stornirano ili zaduženo (refundacija, povrat robe, ručno). Računa se iznova na svakom događaju. Uplata cilj samo smanjuje: delimično ponovo uneta uplata smanjuje predlog, puna ga povlači, a predlog nikad ne dopunjuje.
- **Porudžbina je isporučena:** provizija je dospela isporukom, pa je predlog samo signal. Poništena uplata dodaje pokriće koje je ta uplata nosila, nova uplata isto toliko skida. Korak je razlika kumulativnih ciljeva, pa tri poništene uplate od 4.000 daju 6,67 + 6,66 + 6,67, a 100 RSD vraćeno kao 50 + 50 ne ostavlja 0,01. Gornja granica je ista kao na neisporučenoj, pa se poništena uplata i refundacija ne broje dva puta.
- **Potvrđena isporuka** povlači samo otvoren predlog, i kad isporuka sama evidentira naplatu pouzeća. Potvrđeno zaduženje ostaje.
- **Predlog nastaje** na poništenoj uplati (najviše za deo te uplate) i na ponovnom otvaranju. Kad red odavde već postoji, refundacija, njeno poništenje i povrat robe dopunjuju ili smanjuju predlog do cilja. Uplata i isporuka nikad ne prave predlog.
- **Odbijen predlog** se ne predlaže ponovo za iste činjenice: iznos koji je SuperAdmin odbio oduzima se od svake kasnije dopune. Nova poništena uplata ili novo otvaranje isporuke predlažu svoj deo. Predlog koji je povukao obračun (bez `decided_by`) nije odbijanje.
- **Refundacija i povrat robe imaju prednost.** Ne vide otvorene predloge odavde, pa se njihova zaduženja računaju kao da predloga nema; predlog se posle toga svede na ostatak. Potvrđeno zaduženje odavde računaju kao već zaduženo, pa ga ne dupliraju.
- **Potvrđeno zaduženje** se vraća samo kad se pokriće vrati: novom uplatom, naplatom pouzeća pri isporuci ili poništenjem refundacije. Neprebijeni deo se umanjuje (na 0 je `rejected`), a deo već prebijen iz isplate postaje kredit agentu (`source = lost_cover_restore`, audit `commission.lost_cover_debit_restored` i `commission.lost_cover_debit_returned`).
- **Otkazana porudžbina** sa isplaćenom provizijom nosi jedno potvrđeno zaduženje za ceo iznos od otkazivanja. Refundacija na njoj (dozvoljena od 01.12.2026; uplata i dalje nije) ne piše drugo.

Ograničenja. U prva dva slučaja zbir zavisi od redosleda; greška je uvek naniže i zbir nikad ne prelazi isplaćenu proviziju. Razliku SuperAdministrator nadoknađuje ručnim zaduženjem.

- **Isporučena porudžbina, potvrda pre refundacije.** Refundacija posle potvrđenog zaduženja ne dodaje predlog, a poništena refundacija ne vraća predlog koji je refundacija potisnula. Primer: 6.000 + 6.000 plaćeno, isporučeno, provizija 20,00 EUR isplaćena, prva uplata poništena. Potvrda pa refundacija 3.000 daje 10,00 EUR; refundacija pa potvrda daje 15,00 EUR.
- **Neisporučena porudžbina, potvrda pre nove uplate.** Uplata ne dopunjuje predlog. Primer: 6.000 + 6.000 plaćeno, provizija 20,00 EUR isplaćena, refundacija 3.000, prva uplata poništena. Potvrda pa uplata 3.000 daje 6,67 EUR; uplata pa potvrda daje 10,00 EUR. Predlog dopunjuju sledeća refundacija, poništenje refundacije ili povrat robe.
- Potvrđeno zaduženje odavde i dalje zaustavlja automatski storno povrata robe (kao ručni storno bez artikla).
- Predlog ne troši otvoren kredit agentu.
- Izmena vrednosti porudžbine ne pokreće ponovni obračun do sledećeg događaja.

## Kredit agentu

Kredit se računa u raspoloživ iznos za storno i za zaduženje pri otkazivanju. Krediti se vode po izvoru: kredit refundacije (`order_refund_void`, `order_refund_payment`) i kredit `lost_cover_restore` ne umanjuju jedan drugom iznos koji se vraća. Nova refundacija prvo troši kredit refundacije, a otkazivanje sve kredite (od najstarijeg, audit `commission.credit_consumed`), pa tek ostatak postaje zaduženje. Kredit se vidi u izveštaju (`credit_eur`) i kao otvorena obaveza pri brisanju korisnika. Povrat robe ne tretira kredit kao ručni storno.

## Ograničenja

- Kredit agentu se ne isplaćuje automatski. `markPaidBulk` (CommissionWorkflowService, koji menja i PR 206) prebija samo zaduženja, pa kredit isplaćuje SuperAdmin ručno.
- Postojeći prikaz na listi provizija (blade, koji menja i PR 206) kredit prikazuje kao "Storno -X EUR". Razlog počinje sa "Kredit agentu:". Oznaku treba dodati posle spajanja PR 206.
- Povrat robe, poništena uplata i ponovo otvorena isporuka na isplaćenu proviziju prave predlog zaduženja (`proposed`) koji SuperAdmin potvrđuje. Refundacija pravi potvrđeno zaduženje.
- Nema migracije.
