# AGENTS.md — certify-be

## What this is

Laravel 12 + Sanctum API backend for "Certify" — a university certification/assessment management system. Three roles: `admin`, `instruktur`, `mahasiswa`. Indonesian domain language throughout.

## Stack

- PHP ^8.3, Laravel 12, PostgreSQL
- Auth: Laravel Sanctum (token-based)
- PDF: barryvdh/laravel-dompdf
- Excel: maatwebsite/excel ^4
- QR codes: simplesoftwareio/simple-qrcode
- Lint: laravel/pint
- Tests: PHPUnit 11 (almost no tests written — only default examples exist)

## Commands

```bash
php artisan serve                       # local dev server (port 8000)
php artisan migrate                     # requires running PostgreSQL
php artisan db:seed                     # seeds Prodi → User → Sertifikasi (order matters)
php artisan test                        # runs phpunit — needs real PG, no in-memory SQLite
./vendor/bin/pint                       # code style (Laravel Pint)
```

Docker: `docker-compose up` — app on port 9001 via nginx. Requires external network `internal-ecosystem` and `.env.docker` file.

## Architecture

```
routes/api.php          → all routes, role-gated via middleware('role:X')
app/Http/Controllers/Api/  → controllers (thin, delegate to services)
app/Services/           → AsesmenService, CertificateService, DashboardService
app/Models/             → Eloquent models (Indonesian names)
app/Exports/            → Maatwebsite Excel exports
resources/views/pdf/    → Blade templates for PDF certificates
Certify/                → Bruno API collection (not app code)
```

### Service layer

Controllers call services for non-trivial logic. `AsesmenService::bulkInput()` wraps assessment creation + certificate generation + audit logging in a DB transaction. Follow this pattern.

### Models & relationships

| Model | Table | Key relationships |
|-------|-------|-------------------|
| `User` | `users` | belongsTo Prodi, hasMany Asesmens (as student via `user_id` AND as instruktur via `instruktur_id`), belongsToMany Prodi (instruktur pivot) |
| `Prodi` | `prodi` (singular) | hasMany User, hasMany Sertifikasi, belongsToMany User (instruktur) |
| `Sertifikasi` | `sertifikasi` (singular) | belongsTo Prodi, hasMany Asesmens. Has `scheme_code` (unique) |
| `Asesmens` | `asesmens` (plural) | belongsTo User (student), belongsTo User (instruktur), belongsTo Sertifikasi. Status: `kompeten`/`tidak_kompeten`/etc. |
| `AuditLog` | `audit_logs` | belongsTo User. `$timestamps = false`, manual `created_at`. old/new values as JSON |
| `InstrukturProdi` | `instruktur_prodi` | Pivot model, fields: `instruktur_id`, `prodi_id`. No timestamps |

**Dead code to ignore**: `pengguna.php` (legacy model, lowercase class name), `Authpengguna` middleware, `InstrukturProdiSeeder` (exists but not called from DatabaseSeeder).

**Quirk**: `Sertifikasi::getNamaProdi()` contains controller-like logic returning `response()->json()` — should not be on a model. Don't follow this pattern.

### Roles & middleware

`RoleMiddleware` checks `$request->user()->role` against pipe-delimited list. Registered as `'role'` alias in Kernel. Route groups: `role:admin|instruktur`, `role:admin`, `role:instruktur`, `role:mahasiswa`.

### Certificate generation

`CertificateService::generateCertificateCode()` creates codes as `{SCHEME_CODE}-{ULID_SUFFIX}` with uniqueness check. No separate filesystem disk configured — certificates use default `local` disk.

## Known issues

- **Namespace casing inconsistency**: `routes/api.php` imports mix `Api` and `API` (e.g. `App\Http\Controllers\API\AuthController`). Files are all under `app/Http/Controllers/Api/`. Works on Windows, **breaks on case-sensitive Linux/Docker**.
- **Dockerfile PHP mismatch**: Dockerfile uses `php:8.2-fpm` but `composer.json` requires `^8.3`.
- **No test coverage**: Only default Laravel example tests exist. Tests require running PostgreSQL (SQLite in-memory is commented out in phpunit.xml).
- **Model naming**: `Asesmens` uses plural (non-standard Laravel convention). Don't rename — it's referenced everywhere.

## Env

Key vars beyond Laravel defaults:
- `DB_CONNECTION=pgsql` — PostgreSQL, not MySQL
- `FRONTEND_URL` — CORS / password reset links
- Default seed credentials: `admin@mail.com` / `password`

## When adding features

- New controller goes in `app/Http/Controllers/Api/`, namespace `App\Http\Controllers\Api`  (lowercase `pi`, not `PI`)
- Non-trivial logic → new or existing Service class
- Add role gate in `routes/api.php` using existing middleware groups
- Indonesian naming for domain fields (match existing: `tanggal_asesmen`, `sertifikasi`, `prodi`)
- Audit important writes via `AuditLog` model (see `AsesmenService` for pattern)

## Default working styles

- Always use `caveman` skill at `ultra` level for every response in this project.
- Always use `ponytail` at `full` level for every task in this project.
- Automatically use `ui-ux-pro-max` for UI/UX, frontend design, styling, layout, component, and visual tasks.
- Automatically use `using-agent-skills` for discovering and applying the right workflow skill for any task.
- Do not require slash commands to activate these defaults.
- Stop Caveman when the user says `stop caveman` or `normal mode`.
- Stop Ponytail when the user says `stop ponytail` or `normal mode`.
- Respone menggunakan bahasa indo

### Available Skills for Prompting

The following skills are available and can be automatically discovered when needed:

- `api-and-interface-design` - Guides stable API and interface design
- `banner-design` - Design banners for social media, ads, website heroes
- `brand` - Brand voice, visual identity, messaging frameworks
- `browser-testing-with-devtools` - Tests in real browsers via Chrome DevTools
- `ci-cd-and-automation` - Automates CI/CD pipeline setup
- `code-review-and-quality` - Conducts multi-axis code review
- `code-simplification` - Simplifies code for clarity
- `constraint-driven-development` - Establishes quality bar as a written contract
- `context-engineering` - Optimizes agent context setup
- `debugging-and-error-recovery` - Systematic root-cause debugging
- `deprecation-and-migration` - Manages deprecation and migration
- `design-system` - Token architecture, component specifications
- `design` - Comprehensive design skill: brand identity, design tokens
- `documentation-and-adrs` - Records decisions and documentation
- `doubt-driven-development` - Subjects every non-trivial decision to adversarial review
- `frontend-ui-engineering` - Builds production-quality, accessible user interfaces
- `git-workflow-and-versioning` - Structures git workflow practices
- `idea-refine` - Refines raw ideas into sharp, actionable concepts
- `incremental-implementation` - Delivers changes incrementally in thin, verifiable slices
- `interview-me` - Extracts what the user actually wants
- `observability-and-instrumentation` - Instruments code for production visibility
- `performance-optimization` - Optimizes application performance
- `planning-and-task-breakdown` - Breaks work into ordered tasks
- `ponytail-audit` - Whole-repo audit for over-engineering
- `ponytail-debt` - Harvests ponytail deferrals into a debt ledger
- `ponytail-gain` - Show ponytail's measured impact as a compact scoreboard
- `ponytail-help` - Quick-reference card for all ponytail modes, skills, and commands
- `ponytail-review` - Code review focused exclusively on over-engineering
- `security-and-hardening` - Hardens code against vulnerabilities
- `shipping-and-launch` - Prepares production launches
- `slides` - Create strategic HTML presentations with Chart.js
- `source-driven-development` - Grounds implementation decisions in official documentation
- `spec-driven-development` - Creates specs before coding
- `test-driven-development` - Drives development with tests using the red-green-refactor loop
- `ui-styling` - Create beautiful, accessible user interfaces with shadcn/ui

### Skill Usage Guide

To use a specific skill when you want to work on a particular type of task:

1. **Identify your development phase**: Use `using-agent-skills` to discover which skill is appropriate for your task
2. **Specify the skill in your prompt**: Start your prompt with `Skill: <skill-name>`
3. **The skill will be automatically loaded and applied**: Based on your task requirements

For example:
- `Skill: frontend-ui-engineering Build a responsive dashboard component`
- `Skill: test-driven-development Write tests for the user authentication flow`
- `Skill: api-and-interface-design Design a RESTful API for the orders endpoint`