# 08 — Question Bank, Timed Tryout Engine & Anti-Cheat Security

## 1. Core principle

Exam system is the most data-critical and concurrency-sensitive part of the platform.

Required outcomes:

- no answer loss after acknowledged save;
- refresh can resume;
- timer cannot be extended by client clock;
- stale network response cannot overwrite newer answer;
- duplicate submit is safe;
- published attempt history remains explainable even after question edits;
- answer key is never exposed during active attempt.

## 2. Question bank hierarchy

Suggested:

```text
Stage / Track
  -> Subject / Category
      -> Topic
          -> Question
              -> Question Version
                  -> Options
```

Question metadata:

- type (`single_choice` first; future multi-choice/essay separate);
- difficulty;
- topic;
- tags;
- source/internal note;
- explanation;
- status;
- created_by/reviewed_by;
- version.

## 3. Question versioning

Editing a question used by a published exam/attempt must create a new version instead of mutating historical content.

QuestionVersion snapshot contains:

- stem/body sanitized HTML/structured content;
- optional media reference;
- option texts;
- correct option(s);
- explanation;
- scoring metadata;
- hash/fingerprint.

Historical attempt references exact version.

## 4. Publishing workflow

States:

```text
draft -> in_review -> approved -> published -> archived
```

A simpler team may use draft/published/archived initially, but permission boundaries stay.

Before publish validate:

- question count;
- no missing answer key;
- no duplicate option IDs;
- correct score config;
- duration;
- start/end availability;
- entitlement;
- max attempts;
- review policy;
- ranking eligibility;
- randomization config.

Publish freezes exam version/config for new attempts. Future edits create new publication revision.

## 5. Exam model

Fields conceptually:

- title;
- slug/public_id;
- status;
- duration_seconds;
- available_from/to;
- max_attempts;
- passing_score optional;
- scoring_method/version;
- shuffle_questions;
- shuffle_options;
- ranking_eligible;
- result_visibility policy;
- review_visibility policy;
- entitlement key;
- stage/category;
- instructions;
- publication revision.

## 6. Sections

Exam can have sections with:

- title;
- order;
- optional independent time limit;
- question count;
- navigation rule (`free`, `forward_only` future);
- score rules.

Initial version may use one global timer while preserving section schema.

## 7. Attempt start flow

```mermaid
sequenceDiagram
    participant M as Member
    participant A as API
    participant R as Redis
    participant P as PostgreSQL

    M->>A: POST /exams/{id}/attempts
    A->>A: auth + verified + entitlement + availability
    A->>R: lock start:user:exam
    A->>P: check active/max attempts
    A->>P: create attempt
    A->>P: snapshot question versions/order/options
    A->>P: set expires_at from server
    P-->>A: commit
    A-->>M: attempt payload without answer key
```

## 8. Attempt snapshot

`exam_attempt_items` stores at minimum:

- attempt_id;
- question_version_id;
- display position;
- randomized option order JSON or normalized child rows;
- section;
- points available.

Do not regenerate question randomization on refresh.

## 9. Active attempt payload

Can include:

- attempt public ID;
- server time;
- started_at;
- expires_at;
- question number/content;
- option public IDs and text;
- current selected answer;
- navigation status.

Must not include:

- `is_correct`;
- correct option ID;
- explanation if hidden until submit;
- internal answer-key metadata;
- question author note.

## 10. Timer

Server authority:

```text
expires_at = started_at + configured duration
```

Every critical request checks server `now()` against `expires_at`.

Browser countdown:

```text
remaining = expires_at - server_synced_now
```

Client uses initial server time to estimate clock offset. Heartbeat occasionally resyncs.

Changing browser clock cannot extend exam.

## 11. Answer autosave

Recommended behavior:

- save immediately on answer selection with debounce tiny if needed;
- additionally periodic flush for local unsynced queue;
- visual status: `Menyimpan...`, `Tersimpan`, `Belum tersinkron`;
- never lie that an answer is saved before server commit.

Endpoint:

```text
PUT /api/v1/exam-attempts/{attempt}/answers/{item}
```

Payload:

```json
{
  "option_id": "01K...",
  "client_seq": 17
}
```

## 12. Stale-write protection

Each item stores latest `client_seq`.

Atomic update condition:

```text
incoming client_seq > stored client_seq
```

If duplicate same sequence, idempotently return current accepted state.

If lower sequence:

- reject with `EXAM_STALE_ANSWER_REJECTED`;
- return latest accepted sequence/selection if safe so client can reconcile.

This prevents old delayed network request overwriting latest choice.

## 13. Local unsynced buffer

Browser may temporarily store only unsynced answer intentions, e.g. IndexedDB/session memory.

Rules:

- local data is not source of truth;
- after reconnect, query server state then replay only newer local seq;
- clear after acknowledgment;
- never store answer key;
- avoid exposing unnecessary full exam dump offline unless explicitly needed.

## 14. Heartbeat

Purpose:

- sync server time;
- detect attempt still valid;
- update transient presence;
- recover from long inactivity.

Heartbeat failure does not instantly invalidate already durable answers.

## 15. Submit

Endpoint idempotent.

```mermaid
sequenceDiagram
    participant M as Member
    participant A as API
    participant R as Redis
    participant P as PostgreSQL

    M->>A: POST /attempt/{id}/submit
    A->>R: finalize lock
    A->>P: lock attempt row
    A->>P: verify status/time
    A->>P: score using stored versioned keys
    A->>P: mark submitted/final
    A->>P: durable leaderboard entry
    P-->>A: commit
    A->>R: update hot leaderboard
    A-->>M: final result policy payload
```

If submit duplicated after success, return same finalized result instead of creating a second finalization.

## 16. Auto-submit on expiry

Expiry may be enforced by:

- any next request noticing expiry;
- scheduled sweeper;
- client timer calling submit.

Server does not trust client call. Final state must be deterministically finalized as `auto_submitted`/`expired` according to policy.

## 17. Scoring

Initial single-choice model:

```text
correct_points
wrong_points (0 or negative configurable)
unanswered_points
```

Scoring config versioned per exam publication.

Server calculates:

- correct_count;
- wrong_count;
- unanswered_count;
- earned_points;
- max_points;
- normalized_score;
- duration_ms;
- passed optional.

Frontend never calculates authoritative final score.

## 18. Review policy

Config examples:

- `immediate`: show score + explanation after submit;
- `score_only`: show score, hide key/explanation;
- `after_exam_closes`: full review only after availability closes;
- `disabled`: no detailed review.

This is important to protect question bank when multiple cohorts are still taking exam.

## 19. Max attempts

Default business may choose 3 attempts like reference product, but must be configurable per exam/plan.

Count only attempts according to explicit policy:

- started attempt that expired may count;
- invalidated by admin may/not count based reason;
- trial may have separate count.

## 20. Booster difference

Booster is practice mode:

- shorter thematic set;
- may show explanation immediately after answer or end;
- optional timer;
- no national ranking by default;
- repeatable based entitlement.

Do not force booster through all strict tryout UX if product intent differs, but reuse question/version infrastructure.

## 21. Anti-copy UX controls

Possible deterrence in active exam container:

```css
.exam-question-area {
  user-select: none;
  -webkit-user-select: none;
}
```

JavaScript may prevent:

- `copy`;
- `cut`;
- `contextmenu`;
- common copy shortcuts within exam area.

Optional:

- hide selection;
- fullscreen prompt;
- watermark overlay `MemberID • timestamp`;
- detect visibility change;
- warn excessive tab switches;
- disable printing via CSS;
- production source maps off.

## 22. Inspect Element / DevTools reality

**Cannot be truly blocked.** Browser owner controls their machine.

Do not waste security design on fake DevTools blockers that:

- are bypassed easily;
- harm accessibility;
- break legitimate browser behavior;
- create false confidence.

Instead secure what matters:

1. answer key never in active payload;
2. opaque IDs;
3. endpoint authorization;
4. per-attempt snapshot;
5. no bulk endpoint leaking entire private bank unnecessarily;
6. signed short-lived protected media;
7. watermark;
8. concurrency/session policy;
9. server timer;
10. anomaly logging.

## 23. Tab-switch telemetry

Store summarized events, not every mouse action.

Examples:

```text
visibility_hidden
window_blur
fullscreen_exit
reconnect
session_conflict
```

Policy default: flag for review/analytics, not auto-fail. Auto-fail causes false positives on mobile/OS events unless product explicitly requires it.

## 24. Screenshot prevention

Web cannot reliably prevent OS screenshot, camera photo, browser extension capture, or OCR. State this clearly in user/legal policy if anti-cheat claims are made.

## 25. Watermark

Dynamic watermark may display:

- masked email/member ID;
- attempt code;
- current timestamp that changes periodically.

Purpose: deterrence/tracing, not cryptographic DRM.

## 26. Question import

Support CSV/XLSX import with staging validation:

- preview errors;
- row-level code;
- no partial publish;
- answer option validation;
- duplicate fingerprint warning;
- category mapping;
- transactional commit for accepted batch;
- audit importer.

## 27. Question duplicate detection

Optional normalized stem fingerprint to warn content staff. It is a warning because legitimately similar questions can exist.

## 28. Admin attempt controls

Admin actions:

- invalidate attempt;
- reset allowed attempt count only via controlled reason;
- inspect save/submit metadata;
- never manually edit raw answer rows casually.

Any score override, if business absolutely needs it, requires dedicated audited workflow storing original and adjusted result separately.

## 29. Load behavior

During spike:

- serve question assets through CDN/Cloudinary;
- avoid N+1 queries;
- prefetch current/near questions judiciously;
- save only changed answers;
- keep answer request payload small;
- do not update heavy analytics synchronously;
- ranking broadcast can be async after durable finalization;
- DB indexes and PgBouncer matter more than piling cache over correctness.

## V3 — Interaction and content-QA rules

See spec 22 for canonical UI flow.

Mandatory additions:

- free member may discover stage/tryout catalog without premium question payload;
- subtest supports `navigation_mode` including `sequential_answer_required`;
- Next remains blocked until accepted durable answer for required mode;
- server validates progression even if user manipulates DOM/JS;
- skeleton is required during attempt bootstrap;
- report-question action must not pause/reset/extend server timer;
- report persists attempt + exact question version context;
- correcting a used reported question creates a new version;
- regrade, if needed, is explicit/audited rather than silent score rewrite.

## V4 — Question type taxonomy and protected answer-key boundary

Question bank must support explicit renderer/validator/scorer types rather than one universal text field.

### Stage 1 seed taxonomy

```text
S1_VERBAL          -> single_choice / tri_state_statement
S1_NUMERICAL       -> numeric_input / single_choice
S1_DIGIT_SYMBOL    -> image-assisted single_choice
S1_DIAGRAMMATICAL  -> image/SVG single_choice
```

### Stage 2

```text
S2_TPU
S2_TPK
S2_TBI_STRUCTURE
S2_TBI_WRITTEN
S2_TBI_READING
```

Primarily passage/single-choice based, with renderer metadata where required.

### Stage 3

```text
S3_SPEED -> speed_item renderer/scorer
```

### Suggested question type enum

```text
single_choice
multiple_choice
tri_state_statement
numeric_input
short_text_exact
passage_single_choice
image_single_choice
speed_item
```

Each type owns:

- request validation;
- normalized answer format;
- scorer;
- active-exam serializer;
- review serializer;
- admin editor fields.

### Answer key isolation

Prefer a separate protected `question_answer_keys` relation/service from generic `question_versions`. This is defense against accidental serializer leakage, not a substitute for authorization.

Member active-exam resource layer must not eager-load/serialize answer-key relation.

### Early finish vs navigation

`Next` may require a durable current answer. `Akhiri Ujian` may still explicitly finalize an attempt with unanswered items after confirmation. These are separate policies and must have separate server actions/tests.
