# Build YoPython versi web (PWA), lalu salin hasilnya ke Laravel: src/public/app
# Hasilnya dibuka di https://yopython.test/app/ (atau http://<IP-laptop>/app/ dari HP di WiFi yang sama).
# Jalankan dari folder mobile:
#   powershell -ExecutionPolicy Bypass -File build_web.ps1
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

flutter build web --release --base-href /app/
if ($LASTEXITCODE -ne 0) { throw 'flutter build web gagal, lihat pesan di atas.' }

$target = Join-Path $PSScriptRoot '..\src\public\app'
if (Test-Path $target) { Remove-Item $target -Recurse -Force }   # hasil build lama, dibuat ulang di bawah
Copy-Item (Join-Path $PSScriptRoot 'build\web') $target -Recurse

Write-Host 'Selesai. Hasil build ada di src/public/app. Commit dan push, lalu git pull di WSL.'
