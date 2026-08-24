# 22 — Exam Interaction, Sequential Rules, Free Sample Access, Skeleton, dan Question Reporting

Dokumen ini memperinci UI/UX dan domain behavior di atas engine pada spec 08.

## 1. Principle

Member yang belum membeli paket tetap boleh masuk ke Tahap 1/2/3 dan melihat struktur tryout/booster. Ia **tidak** otomatis boleh menjalankan semua paket.

Access decision:

```text
visible_in_catalog != executable
```

Executable jika salah satu berlaku:

- resource free;
- publication/resource free;
- subscription entitlement valid;
- admin-granted entitlement valid.

## 2. List behavior

Locked premium item:

- title visible;
- category badges visible;
- count/XP metadata boleh visible jika non-sensitive;
- lock icon;
- CTA `Beli Paket`.

Never include:

- question body;
- answer choices;
- answer key;
- explanation;
- private media URL.

## 3. Free tryout flow

Reference list and picker:

![Free tryout list](../references/47-member-stage1-tryout-list.png)

![Free subtest picker](../references/48-member-free-tryout-subtest-picker.png)

Flow:

```mermaid
flowchart TD
    A[Member opens Tahap] --> B[Tryout catalog]
    B --> C{Resource executable?}
    C -- premium locked --> D[CTA Beli Paket]
    C -- free sample/subscribed --> E[Open tryout detail]
    E --> F[Pick subtest]
    F --> G[General instruction modal]
    G --> H[Subtest-specific instruction]
    H --> I[Create/resume attempt server-side]
    I --> J[Exam bootstrap skeleton]
    J --> K[Question screen + server timer]
```

## 4. Instruction modal

Reference general:

![Tryout instructions](../references/49-member-tryout-general-instructions.png)

Reference specific:

![Subtest instructions](../references/50-member-tryout-subtest-instructions.png)

Required:

- max attempt policy;
- timer behavior;
- result availability rule;
- ranking rule;
- navigation rule;
- allowed tools if relevant;
- privacy/anti-cheat notice if used.

Instruction text is versioned. Attempt snapshot records instruction version so future edits do not rewrite history.

## 5. Sequential navigation rule

Owner requirement: user **tidak boleh Next jika current question belum dijawab** untuk subtest yang dikonfigurasi sequential-required.

Configuration on subtest:

```text
navigation_mode = free | sequential_answer_required | sequential_no_backtrack
```

### `sequential_answer_required`

- Next disabled until a valid answer exists and durable save succeeds;
- previous may be allowed if policy says so;
- direct question-number click to future unanswered question is blocked;
- server also validates progression to prevent client bypass.

### `sequential_no_backtrack`

- answer current;
- durable save;
- move forward;
- previous question cannot be reopened after progression.

Frontend state alone is insufficient.

API must return e.g.:

```json
{
  "success": false,
  "code": "EXAM_CURRENT_QUESTION_ANSWER_REQUIRED",
  "message": "Jawab soal saat ini sebelum melanjutkan.",
  "data": null,
  "errors": null,
  "meta": {"request_id":"...","timestamp":"..."}
}
```

HTTP 409 is acceptable for progression conflict.

## 6. Answer save ordering

For multiple-choice:

1. user selects option;
2. UI enters saving state;
3. POST/PUT answer with `client_seq`;
4. PostgreSQL commit;
5. response `EXAM_ANSWER_SAVED`;
6. UI marks question answered;
7. Next allowed if progression rule satisfied.

For direct/numerical input:

- validate shape locally for UX;
- server validates canonical input;
- Enter may trigger save + next only after success.

Never mark answered green before durable save acknowledgement.

## 7. Exam shell

Reference verbal:

![Verbal exam](../references/51-member-exam-verbal-layout.png)

Reference numerical:

![Numerical exam](../references/52-member-exam-numerical-layout.png)

Core regions:

- exam title/subtest badge;
- start timestamp;
- server-synchronized countdown;
- question content;
- answer controls;
- question navigator/status legend;
- report question action;
- previous/next according policy;
- finalize/finish action;
- connection/sync indicator.

## 8. Timer

Server stores `expires_at`. Browser computes display from server-synchronized time.

When expires:

- disable new answer edits;
- attempt finalization enqueued/processed idempotently;
- UI displays finalizing state;
- reconnect after expiry cannot extend time.

Redis may assist heartbeat/locks but PostgreSQL attempt timestamps remain canonical.

## 9. Skeleton loading

Reference:

![Exam skeleton](../references/53-member-exam-skeleton-loading.png)

Use skeleton during initial bootstrap before question snapshot/attempt state is ready. Requirements:

- no stale previous attempt flashed;
- timer does not start from client skeleton moment; server `started_at` controls it;
- if bootstrap fails, skeleton becomes explicit error with Retry/Back action;
- layout dimensions close to final UI.

## 10. Subtest completion

Reference:

![Subtest ended](../references/54-member-subtest-ended-next-step.png)

After subtest finalization:

- show completion state;
- duration;
- answered count if policy allows;
- next available subtest;
- result may remain hidden until all mandatory subtests complete;
- do not leak correct answers before review window policy.

## 11. Report Question — user flow

Owner added a `Laporkan Soal` flow from exam screen. This is a core feature, not a future optional item.

### 11.1 Entry point

Button appears in exam shell and review page where reporting is allowed.

Click opens modal, without leaving exam or resetting timer.

### 11.2 Modal — owner-preferred minimal UX

Reference terbaru:

![Question report modal](../references/62-exam-question-report-modal.png)

Base member UI **tidak meminta klasifikasi rumit**. Member cukup menjelaskan masalahnya. Context teknis diambil server dari active attempt.

Required UI:

```text
Laporkan Soal
Mengapa kamu melaporkan soal ini?
[ textarea: Tulis alasan... ]
[Batal] [Kirim Laporan]
```

Rules:

- reason wajib, trimmed, default 10–1000 karakter;
- tidak menampilkan answer key/explanation;
- modal tidak meninggalkan halaman exam;
- timer terus berjalan;
- exact attempt item/question version **tidak dipercaya dari hidden form client**; server resolve dari attempt + current opaque item token;
- klasifikasi seperti typo/ambiguous/answer/media dilakukan Admin/Staff pada triage, atau optional quick-category dapat ditambah kelak hanya jika owner memintanya.

### 11.3 Submit behavior

Member request minimal:

```json
{
  "question_token": "opaque-current-item-token",
  "reason": "Menurut saya gambar/opsi soal tidak jelas..."
}
```

Server resolves dan menyimpan:

- reporter user;
- season;
- stage;
- exam + subtest;
- attempt;
- exact `exam_attempt_item`;
- exact immutable `question_version`;
- current rendered/presentation snapshot reference;
- current answer reference if needed internally;
- remaining exam seconds at report time (optional diagnostics);
- request ID;
- created timestamp.

Success:

```json
{
  "success": true,
  "code": "QUESTION_REPORT_CREATED",
  "message": "Laporan soal berhasil dikirim.",
  "data": {"report_id":"01K...","status":"open"},
  "errors": null,
  "meta": {"request_id":"01K...","timestamp":"..."}
}
```

### 11.4 Duplicate handling

Do not spam identical report.

A user can have one open report per `(attempt, exam_attempt_item)` by default unless prior report was closed and policy permits another. Admin may merge cross-user duplicates during triage.

Duplicate response:

```text
QUESTION_REPORT_ALREADY_OPEN
```

### 11.5 UX after success

- modal closes;
- toast `Laporan soal berhasil dikirim.`;
- exam continues;
- no page reload;
- report button may display `Sudah dilaporkan` for current issue/context;
- timer unaffected.

### 11.6 Failure

- validation shown inside modal;
- server/network failure preserves typed description;
- request ID available for support;
- never navigate away from active exam due only to reporting failure.

## 12. Question report lifecycle

```mermaid
stateDiagram-v2
    [*] --> Open
    Open --> UnderReview
    UnderReview --> NeedsContentFix
    UnderReview --> NoIssue
    NeedsContentFix --> Resolved
    NoIssue --> Closed
    Resolved --> Closed
    Open --> Closed: duplicate/spam by authorized reviewer
```

Recommended canonical statuses:

```text
open
under_review
needs_content_fix
resolved
no_issue
closed
```

## 13. Admin/Staff report queue

Menu: `Question Reports` under Exam/Content QA.

Columns:

- report code;
- status;
- issue type;
- season/stage;
- exam/subtest;
- question version;
- reporter display-safe identity;
- created at;
- assigned reviewer;
- SLA age.

Filters:

- status;
- issue type;
- season;
- stage;
- exam;
- assignee;
- date.

Detail panel:

- report description;
- rendered question snapshot;
- option presentation snapshot;
- correct answer visible **only to permission `questions.answer_key.read`**;
- related duplicate reports;
- version history;
- reviewer notes;
- actions.

CS can receive/support escalation but should not automatically see answer key.

## 14. Fixing reported question

If question version has been used by attempts:

- do not mutate that version in place;
- create new question version;
- future unpublished/published sets can be repointed according release workflow;
- historical attempt snapshot remains unchanged;
- report resolves with relation `resolved_by_question_version_id`.

If scoring error impacts completed attempts, use explicit regrade workflow with audit; never silently rewrite scores.

## 15. Anti-abuse reporting

- rate limit report submissions;
- sanitize text;
- max description length;
- no arbitrary HTML;
- attachment not required for core v1;
- if attachment added later, use protected media pipeline;
- moderation events audited.

## 16. End exam

Reference terbaru:

![End exam confirmation](../references/63-exam-end-confirmation-modal.png)

`Akhiri Ujian` adalah **explicit early termination**, berbeda dari `Next`.

### 16.1 Answer-before-next tetap ketat

Untuk `sequential_answer_required` / `sequential_no_backtrack`:

- Next gagal bila current question belum punya durable answer;
- direct future navigation juga ditolak;
- server mengembalikan `EXAM_CURRENT_QUESTION_ANSWER_REQUIRED`;
- toast/member message dapat berbunyi `Berikan jawaban terlebih dahulu`.

### 16.2 Early finish tetap boleh

User boleh memilih mengakhiri subtest/ujian secara sadar walau unanswered > 0. Confirmation wajib menunjukkan:

- `answered_count / total_questions`;
- warning unanswered tetap kosong;
- `Batal`;
- destructive `Ya, Akhiri`.

Server finalization:

1. lock attempt;
2. re-check active/finalized/expiry;
3. persist final state;
4. unanswered diperlakukan menurut scoring rule (default no score / 0);
5. compute score server-side;
6. commit;
7. dispatch ranking/analytics after commit;
8. repeated submit returns same final result (idempotent).

After finalization answer endpoints return `EXAM_ATTEMPT_FINALIZED`.

Enter key on answer field **must not** trigger destructive finish.

## 17. Refresh/reconnect

On refresh:

- fetch active attempt;
- restore current question within navigation policy;
- restore durable answers;
- reconcile local unsynced answer queue;
- recompute remaining time from server;
- never create duplicate attempt due refresh.

## 18. Responsive exam

Mobile:

- timer sticky top;
- question navigator collapsible bottom sheet/drawer;
- answer controls full width;
- primary Next button sticky bottom if it does not obscure content;
- report action accessible but visually secondary;
- long stem scrolls naturally;
- no side-by-side stem/options that becomes unreadable.

Desktop may use two-column stem/answer or main + navigator depending subtest type.

## 19. Acceptance tests

Required:

- free catalog visible, locked payload safe;
- free sample resource executable tanpa subscription;
- sequential Next blocked without answer;
- client DOM manipulation cannot bypass server progression;
- answer save failure keeps Next blocked;
- refresh after answer restore correct state;
- skeleton failure state;
- timer expiry auto-finalizes;
- duplicate finalize idempotent;
- report create while timer runs;
- report duplicate guard;
- report does not leak answer key;
- report admin permission tests;
- used question fix creates version;
- mobile exam E2E.

## 20. Question-report modal UI contract

Canonical owner-preferred member modal:

```text
┌──────────────────────────────────────────────┐
│              Laporkan Soal                   │
│                                              │
│ Mengapa kamu melaporkan soal ini?            │
│ ┌──────────────────────────────────────────┐ │
│ │ Tulis alasan...                          │ │
│ │                                          │ │
│ └──────────────────────────────────────────┘ │
│                                              │
│                  [Batal] [Kirim Laporan]     │
└──────────────────────────────────────────────┘
```

Rules:

- textarea required;
- submit shows loading;
- double submit guarded;
- success closes modal + toast;
- error preserves textarea;
- Escape/cancel safe;
- timer continues;
- no answer key;
- mobile becomes sheet/near-fullscreen;
- admin classification is separate triage responsibility.

### 20.1 Admin question-report UI

Recommended route: `/admin/exams/question-reports`.

Desktop layout:

```text
Page Header: Question Reports        [Export filtered] [Filters]
Stats: Open | Under Review | Needs Fix | Resolved | SLA Overdue

Filters row:
[Search] [Status] [Issue Type] [Season] [Stage] [Exam] [Assignee] [Date]

Table:
Code | Question | Context | Type | Reporter | Status | Assignee | Age | Action

Detail drawer/page:
- report metadata
- rendered immutable question snapshot
- reporter description
- attempt/subtest context
- related reports
- version history
- reviewer notes
- permission-gated answer key
- [Assign] [Needs Fix] [No Issue] [Resolve] [Close]
```

On mobile admin, table may horizontally scroll; report detail opens full-page rather than squeezing a drawer.

## 21. Attempt limit and ranking-attempt policy

Reference flow menunjukkan tryout dapat memiliki batas percobaan dan ranking hanya memakai percobaan tertentu. Ini harus configurable per exam set, bukan hardcoded global.

Recommended fields:

```text
max_attempts nullable
ranking_attempt_policy = first_valid | best_valid | latest_valid | none
result_visibility = after_subtest | after_exam | after_window
review_visibility = never | after_exam | after_window
```

Default product policy untuk ranked tryout dapat diset:

- maksimal 3 attempt;
- ranking memakai `first_valid` attempt;
- attempt berikutnya tetap masuk personal analytics tetapi tidak mengganti ranked score.

UI harus menampilkan sisa attempt dengan jelas sebelum start. API start menolak attempt kelebihan dengan `EXAM_ATTEMPT_LIMIT_REACHED`.


## 22. V4 visual states and explicit acceptance

Additional references:

![Skeleton V4](../references/59-exam-skeleton-bootstrap-v2.png)

![Subtest ended V4](../references/60-subtest-session-ended-progress.png)

![Numerical exam V4](../references/61-exam-numerical-input-v2.png)

![Question report V4](../references/62-exam-question-report-modal.png)

![End exam V4](../references/63-exam-end-confirmation-modal.png)

Must test all of these states on desktop and mobile.

Additional acceptance:

- skeleton does not start a new client-only timer;
- early finish with 0 answered can be confirmed and results in a finalized attempt, not navigation bypass;
- Next with 0 answered is still rejected when answer-required;
- reporting a question does not pause/extend time;
- question report always references immutable exact version;
- member reason text does not become trusted HTML in admin view.
