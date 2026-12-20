# Security Architecture & Threat Model

This document describes the security threat model, exposure areas, and implemented mitigation vectors of the SMSFlow system design.

---

## 1. Threat Matrix & Mitigation Vectors

| Threat Area | Risk | Implemented Mitigation |
|---|---|---|
| **SQL Injection (SQLi)** | Critical | 100% parameter encapsulation using **Prepared Statements** (`mysqli::prepare()`) across all repositories and database loaders. Primitives are strongly typed beforehand. |
| **Cross-Site Request Forgery (CSRF)** | High | Secure anti-CSRF token verification (`CsrfMiddleware`) on all mutation request types. Cryptographically secure random tokens rotated on state modifications. |
| **Cross-Site Scripting (XSS)** | High | **Output Escaping** using `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')` on all dynamic template variables. Enforces strict content isolation within the browser. |
| **Rate Limit / API Abuse** | Medium | `RateLimitMiddleware` restricts API keys and users to a maximum of **10 requests per minute** using sliding database timestamp windows. |
| **Replay Attacks** | Medium | Payment confirmations carry encrypted checksum signatures verifying transaction reference uniqueness (`idx_reference_id` index enforcement). |
| **Session Hijacking** | High | Standard session tokens cookies set with strict attributes: `HttpOnly` (blocks JS reading), `Secure` (requires HTTPS), and `SameSite=Strict` (prevents cross-site cookie attachment). |
| **Credential Abuse** | High | All passwords stored using **bcrypt** hashing via native `password_hash($pwd, PASSWORD_BCRYPT)`. |

---

## 2. API Key Security & Storage

API keys are a primary target for compromise in enterprise integrations. SMSFlow treats key storage with production-grade security:
- **Prefix Isolation**: The public token begins with `sf_live_` followed by random secure characters.
- **Hashed Storage**: The database does NOT store the API key in plain text. Only the **SHA-256 hash** (`key_hash`) is saved. 
- **Lookup Optimization**: Indexing utilizes the key prefix (`prefix` column, e.g. first 12 characters) to speed up database queries without exposing the full token hash in raw indexes.
