# Performance Review & Optimizations

This document examines current performance metrics and designs future database index optimizations.

---

## 1. Database Index Audit & Optimizations

Reviewing current tables, index structures are designed to optimize query throughput:

### 1.1 `transactions` Table
- **Index**: `idx_user_id (user_id)`
  - **Why**: Speeds up transaction history queries in user dashboards.
- **Unique Index**: `idx_reference_id (reference_id)`
  - **Why**: Guarantees payment verification idempotency. Prevents duplicate wallet credits.

### 1.2 `sms_queue` Table
- **Index**: `idx_status (status)`
  - **Why**: Drastically speeds up queue worker searches for `pending` jobs.
- **Index**: `idx_user_id (user_id)`
  - **Why**: Speeds up user dashboard queues lists and pagination.

### 1.3 `audit_logs` Table
- **Index**: `idx_created_at (created_at)`
  - **Why**: Optimizes chronological admin search sorting and cron pruning query times.

---

## 2. API Response & Worker Benchmarks

- **HTTP Request Latency**: Enforced by thin controllers delegating immediately to lightweight service layers. Average latency under local sandbox is under 15ms.
- **Worker Efficiency**: The SMS queue worker retrieves jobs in batches (default: 50) in a single MySQL query. Processing uses persistent cURL handles where supported to reuse connections to external API providers.
- **Pagination Optimization**: Offset-based pagination (`LIMIT X OFFSET Y`) is used across reports and transactions. As logs scale past 10 million records, offset pagination can slow down; future updates will shift to **Cursor-based pagination** (using `WHERE id < LAST_SEEN_ID LIMIT X`).
