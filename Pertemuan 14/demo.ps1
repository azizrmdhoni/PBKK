$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$php = if (Test-Path -LiteralPath 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { 'php' }
if (!(Test-Path -LiteralPath 'vendor/autoload.php')) { throw 'Jalankan Composer install terlebih dahulu. Lihat README.' }
if (Test-Path -LiteralPath '.env') { throw 'Pindahkan konfigurasi .env sebelum menjalankan demo terisolasi.' }
if (netstat -ano | Select-String '127\.0\.0\.1:8080\s+0\.0\.0\.0:0\s+LISTENING') {
    Write-Host 'Port 8080 sudah digunakan. Jika demo aktif, buka http://127.0.0.1:8080/'
    return
}
Get-Content -LiteralPath '.env.demo' | ForEach-Object {
    if ($_ -match '^\s*([\w.]+)\s*=\s*(.+?)\s*$') {
        [Environment]::SetEnvironmentVariable($Matches[1], $Matches[2].Trim("'"), 'Process')
    }
}
New-Item -ItemType Directory -Path 'writable/cache','writable/logs','writable/session','writable/uploads' -Force | Out-Null
$extensions = @()
foreach ($name in @('sqlite3','gd')) {
    & $php -r "exit(extension_loaded('$name') ? 0 : 1);"
    if ($LASTEXITCODE) { $extensions += '-d', "extension=$name" }
}
& $php @extensions spark migrate
if ($LASTEXITCODE) { exit $LASTEXITCODE }
& $php @extensions spark db:seed TiketinSeeder
if ($LASTEXITCODE) { exit $LASTEXITCODE }
& $php @extensions -S 127.0.0.1:8080 -t public vendor/codeigniter4/framework/system/rewrite.php
