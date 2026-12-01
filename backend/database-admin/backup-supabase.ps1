# Backup of the PRODUCTION database (Supabase), public schema only.
# Reads the connection from .env.production; the password is never shown or saved.
# Run from the backend folder:
#   powershell -ExecutionPolicy Bypass -File database-admin\backup-supabase.ps1
$ErrorActionPreference = 'Stop'
$pgBin   = 'C:\Program Files\PostgreSQL\18\bin'
$envFile = Join-Path $PSScriptRoot '..\.env.production'
if (-not (Test-Path $envFile)) { throw '.env.production not found' }

function Get-EnvValue($name) {
    $line = Get-Content $envFile | Where-Object { $_ -match "^$name=" } | Select-Object -First 1
    if (-not $line) { throw "$name is missing in .env.production" }
    return ($line -replace "^$name=", '').Trim('"')
}

$dbHost = Get-EnvValue 'DB_HOST'
$dbPort = Get-EnvValue 'DB_PORT'
$dbName = Get-EnvValue 'DB_DATABASE'
$dbUser = Get-EnvValue 'DB_OWNER_USERNAME'
$env:PGPASSWORD = Get-EnvValue 'DB_OWNER_PASSWORD'
$env:PGSSLMODE  = 'require'

$dir  = Join-Path $PSScriptRoot 'backups'
New-Item -ItemType Directory -Force $dir | Out-Null
$file = Join-Path $dir ("supabase_{0}.backup" -f (Get-Date -Format 'yyyyMMdd_HHmmss'))

try {
    & "$pgBin\pg_dump.exe" -h $dbHost -p $dbPort -U $dbUser -d $dbName -n public -Fc -f $file
    if ($LASTEXITCODE -ne 0) { throw 'pg_dump failed' }
    Write-Host "Backup saved: $file" -ForegroundColor Green
} finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
    Remove-Item Env:PGSSLMODE  -ErrorAction SilentlyContinue
}