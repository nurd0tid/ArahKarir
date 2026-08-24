# 24 — AI Task, Daily Log, Verification Evidence, dan Completion Protocol

Dokumen ini wajib diikuti AI coding agent.

## 1. Objective

Agent harus bekerja seperti engineer yang dapat diaudit, bukan chatbot yang membuat banyak perubahan lalu berkata “selesai”.

Repository menyediakan:

- `TASKS.md` sebagai task queue;
- `DAILYLOG.md` sebagai execution journal;
- `AGENTS.md` sebagai contract;
- specs sebagai acceptance source.

## 2. Task status

Hanya status berikut:

```text
TODO
IN_PROGRESS
BLOCKED
DONE
```

Tidak ada `DONE-ish`, `mostly done`, atau silent defer.

Jika acceptance criterion scope belum dikerjakan, task tidak DONE.

## 3. One active implementation task

Default: satu task implementasi utama `IN_PROGRESS` pada satu waktu.

Subtask boleh ada di dalam task, tetapi agent tidak meloncat ke task berikutnya karena bagian sulit belum selesai.

Pengecualian hanya jika benar-benar BLOCKED oleh external dependency; blocker harus ditulis, lalu owner/plan menentukan task berikutnya.

## 4. Task template

Setiap task mempunyai:

```markdown
## TASK-XXX — Title
Status: TODO
Domain: exam / auth / member / admin / infra / ...
Depends on: TASK-...
Spec: docs/specs/...

### Objective
...

### Scope
- ...

### Acceptance criteria
- [ ] ...

### Required tests
- [ ] ...

### Expected files / components
- ...

### Out of scope
Hanya item yang eksplisit disetujui owner sebagai bukan bagian task.
```

Jangan memindahkan acceptance criterion ke `Out of scope` hanya agar task terlihat selesai.

## 5. Start procedure

Sebelum code:

1. set task `IN_PROGRESS`;
2. baca seluruh spec terkait;
3. catat plan singkat di DAILYLOG;
4. inspect existing code/tests;
5. identifikasi migration/API/RBAC/UI implications;
6. baru implement.

## 6. Daily log format

Setiap execution session menambah entry:

```markdown
# YYYY-MM-DD

## TASK-XXX — Title
Status: IN_PROGRESS

### Done
- pekerjaan yang benar-benar sudah dilakukan

### In Progress
- pekerjaan aktif yang belum selesai

### Verification
- `php artisan test ...` -> PASS/FAIL
- `npm run build` -> PASS/FAIL
- responsive checks -> result

### Blocker
- `None` atau blocker konkret

### Next Step
1. langkah wajib berikutnya
2. langkah setelah itu
```

`Done` di daily log tidak sama dengan task `DONE`. Itu hanya completed work unit.

## 7. Completion gate

Task baru boleh `DONE` jika:

- seluruh checklist acceptance checked;
- required tests executed and pass;
- relevant lint/format pass;
- build pass jika frontend;
- migration fresh/rollback strategy verified jika schema;
- authorization negative tests jika RBAC;
- API contract tests jika endpoint;
- mobile/desktop check jika UI;
- no core TODO/placeholder;
- docs updated jika contract changed;
- DAILYLOG memiliki evidence.

## 8. Forbidden completion behavior

Agent dilarang:

- berkata DONE karena code compile tanpa feature test;
- meninggalkan unimplemented button;
- hardcode allow/deny sementara;
- fake API response;
- disable failing test;
- comment out authorization;
- leave `TODO` that is an acceptance criterion;
- label required work as “optional improvement” tanpa owner decision;
- move to next task while current task silently incomplete.

## 9. Blocked protocol

Valid blocker:

- credential external belum tersedia;
- provider sandbox unavailable;
- owner decision required on conflicting business rule;
- dependency service outage.

Invalid blocker:

- “terlalu besar”;
- “akan dikerjakan nanti”;
- “UI tinggal polish” padahal responsive acceptance belum terpenuhi.

When blocked:

```text
Status: BLOCKED
Reason: exact blocker
Completed before block: ...
Required to unblock: ...
Safe next task: ... only if dependency graph permits
```

## 10. Verification evidence examples

Backend:

```text
php artisan test --filter=QuestionReportTest
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

Frontend:

```text
npm run build
npx playwright test member-exam.spec.ts
```

Database:

```text
php artisan migrate:fresh --seed --env=testing
php artisan test --filter=MigrationInvariantTest
```

Load/security where relevant:

```text
k6 run tests/load/exam-autosave.js
```

## 11. Commit granularity

Prefer one coherent task/vertical slice per commit series. Commit message references task ID.

Do not combine unrelated refactor with security-sensitive feature unless required and documented.

## 12. Task dependency principle

Foundation before feature UI:

```text
schema -> model/domain -> policy -> service/action -> API/Livewire -> UI states -> tests -> docs/evidence
```

UI must not invent behavior before backend contract exists unless task explicitly is static prototype.

## 13. Owner review

If owner changes requirement:

- update spec first or in same task;
- update affected task acceptance;
- record change in DAILYLOG;
- tests reflect latest requirement.

## 14. No silent optional backlog

A task may list future enhancement only if it is genuinely outside accepted scope. Required states such as loading, error, empty, responsive, authorization are never “optional polish”.
