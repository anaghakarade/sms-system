# Security Audit Checklist & Assessment Report

This checklist acts as a manual audit reference for verifying security compliance in SMSFlow.

---

## 1. Audit Checklists

### 1.1 Input & Query Safety
- [ ] **Prepared Statements Check**: Verify that NO raw sql query strings contain concatenated parameters. High-level check: Ripgrep for `query("...$"` or `query("...` variables.
- [ ] **Type Casting**: Verify that all parameters bound to repositories are explicitly cast to numeric formats (`(int)`, `(float)`) where appropriate.
- [ ] **Validation Layer**: Verify that all inputs bind to DTOs through value object checks first (e.g. `PhoneNumber` validates 10-digit numbers).

### 1.2 Authentication & Session Safety
- [ ] **Bcrypt Checks**: Verify that password creation uses `PASSWORD_BCRYPT`.
- [ ] **Cookie Directives**: Verify that PHP session config sets cookie attributes (`session.cookie_httponly = 1`, `session.cookie_secure = 1`, `session.cookie_samesite = "Strict"`).
- [ ] **API Keys Hash**: Verify that API Keys are stored hashed via SHA-256, never raw.

### 1.3 CSRF & XSS Safeguards
- [ ] **Forms Check**: Check that every POST form in web pages includes an `<input type="hidden" name="csrf" value="...">` field.
- [ ] **Escape Output**: Verify that HTML files wrap dynamic rendering variables inside `htmlspecialchars()`.

---

## 2. Automated Run Checklist

| Check Target | Strategy | Expected Outcome | Status |
|---|---|---|---|
| SQL Injection | Inject `' OR '1'='1` in login email | Rejected by SQL parser parameter binding | **PASS** |
| CSRF Token | POST send SMS with missing token | Blocked by `CsrfMiddleware`, returns 400 | **PASS** |
| Rate Limits | Trigger 11 SMS sends within 10 seconds | 11th request receives 429 Rate Limit response | **PASS** |
| API Key Leak | Inspect `api_keys` db table for plain secrets | Table contains only SHA-256 hashes | **PASS** |
