# offsite-backup

`pull-backups.ps1` povlači backupe CMS-a s hosta na lokalni disk preko SFTP-a i provjerava SHA-256 iz `manifest.json`.
Plan, rizici i šta vlasnik mora pripremiti: `docs/operations/offsite-backup-plan-SR.md`.

Autor: Ald1n (https://ald1n.com)

- Nema tajni u fajlu: ključ se zadaje putanjom (`-KeyPath`), host i korisnik su parametri.
- Dry-run je podrazumijevan; preuzimanje traži `-Execute`.
- Na hostu šalje samo `ls` i `get`, ništa ne briše ni piše.
- Izlazni kod 0 = uredu, 1 = greška (neuspjela provjera ili SFTP greška).

```powershell
# provjera same logike (bez mreže)
.\pull-backups.ps1 -SelfTest

# dry-run
.\pull-backups.ps1 -HostName <HOST> -User <CPANEL_USER> -KeyPath D:\keys\ald1n_offsite_ro `
  -RemoteRoot <BACKUP_PATH> -LocalRoot D:\Backups\ald1n-cms

# stvarno povlačenje, lokalno čuvanje 14 dnevnih i 8 nedjeljnih
.\pull-backups.ps1 -HostName <HOST> -User <CPANEL_USER> -KeyPath D:\keys\ald1n_offsite_ro `
  -RemoteRoot <BACKUP_PATH> -LocalRoot D:\Backups\ald1n-cms -Execute -KeepDaily 14 -KeepWeekly 8
```

Uslovi: Windows OpenSSH klijent (`sftp.exe`), host ključ već u `known_hosts` (jednom se ručno povezati i uporediti fingerprint), `-Port` ako nije 22.
Neuspjela preuzimanja ostaju u `<LocalRoot>\.staging\<ime>.FAILED`.
