# API Reference & Versioning Policy

All SMSFlow programmatic endpoints are versioned to guarantee backward compatibility for client integrations.

---

## 1. API Versioning Policy

- **Current Stable Version**: `/api/v1/`
- **Future Versioning Strategy**: Any breaking response payload changes or parameter modifications will be introduced under `/api/v2/`.
- **Deprecation Policy**: Old API versions remain active for a minimum of 12 months after a deprecation notice is issued. Deprecated endpoints return a standard `X-API-Warning: Deprecated` header.

---

## 2. Global Headers

All versioned API endpoints support the following headers:

| Header | Required | Description |
|---|---|---|
| `Authorization` | Yes (if API key) | Bearer token format: `Bearer sf_live_...` |
| `X-Request-ID` | No | Client-supplied unique request identifier. Echoed back in response headers. |
| `X-CSRF-Token` | Yes (for Web POST) | Anti-forgery token verification header. |

---

## 3. API Endpoints

### 3.1 Send SMS Message(s)

- **Endpoint**: `POST /api/v1/sms.php`
- **Authentication**: Yes (Session Cookie or API Key header)
- **Headers**:
  ```http
  Authorization: Bearer sf_live_abc123...
  Content-Type: application/x-www-form-urlencoded
  ```
- **Parameters**:
  - `phone` (string, Required): Comma-separated list of 10-digit phone numbers.
  - `message` (string, Required): The text content to send.
- **Request Example**:
  ```http
  POST /api/v1/sms.php HTTP/1.1
  Host: localhost
  Authorization: Bearer sf_live_abc123...
  Content-Type: application/x-www-form-urlencoded

  phone=9876543210,9999999999&message=Your+verification+code+is+5431
  ```
- **Success Response (200 OK)**:
  ```json
  {
      "status": "success",
      "message": "2 message(s) queued successfully! They will be delivered shortly.",
      "data": {
          "new_balance": 142.50
      },
      "request_id": "8f8b3c92a10e75a6"
  }
  ```
- **Error Responses**:
  - **401 Unauthorized**:
    ```json
    {
        "status": "error",
        "message": "Unauthorized. Authentication required.",
        "request_id": "8f8b3c92a10e75a6"
    }
    ```
  - **429 Too Many Requests**:
    ```json
    {
        "status": "error",
        "message": "Rate limit exceeded. Maximum 10 requests per minute.",
        "request_id": "8f8b3c92a10e75a6"
    }
    ```

---

### 3.2 Health Check Endpoint

- **Endpoint**: `GET /api/v1/health.php`
- **Authentication**: No
- **Success Response (200 OK)**:
  ```json
  {
      "status": "success",
      "message": "System Health Status",
      "data": {
          "status": "ok",
          "version": "1.0.0",
          "database": "connected",
          "queue": "running",
          "sms_provider": "2factor",
          "timestamp": "2026-06-29 19:15:00"
      }
  }
  ```

---

### 3.3 Create Wallet Order

- **Endpoint**: `POST /api/v1/wallet.php`
- **Authentication**: Yes (Session Cookie or API Key)
- **Parameters**:
  - `amount` (float, Required): Net amount to recharge (e.g. `100.00`)
- **Success Response (200 OK)**:
  ```json
  {
      "status": "success",
      "message": "Order created successfully",
      "data": {
          "order_id": "order_Hj29a0fKls",
          "key": "rzp_test_...",
          "amount": 11800,
          "wallet_amount": 100.00,
          "gst": 18.00,
          "total": 118.00
      }
  }
  ```
