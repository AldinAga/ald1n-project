<#
.SYNOPSIS
  Pulls CMS backups from the host to a local disk over SFTP and verifies SHA-256 against manifest.json.

.DESCRIPTION
  Read-only towards the host: only "ls" and "get" are sent, nothing is deleted or written there.
  Default is DRY-RUN (lists what would be downloaded). Add -Execute to download.
  No secrets live in this file: the SSH key is referenced by path, passphrase is handled by ssh/ssh-agent.
  Backup layout (from BackupService.php): <RemoteRoot>/<yyyymmdd-HHmmss>-<manual|daily|weekly>-<6 hex>/
    manifest.json, database.sql.gz, files/...  ; manifest has database_sha256 and files[].sha256/size/target.

.EXAMPLE
  .\pull-backups.ps1 -HostName host.example -User cpuser -KeyPath D:\keys\offsite_ro -RemoteRoot /home/cpuser/backups/cms -LocalRoot D:\Backups\ald1n-cms
  .\pull-backups.ps1 -HostName host.example -User cpuser -KeyPath D:\keys\offsite_ro -RemoteRoot /home/cpuser/backups/cms -LocalRoot D:\Backups\ald1n-cms -Execute
  .\pull-backups.ps1 -SelfTest

.NOTES
  Author: Ald1n <https://ald1n.com>
  Needs the Windows OpenSSH client (sftp.exe). Host key must already be in known_hosts (connect once by hand and compare the fingerprint).
#>
[CmdletBinding()]
param(
    [string]$HostName,
    [string]$User,
    [string]$KeyPath,
    [string]$RemoteRoot,
    [string]$LocalRoot,
    [int]$Port = 22,
    [switch]$Execute,
    [int]$KeepDaily = 0,   # 0 = never prune local daily backups
    [int]$KeepWeekly = 0,  # 0 = never prune local weekly backups; manual backups are never pruned
    [switch]$SelfTest
)

$ErrorActionPreference = 'Stop'
$NamePattern = '^\d{8}-\d{6}-(manual|daily|weekly)-[0-9a-f]{6}$'

function Get-Sha256([string]$Path) { (Get-FileHash -Algorithm SHA256 -LiteralPath $Path).Hash.ToLowerInvariant() }

# Returns a list of problems; empty list = backup is consistent with its manifest.
function Test-Backup([string]$Dir) {
    $problems = New-Object System.Collections.Generic.List[string]
    $mf = Join-Path $Dir 'manifest.json'
    if (-not (Test-Path -LiteralPath $mf)) { $problems.Add('manifest.json missing'); return ,$problems }
    try { $m = Get-Content -LiteralPath $mf -Raw -Encoding UTF8 | ConvertFrom-Json } catch { $problems.Add('manifest.json is not valid JSON'); return ,$problems }

    $db = [string]$m.database
    $dbHash = ([string]$m.database_sha256).ToLowerInvariant()
    if ($db -eq '' -or $db -ne (Split-Path -Leaf $db) -or $dbHash -notmatch '^[a-f0-9]{64}$') {
        $problems.Add('manifest has no valid database / database_sha256')
    } else {
        $dbPath = Join-Path $Dir $db
        if (-not (Test-Path -LiteralPath $dbPath)) { $problems.Add("SQL file missing: $db") }
        elseif ((Get-Sha256 $dbPath) -ne $dbHash) { $problems.Add("SHA-256 mismatch: $db") }
    }

    foreach ($f in @($m.files)) {
        if ($null -eq $f) { continue }
        $t = ([string]$f.target) -replace '\\', '/'
        $h = ([string]$f.sha256).ToLowerInvariant()
        if ($t -eq '' -or $t.StartsWith('/') -or ('/' + $t + '/').Contains('/../') -or $h -notmatch '^[a-f0-9]{64}$') {
            $problems.Add("invalid manifest file record: $t"); continue
        }
        $p = Join-Path $Dir ($t -replace '/', '\')
        if (-not (Test-Path -LiteralPath $p)) { $problems.Add("missing: $t"); continue }
        if ((Get-Item -LiteralPath $p).Length -ne [int64]$f.size) { $problems.Add("size mismatch: $t"); continue }
        if ((Get-Sha256 $p) -ne $h) { $problems.Add("SHA-256 mismatch: $t") }
    }
    return ,$problems
}

function Invoke-SelfTest {
    $tmp = Join-Path ([IO.Path]::GetTempPath()) ("offsite-selftest-" + [guid]::NewGuid().ToString('N'))
    $b = Join-Path $tmp '20260101-023000-daily-abc123'
    New-Item -ItemType Directory -Path (Join-Path $b 'files\x') -Force | Out-Null
    [IO.File]::WriteAllText((Join-Path $b 'database.sql.gz'), 'sql-bytes')
    [IO.File]::WriteAllText((Join-Path $b 'files\x\a.txt'), 'proof')
    $man = @{ version = 't'; database = 'database.sql.gz'; database_sha256 = (Get-Sha256 (Join-Path $b 'database.sql.gz'))
              files = @(@{ target = 'files/x/a.txt'; size = 5; sha256 = (Get-Sha256 (Join-Path $b 'files\x\a.txt')) }) }
    $man | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $b 'manifest.json') -Encoding UTF8
    $ok = (Test-Backup $b).Count -eq 0
    [IO.File]::WriteAllText((Join-Path $b 'files\x\a.txt'), 'PROOF')   # same size, different content
    $bad = (Test-Backup $b).Count -gt 0
    Remove-Item -LiteralPath $tmp -Recurse -Force
    if ($ok -and $bad) { Write-Host 'SELFTEST PASS (clean backup accepted, tampered file rejected)'; exit 0 }
    Write-Host "SELFTEST FAIL (clean accepted=$ok, tampered rejected=$bad)"; exit 1
}

if ($SelfTest) { Invoke-SelfTest }

foreach ($n in 'HostName', 'User', 'KeyPath', 'RemoteRoot', 'LocalRoot') {
    if ([string]::IsNullOrWhiteSpace((Get-Variable $n).Value)) { throw "Parameter -$n is required." }
}
if (-not (Test-Path -LiteralPath $KeyPath)) { throw "Key not found: $KeyPath" }
if (-not (Get-Command sftp.exe -ErrorAction SilentlyContinue)) { throw 'sftp.exe (Windows OpenSSH client) not found.' }
$RemoteRoot = $RemoteRoot.TrimEnd('/')
New-Item -ItemType Directory -Path $LocalRoot -Force | Out-Null
$staging = Join-Path $LocalRoot '.staging'

$sshArgs = @('-i', $KeyPath, '-P', "$Port", '-o', 'BatchMode=yes', '-o', 'IdentitiesOnly=yes', '-o', 'StrictHostKeyChecking=yes', "$User@$HostName")
$batch = Join-Path ([IO.Path]::GetTempPath()) ("sftp-batch-" + [guid]::NewGuid().ToString('N') + '.txt')
function Invoke-Sftp([string[]]$Commands) {
    Set-Content -LiteralPath $batch -Value $Commands -Encoding ASCII
    $out = & sftp.exe @sshArgs '-b' $batch 2>&1
    if ($LASTEXITCODE -ne 0) { throw "sftp failed (exit $LASTEXITCODE): $($out -join ' | ')" }
    return $out
}

$failures = 0
try {
    $listing = Invoke-Sftp @("ls -1 `"$RemoteRoot`"")
    $remote = @($listing | ForEach-Object { ([string]$_).Trim().TrimEnd('/') -replace '^.*/', '' } | Where-Object { $_ -match $NamePattern } | Sort-Object -Unique)
    $local = @(Get-ChildItem -LiteralPath $LocalRoot -Directory | Where-Object { $_.Name -match $NamePattern } | ForEach-Object Name)
    $missing = @($remote | Where-Object { $local -notcontains $_ })
    Write-Host ("Remote backups: {0}, local: {1}, to download: {2}" -f $remote.Count, $local.Count, $missing.Count)

    foreach ($name in $missing) {
        if (-not $Execute) { Write-Host "DRY-RUN would download: $name"; continue }
        $dest = Join-Path $staging $name
        if (Test-Path -LiteralPath $dest) { Remove-Item -LiteralPath $dest -Recurse -Force }
        New-Item -ItemType Directory -Path $staging -Force | Out-Null
        Write-Host "Downloading $name ..."
        Invoke-Sftp @("get -R `"$RemoteRoot/$name`" `"$staging`"") | Out-Null
        $problems = Test-Backup $dest
        if ($problems.Count -gt 0) {
            $failures++
            Write-Host "FAIL $name : $($problems -join '; ')" -ForegroundColor Red
            Move-Item -LiteralPath $dest -Destination (Join-Path $staging ("$name.FAILED")) -Force
            continue
        }
        Move-Item -LiteralPath $dest -Destination (Join-Path $LocalRoot $name)
        Write-Host "PASS $name (manifest SHA-256 verified)" -ForegroundColor Green
    }

    # Re-verify everything already local, so silent disk damage is noticed.
    foreach ($name in ($local | Sort-Object)) {
        $problems = Test-Backup (Join-Path $LocalRoot $name)
        if ($problems.Count -gt 0) { $failures++; Write-Host "FAIL (local re-check) $name : $($problems -join '; ')" -ForegroundColor Red }
    }

    if ($Execute -and $failures -eq 0) {
        foreach ($type in 'daily', 'weekly') {
            $keep = if ($type -eq 'daily') { $KeepDaily } else { $KeepWeekly }
            if ($keep -le 0) { continue }
            $all = @(Get-ChildItem -LiteralPath $LocalRoot -Directory | Where-Object { $_.Name -match $NamePattern -and $_.Name -match "-$type-" } | Sort-Object Name -Descending)
            foreach ($old in ($all | Select-Object -Skip $keep)) {
                Write-Host "Pruning local $($old.Name) (keep $keep $type)"
                Remove-Item -LiteralPath $old.FullName -Recurse -Force
            }
        }
    }
} finally {
    Remove-Item -LiteralPath $batch -Force -ErrorAction SilentlyContinue
}

if ($failures -gt 0) { Write-Host "RESULT FAIL: $failures problem(s). Nothing was pruned." -ForegroundColor Red; exit 1 }
Write-Host $(if ($Execute) { 'RESULT PASS' } else { 'RESULT DRY-RUN (nothing downloaded; add -Execute)' })
exit 0
