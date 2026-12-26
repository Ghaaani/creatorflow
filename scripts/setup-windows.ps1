# Run from the extracted CreatorFlow project folder:
# powershell -ExecutionPolicy Bypass -File .\scripts\setup-windows.ps1
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
function Require-Command($Name) {
    if (-not (Get-Command $Name -ErrorAction SilentlyContinue)) {
        throw "Missing command: $Name. Install it and retry."
    }
}
Require-Command php
Require-Command composer
Require-Command node
Require-Command npm
php -v  # Detailed preflight: php scripts/doctor.php (run after installation)
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    Write-Host 'Created .env from .env.example (local development only).'
}
composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed.' }
if ((Get-Content '.env' -Raw) -match '(?m)^APP_KEY=\s*$') {
    php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'Key generation failed.' }
} else {
    Write-Host 'Existing APP_KEY preserved.'
}
npm ci
if ($LASTEXITCODE -ne 0) { throw 'npm ci failed.' }
npm run build
if ($LASTEXITCODE -ne 0) { throw 'Vite build failed.' }
Write-Host 'Dependencies and assets ready. Review .env database settings, then run: php artisan migrate'
Write-Host 'To start locally: php artisan serve'
