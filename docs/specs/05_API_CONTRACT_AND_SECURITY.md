# 05 — API Contract, Authentication & Security Standards

## 1. API boundary

Versioned prefix:

```text
/api/v1
```

Public website may use normal Blade web routes. Interactive exam/member/admin operations may expose JSON endpoints under `/api/v1` where a stable contract is useful.

## 2. First-party browser authentication

Prefer:

- Laravel secure session cookie;
- HttpOnly;
- Secure in production;
- SameSite policy;
- CSRF protection;
- Sanctum stateful cookie authentication for first-party API endpoints if used.

Do **not** store long-lived bearer tokens in browser `localStorage`.

## 3. Future API clients

If native/mobile or trusted integration appears later:

- Sanctum token with explicit abilities for simple first-party use cases;
- rotate/revoke tokens;
- separate rate limits;
- never reuse browser CSRF assumptions;
- OAuth/Passport only after a real OAuth requirement.

## 4. CORS

Default same-origin => no broad CORS needed.

If cross-origin client added:

- exact allowed origins;
- no wildcard with credentials;
- restrict methods/headers;
- environment-specific;
- preflight test.

## 5. Required JSON envelope

### Success

```json
{
  "success": true,
  "code": "AUTH_EMAIL_VERIFIED",
  "message": "Email berhasil diverifikasi.",
  "data": {
    "redirect_to": "/member/dashboard"
  },
  "errors": null,
  "meta": {
    "request_id": "01K35...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

### Paginated list

```json
{
  "success": true,
  "code": "BLOG_POSTS_LISTED",
  "message": "Artikel berhasil dimuat.",
  "data": [
    {}
  ],
  "errors": null,
  "meta": {
    "request_id": "01K35...",
    "timestamp": "2026-08-23T10:00:00Z",
    "pagination": {
      "page": 2,
      "per_page": 12,
      "total": 87,
      "last_page": 8,
      "has_next": true,
      "has_previous": true
    }
  }
}
```

### Validation error

```json
{
  "success": false,
  "code": "VALIDATION_FAILED",
  "message": "Beberapa data belum valid.",
  "data": null,
  "errors": {
    "email": ["Format email tidak valid."],
    "password": ["Password minimal 8 karakter."]
  },
  "meta": {
    "request_id": "01K35...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

### Internal error

```json
{
  "success": false,
  "code": "INTERNAL_ERROR",
  "message": "Terjadi kendala pada server. Silakan coba kembali.",
  "data": null,
  "errors": null,
  "meta": {
    "request_id": "01K35...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

Never include exception, SQL, file path, stack trace.

## 6. Error code taxonomy

### Authentication

```text
AUTH_INVALID_CREDENTIALS
AUTH_ACCOUNT_SUSPENDED
AUTH_EMAIL_UNVERIFIED
AUTH_OTP_SENT
AUTH_OTP_INVALID
AUTH_OTP_EXPIRED
AUTH_OTP_ATTEMPTS_EXCEEDED
AUTH_OTP_RESEND_COOLDOWN
AUTH_SESSION_EXPIRED
AUTH_REAUTH_REQUIRED
```

### Authorization

```text
RBAC_FORBIDDEN
RESOURCE_NOT_OWNED
ACTION_NOT_ALLOWED_IN_STATE
```

### Subscription

```text
SUBSCRIPTION_REQUIRED
SUBSCRIPTION_EXPIRED
ENTITLEMENT_MISSING
PLAN_UNAVAILABLE
```

### Exam

```text
EXAM_NOT_FOUND
EXAM_NOT_AVAILABLE
EXAM_NOT_STARTED
EXAM_CLOSED
EXAM_MAX_ATTEMPTS_REACHED
EXAM_ATTEMPT_STARTED
EXAM_ATTEMPT_IN_PROGRESS
EXAM_ATTEMPT_EXPIRED
EXAM_ATTEMPT_ALREADY_FINALIZED
EXAM_ANSWER_SAVED
EXAM_STALE_ANSWER_REJECTED
EXAM_SUBMITTED
EXAM_AUTO_SUBMITTED
EXAM_REVIEW_NOT_AVAILABLE
```

### Payment

```text
ORDER_CREATED
ORDER_NOT_PAYABLE
PAYMENT_PENDING
PAYMENT_PAID
PAYMENT_FAILED
PAYMENT_WEBHOOK_INVALID
PAYMENT_EVENT_DUPLICATE
REFUND_NOT_ALLOWED
```

### Storage

```text
MEDIA_INVALID_TYPE
MEDIA_TOO_LARGE
MEDIA_ACCESS_DENIED
MEDIA_UPLOAD_FAILED
MEDIA_NOT_FOUND
```

### System

```text
VALIDATION_FAILED
RATE_LIMIT_EXCEEDED
RESOURCE_NOT_FOUND
CONFLICT
SERVICE_UNAVAILABLE
SYSTEM_MAINTENANCE
INTERNAL_ERROR
```

## 7. HTTP status mapping

| Status | Use |
|---:|---|
| 200 | successful GET/PUT/PATCH/action with response |
| 201 | created resource/order/attempt where appropriate |
| 202 | accepted async work such as queued export/email resend |
| 204 | successful no-content operation |
| 400 | malformed/unsupported business request if no more specific status |
| 401 | unauthenticated/token invalid |
| 403 | authenticated but forbidden/entitlement missing |
| 404 | resource absent or intentionally hidden |
| 409 | state conflict, duplicate start/submit depending semantics |
| 419 | web CSRF/session expired (Laravel web flow) |
| 422 | validation failure |
| 429 | throttled |
| 500 | unexpected server error |
| 503 | maintenance/dependency unavailable when appropriate |

Do not use 401 for authorization failure.

## 8. Request ID

Middleware:

- accept safe client request id only if format approved, otherwise generate ULID;
- store in request context;
- send `X-Request-ID` header;
- include in JSON meta;
- include in logs;
- include on friendly 500 page.

## 9. Idempotency

Required for:

- payment webhook by provider event ID;
- exam submit;
- subscription activation;
- risky admin retry action;
- optionally order creation if client may retry.

For generic API idempotency key:

```text
Idempotency-Key: <uuid/ulid>
```

Key scope includes user + endpoint + key. Store response fingerprint/operation outcome with TTL if appropriate; durable business invariant remains DB-enforced.

## 10. Authorization chain

Protected endpoint order conceptually:

1. authenticate;
2. account status;
3. verified email if required;
4. permission/policy;
5. ownership;
6. entitlement;
7. resource state;
8. validation;
9. business action.

Avoid leaking existence of sensitive resources to unauthorized users.

## 11. Rate limits

Redis-backed Laravel rate limiter.

Baseline examples, configurable after load test:

- login: per email+IP, low threshold;
- OTP send: per user/email/IP, strict;
- OTP verify: max attempts/challenge plus per IP;
- forgot password: strict generic response;
- public search: moderate;
- exam start: per member/exam;
- exam answer save: sufficiently high for autosave, keyed by attempt/member; do not throttle normal client behavior;
- exam submit: low but idempotent;
- support ticket creation: moderate;
- admin exports: low.

Return 429 + `Retry-After` where practical.

## 12. Input security

- server validation every endpoint;
- enum allowlists;
- max length;
- file MIME + byte size + provider restrictions;
- sanitize rich text using allowlist sanitizer;
- parameterized ORM/query builder;
- no mass assignment of sensitive fields;
- URL validation for embed providers;
- disallow arbitrary iframe HTML.

## 13. Output security

- Blade escaping by default;
- sanitized trusted HTML only for CMS rich text;
- JSON resource allowlist;
- correct answer excluded from active exam payload;
- private Cloudinary URLs signed/time-limited;
- user PII minimized by role.

## 14. Security headers

Recommended after compatibility test:

```text
Strict-Transport-Security
Content-Security-Policy
X-Content-Type-Options: nosniff
Referrer-Policy
Permissions-Policy
frame-ancestors via CSP
```

CSP must explicitly allow required Cloudinary image/media host and configured video iframe providers. Avoid `unsafe-inline` where feasible; use nonce/hash strategy.

## 15. API access misconception

“API agar tidak mudah diakses” tidak berarti menyembunyikan URL. Browser endpoints dapat diketahui melalui network tools.

Security harus berasal dari:

- auth;
- policy;
- entitlement;
- server-side validation;
- CSRF/session controls;
- rate limiting;
- opaque IDs;
- safe response fields;
- signed provider access;
- audit/monitoring.

An endpoint tetap aman walaupun URL-nya diketahui.

## 16. Dependency failure mapping

Examples:

- Redis cache down: app may bypass noncritical cache; critical rate/lock behavior fails safe based on action;
- Cloudinary upload failure: 503/502-style business error `MEDIA_UPLOAD_FAILED`, do not pretend saved;
- Mailtrap unavailable: registration exists but email job retries; UI informs email delivery pending/retry;
- payment provider timeout: order remains pending, never mark paid;
- Reverb down: realtime UI falls back to refresh/poll, source data remains correct.

## V3 — API exposure model for member/exam features

A browser application cannot make an HTTP API “invisible”. Security must assume users can see routes and network requests. Protection is enforced by authentication, authorization, entitlement, opaque identifiers, rate limits, validation, and safe payload minimization.

For active exam APIs:

- require authenticated verified Member;
- require attempt ownership;
- require valid attempt state;
- require current resource entitlement or frozen attempt grant;
- use opaque public IDs/tokens;
- never return correct answer/explanation during active attempt;
- never trust client score, timer, price, XP, ranking, or access flag;
- apply endpoint-specific rate limits;
- use CSRF for same-origin session-authenticated writes;
- log request ID, route, result code, user public ID and attempt public ID, not answer key/secrets;
- response `message` is user-safe; frontend must not surface `code` as raw user copy unless mapped intentionally.

### Example report-question response

201:

```json
{
  "success": true,
  "code": "QUESTION_REPORT_CREATED",
  "message": "Laporan soal berhasil dikirim.",
  "data": {
    "report_id": "01K...",
    "status": "open"
  },
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T11:30:00Z"
  }
}
```

409 duplicate:

```json
{
  "success": false,
  "code": "QUESTION_REPORT_ALREADY_OPEN",
  "message": "Laporan untuk soal dan jenis masalah ini sudah pernah dikirim.",
  "data": null,
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T11:31:00Z"
  }
}
```

## V4 — Additional error codes and protected-link rules

### Learning / live class

```text
LIVE_CLASS_NOT_FOUND
LIVE_CLASS_SUBSCRIPTION_REQUIRED
LIVE_CLASS_NOT_OPEN
LIVE_CLASS_ENDED
LIVE_CLASS_CANCELLED
LIVE_CLASS_JOIN_RATE_LIMITED
RECORDING_NOT_AVAILABLE
RECORDING_SUBSCRIPTION_REQUIRED
VIDEO_PROVIDER_UNAVAILABLE
```

### Question report / exam navigation

```text
EXAM_CURRENT_QUESTION_ANSWER_REQUIRED
EXAM_ATTEMPT_FINALIZED
QUESTION_REPORT_CREATED
QUESTION_REPORT_ALREADY_OPEN
QUESTION_REPORT_RATE_LIMITED
QUESTION_REPORT_VALIDATION_FAILED
```

### Protected URL principle

Do not treat an obscure URL as authorization.

- raw Zoom URL is not returned in unauthorized class list/detail;
- protected Cloudinary URLs are short-lived and generated only after authorization;
- active exam never returns answer key;
- group premium invite URL is returned only after entitlement check;
- provider secret/passcode is never included in generic API resources.

### Sensitive action anti-enumeration

Where account enumeration is risky (forgot password/resend verification), external `message` may be generic while internal `code`/audit remains safe. Do not leak whether arbitrary email exists unless product explicitly needs it.
