# Enterprise Scalability Roadmap

This document outlines the architecture scaling checklist as SMSFlow shifts from 100 users to millions of daily concurrent dispatches.

---

## 1. Scalability Stages & Architecture Shifts

| Users | Bottlenecks | Architecture Updates |
|---|---|---|
| **100** | None | Run monolithic app on single localhost server (Apache/MySQL/PHP). |
| **1,000** | DB Locks, concurrent requests | Separate web server from DB server. Implement `DatabaseLogger` to offload debug logs from UI operations. |
| **10,000** | Queue worker lag, high disk usage | 1. Swap `DatabaseQueue` for **Redis Queue**.<br>2. Add memory caching (`RedisCache`) for read-heavy configs, slabs, and session stores.<br>3. Move uploads from `LocalStorage` to Cloudflare R2 / S3. |
| **100,000** | CPU bounds, single DB bottleneck | 1. Deploy multiple web application nodes behind an **Nginx Load Balancer**.<br>2. Implement **Read Replicas** using ProxySQL to split read/write traffic.<br>3. Shift from synchronous inline logging to async log streaming (Logstash/Fluentd). |
| **1,000,000+** | Global latency, DB write locks | 1. Implement **Database Sharding** (splitting the transactions and logs tables horizontally across multiple MySQL instances based on `user_id` range hash).<br>2. Split the monolith into microservices (Auth service, Queue service, SMS Dispatcher node).<br>3. Deploy Queue Workers inside container orchestrators (Kubernetes) to auto-scale worker nodes dynamically based on active queue length metrics. |

---

## 2. Infrastructure Scaling Checklist

### When to separate services?
Separate when CPU utilization on the monolithic web server stays above 70% consistently, or when SMS queue worker processes starve the primary web requests of PHP-FPM execution slots.

### When to add queues?
Add queues immediately for any third-party HTTP call. Since external providers (like 2factor.in or Twilio) can take up to 2-5 seconds to return a response, executing them synchronously block web server threads, slowing down the dashboard. Moving them to `DatabaseQueue` ensures sub-second client response times.

### When to shard?
Shard when database tables (specifically `sms_logs` and `transactions`) grow past **50 million rows**, causing index lookups to exceed acceptable thresholds (e.g. queries taking > 500ms).
