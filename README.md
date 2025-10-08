# Moja Zgrada - Laravel Backend (Custom Files)

This package contains ONLY custom code (no Laravel vendor/core).

## Setup
1) Create Laravel skeleton:
```
composer create-project laravel/laravel mz-backend
cd mz-backend
```

2) Unzip this archive into the project root and overwrite files.

3) Install Sanctum & run DB:
```
composer require laravel/sanctum
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```

### Notes
- Requires PHP 8.2+, MySQL, and storage link for uploads.
- All routes live under /api (see routes/api.php).
