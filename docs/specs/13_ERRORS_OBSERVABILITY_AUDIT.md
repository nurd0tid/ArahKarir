# 13 — Error Handling, Logging, Observability, Audit & Health

## 1. Goal

Saat user melihat pesan sederhana, engineer harus bisa menemukan penyebab teknis melalui `request_id`, structured log, audit, queue metrics, provider logs, dan health checks.

## 2. Separation

### User response

Safe:

```text
code: EXAM_ATTEMPT_EXPIRED
message: Waktu tryout telah berakhir.
request_id: 01K...
```

### Internal log

Can contain:

- exception class;
- stack trace;
- route;
- correlation ID;
- safe resource IDs;
- timing;
- release;
- provider status code.

Never send internal trace to browser.

## 3. Structured application log

Recommended JSON fields:

```json
{
  "timestamp": "...",
  "level": "error",
  "request_id": "01K...",
  "route": "api.exam.answers.update",
  "method": "PUT",
  "status": 500,
  "duration_ms": 142,
  "user_public_id": "01K...",
  "attempt_public_id": "01K...",
  "exception": "App\\Exceptions\\...",
  "error_fingerprint": "...",
  "release": "2026.08.23.1"
}
```

## 4. Sensitive logging denylist

Never log:

- password/password_confirmation;
- plaintext OTP;
- password reset token;
- session ID/cookie;
- bearer token;
- Cloudinary API secret;
- SMTP password;
- payment secret/signature secret;
- answer key bulk payload;
- full credit/payment sensitive fields;
- unredacted rich PII when not needed.

## 5. Request body logging

Default do not log full bodies globally.

Use explicit safe fields per endpoint or metadata-only logging.

For exam answer, log IDs/sequence/result, not question text/answer key.

## 6. Error exception mapping

Domain exceptions map deterministically:

```text
EntitlementMissingException -> 403 ENTITLEMENT_MISSING
AttemptExpiredException -> 409/422 EXAM_ATTEMPT_EXPIRED (choose contract consistently)
StaleAnswerException -> 409 EXAM_STALE_ANSWER_REJECTED
OtpExpiredException -> 422 AUTH_OTP_EXPIRED
ProviderUnavailableException -> 503 SERVICE_UNAVAILABLE
```

Unexpected exceptions -> 500 `INTERNAL_ERROR`.

## 7. Audit log vs app log

### App log

Operational/technical, can rotate.

### Audit log

Business/security immutable-ish history:

- actor;
- action;
- target;
- old/new selected values;
- reason;
- timestamp;
- request_id;
- safe IP/device metadata if policy permits.

Audit is queryable from admin based on permission.

## 8. Audit events mandatory

- role/permission assignment;
- privileged account create/disable;
- user suspension;
- subscription manual adjust/revoke;
- price change;
- refund;
- payment manual reconciliation;
- answer-key change;
- exam publish/archive/invalidate attempt;
- scoring config change;
- ranking formula/season change;
- blog/legal publish;
- protected media delete;
- maintenance mode;
- feature flag;
- system settings.

## 9. Audit reason

Require reason on:

- subscription extension/revoke;
- refund/manual payment state override;
- attempt invalidate/reset;
- score adjustment exception;
- role elevation;
- user suspension;
- maintenance toggle.

## 10. Error pages and ownership

### Laravel-rendered

- 403;
- 404;
- 419;
- 429;
- 500 when Laravel can render;
- 503 maintenance if framework available.

### Nginx static fallback

- 502;
- 503 if upstream completely unavailable;
- 504.

Static pages must not depend on DB/Redis/Vite dev server.

## 11. Error page design

Shared brand-minimal layout:

```text
[Logo]
[Large status code / illustration]
[Human message]
[Request ID for 5xx]
[Primary CTA]
[Secondary support link]
```

No giant technical text.

## 12. Metrics

### Web/app

- request throughput;
- p50/p95/p99 latency;
- 4xx/5xx rate;
- top slow routes;
- PHP-FPM saturation.

### PostgreSQL

- active connections;
- pool wait;
- slow query;
- locks/deadlocks;
- cache hit;
- storage;
- vacuum health.

### Redis

- latency;
- used memory;
- evictions;
- connected clients;
- queue depth;
- blocked clients;
- hit rate where useful.

### Horizon

- queue throughput;
- wait time;
- failed jobs;
- runtime;
- retries.

### Exam

- active attempts;
- starts/min;
- answer saves/sec;
- answer save error rate;
- stale answer reject count;
- submit latency;
- auto-submit count;
- reconnect events;
- concurrent-session violations.

### Reverb

- active connections;
- messages;
- disconnects;
- process health.

### External

- Cloudinary upload/access error rate;
- Mailtrap send failure;
- payment webhook failure/lag.

## 13. Alert examples

Page/urgent:

- 5xx spike;
- DB unavailable;
- Redis unavailable during exam window;
- answer save error > threshold;
- payment webhook processing stopped;
- queue critical-mail/ranking lag > SLO;
- disk nearly full;
- backup failed.

Warning:

- rising p95 latency;
- repeated OTP abuse;
- Reverb down while HTTP healthy;
- Cloudinary transient failures.

## 14. Health endpoints

### `/up`

Cheap liveness route, no expensive dependency query.

### `/health/ready`

Authenticated/internal or restricted readiness:

- app boot;
- DB minimal query;
- Redis ping;
- optional queue heartbeat age.

Do not expose detailed topology/secrets publicly.

### Admin health dashboard

Permission `health.view`:

- status badges;
- last check;
- queue lag;
- DB/Redis status;
- scheduler heartbeat;
- recent deployment version.

## 15. Scheduler heartbeat

Write timestamp to Redis/DB periodically. Alert if stale, because subscription expiry/reminders/reconciliation may silently stop if scheduler dies.

## 16. Queue failed job handling

- failed job visible in Horizon;
- alert for critical queues;
- retry only idempotent jobs;
- never blindly retry payment/side-effect without idempotency;
- redact payload logging.

## 17. Error budget/SLO starting point

Before real traffic, define provisional:

- public p95 server response target;
- exam answer save p95 target;
- submission p95 target;
- critical API availability;
- leaderboard update latency.

After first load/production data, revise using measurements instead of guesses.

## 18. Incident runbook

Minimum runbooks:

- PostgreSQL down;
- Redis down;
- exam spike/saturation;
- answer save errors;
- payment webhook outage;
- SMTP outage;
- Cloudinary outage;
- Reverb outage;
- deploy regression;
- disk full;
- certificate expiry issue.

Each includes detection, impact, safe mitigation, rollback, verification, postmortem data.

## V3 — Additional domain error codes

Canonical additions:

```text
PROFILE_INCOMPLETE
SEASON_NOT_AVAILABLE
TRIAL_NOT_ELIGIBLE
TRIAL_LIMIT_REACHED
ENTITLEMENT_REQUIRED
EXAM_CURRENT_QUESTION_ANSWER_REQUIRED
EXAM_ANSWER_SAVE_CONFLICT
EXAM_PROGRESS_NOT_ALLOWED
QUESTION_REPORT_CREATED
QUESTION_REPORT_ALREADY_OPEN
QUESTION_REPORT_RATE_LIMITED
QUESTION_REPORT_NOT_FOUND
QUESTION_REPORT_FORBIDDEN
```

Frontend displays safe `message`; `code` remains for branching/log/tests.

## V4 — Support-facing error correlation

Frontend shows human `message`; support/ops uses machine `code` + `request_id`.

Examples that should be searchable in structured log/audit:

```text
PROFILE_INCOMPLETE
SUBSCRIPTION_REQUIRED
EXAM_CURRENT_QUESTION_ANSWER_REQUIRED
EXAM_ATTEMPT_EXPIRED
EXAM_ATTEMPT_FINALIZED
QUESTION_REPORT_CREATED
QUESTION_REPORT_RATE_LIMITED
LIVE_CLASS_NOT_OPEN
LIVE_CLASS_SUBSCRIPTION_REQUIRED
LIVE_CLASS_ENDED
VIDEO_PROVIDER_UNAVAILABLE
```

Do not log:

- raw password/OTP;
- answer key in generic request context;
- full Zoom URL/passcode;
- Cloudinary API secret/signed token;
- payment card/provider secret.

Question-report logs can include report public ID, attempt public ID, question-version internal/public safe identifier, but member reason text should not be duplicated into broad operational logs unless necessary; keep it in the protected report record.
