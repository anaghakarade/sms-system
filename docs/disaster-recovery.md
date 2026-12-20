# Disaster Recovery & System Reliability Plan

This plan describes backup, recovery, and fallback procedures for the SMSFlow system.

---

## 1. Backup and Recovery Strategies

### 1.1 Database Recovery
- **Hot Backups**: MySQL database backups must be automated using `mysqldump` or **Percona XtraBackup** daily.
- **Point-in-Time Recovery (PITR)**: MySQL binary logging (`binlog`) must be enabled in production. In the event of data loss, restore the last daily physical backup, and replay binlogs up to the exact millisecond of the failure event.

### 1.2 Queue Recovery
If the server crashes mid-process:
- **Locked Jobs Reset**: The queue clean method (`cleanStuck()`) automatically runs on worker startup to detect processing jobs created more than 10 minutes ago, resetting their status back to `pending`.
- **Idempotency Guard**: All wallet recharges are protected by a unique reference constraint on the transaction reference ID. If a worker retries a payment process, it will be rejected rather than crediting the user twice.

---

## 2. Gateway and Webhook Fallbacks

### 2.1 Webhook Retry Policy
If an external provider tries to call our status callback webhook (e.g. delivery report updates) and our API gateway is offline:
- **Exponential Backoff**: Providers typically retry webhooks at increasing intervals (e.g. 5m, 15m, 1h, 4h).
- **Manual Sync**: If a callback is permanently lost, administrators can trigger a manual sync page which queries the provider API for the status of logs created during the downtime period.

### 2.2 Payment Gateway Fallback
In the event of a Razorpay API outage:
- **Manager Hot Swap**: The administrator can switch the default payment configuration in `config/services.php` to a secondary gateway (e.g., Stripe, Cashfree, UPI Gateway) instantly without making codebase modifications.
