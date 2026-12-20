# SMSFlow Enterprise Architecture & Platform Setup

Welcome to the **SMSFlow** codebase. SMSFlow is a modular monolith PHP/MySQL SMS platform structured around enterprise software engineering practices.

---

## 1. Directory Structure Blueprint

The system design relies on a structured **Modular Monolith** pattern:

```
sms-system/
├── src/
│   ├── Contracts/       # Interface specifications (contracts)
│   ├── Domain/          # Immutable Value Objects
│   ├── DTO/             # Immutable Request & Response DTOs
│   ├── Events/          # Event dispatchers, events, and audit listeners
│   ├── Gateway/         # API gateway and middleware pipelines
│   ├── Logging/         # Abstract & concrete PSR-3 level loggers
│   ├── Auth/            # Authentication guards (Session, ApiKey)
│   ├── Rbac/            # Role-Based Access Control logic
│   ├── Infrastructure/  # Core driver adapters (SMS, Payment, Queue, Storage, Cache)
│   ├── Controllers/     # Thin request handling adapters
│   ├── Services/        # Service logic encapsulating business rules
│   └── Repositories/    # Database prepared queries handlers
├── config/              # Configuration files
├── migrations/          # Chronological database schema files
├── api/v1/              # Versioned API index and health check routines
├── docs/                # Architecture design guides
├── tests/               # Unit, Feature, and Integration test cases
└── CHANGELOG.md         # Keeping history of additions and changes
```

---

## 2. Setting Up Local Sandbox

SMSFlow runs locally on standard XAMPP environments:

1. Clone or copy the codebase directory into your Apache root (`C:\xampp\htdocs\sms-system`).
2. Verify PHP 8.1+ is enabled.
3. Open MySQL inside phpMyAdmin or CLI and create a database named `sms_system`.
4. Configure database settings in `config/db.php` if you use custom MySQL credentials.
5. Setup your `.env` variables (e.g. `TWOFACTOR_API_KEY`, `RAZORPAY_KEY`, etc.) using the `.env.example` template.
6. Open your browser and navigate to `http://localhost/sms-system/api/v1/health.php`. The system will detect missing database structures, execute migrations, and output system health metrics.

---

## 3. Core Enterprise Enhancements Blueprint

- **Interface Abstraction**: Drivers (queue, notifications, gateways) are decoupled from service logic via interfaces (Contracts). You can switch SMS gateways or payment portals simply by editing `config/services.php`.
- **Value Objects**: We avoid passing generic strings. Domain variables (Phone, Email, Money) are wrapped in immutable self-validating Value Objects.
- **Event-Driven Audit Trails**: Business actions publish events which trigger log updates asynchronously, avoiding hardcoded SQL inserts within main services.
- **API Request Correlation**: All requests receive a unique `X-Request-ID` tracing logs chronologically.
- **Static Analysis & Formatting**: Standard configurations inside `phpstan.neon` and `.php-cs-fixer.php` maintain standard code quality across the team.
