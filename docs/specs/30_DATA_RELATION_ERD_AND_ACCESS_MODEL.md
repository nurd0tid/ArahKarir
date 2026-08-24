# 30 — Integrated Data Relations, ERD, Access Model, dan High-Volume Boundaries

Dokumen ini adalah peta relasi lintas domain. Detail kolom tetap di `17_DATABASE_SCHEMA_CATALOG.md`.

## 1. Core identity + access ERD

```mermaid
erDiagram
    USERS ||--|| USER_PROFILES : has
    USERS ||--o{ USER_SEASON_PREFERENCES : selects
    SEASONS ||--o{ USER_SEASON_PREFERENCES : selected_by
    USERS }o--o{ ROLES : assigned
    ROLES }o--o{ PERMISSIONS : bundles
    USERS ||--o{ USER_SESSIONS : signs_in
    USERS ||--o{ VERIFICATION_EVENTS : verifies
```

Role permission menentukan **apa yang boleh dilakukan**, sedangkan subscription entitlement menentukan **learning product apa yang boleh digunakan**. Jangan campur RBAC dengan plan.

## 2. Program / season / stage

```mermaid
erDiagram
    SEASONS ||--o{ STAGES : contains
    STAGES ||--o{ EXAMS : has
    STAGES ||--o{ BOOSTER_SETS : has
    STAGES ||--o{ MATERIALS : has
    STAGES ||--o{ VIDEO_LESSONS : has
    STAGES ||--o{ LIVE_CLASSES : schedules
    STAGES ||--o{ FLASHCARD_DECKS : groups
```

## 3. Commerce -> entitlement

```mermaid
erDiagram
    USERS ||--o{ ORDERS : creates
    ORDERS ||--o{ ORDER_ITEMS : contains
    ORDERS ||--o{ PAYMENTS : paid_by
    USERS ||--o{ SUBSCRIPTIONS : owns
    PLANS ||--o{ PLAN_FEATURES : grants
    FEATURES ||--o{ PLAN_FEATURES : included
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_ENTITLEMENTS : snapshots
    FEATURES ||--o{ SUBSCRIPTION_ENTITLEMENTS : grants
```

Resource access tidak mengecek `plan.name`. Resource memiliki `required_feature_code` / relation feature.

## 4. Question bank

Recommended separation:

```mermaid
erDiagram
    QUESTION_CATEGORIES ||--o{ QUESTIONS : categorizes
    QUESTIONS ||--o{ QUESTION_VERSIONS : versions
    QUESTION_VERSIONS ||--o{ QUESTION_OPTIONS : options
    QUESTION_VERSIONS ||--|| QUESTION_ANSWER_KEYS : protected_key
```

`QUESTION_ANSWER_KEYS` direkomendasikan sebagai table/service boundary terpisah agar serializer member tidak mudah ikut membawa correct answer.

### Question types

```text
single_choice
multiple_choice        # only when product needs it
tri_state_statement    # Benar/Salah/Tidak Dapat Ditentukan
numeric_input
short_text_exact       # use sparingly, normalized comparator
passage_single_choice
image_single_choice
speed_item
```

Setiap type memiliki validator + renderer + scorer eksplisit.

## 5. Exam relation

```mermaid
erDiagram
    EXAMS ||--o{ EXAM_SECTIONS : contains
    EXAM_SECTIONS ||--o{ EXAM_ITEMS : references
    QUESTION_VERSIONS ||--o{ EXAM_ITEMS : pinned_version
    USERS ||--o{ EXAM_ATTEMPTS : starts
    EXAMS ||--o{ EXAM_ATTEMPTS : attempted
    EXAM_ATTEMPTS ||--o{ EXAM_ATTEMPT_ITEMS : snapshots
    EXAM_ATTEMPT_ITEMS ||--o| EXAM_ANSWERS : answered
```

Attempt item harus menyimpan snapshot/reference immutable yang cukup agar reorder/republish masa depan tidak mengubah attempt lama.

## 6. Question reporting relation

```mermaid
erDiagram
    USERS ||--o{ QUESTION_REPORTS : submits
    EXAM_ATTEMPTS ||--o{ QUESTION_REPORTS : context
    EXAM_ATTEMPT_ITEMS ||--o{ QUESTION_REPORTS : exact_item
    QUESTION_VERSIONS ||--o{ QUESTION_REPORTS : exact_version
    QUESTION_REPORTS ||--o{ QUESTION_REPORT_EVENTS : history
    USERS ||--o{ QUESTION_REPORT_EVENTS : acts
```

Recommended report fields:

```text
id ULID
public_id
user_id
exam_attempt_id
exam_attempt_item_id
question_version_id
reason_text
status
assigned_to nullable
resolution_code nullable
resolution_note nullable
replacement_question_version_id nullable
reported_remaining_seconds nullable
created_at
resolved_at nullable
```

Member input hanya reason text. Context trusted berasal server.

## 7. Live class relation

```mermaid
erDiagram
    MENTORS ||--o{ LIVE_CLASSES : teaches
    STAGES ||--o{ LIVE_CLASSES : schedules
    FEATURES ||--o{ LIVE_CLASSES : protects
    LIVE_CLASSES ||--o{ LIVE_CLASS_ATTENDEES : has
    LIVE_CLASSES ||--o| VIDEO_LESSONS : recording
```

## 8. Ranking relation

```mermaid
erDiagram
    EXAM_ATTEMPTS ||--o| LEADERBOARD_ENTRIES : contributes
    RANKING_SEASONS ||--o{ LEADERBOARD_ENTRIES : groups
    USERS ||--o{ LEADERBOARD_ENTRIES : ranked
```

PostgreSQL = canonical. Redis sorted set = hot/read optimization.

## 9. High-volume tables

Likely highest growth:

- `exam_answers`;
- `exam_attempt_items`;
- `exam_attempt_events`;
- `audit_logs`;
- `notifications`;
- `xp_ledger`;
- `leaderboard_snapshots` if used.

Required:

- index by attempt/user/time;
- avoid N+1;
- bounded pagination/cursor for event logs;
- retention/partition strategy only after measured need, but schema should not prevent it.

## 10. Exam write hot path

Answer write must avoid unrelated work:

```text
validate auth/attempt/version/client_seq
-> short DB transaction
-> upsert answer
-> commit
-> response saved
-> async telemetry/analytics after commit
```

Do not synchronously:

- recalculate global ranking;
- send email;
- call Cloudinary;
- write large audit payload;
- rebuild entire score history.

## 11. Redis ownership

Redis keys examples:

```text
session:{...}
rate:login:{ip/email}
lock:attempt-finalize:{attempt}
cache:entitlements:{user}:{season}
leaderboard:exam:{exam}
leaderboard:season:{season}
reverb:...
otp:email:{user}
```

Redis may be lost and rebuilt for cache/leaderboard. OTP/session have their own lifecycle. Final answers/subscription/payment/ranking durable source remain PostgreSQL.

## 12. File/media references

DB stores provider-neutral identity:

```text
provider
public_id / provider_asset_id
resource_type
visibility
mime_type
bytes
width/height/duration
checksum optional
```

Do not persist expiring signed URLs as canonical.

## 13. Deletion and audit

Deleting user should not corrupt financial/exam history. Use anonymization/retention policy where legal/business requires.

Question version used by attempt cannot be hard deleted.

Payment webhook event retained for reconciliation.

## 14. Access decision composition

For member content:

```text
Authenticated?
  -> verified?
  -> account active?
  -> profile gate satisfied?
  -> season visible?
  -> resource published?
  -> resource free OR subscription entitlement OR audited manual grant?
  -> route-specific policy?
```

For admin:

```text
authenticated
-> backoffice role context
-> exact permission
-> policy scope/assignment
-> sensitive action re-auth if configured
```

## 15. API serialization rule

Member-facing resources use dedicated Resource/DTO. Never serialize relation trees that can include:

- answer key;
- Zoom URL;
- private Cloudinary identifiers that enable bypass;
- internal admin notes;
- payment provider raw payload;
- audit secret context.

## 16. Acceptance

- FK relationships match domain;
- no role-plan coupling;
- correct answer separated from active member payload;
- question report resolves exact version;
- live class join URL protected;
- Redis loss does not lose durable exam/payment/subscription state;
- high-volume paths have required indexes and query tests.
