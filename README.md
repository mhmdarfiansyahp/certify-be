# Certify - Backend API

Laravel 12 + Sanctum API backend for **Certify**, a university certification/assessment management system. Three roles: `admin`, `instruktur`, `mahasiswa`.

Frontend: [certify-fe](https://github.com/mhmdarfiansyahp/certify-fe)

## Stack

- PHP 8.4, Laravel 12, PostgreSQL
- Auth: Laravel Sanctum (token-based)
- PDF: barryvdh/laravel-dompdf
- Excel: maatwebsite/excel ^4
- QR codes: simplesoftwareio/simple-qrcode

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed        # seeds Prodi → User → Sertifikasi (order matters)
php artisan storage:link   # needed for public assets (not for bukti_pendukung, which is private)
```

Default seed credentials: `admin@mail.com` / `password`.

### Demo data

For screenshots or a portfolio demo, seed a separate, empty database with English dummy data instead:

```bash
php artisan migrate --seed --seeder=DemoSeeder
```

`DemoSeeder` refuses to run in production or against a database that already has users or prodi.

## Commands

```bash
php artisan serve                       # local dev server (port 8000)
php artisan test                        # runs phpunit — needs a real PostgreSQL database
./vendor/bin/pint                       # code style (Laravel Pint)
```

Docker: `docker-compose up` — app on port 9001 via nginx. Requires the external network `internal-ecosystem` and a `.env.docker` file.

## Architecture

```
routes/api.php              → all routes, role-gated via middleware('role:X')
app/Http/Controllers/Api/   → controllers (thin, delegate to services)
app/Services/                → AsesmenService, CertificateService, DashboardService
app/Models/                  → Eloquent models
app/Exports/                 → Maatwebsite Excel exports
resources/views/pdf/         → Blade templates for PDF certificates
```

Controllers delegate non-trivial logic to the service layer. `AsesmenService::bulkInput()` wraps assessment creation, certificate generation, and audit logging in a single DB transaction.

Certificate supporting evidence (`bukti_pendukung`) is stored on the private `local` disk, not `public`. It is only reachable through `GET /asesmen/{asesmen}/bukti`, which checks that the requester is the owning mahasiswa, an instruktur assigned to that sertifikasi's prodi, or an admin.

## Testing

Tests need a real PostgreSQL database (SQLite in-memory is not supported here). `phpunit.xml` points at a dedicated `certify_test` database so `php artisan test` never touches your dev database:

```bash
createdb certify_test   # once, if it doesn't exist yet
php artisan test
```

## Known issues

- Dockerfile's PHP version must track `composer.json`'s `php` constraint.
- Accounts whose password was edited before the `UserController::update` null-password fix may have a blank password hash and need a password reset.
