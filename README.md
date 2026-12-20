# SMSFlow — Modular Monolith SMS & Wallet Platform

**SMSFlow** is a PHP/MySQL SMS delivery, wallet billing, and administration platform designed as a modular monolith with layered architecture, swappable service drivers, event-driven audit logging, and a background SMS queue worker.

---

## Table of Contents

- [Features](#features)
- [Tech Stack & Requirements](#tech-stack--requirements)
- [Project Structure](#project-structure)
- [Installation & Setup (XAMPP)](#installation--setup-xampp)
- [Configuration](#configuration)
- [Running the Application](#running-the-application)
- [API Endpoints](#api-endpoints)
- [Database Migrations](#database-migrations)
- [Code Quality & Testing](#code-quality--testing)
- [Documentation](#documentation)
- [Troubleshooting](#troubleshooting)

---

## Features

- **Layered Modular Architecture**: Separation into `Controllers`, `Services`, `Repositories`, `Domain`, `DTO`, `Events`, `Gateway`, and `Infrastructure`.
- **Pluggable SMS Providers**: Switch between `2factor` (2Factor.in), `fast2sms`, and `mock` drivers via `config/services.php` (no changes to business logic).
- **Wallet & Payment Gateway**: Razorpay-backed wallet recharge and payment verification, with a `mock` gateway driver for local testing.
- **Background Queue Worker**: CLI worker (`worker.php`) processes pending and retryable SMS jobs from `sms_queue` and automatically resets stuck jobs older than 10 minutes.
- **User & Admin Portals**: Separate dashboards for sending SMS, tracking reports/transactions, exporting CSV/records, managing users, pricing, settings, and system logs.
- **Role-Based Access Control (RBAC)**: Roles, permissions, and session / API-key authentication guards (`SessionGuard`, `ApiKeyGuard`).
- **Event-Driven Audit Logging**: Domain events (`UserRegistered`, `WalletRecharged`, `SmsQueued`, `SmsSent`, `SmsFailed`) dispatched to `AuditLogListener`.
- **PSR-3 Logging**: Standardized `LoggerInterface` with `DatabaseLogger` and `FileLogger` implementations.
- **Strong Typing & Safety**: Immutable Value Objects (`PhoneNumber`, `EmailAddress`, `Money`, `SmsMessage`, `ApiKey`, `TransactionReference`), typed DTOs, and centralized CSRF validation (`config/db.php`).
- **API Gateway & Middleware**: Pipeline supporting `RequestLogMiddleware` (request correlation IDs), `AuthMiddleware`, `RateLimitMiddleware`, and `CsrfMiddleware`.
- **Auto-Migrations (Dev)**: Missing schema tables are automatically created on first bootstrap via `config/db.php`.

---

## Tech Stack & Requirements

- **PHP**: `8.1+` (with `mysqli`, `curl`, `json` extensions enabled)
- **Database**: MySQL / MariaDB (default database name: `sms_system`)
- **Web Server**: Apache (e.g. XAMPP for Windows)
- **Package Manager**: Composer
- **Dependencies** (`composer.json`):
  - `razorpay/razorpay` `^2.9`
  - `vlucas/phpdotenv` `^5.6`
  - `friendsofphp/php-cs-fixer` `^3.0` *(dev)*

---

## Project Structure

```text
sms-system/
├── admin/                  # Admin portal (dashboard, users, pricing, settings, transactions, system_logs)
├── api/                    # Legacy API endpoints (auth, sms, wallet, create_order, verify_payment)
│   └── v1/                 # Versioned API endpoints (index, health, auth, sms, wallet)
├── assets/css/             # Stylesheets
├── config/                 # App, DB, payment, and service driver configuration
│   ├── app.php             # Version, debug mode, timezone (Asia/Kolkata)
│   ├── db.php              # Session, CSRF helpers, MySQLi connection, PSR-4 autoloader, auto-migrations
│   ├── payment.php         # Razorpay credentials loaded via .env
│   └── services.php        # Driver bindings (queue, sms_provider, payment, storage, cache)
├── docs/                   # Architecture, API, security, monitoring, scaling, and workflow guides
├── logs/                   # Runtime log directory
├── middleware/             # Legacy route guards (auth_guard.php)
├── migrations/             # Chronological SQL schema migrations (001–004)
├── public/                 # User portal (login, register, forgot/reset password, dashboard, send-sms, wallet, reports, transactions)
├── src/                    # App\ PSR-4 namespace
│   ├── Auth/Guards/        # AuthGuardInterface, SessionGuard, ApiKeyGuard
│   ├── Contracts/          # Interfaces (Cache, Logging, Notification, Payment, Queue, Sms, Storage)
│   ├── Controllers/        # Admin, Auth, Sms, Wallet controllers
│   ├── Domain/Common/ValueObjects/  # ApiKey, EmailAddress, Money, PhoneNumber, SmsMessage, TransactionReference
│   ├── DTO/                # ApiResponseDTO, PaymentVerificationDTO, SmsRequestDTO, SmsResponseDTO, WalletRechargeDTO
│   ├── Events/             # EventDispatcher, domain Events, and AuditLogListener
│   ├── Gateway/            # ApiGateway, ApiResponse, and Middleware pipeline
│   ├── Infrastructure/     # Driver implementations (Cache, Notification, Payment, Queue, Sms, Storage)
│   ├── Logging/            # LogLevel, AbstractLogger, DatabaseLogger, FileLogger
│   ├── Rbac/               # Permission, Role, RbacService
│   ├── Repositories/       # Data access layer (User, Sms, Pricing, Settings, Transaction, SystemLog)
│   └── Services/           # Business logic (AuthService, PricingService, SmsService, WalletService)
├── tests/                  # Unit, Feature, and Integration test suites
├── .env.example            # Environment variable template
├── .php-cs-fixer.php       # Code style configuration
├── CHANGELOG.md            # Release changelog
├── check.php               # PHP environment check (phpinfo)
├── composer.json           # Composer dependencies
├── phpstan.neon            # PHPStan static analysis config (level 6)
├── setup_db.php            # Manual database setup script
└── worker.php              # CLI SMS queue worker
```

---

## Installation & Setup (XAMPP)

1. **Place the project in XAMPP's web root:**
   ```text
   C:\xampp\htdocs\sms-system
   ```

2. **Start Apache and MySQL** in the **XAMPP Control Panel**.

3. **Install PHP dependencies** (if `vendor/` is not already present):
   ```powershell
   cd C:\xampp\htdocs\sms-system
   composer install
   ```
   *(If Composer is not installed globally, use `C:\xampp\php\php.exe composer.phar install`.)*

4. **Create the MySQL database:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`, or `http://localhost:8080/phpmyadmin` if Apache uses port `8080`).
   - Create a database named `sms_system`.

5. **Configure environment variables:**
   Copy `.env.example` to `.env` and fill in your credentials:
   ```powershell
   Copy-Item .env.example .env
   ```
   Edit `.env` with your Razorpay and 2Factor.in API keys (see [Configuration](#configuration)).

6. **Verify DB credentials** in `config/db.php` (defaults to `localhost`, user `root`, empty password `""`, database `sms_system`).

7. **Run health check & auto-migrations:**
   Open the health endpoint in your browser (replace `:8080` with your Apache port if different):
   ```text
   http://localhost:8080/sms-system/api/v1/health.php
   ```
   On first run, `config/db.php` detects missing tables and executes the SQL files in `migrations/`.

---

## Configuration

### Environment Variables (`.env`)

| Variable | Required | Description |
| :--- | :---: | :--- |
| `RAZORPAY_KEY_ID` | Yes (for live/test Razorpay) | Razorpay API Key ID (legacy alias: `RAZORPAY_KEY`) |
| `RAZORPAY_KEY_SECRET` | Yes (for live/test Razorpay) | Razorpay API Key Secret (legacy alias: `RAZORPAY_SECRET`) |
| `TWOFACTOR_API_KEY` | Yes (for `2factor` driver) | 2Factor.in API key used by `worker.php` and `TwoFactorProvider` |

> Never commit `.env` to version control. It is already listed in `.gitignore`.

### Service Drivers (`config/services.php`)

Swap implementations cleanly by editing `config/services.php`:

| Key | Default | Available Options |
| :--- | :--- | :--- |
| `queue` | `database` | `database`, `null` |
| `sms_provider` | `2factor` | `2factor`, `mock` *(Fast2SMS adapter also available in `src/Infrastructure/Sms/`)* |
| `payment` | `razorpay` | `razorpay`, `mock` |
| `storage` | `local` | `local`, `s3` |
| `cache` | `null` | `null`, `array` |

### Application Settings (`config/app.php`)

Configures `version`, `debug` (`false`), `timezone` (`Asia/Kolkata`), and default API version (`v1`).

---

## Running the Application

> **Note on ports:** By default XAMPP uses port `80` (`http://localhost/...`). If your Apache `Listen` directive in `C:\xampp\apache\conf\httpd.conf` is set to `8080`, use `http://localhost:8080/...` instead.

### Web Portals

| Portal / Page | URL (assuming port `8080`) |
| :--- | :--- |
| **API Health & Auto-Migrations** | `http://localhost:8080/sms-system/api/v1/health.php` |
| **API v1 Index** | `http://localhost:8080/sms-system/api/v1/index.php` |
| **User Login** | `http://localhost:8080/sms-system/public/login.php` |
| **User Registration** | `http://localhost:8080/sms-system/public/register.php` |
| **User Dashboard** | `http://localhost:8080/sms-system/public/dashboard.php` |
| **Send SMS** | `http://localhost:8080/sms-system/public/send-sms.php` |
| **Wallet Recharge** | `http://localhost:8080/sms-system/public/wallet.php` |
| **Reports & Transactions** | `http://localhost:8080/sms-system/public/reports.php` / `transactions.php` |
| **Admin Dashboard** | `http://localhost:8080/sms-system/admin/dashboard.php` |
| **Admin System Logs** | `http://localhost:8080/sms-system/admin/system_logs.php` |
| **PHP Info Check** | `http://localhost:8080/sms-system/check.php` |

### CLI Scripts

#### SMS Queue Worker (`worker.php`)
Processes pending and retryable messages in `sms_queue`:
```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\sms-system\worker.php
```
To process SMS automatically in the background on Windows, schedule the command above in **Windows Task Scheduler** to run every minute.

#### Manual Database Setup (`setup_db.php`)
```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\sms-system\setup_db.php
```

---

## API Endpoints

### Versioned API (`api/v1/`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/index.php` | API Gateway info & endpoint list |
| `GET` | `/api/v1/health.php` | System diagnostics (DB, queue table, SMS provider, timestamp) |
| `POST` | `/api/v1/auth.php` | User authentication (login / signup) |
| `POST` | `/api/v1/sms.php` | Send single or bulk SMS |
| `POST` | `/api/v1/wallet.php` | Wallet recharge & payment operations |

### Legacy API (`api/`)
Retained for compatibility: `api/auth.php`, `api/sms.php`, `api/wallet.php`, `api/create_order.php`, `api/verify_payment.php`.

For full request/response schemas, see [docs/api-reference.md](docs/api-reference.md).

---

## Database Migrations

SQL migrations live in `migrations/` and run in chronological order:

1. `001_initial_schema.sql` — Core tables (users, SMS queue, transactions, pricing, settings, etc.)
2. `002_rbac_tables.sql` — Roles and permissions tables
3. `003_audit_logs.sql` — Audit log table
4. `004_api_keys.sql` — API key management table

In local/dev environments, `config/db.php` automatically runs these migrations whenever the `audit_logs` table is not present.

---

## Code Quality & Testing

- **Static Analysis (PHPStan — Level 6):** Configured in [phpstan.neon](phpstan.neon) covering `src/`, `config/`, and `api/`.
  ```powershell
  vendor\bin\phpstan analyse
  ```
- **Code Formatting (PHP-CS-Fixer):** Configured in [.php-cs-fixer.php](.php-cs-fixer.php).
  ```powershell
  vendor\bin\php-cs-fixer fix --dry-run --diff
  ```
- **Tests:** Organized under `tests/`:
  - `tests/Unit/Domain/ValueObjects/PhoneNumberTest.php`
  - `tests/Feature/AuthTest.php`
  - `tests/Integration/QueueTest.php`

---

## Documentation

Additional engineering docs are available in `docs/`:

- [Architecture](docs/architecture.md)
- [API Reference](docs/api-reference.md)
- [Security Guide](docs/security.md)
- [Security Audit](docs/security-audit.md)
- [Monitoring](docs/monitoring.md)
- [Performance](docs/performance.md)
- [Scaling](docs/scaling.md)
- [Disaster Recovery](docs/disaster-recovery.md)
- [Git Workflow](docs/git-workflow.md)
- [Changelog](CHANGELOG.md)

---

## Troubleshooting

- **`ERR_CONNECTION_REFUSED` on `http://localhost/...`**
  - Verify Apache is running in XAMPP Control Panel.
  - Check `Listen` in `C:\xampp\apache\conf\httpd.conf` (e.g. if set to `8080`, browse to `http://localhost:8080/sms-system/...`).
- **Redirected to the XAMPP welcome dashboard**
  - Visiting `http://localhost:8080/` opens XAMPP's dashboard. Always include `/sms-system/` in the URL.
- **`DB Connection Failed`**
  - Verify MySQL/MariaDB is running in XAMPP and the `sms_system` database exists.
  - Confirm host, username, and password in `config/db.php`.
- **Missing vendor classes / Dotenv errors**
  - Run `composer install` from `C:\xampp\htdocs\sms-system`.
- **SMS messages stay `pending`**
  - Make sure `TWOFACTOR_API_KEY` is configured in `.env` (or switch `sms_provider` to `mock` in `config/services.php` for local testing) and run `worker.php`.
