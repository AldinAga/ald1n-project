# Plan: kopija backupa baze CMS-a van hosta

Status: prijedlog, ništa nije pokrenuto na hostu. Oznaka "provjeriti" znači da se to ne može potvrditi iz repozitorija.
Autor: Ald1n (https://ald1n.com)

## 1. Kako backupi nastaju (potvrđeno iz koda)

- Komanda `app:backup-create` (`apps/cms/current/app/Console/Commands/CreateBackupCommand.php`, `app/Services/BackupService.php`).
- Raspored (`apps/cms/current/routes/console.php`): dnevni `--type=daily` u 02:30, nedjeljni `--type=weekly` nedjeljom u 03:10 (`weeklyOn(0, ...)`). Vremenska zona rasporeda: provjeriti (`APP_TIMEZONE`).
- Svaki backup je jedan folder `<BACKUP_PATH>/<yyyymmdd-HHmmss>-<manual|daily|weekly>-<6 hex>/` (folder 0750) sa:
  - `database.sql.gz` (mysqldump, `--single-transaction`, gzip),
  - `manifest.json` (`version`, `created_at`, `type`, `database`, `database_sha256`, `files[]` sa `target`, `size`, `sha256`),
  - `files/` s privatnim fajlovima (`storage/app/payment-proofs`, `storage/app/private/payment-proofs`, `storage/app/public`), osim kod `--database-only`.
- Lokacija: `BACKUP_PATH` iz `.env`. U `.env.example` piše `/home/icaffeco/backups/cms.ald1n.com`; stariji izvještaji (468, 640) spominju `/home/icaffeco/backups/current/...`. Prava vrijednost na hostu: provjeriti. Folder ne smije biti unutar `public` (kod to provjerava).
- Retention na hostu (`BackupService::prune`, `config/backup.php`): tačno 2 najnovija backupa koja prolaze `app:backup-verify`; sve ostalo se briše poslije svakog novog backupa.
- Veličina jednog backupa: provjeriti (`backup_runs.size_bytes` ili `du -sh` u BACKUP_PATH).
- Backup sadrži lične podatke kupaca i dokaze o uplatama. Smije samo na šifrovan disk ili u šifrovanom obliku.

Posljedica retentiona od 2: host čuva samo posljednja dva backupa. Nedjeljni backup iz 03:10 nestaje otprilike dva dnevna ciklusa kasnije (pon 02:30 ostaju pon + ned, uto 02:30 ostaju uto + pon). Ako se kopija propusti dva dana zaredom, backup je trajno izgubljen. Zato povlačenje ide svaki dan poslije 03:30 (preporuka 05:00).

Postojeća šifrovana arhiva `backup174-offsite-main807f4bc8.tar.gpg` je vlasnikom potvrđena i ovim planom se ne dira.

## 2. Opcije

### (a) PowerShell skripta na vlasnikovom Windows PC-u (SFTP, ključ)

- Prednosti: skripta već postoji (`tools/offsite-backup/pull-backups.ps1`), nema ničeg za instalirati osim Windows OpenSSH klijenta, D: ima mjesta, jednostavan nadzor, SHA-256 provjera odmah poslije kopije.
- Rizici: PC mora biti uključen u vrijeme zadatka (Task Scheduler može nadoknaditi propušten start); privatni ključ stoji na PC-u; PC i NAS su u istoj kući pa to nije zaštita od požara ili krađe, samo od kvara hosta.

### (b) NAS povlači (192.168.1.199)

- Prednosti: radi 24/7, ne zavisi od PC-a.
- Rizici: model, OS, podrška za SSH klijent, rsync i zadatke po rasporedu: provjeriti. Na istom NAS-u radi i Pi-hole, pa svaka greška u podešavanju može dirati DNS za mrežu. Skripta iz ovog PR-a ne radi na NAS-u bez prilagođavanja.

### (c) rclone na Google Drive

- Prednosti: kopija je fizički van kuće i van hosta, drugi provajder.
- Rizici: Drive pamti MD5, ne SHA-256, pa se SHA-256 mora provjeriti prije otpremanja (na PC-u). Obavezno rclone `crypt` jer su u backupu lični podaci. OAuth token stoji na PC-u. Kvota na Driveu u odnosu na veličinu backupa: provjeriti. Ovo je dodatni korak poslije (a) ili (b), ne zamjena za povlačenje s hosta (rclone ima SFTP backend, ali tada nema lokalne provjerene kopije).

### Preporuka: opcija (a)

Počinjemo s (a): jedino ona se može odmah napraviti i testirati bez nepoznanica o NAS-u. Kad radi, drugi korak je (c) kao šifrovana kopija foldera s PC-a na Drive (3 kopije, jedna van kuće). To je zasebna odluka i nije u ovom PR-u.

## 3. Šta skripta radi

`tools/offsite-backup/pull-backups.ps1`, detalji u `tools/offsite-backup/README.md`.

1. Preko `sftp` izlista `RemoteRoot` i uzima samo foldere čije ime odgovara obrascu iz `BackupService` (ostalo ignoriše).
2. Podrazumijevano je dry-run: samo ispiše šta bi preuzela. Preuzimanje traži `-Execute`.
3. Šalje isključivo `ls` i `get`. Na hostu ništa ne briše ni piše.
4. Preuzima u `.staging`, zatim provjerava iz `manifest.json`: SHA-256 `database.sql.gz`, a za svaki zapis u `files[]` postojanje, veličinu i SHA-256 (putanje s `..` odbija). Tek tada premješta folder u `LocalRoot`. Neuspjeh završava kao `<ime>.FAILED` u `.staging`, izlazni kod 1.
5. Pri svakom pokretanju ponovo provjeri sve lokalne backupe (otkriva tihu štetu na disku).
6. Lokalno čišćenje (`-KeepDaily`, `-KeepWeekly`) radi samo uz `-Execute` i samo ako nije bilo nijedne greške u tom pokretanju. Ručni (`manual`) backupi se nikad ne brišu.

Ograničenje: `manifest.json` nastaje na hostu. Provjera hvata oštećenje u prenosu i na disku, ali ne dokazuje da host nije bio kompromitovan prije backupa. Test `gzip` čitljivosti i probno vraćanje su u odjeljku 6.

## 4. Retention na PC-u

Prijedlog: 14 dnevnih i 8 nedjeljnih, ručni bez ograničenja (`-KeepDaily 14 -KeepWeekly 8`). Prostor je približno 22 puta veličina jednog backupa (veličina: provjeriti). Ovo je prijedlog, vlasnik odlučuje. Dok se ne unese `-KeepDaily/-KeepWeekly`, ništa se lokalno ne briše. Na hostu retention ostaje 2 i ova skripta ga ne mijenja.

## 5. Šta vlasnik mora uraditi

1. Potvrditi podatke o hostu: SSH/SFTP port, da li je shell u CageFS okruženju, stvarni `BACKUP_PATH` iz `.env`, veličinu jednog backupa. Ništa od toga nije u repozitoriju.
2. Na PC-u napraviti poseban ključ samo za ovu svrhu:
   `ssh-keygen -t ed25519 -f D:\keys\ald1n_offsite_ro -C "offsite-backup-pull"`.
   Za zakazani zadatak bez prisustva ključ obično nema passphrase; tada ga držati u folderu s NTFS pravima samo za vlasnikov nalog, na BitLocker disku (BitLocker status: provjeriti).
3. U cPanelu (SSH Access, Import Key) uvesti samo javni ključ i autorizovati ga. Ključ ne ide u repozitorij, chat ni dokument.
4. Ograničiti ključ na čitanje. Stvarno čitanje samo za taj ključ postoji samo ako se u `~/.ssh/authorized_keys` ispred njegove linije doda `restrict,command="<putanja do sftp-server> -R"` (putanja do `sftp-server` i da li host dozvoljava forced command: provjeriti, možda treba podrška hostinga). Opciono i `from="<IP PC-a>"`, ali kućna IP adresa se može mijenjati. Dok to nije urađeno, ključ ima ista prava kao cPanel nalog, pa ga čuvati kao lozinku. Skripta sama šalje samo `ls` i `get`, ali to nije tehnička zaštita.
5. Prvi put se jednom ručno povezati (`sftp -i D:\keys\ald1n_offsite_ro -P <port> <CPANEL_USER>@<HOST>`) i uporediti fingerprint hosta s onim iz cPanela. Skripta radi sa `StrictHostKeyChecking=yes`, pa bez ovog koraka neće raditi.
6. Napraviti `D:\Backups\ald1n-cms` s pravima samo za vlasnika.
7. Pokrenuti dry-run, pa prvo stvarno povlačenje (komande u README-u), pa probno vraćanje (odjeljak 6).
8. Napraviti zadatak u Task Scheduleru: svaki dan u 05:00, "Run task as soon as possible after a scheduled start is missed", argumenti `-Execute -KeepDaily 14 -KeepWeekly 8`. Poslije toga povremeno (npr. sedmično) pogledati "Last Run Result" (0 = uredu, 1 = greška). Skripta ne šalje obavještenja.

## 6. Probno vraćanje (na PC-u, nikad na produkcijskoj bazi)

Proizvodna baza je MariaDB 10.11 (AGENTS.md, odjeljak 1B), pa probu raditi na MariaDB 10.11 (lokalno ili kontejner; šta je instalirano na PC-u: provjeriti).

1. Čitljivost gzip-a: `gzip -t database.sql.gz` (ili `tar`/7-Zip test).
2. Napraviti praznu bazu, npr. `restore_test`. Dump je napravljen bez `--databases`, dakle nema `CREATE DATABASE`, uvozi se u već postojeću praznu bazu.
3. Uvoz: `gzip -dc database.sql.gz | mysql restore_test` (ili 7-Zip + `mysql < database.sql`).
4. Provjere: broj redova u `migrations` odgovara trenutnom stanju hosta (tabele i migracije: provjeriti prije testa), nekoliko ključnih tabela (korisnici, narudžbe, plaćanja) imaju očekivane brojeve redova u odnosu na host na dan backupa.
5. Privatni fajlovi: slučajan uzorak iz `files/` otvoriti i uporediti s manifestom (skripta je to već provjerila hashom).
6. Obrisati `restore_test`. Upisati datum testa i rezultat (u status log po pravilima projekta).

Puni postupak vraćanja na host i rollback ostaju po postojećim izvještajima u `docs/operations` (npr. 641, kandidat za restore). Ovo je samo provjera da kopija van hosta valja. Učestalost: poslije prvog povlačenja, pa kvartalno (prijedlog).

## 7. Šta nije provjereno

- Nije se povezivalo ni na kakav host, nije pokrenuta nijedna komanda na hostu.
- Skripta je lokalno provjerena samo komandom `-SelfTest` (čist backup prolazi, izmijenjen fajl se odbija). SFTP dio (`ls`/`get`, parsiranje izlaza, `get -R`) nije isproban na stvarnom hostu; zato prvo ide dry-run.
- Nepoznato: stvarni `BACKUP_PATH`, port, CageFS, mogućnost forced commanda, veličina backupa, NAS model, BitLocker, instalirana verzija MariaDB na PC-u, vremenska zona rasporeda.
- Backup 227 iz zadatka: u repozitoriju nisam našao detalje, pa ovaj plan ne zavisi od njega.
