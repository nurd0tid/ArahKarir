# 23 — System Relationships, Domain Boundaries, dan Data Flow

Dokumen ini menjelaskan relasi sehingga agent tidak membuat tabel/fitur terpisah yang tidak saling konsisten.

## 1. Bounded domains

```text
Identity & Auth
RBAC
Member Profile & Season
Commerce & Subscription
Entitlement
Learning Content
Exam / Question Bank
Question Quality Reports
Gamification / XP
Ranking / Analytics
CMS / Blog
Media
Notifications / Email
Audit / Observability
```

Setiap domain boleh memiliki Action/Service sendiri, tetapi tidak boleh duplikasi source of truth.

## 2. High-level relationship

```mermaid
erDiagram
    USERS ||--|| USER_PROFILES : has
    USERS ||--o{ USER_SESSIONS : owns
    USERS ||--o{ USER_SEASON_PREFERENCES : selects
    SEASONS ||--o{ USER_SEASON_PREFERENCES : selected

    USERS ||--o{ ORDERS : places
    ORDERS ||--o{ PAYMENTS : has
    USERS ||--o{ SUBSCRIPTIONS : owns
    PLANS ||--o{ SUBSCRIPTIONS : grants
    SUBSCRIPTIONS ||--o{ ENTITLEMENT_GRANTS : produces
    USERS ||--o{ ENTITLEMENT_GRANTS : receives

    SEASONS ||--o{ STAGES : contains
    STAGES ||--o{ LEARNING_RESOURCES : contains
    STAGES ||--o{ EXAM_SETS : contains
    EXAM_SETS ||--o{ EXAM_SUBTESTS : has
    EXAM_SUBTESTS ||--o{ EXAM_SET_QUESTIONS : maps
    QUESTION_VERSIONS ||--o{ EXAM_SET_QUESTIONS : used_by

    USERS ||--o{ EXAM_ATTEMPTS : starts
    EXAM_SETS ||--o{ EXAM_ATTEMPTS : instantiated
    EXAM_ATTEMPTS ||--o{ EXAM_ATTEMPT_SUBTESTS : contains
    EXAM_ATTEMPT_SUBTESTS ||--o{ EXAM_ANSWERS : saves
    QUESTION_VERSIONS ||--o{ EXAM_ANSWERS : answered

    EXAM_ATTEMPTS ||--o{ QUESTION_REPORTS : context
    QUESTION_VERSIONS ||--o{ QUESTION_REPORTS : reported
    USERS ||--o{ QUESTION_REPORTS : creates

    USERS ||--o{ XP_LEDGER : earns
    EXAM_ATTEMPTS ||--o{ XP_LEDGER : source
    USERS ||--o{ LEADERBOARD_ENTRIES : ranked
    SEASONS ||--o{ LEADERBOARD_ENTRIES : scopes
```

## 3. Identity and public IDs

Internal relational PK may be bigint. External URLs/API use ULID/UUID `public_id` or opaque token.

Never expose sequential question IDs in active exam if it makes scraping trivial.

## 4. Profile + season

`user_profiles` stores personal/education data.

`user_season_preferences` stores active/display preference. It does **not** grant access.

Access to season resources is resolved by entitlement and resource visibility.

## 5. Commerce to entitlement

```mermaid
sequenceDiagram
    participant M as Member
    participant A as Laravel
    participant P as Payment Provider
    participant DB as PostgreSQL
    participant R as Redis

    M->>A: Create order(plan)
    A->>DB: price snapshot + order pending
    A->>P: create payment session
    P-->>M: hosted/payment flow
    P->>A: signed webhook paid
    A->>DB: transaction: payment paid + subscription + grants
    A->>R: invalidate entitlement cache
    A-->>P: 2xx idempotent
```

Browser redirect is not payment truth.

## 6. Entitlement resolution

Input:

- user;
- active grants;
- subscription dates;
- trial grants;
- admin grants/revokes;
- resource requirement.

Output:

```text
allowed bool
reason code
matched_entitlements[] internal
expires_at nullable
```

Cache in Redis only as acceleration; database remains source.

## 7. Learning resources

`learning_resources` can represent metadata while typed tables may hold specifics:

- materials;
- videos;
- live classes;
- recordings;
- flashcard decks;
- group links.

Every protected resource has entitlement requirement relation or policy tag.

## 8. Question bank versioning

```mermaid
flowchart LR
    Q[questions identity] --> V1[question_version v1]
    Q --> V2[question_version v2]
    V1 --> S1[exam_set_question]
    V1 --> A1[historical attempt snapshot]
    V2 --> S2[new exam publication]
```

Question identity groups revisions; question_version is immutable after use.

## 9. Exam attempt snapshot

At attempt creation store snapshot references/order for:

- exam version;
- subtests;
- question versions;
- option order;
- scoring config version;
- instruction version;
- duration/expires_at;
- entitlement decision reference if useful.

This prevents future admin edits from corrupting active attempt.

## 10. Answer durability

PostgreSQL answer row is durable. Redis may hold:

- lock;
- heartbeat;
- derived cache;
- rate limiter;
- realtime event buffer.

Redis loss must not erase accepted answer.

## 11. Question report relationship

Report points to **question_version**, not only question identity.

It also points to attempt/context so reviewer knows exactly what user saw.

If a fix is made, report may reference `resolved_by_question_version_id`.

## 12. XP and gamification

Use append-only-ish ledger:

```text
xp_ledger
- user_id
- season_id nullable
- event_type
- source_type/source_id
- points
- idempotency_key unique
- created_at
```

`users.current_xp` may be derived/cache but ledger is auditable source.

## 13. Ranking relationship

Per-tryout ranking source:

- finalized valid attempt;
- scoring snapshot;
- duration;
- submitted time;
- ranking eligibility flag.

Global/season ranking is derived from qualified attempts, not manual frontend sum.

Persist leaderboard materialization in DB and cache top-N in Redis Sorted Set.

## 14. Redis key namespace

Example only; use versioned namespace:

```text
app:v1:entitlement:user:{userId}
app:v1:otp:{challengeId}
app:v1:exam:lock:{attemptId}
app:v1:exam:heartbeat:{attemptId}
app:v1:leaderboard:{seasonId}:{scope}
app:v1:rate:{limiter}:{identity}
app:v1:cache:public:plans
```

No plaintext password, OTP, secret token, or answer key in general cache/log.

## 15. Queue lanes

Recommended distinct queues:

```text
critical
mail
exam-finalize
ranking
media
notifications
default
low
```

Priorities are deployment config. Worker count adapts to traffic.

Exam finalization cannot be starved behind bulk email/media jobs.

## 16. Request and event trace

Every request gets `request_id`.

Important domain operation may create event/audit IDs:

```text
request_id -> action -> DB changes -> queued job -> external call
```

Log structured fields, not raw sensitive payloads.

## 17. Transaction boundaries

Use DB transaction for:

- payment->subscription/grant state;
- attempt creation + snapshot;
- final score + finalization markers;
- XP ledger + dedupe marker where coupled;
- report resolution + question-version relation when coupled.

Do not call Cloudinary/SMTP/payment remote API while holding a long transaction unless unavoidable and designed.

## 18. Deletion/retention

Hard deletion of user must consider:

- legal/payment retention;
- exam audit integrity;
- ranking anonymization;
- support reports;
- media deletion.

Prefer lifecycle/anonymization policy rather than cascade blindly.

## 19. Data ownership table

| Data | Source of truth | Cache/derived |
|---|---|---|
| User/profile | PostgreSQL | Redis session/cache |
| Roles/permissions | PostgreSQL | framework permission cache |
| OTP validity | Redis challenge + durable event metadata | none |
| Plan/order/payment | PostgreSQL | public plan cache |
| Subscription/grants | PostgreSQL | entitlement cache Redis |
| Question/version | PostgreSQL | published set cache if safe |
| Accepted answer | PostgreSQL | UI local unsynced temporary queue only before ack |
| Timer | PostgreSQL started/expires | Redis heartbeat, browser display |
| Final score | PostgreSQL | leaderboard cache |
| Ranking | PostgreSQL materialization | Redis Sorted Set |
| Media identity | PostgreSQL public_id/cloudinary id | CDN asset bytes |
| Audit | PostgreSQL/log sink | observability indexes |

## 20. Failure principles

- Redis down: degrade cache/realtime/queue-related features safely; accepted durable data remains.
- Reverb down: ranking page can poll/reload; score remains DB.
- Mailtrap/SMTP down: core register may show verification pending and retry queued mail; never mark email verified.
- Cloudinary down: existing cached CDN content may work; uploads fail safely and can retry.
- payment provider timeout: order stays pending, never fabricate paid.
- worker backlog: critical exam finalization queue prioritized and monitored.

## V4 — Live-class and early-finish flows

### Live class join

```mermaid
flowchart TD
    A[Member clicks Join Now] --> B[Authenticate]
    B --> C[Resolve active season/resource]
    C --> D[Resolve entitlement]
    D -->|missing| E[Package purchase flow]
    D -->|allowed| F[Check status + join window]
    F -->|not open| G[Upcoming message]
    F -->|ended| H[Recording/detail]
    F -->|live/open| I[Audit grant]
    I --> J[Server redirect to Zoom]
```

### Sequential answer versus early finish

```mermaid
flowchart LR
    Q[Current question] --> N{Next?}
    N -->|no durable answer| X[409 answer required]
    N -->|saved| Q2[Next question]
    Q --> F{Finish exam?}
    F --> C[Show answered/total confirm]
    C -->|cancel| Q
    C -->|confirm| Z[Idempotent finalize]
```

Early finish is never implemented by bypassing progression rules.
