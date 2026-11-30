<div align="center">

# CRM Codebase Digital Solutions

An internal CRM application for software houses — from leads and follow-ups through projects, payments, and post-project monitoring.

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![SQLite](https://img.shields.io/badge/SQLite-3.26%2B-003B57?style=for-the-badge&logo=sqlite&logoColor=white)](https://www.sqlite.org)
[![License](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)](https://opensource.org/licenses/MIT)
[![Status](https://img.shields.io/badge/Status-Laravel%2013%20Foundation-orange?style=for-the-badge)](#overview-and-status)

[Overview](#overview-and-status) · [Tech Stack](#tech-stack) · [Features](#key-features) · [Database](#database-structure-and-entities) · [Installation](#local-installation) · [API](#api-documentation)

</div>

---

## Tech Stack

### Backend

| Technology | Installed version | Notes |
| --- | --- | --- |
| PHP | 8.3.36 (minimum `^8.3`) | Application runtime. |
| Laravel Framework | 13.38.0 |
| Laravel Sanctum | 4.3.3 | 
| Inertia Laravel | 2.0.28 | 
| Ziggy | 2.6.5 | 
| Laravel Tinker | 3.0.2 | 

### Frontend

| Technology | Installed version | Notes |
| --- | --- | --- |
| Blade | Laravel built-in | Only `resources/views/welcome.blade.php`. |
| Tailwind CSS | 4.3.3 |
| Vite | 8.3.5 |
| Laravel Vite Plugin | 3.2.0 |
| Instrument Sans | Bunny Fonts |

> React, Vue, Livewire, Alpine.js, and Filament are not present in `package.json`/`composer.json` at this time. The PRD plans a React SPA, but its dependencies are not installed.

### Database and Infrastructure

| Component | Configuration |
| --- | --- |
| Default database | SQLite (`DB_CONNECTION=sqlite` in `.env.example`). |
| Recommended database | MySQL 8.0+ (PRD target; adjust the `DB_*` variables). |
| Test database | SQLite in-memory (`phpunit.xml`). |
| Session | `database` driver. |
| Cache | `database` store. |
| Queue | `database` connection. |
| Broadcast | `log` driver. |
| Filesystem | `local` disk. |
| Mail | `log` mailer (emails are written to the log, not sent). |

### Testing and Tooling

| Tool | Version | Purpose |
| --- | --- | --- |
| PHPUnit | 12.5.40 | Test runner. |
| FakerPHP | 1.24.1 | Fake data for factories/seeders. |
| Mockery | 1.6.15 | Mocking in tests. |
| Laravel Pint | 1.32.1 | PHP code formatter. |
| Laravel Pail | 1.2.7 |
| Laravel Boost | 2.10.3 |
| Laravel Breeze | 2.4.2 | `require-dev` dependency only; Breeze scaffolding has not been run. |

## System Requirements

- **PHP 8.3+ (8.x)** with the common Laravel extensions: BCMath, Ctype, cURL, DOM, Fileinfo, JSON, Mbstring, OpenSSL, PCRE, PDO, Tokenizer, and XML.
- **PDO driver** for your database: `pdo_mysql` for MySQL or `pdo_sqlite` for SQLite.
- **Composer 2.x**.
- **Node.js 20.19+ or 22.12+** (required by Vite 8).
- **npm** (bundled with Node.js).
- **Git**.
- **Database:** MySQL 8.0+ (recommended) or SQLite 3.26+ for quick development.
- **Redis (optional):** only if you want to move cache/queue/session from the database to Redis. Redis configuration is already present in `.env.example`, but it is not required to run the application.

## Local Installation

### 1. Clone the repository

```bash
git clone https://github.com/GdeRyan/CRM-Codebase-Digital-Solutions.git
cd CRM-Codebase-Digital-Solutions
```

### 2. Install PHP and JavaScript dependencies

```bash
composer install
npm install
```

### 3. Set up the environment file

**Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

**macOS/Linux:**

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Set up the database

#### Option A — SQLite (fastest, matches `.env.example`)

`.env.example` already uses `DB_CONNECTION=sqlite`. Create the database file first:

**Windows (PowerShell):**

```powershell
New-Item -ItemType File -Force database/database.sqlite
```

**macOS/Linux:**

```bash
touch database/database.sqlite
```

#### Option B — MySQL

Create the database, then update `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm_codebase
DB_USERNAME=root
DB_PASSWORD=
```

Example database creation:

```bash
mysql -u root -p -e "CREATE DATABASE crm_codebase CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Run migrations and seeders

```bash
php artisan migrate --seed
```

This command creates the base tables and one demo account (see [Demo Account](#demo-account-seeder)).

### 6. Build assets or start development mode

For a production build:

```bash
npm run build
```

For development, use one of the following options.

**Option 1 — all processes at once:**

```bash
composer run dev
```

This command runs `php artisan dev`, which by default starts the Laravel server (`php artisan serve`), the queue listener (`php artisan queue:listen --tries=1 --timeout=0`), and Vite (`npm run dev`).

**Option 2 — separate terminals:**

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

Open `http://127.0.0.1:8000` (or adjust it to match `APP_URL` in `.env`). If port 8000 is already in use, run `php artisan serve --port=8001` and update `APP_URL` accordingly.

> **Note:** `composer run setup` is available to automate `composer install`, `.env` copying, `key:generate`, migrations, `npm install`, and `npm run build`. It does **not** run the seeder. Afterward, run `php artisan db:seed` if you want to create the demo account.

## Demo Account (Seeder)

`DatabaseSeeder` creates one user through `UserFactory`:

| Field | Value |
| --- | --- |
| Name | `Test User` |
| Email | `test@example.com` |
| Password | `password` |
| Source | `database/seeders/DatabaseSeeder.php` + `database/factories/UserFactory.php` |

> This account is only created after `php artisan migrate --seed`. The login page is not available yet, so the account cannot be used through the UI until the authentication module is implemented. Do not use these credentials in production.

## API Documentation

**There is currently no application API.**

- The `routes/api.php` file does not exist.
- `bootstrap/app.php` only registers web, console, and health-check routes; API routing is not enabled.
- Sanctum is installed, but there is no `personal_access_tokens` migration, API middleware, or authentication endpoint.
- The `User` model does not use the `HasApiTokens` trait.

### Available HTTP endpoints

| Method | URI | Handler | Description |
| --- | --- | --- | --- |
| `GET` | `/` | Closure in `routes/web.php` | Renders the `welcome` view. |
| `GET` | `/up` | `Illuminate\Foundation\HealthCheck` | Application health check. |

Framework/development routes such as `storage/{path}` and `_boost/browser-logs` are not part of the application API.

### Planned API (not implemented)

The PRD plans a REST API under the `/api/v1` prefix, Laravel Sanctum SPA (cookie) authentication, and modules for clients, pipeline, follow-ups, meetings, proposals, projects, payments, monitoring, export/import, and the dashboard. All of this is still a plan.

> No third-party API keys are filled in `.env.example`; AWS placeholders are available and optional. All database, mail, Redis, and AWS credentials must be provided for your environment.

## Project Structure

```text
.
├── app/
│   ├── Http/Controllers/Controller.php
│   ├── Models/User.php
│   └── Providers/AppServiceProvider.php
├── bootstrap/
│   └── app.php                 # Routing, middleware, exception configuration
├── config/                     # Laravel configuration
├── database/
│   ├── factories/UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   └── 0001_01_01_000002_create_jobs_table.php
│   └── seeders/DatabaseSeeder.php
├── public/                     # Document root
├── resources/
│   ├── css/app.css             # Tailwind CSS
│   ├── js/app.js               # JavaScript entry point
│   └── views/welcome.blade.php
├── routes/
│   ├── console.php
│   └── web.php                 # Only the GET / route
├── storage/                    # Logs, cache, sessions, uploads
├── tests/
│   ├── Feature/ExampleTest.php
│   └── Unit/ExampleTest.php
├── composer.json
├── package.json
├── PRD.md                      # CRM product plan
├── vite.config.js
└── README.md
```

## Testing and Code Quality

```bash
# Run the full test suite
php artisan test --compact

# Run PHPUnit directly
vendor/bin/phpunit

# Format PHP code
vendor/bin/pint

# Format only changed files
vendor/bin/pint --dirty

# Stream application logs
php artisan pail

# List routes
php artisan route:list
```

## License

This project uses the **MIT** license as declared in `composer.json`. Because a `LICENSE` file is not yet included in the repository, add one if the project will be distributed publicly.
