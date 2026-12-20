# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-06-29

### Added
- Standardized PSR-3 `LoggerInterface` supporting `DatabaseLogger` (mysqli compatibility) and rotating `FileLogger`.
- Multi-channel `NotificationManager` routing logs and SMS configurations.
- Enterprise-grade Value Objects protecting `PhoneNumber`, `EmailAddress`, `Money`, `SmsMessage`, `ApiKey`, and `TransactionReference`.
- Strong-typed Data Transfer Objects (DTO) replacing generic associative arrays: `SmsRequestDTO`, `SmsResponseDTO`, `WalletRechargeDTO`, `PaymentVerificationDTO`, and `ApiResponseDTO`.
- Structured Event Dispatcher subsystem dispatching async-ready domain notifications (`UserRegistered`, `WalletRecharged`, `SmsQueued`, `SmsSent`, `SmsFailed`) with associated database `AuditLogListener`.
- API Gateway layer supporting middleware decorators: `RequestLogMiddleware` (Request IDs), `AuthMiddleware` (Session-based), `RateLimitMiddleware` (Rate validation), and `CsrfMiddleware` (CSRF token tracking).
- Dynamic service driver bindings config (`config/services.php`) allowing transparent swaps of SMS Providers (`mock`, `2factor`, `fast2sms`), Payment Gateways (`mock`, `razorpay`), Queue handlers (`database`, `null`), Cache engines (`null`, `array`), and Storage adapters (`local`, `s3`).
- Unified API versioning routes (`api/v1/`) containing Front API Controller, unified Diagnostic Health checks, consolidated payment confirmation methods, and modular user login entry scripts.
- Schema auto-migrations loader bootstrapping system tables during dev runs without manual CLI commands.
- Config files for PHPStan static analysis and PHP-CS-Fixer formatting rules.
- Test suite structure folders for Unit, Feature, and Integration tests.
- Comprehensive system design blueprints and diagrams inside `/docs` directory.

### Changed
- Moved SMS dispatches from hardcoded curl lines into custom SMS provider managers.
- Decoupled wallet balance increments from Razorpay-specific properties using clean gateway adapters.

## [1.0.0] - 2026-06-29

### Added
- Layered Architecture refactoring (Milestone 2 Phase 1) introducing clean Controllers, Services, and Repositories layers under `src/`.
- Centralized CSRF validators in `config/db.php` protecting all write routes against request forgery.
