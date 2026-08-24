# 04 — PostgreSQL Data Architecture & Data Lifecycle

## 1. Principle

PostgreSQL is the durable source of truth. Redis, browser local storage, WebSocket, and Cloudinary metadata caches must be reconstructible from PostgreSQL/provider records.

## 2. ID strategy

Recommended:

- internal PK: `bigint generated identity` for high-volume joins;
- `public_id` ULID/UUID unique for URLs/API;
- never expose predictable internal numeric IDs for sensitive resource lookup if unnecessary.

Tables may use UUID primary if team strongly prefers, but be consistent.

## 3. Time

- DB timestamps stored UTC;
- UI renders timezone preference, default Asia/Jakarta if business requires;
- exam expiry uses server UTC timestamp;
- never use browser clock as authority.

## 4. Money

Use integer minor unit:

```text
amount_minor bigint
currency char(3) = IDR
```

For IDR, minor unit can equal rupiah amount based on provider representation, but domain helper must be consistent.

Avoid float for money.

## 5. Status values

Use backed enums/check constraints where practical.

Examples:

```text
users.status: active, suspended, disabled
plans.status: draft, active, archived
orders.status: pending, paid, failed, expired, cancelled, refunded, partially_refunded
subscriptions.status: pending, active, expired, cancelled, revoked
exams.status: draft, scheduled, active, closed, archived
attempts.status: in_progress, submitted, auto_submitted, expired, invalidated
posts.status: draft, scheduled, published, archived
support_tickets.status: open, pending_member, pending_staff, resolved, closed
```

## 6. Transaction boundaries

### Registration

Transaction:

- create user;
- create profile;
- record legal consent refs.

OTP generation/send happens after commit.

### Payment webhook

Transaction:

- insert/lock provider event;
- transition payment/order;
- create/activate subscription;
- snapshot entitlements;
- create business audit.

Notification job after commit.

### Exam start

Transaction + distributed lock:

- validate availability/entitlement/max attempt;
- create attempt;
- select immutable question versions;
- write attempt items/order;
- set `expires_at`;
- commit.

### Exam submit

Transaction + row/distributed lock:

- re-read attempt;
- reject if finalized;
- force expiry if needed;
- calculate server score from stored answers + versioned keys;
- finalize attempt;
- update durable leaderboard entry;
- commit;
- update Redis/broadcast after commit.

## 7. High-volume tables

Expected high volume:

- `exam_attempts`;
- `exam_attempt_items`;
- `exam_answers`;
- `audit_logs`;
- `notifications`;
- `activity_events`/security events;
- `leaderboard_entries` depending season/exam count.

Plan indexes before launch.

## 8. Index strategy examples

```text
users(email) UNIQUE
users(public_id) UNIQUE
users(status, created_at)

subscriptions(user_id, status, ends_at)
subscriptions(public_id) UNIQUE

orders(user_id, created_at DESC)
orders(status, created_at)
payments(provider, provider_payment_id) UNIQUE
payment_webhook_events(provider, provider_event_id) UNIQUE

posts(slug) UNIQUE
posts(status, published_at DESC)
posts(category_id, status, published_at DESC)

questions(category_id, status)
question_versions(question_id, version_no) UNIQUE

exam_attempts(user_id, exam_id, status)
exam_attempts(exam_id, status, submitted_at)
exam_attempts(public_id) UNIQUE

exam_attempt_items(attempt_id, position) UNIQUE
exam_attempt_items(attempt_id, question_version_id)

exam_answers(attempt_id, attempt_item_id) UNIQUE
exam_answers(attempt_id, updated_at)

leaderboard_entries(scope_type, scope_id, user_id) UNIQUE
leaderboard_entries(scope_type, scope_id, rank_sort_key DESC)

audit_logs(actor_user_id, created_at DESC)
audit_logs(entity_type, entity_id, created_at DESC)
```

Use `EXPLAIN (ANALYZE, BUFFERS)` on queries discovered hot in load test.

## 9. JSONB usage

Use only for flexible metadata where relational querying is not core:

- provider raw non-sensitive metadata subset;
- UI/CMS structured config;
- audit change JSON;
- question optional metadata.

Do not hide core query fields/status/money/permission in JSONB.

## 10. Soft deletes

Recommended for:

- blog content;
- content/question records when safe;
- user soft deactivation if legal/business requires.

Do not soft-delete financial/audit event history as a substitute for immutable records.

Question versions referenced by attempts must never be physically removed while attempt/result retention needs them.

## 11. Immutable/versioned records

Version:

- question content + options + answer key;
- legal terms/privacy;
- published exam definition/snapshot;
- plan entitlement snapshot at subscription activation;
- scoring/ranking formula version.

Historical result must remain explainable after current content changes.

## 12. Retention baseline

Retention policy must become explicit before production. Suggested categories:

- account/profile: while account active + legal retention;
- auth/security events: limited period, e.g. 90–365 days depending need;
- OTP challenge: Redis TTL minutes, event metadata shorter retention;
- exam answers/results: product/legal retention, generally long enough for member access/support;
- payment/order: financial retention according to applicable obligations;
- audit log: long-lived for privileged actions;
- queue failed payload: scrub sensitive data + limited retention;
- raw webhook body: only if needed, encrypted/scrubbed, with retention.

Legal owner must approve exact durations.

## 13. Backups

Minimum:

- scheduled PostgreSQL backup;
- off-host copy;
- encryption;
- retention rotation;
- restore test;
- backup monitoring.

“Backup exists” is not enough; restore must be tested.

## 14. PgBouncer

Add when concurrent PHP-FPM/app replicas create too many DB connections.

Use transaction pooling only after compatibility test with framework/query behavior. Monitor connection pool saturation and queue wait.

## 15. Read replica

Not initial requirement. Add only when read pressure justifies complexity. Never direct fresh exam answer confirmation or payment state transition to lagging replica.
