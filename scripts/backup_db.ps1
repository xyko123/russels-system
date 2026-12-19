<#
.SYNOPSIS
    Automated daily MySQL backup for Russel's Glass, Wood & Metals (XAMPP).
.DESCRIPTION
    Creates a timestamped .sql dump of russels_db in backups/, prunes dumps older
    than 30 days, and optionally copies the latest backup to a USB drive.
#>
param(
    [string]$DbName     = "russels_db",
    [string]$DbUser     = "root",
    [string]$DbPass     = "",
    [string]$Mysqldump  = "C:\users\asus\desktop\xampp\mysql\bin\mysqldump.exe",
    [string]$BackupDir  = "c:\Users\ASUS\Downloads\SIR ED SIA\russel system\backups",
    [string]$UsbDrive   = "",
    [int]$RetainDays    = 30
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $Mysqldump)) {
    throw "mysqldump.exe not found at $Mysqldump. Update -Mysqldump parameter."
}

New-Item -ItemType Directory -Force -Path $BackupDir | Out-Null

$stamp   = Get-Date -Format "yyyy-MM-dd_HHmmss"
$outFile = Join-Path $BackupDir "${DbName}_${stamp}.sql"

$dumpArgs = @("--user=$DbUser", "--single-transaction", "--routines", "--triggers", $DbName)
if ($DbPass -ne "") {
    $dumpArgs = @("--user=$DbUser", "--password=$DbPass", "--single-transaction", "--routines", "--triggers", $DbName)
}

& $Mysqldump @dumpArgs | Out-File -FilePath $outFile -Encoding utf8

if (-not (Test-Path $outFile) -or (Get-Item $outFile).Length -eq 0) {
    throw "Backup file was empty or not created: $outFile"
}

Write-Host "Backup saved: $outFile ($((Get-Item $outFile).Length) bytes)"

# Optional copy to USB drive (e.g. -UsbDrive "E:\russels_backups")
if ($UsbDrive -ne "" -and (Test-Path (Split-Path $UsbDrive -Qualifier))) {
    New-Item -ItemType Directory -Force -Path $UsbDrive | Out-Null
    Copy-Item -Path $outFile -Destination $UsbDrive -Force
    Write-Host "Mirrored to USB: $UsbDrive"
}

# Prune backups older than $RetainDays days
$cutoff = (Get-Date).AddDays(-$RetainDays)
Get-ChildItem -Path $BackupDir -Filter "${DbName}_*.sql" |
    Where-Object { $_.LastWriteTime -lt $cutoff } |
    Remove-Item -Force

Write-Host "Done. Backups older than $RetainDays days pruned."
