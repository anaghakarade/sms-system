# Monitoring, Observability & Metrics Design

This document details the telemetry metrics designed to track health and diagnose bottlenecks inside SMSFlow.

---

## 1. Key Performance Indicators (KPIs) to Track

To achieve enterprise reliability, the system tracks indicators across three critical areas:

### 1.1 Host Infrastructure
- **CPU & Memory**: Tracking PHP-FPM processor bounds and database engine memory limits.
- **Disk I/O**: Monitoring storage limits for file logs.

### 1.2 Application Core Metrics
- **SMS Throughput**: Number of messages dispatched per second.
- **Failed Job Ratio**: Percentage of queue jobs transitioning to `failed` state.
- **Queue Length / Latency**: Number of pending jobs in `sms_queue`. A queue depth > 500 triggers alert thresholds.
- **API Response Duration**: Average HTTP duration of v1 endpoints (monitored via `RequestLogMiddleware`). Goal: < 100ms.

---

## 2. Telemetry Architecture

In production, metrics are collected using standard open-source tools:

```
┌─────────────────┐       ┌────────────┐       ┌─────────┐
│  SMSFlow Node   │ ───>  │ Prometheus │ ───>  │ Grafana │
│ (Health Check)  │       │ (Scraper)  │       │ (Board) │
└─────────────────┘       └────────────┘       └─────────┘
```

1. **Prometheus**: Periodically scrapes the health check endpoint (`/api/v1/health.php`) and application metrics.
2. **Grafana**: Pulls telemetry from Prometheus to draw live visual dashboards.
3. **AlertManager**: Sends email, Slack, or SMS alerts if the queue depth remains above 1000 for more than 5 minutes.
