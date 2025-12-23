Param()

Write-Host "Checking environment..."

if (-not (Test-Path ".env")) {
  Write-Host "ERROR: .env not found. Copy .env.example to .env and configure DB." -ForegroundColor Red
  exit 1
}

$envContent = Get-Content ".env"
$APP_ENV = ($envContent | Where-Object { $_ -match '^APP_ENV=' }) -replace 'APP_ENV=',''
$APP_DEBUG = ($envContent | Where-Object { $_ -match '^APP_DEBUG=' }) -replace 'APP_DEBUG=',''

if ($APP_ENV -eq "production" -or $APP_DEBUG -eq "false") {
  Write-Host "ERROR: Refusing to run in production or with APP_DEBUG=false." -ForegroundColor Red
  exit 1
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
  Write-Host "ERROR: PHP not found in PATH." -ForegroundColor Red; exit 1
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
  Write-Host "ERROR: Composer not found in PATH." -ForegroundColor Red; exit 1
}

Write-Host "Environment OK (APP_ENV=$APP_ENV, APP_DEBUG=$APP_DEBUG)" -ForegroundColor Green

Write-Host "Installing dev packages (Telescope + Debugbar)..." -ForegroundColor Cyan
composer require laravel/telescope --dev --no-interaction
composer require barryvdh/laravel-debugbar --dev --no-interaction

Write-Host "Publishing Telescope & running migrations (telemetry tables only)..." -ForegroundColor Cyan
php artisan telescope:install
php artisan migrate

Write-Host "Clearing caches..." -ForegroundColor Cyan
php artisan optimize:clear

Write-Host @"
DONE.

- Telescope: /telescope (local only)
- Debugbar: page footer profiler (local)
- No app logic was changed
- Telescope tables created (safe & removable)

Next:
  php artisan serve
  open http://127.0.0.1:8000/telescope

Uninstall:
  composer remove laravel/telescope barryvdh/laravel-debugbar
  php artisan migrate:rollback --path=database/migrations/*telescope*
  php artisan vendor:clear
  php artisan optimize:clear
"@ -ForegroundColor Green
