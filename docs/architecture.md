# High-Level Architecture & Request Lifecycle

This document explains the enterprise high-level blueprint and execution sequences of the SMSFlow system design.

---

## 1. High-Level System Architecture Diagram

```mermaid
graph TD
    Client[Browser / Programmatic Client]
    Gateway[API Gateway / Middleware Pipeline]
    Auth[Session / API Key Auth Guards]
    Rbac[RbacService - DB-driven]
    Controller[Controllers - Thin Adapter]
    Service[Services Layer - Business Logic]
    Repo[Repositories Layer - DB Access]
    DB[(MySQL Primary Database)]
    Cache[(In-Memory / Redis Cache)]
    Queue[QueueManager - DatabaseQueue / Redis]
    Worker[Worker CLI Daemon]
    Provider[SmsProviderManager - TwoFactor / Mock]
    Payment[PaymentGatewayManager - Razorpay / Mock]

    Client -->|HTTP Request| Gateway
    Gateway -->|Preprocesses request| Auth
    Gateway -->|Checks permissions| Rbac
    Gateway -->|Routes to| Controller
    Controller -->|Calls| Service
    Service -->|Resolves data| Repo
    Repo -->|Reads/Writes| DB
    Service -->|Invalidates/Checks| Cache
    Service -->|Pushes jobs| Queue
    Service -->|Verifies/Credits| Payment
    
    Worker -->|Pulls pending| Queue
    Worker -->|Sends SMS| Provider
    Provider -->|StatusCallback webhook| Gateway
```

---

## 2. Request Lifecycle (Send SMS Sequence)

Below is the detailed flow when a client submits an SMS request via `POST /api/v1/sms.php`:

```mermaid
sequenceDiagram
    autonumber
    actor User as Client (Browser/API)
    participant GW as API Gateway
    participant MW as Middleware (Auth/Log/Rate)
    participant CTRL as SmsController
    participant SVC as SmsService
    participant VO as SmsMessage / PhoneNumber (VOs)
    participant RP as UserRepository / SmsRepository
    participant DB as MySQL DB
    participant EX as External SMS Provider (2Factor)

    User->>GW: POST /api/v1/sms.php {phone, message, csrf/api_key}
    GW->>MW: Run pipeline (RequestLog -> Auth -> RateLimit -> Csrf)
    MW-->>GW: Preprocessed context validated
    GW->>CTRL: handleSend($userId, $postData)
    CTRL->>VO: Instantiates PhoneNumbers & SmsMessage (Domain Validation)
    VO-->>CTRL: Validated Domain Objects
    CTRL->>SVC: dispatch($userId, $recipients[], $smsMessage)
    SVC->>RP: getBalanceForUpdate($userId) (Locking User balance)
    RP->>DB: SELECT balance FROM users FOR UPDATE
    DB-->>RP: current_balance
    
    alt Insufficient Balance
        SVC-->>User: Throw Exception (400 Bad Request)
    else Sufficient Balance
        SVC->>RP: deductBalance($userId, $cost)
        RP->>DB: UPDATE users SET balance = balance - cost
        SVC->>RP: enqueue($userId, $phone, $message)
        RP->>DB: INSERT INTO sms_queue (status='pending')
        SVC->>DB: COMMIT transaction
        SVC-->>CTRL: Return Success (new balance)
        CTRL-->>User: JSON Response 200 OK {"status": "success"}
    end

    note over DB, EX: Queue processing (Async run by Worker)
    loop Every 1 Minute (Worker CLI Cron)
        DB->>EX: Worker pulls pending -> calls SMS provider
    end
```

---

## 3. Caching Architecture & Strategy

To scale to millions of requests, the system implements an abstraction (`CacheInterface`) designed to hold static, read-heavy resources.

### Cache Layout
- **Pricing Slabs (`pricing_slabs.*`)**: Cached for 24 hours. Invalidated when an administrator adds, updates, or deletes a pricing slab.
- **Settings Config (`settings.1`)**: Cached indefinitely. Invalidated on save settings POST.
- **User Permission Matrix (`rbac.permissions.{userId}`)**: Cached for 1 hour. Invalidated if user role changes.
- **Dashboard Stats (`admin.dashboard.stats`)**: Cached for 5 minutes to prevent continuous aggregate queries (`SUM(balance)`, `COUNT(users)`) on page reloads.

---

## 4. Connection Pooling & Database Replication Scaling

When transitioning to enterprise loads (10,000+ concurrent connections), native PHP single-connection cycles on MySQL saturate.

### Master-Replica Split
To offload reads, the `UserRepository` and read-heavy operations can route queries to **Read Replicas**, while writes (`UPDATE balance`, `INSERT INTO transactions`) route to the **Write Master**:

```
                  Web Client
                      │
            ┌─────────┴─────────┐
            ▼                   ▼
    Write Master DB      Read Replicas
     (Transactions)      (Dashboard Stats, Logs)
            │                   ▲
            └───────Replication─┘
```

- **Connection Pooler**: In local development, native mysqli acts as a single persistent connection pool. In production, tools like **ProxySQL** sit in front of MySQL to pool connections, handle query caching, and split read/write traffic automatically.
- **Database Partitioning**: The `sms_logs` and `system_logs` tables will be partitioned by range on the `created_at` timestamp. This keeps index search times low for active logs while allowing efficient pruning of old records.
