# 14 — Testing, Load, Security & Acceptance Criteria

## 1. Testing principle

Tidak ada fitur critical yang dianggap selesai hanya karena bisa diklik manual sekali.

Test pyramid:

```text
Unit/domain tests
Feature/API tests
Policy/permission tests
Livewire/component tests
Browser E2E tests
Load/performance tests
Security verification
```

## 2. Tooling

- Pest for PHP/unit/feature;
- Laravel test utilities;
- Livewire test utilities;
- browser E2E: Playwright/Dusk equivalent chosen by project;
- Larastan static analysis;
- Pint formatting;
- k6 for load;
- dependency audit (`composer audit`, npm audit policy-conscious);
- optional SAST/secret scanning CI.

## 3. Mandatory CI

On pull request:

```text
composer validate
composer install
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse / Larastan command
npm ci
npm run build
npm tests if JS tests exist
composer audit
```

Exact commands stored in repository scripts/CI.

## 4. Database tests

For migration-changing task:

- fresh migrate passes;
- seed base roles permissions passes;
- key unique/FK/check constraints verified;
- rollback strategy reviewed;
- migration does not silently destroy production data;
- large-table migration lock risk assessed.

## 5. RBAC tests

Every permission-sensitive endpoint should test at least:

- authorized role succeeds;
- authenticated user without permission gets 403;
- guest gets 401/redirect;
- ownership constraint;
- menu hiding is not used as test substitute.

Critical negative cases:

- CS cannot read answer key;
- Staff cannot role-elevate;
- Member cannot admin endpoint;
- Admin cannot remove last Superadmin;
- Mentor can only assigned resource.

## 6. Auth tests

Registration:

- valid account created;
- duplicate email blocked;
- legal consent saved;
- OTP queued after commit;
- unverified member denied dashboard.

OTP:

- valid;
- invalid;
- expired;
- max attempts;
- resend cooldown;
- resend invalidates old code;
- rate limit;
- plaintext OTP absent from logs.

Login:

- valid;
- invalid generic response;
- suspended;
- unverified;
- session regeneration;
- throttle.

Password reset:

- generic forgot response;
- valid reset;
- invalid/expired token;
- other sessions revoked.

## 7. Subscription/payment tests

- server ignores client-authoritative price;
- unavailable plan cannot purchase;
- order idempotency;
- valid webhook;
- invalid signature;
- duplicate webhook;
- out-of-order webhook;
- activation once;
- entitlement snapshot;
- expiry;
- manual adjustment permission+audit;
- refund policy.

## 8. Exam engine tests — mandatory

### Start

- eligible start;
- no entitlement;
- before availability;
- after close;
- max attempts;
- two concurrent start requests only create valid intended state;
- resume existing attempt.

### Snapshot

- question version frozen;
- edit bank question does not change active attempt;
- shuffle persists across refresh.

### Answer save

- normal save;
- update choice;
- stale `client_seq` rejected;
- duplicate seq idempotent;
- invalid item not in attempt rejected;
- other user's attempt forbidden;
- expired attempt rejected;
- DB failure does not return “saved”.

### Refresh/reconnect

- reload restores current selections;
- server timer remains correct;
- queued local newer sequence replays safely;
- duplicate replay does not corrupt answer.

### Submit

- normal submit;
- duplicate submit returns same result;
- simultaneous submit only finalizes once;
- expired attempt auto/finalized appropriately;
- score correct;
- review policy correct;
- result cannot be altered by client payload.

### Redis failure

- durable answer continues if design permits Redis cache failure;
- critical distributed-lock failure behavior is fail-safe, not double create;
- leaderboard may degrade but submission truth remains.

## 9. Ranking tests

Per exam:

- best attempt chosen;
- higher score wins;
- tie by duration;
- invalidated attempt excluded;
- user appears once;
- Redis and PostgreSQL reconcile.

Global:

- only season eligible exams;
- weight formula;
- best attempt contribution;
- tie-break;
- formula version;
- archived season stable.

Realtime:

- event broadcast after durable commit;
- socket failure does not change result;
- fallback endpoint returns correct state.

## 10. CMS/SEO tests

- draft not public;
- scheduled publish;
- archived 404/redirect policy;
- slug uniqueness;
- canonical;
- metadata;
- article schema;
- pagination page 2 reachable with links;
- sitemap includes published only;
- auth/dashboard noindex;
- rich text strips unsafe script/event handler.

## 11. Cloudinary/media tests

- public upload allowed only correct permission;
- protected file access requires entitlement;
- signed URL generated server-side;
- expired signed access handled;
- unsupported MIME rejected;
- oversize rejected;
- API secret never returned;
- deletion blocked while referenced or follows cleanup policy.

## 12. UI/E2E journeys

Guest:

```text
home -> anchor package -> package detail -> register -> OTP -> login/member
home -> blog -> page 2 -> article detail
home -> consumer service/legal
```

Member:

```text
login -> dashboard -> package/subscription -> learning -> video
login -> tryout -> answer -> refresh -> continue -> submit -> result -> ranking
login -> support ticket
```

Admin:

```text
login+2FA -> question create -> exam draft -> validation -> publish
plan create -> price -> publish
blog create -> preview -> publish
support lookup -> safe action
```

## 13. Responsive acceptance

At least:

- 360px;
- 390px;
- 768px;
- 1024px;
- 1280/1440px.

No horizontal overflow except explicitly scrollable tables.

## 14. Accessibility acceptance

- keyboard nav;
- visible focus;
- labels/errors;
- semantic headings;
- accordion state;
- contrast;
- reduced motion;
- 200% zoom;
- text-size selector.

Exam anti-copy controls require a test that keyboard navigation/radio choices still work.

## 15. Load test methodology

Never choose production VPS only from “feeling”. Use a capacity profile.

### Scenario A — Public traffic

Ramp concurrent page views, including homepage/blog. Measure:

- Nginx throughput;
- PHP p95;
- DB queries/request;
- cache hit;
- CPU/memory.

### Scenario B — Login burst

E.g. parameterized `N` members over 1–2 minutes.

Track:

- login p95;
- Redis limiter latency;
- DB auth query;
- session write;
- error rate.

### Scenario C — Attempt start burst

Simulate many eligible users starting the same exam within 30–60 seconds.

Track:

- transaction latency;
- lock contention;
- DB connection pool;
- snapshot insert rate;
- duplicate attempts.

### Scenario D — Active exam autosave

Simulate concurrent attempts where each user changes an answer at realistic interval, e.g. 5–15 seconds with jitter.

Track:

- answer writes/sec;
- p95/p99 save;
- DB CPU/IO;
- lock wait;
- stale errors expected vs unexpected;
- Redis latency.

### Scenario E — Submission wave

Many users submit within final 30 seconds.

Track:

- finalize p95;
- DB locks;
- scoring CPU;
- queue spike after commit;
- ranking cache lag.

### Scenario F — Ranking read spike

After submission, many members open leaderboard.

Track Redis read, Reverb, fallback DB.

## 16. Initial performance targets

These are provisional and must be validated against chosen VPS and dataset:

- public SSR cached p95 server time: target < 300 ms;
- ordinary authenticated API p95: target < 500 ms;
- exam answer save p95: target < 300–500 ms within target concurrency;
- exam submit p95: target < 2 s unless scoring complexity requires more;
- 5xx under load: near 0, target < 0.1%;
- leaderboard hot read: < 200 ms server target;
- realtime rank visibility: within a few seconds.

Do not tune to these numbers blindly; protect correctness first.

## 17. Security verification checklist

- production debug off;
- CSRF works;
- CORS restricted;
- session cookies secure;
- privileged route authorization;
- IDOR tests;
- rate limits;
- CSP;
- XSS sanitization;
- SQL injection regression via framework/input handling;
- upload validation;
- webhook signature;
- secrets scan;
- Cloudinary secret not client side;
- answer key not active payload;
- source maps disabled production if they expose source unnecessarily;
- 5xx no stack trace.

## 18. Definition of Done (DoD)

A task is DONE only if all applicable items are true:

- [ ] acceptance criteria implemented;
- [ ] no required TODO/placeholder left;
- [ ] migration/data changes valid;
- [ ] authorization server-side;
- [ ] validation/error state;
- [ ] tests added/updated;
- [ ] tests pass;
- [ ] Pint passes;
- [ ] Larastan passes for changed scope;
- [ ] production frontend build passes if UI changed;
- [ ] API response follows contract;
- [ ] request_id/log path works for new error;
- [ ] audit present for privileged mutation;
- [ ] responsive/accessibility checked if UI;
- [ ] docs updated if contract/schema changed;
- [ ] no secret/debug artifact committed.

If one required item cannot be done, report `PARTIAL`/`BLOCKED` with exact reason.

## 19. AI completion report template

```text
Status: DONE | PARTIAL | BLOCKED

Implemented:
- ...

Verification executed:
- php artisan test --filter=...
- vendor/bin/pint --test
- npm run build

Results:
- ...

Remaining/blockers:
- none | ...
```

Agent must not use DONE if remaining blocker is part of current scope.

## V3 — UI/exam/report acceptance matrix

Additional required suites:

### Responsive

- 375x812 member onboarding;
- 375x812 stage overview;
- 375x812 tryout list;
- 375x812 exam;
- 768x1024 dashboard;
- 1024x768 dashboard;
- 1440x900 dashboard/admin;
- no accidental horizontal overflow.

### Entitlement/trial

- free sees all stage catalog cards;
- free cannot fetch premium question body;
- trial can execute only granted resource;
- expired subscription loses execution without losing history.

### Sequential exam

- Next blocked until save ACK;
- API progression bypass returns conflict;
- stale `client_seq` rejected;
- refresh restores current allowed position;
- timer expiry cannot be extended by refresh.

### Question reporting

- create valid report during active exam;
- timer continues;
- duplicate report guarded;
- invalid question token rejected;
- another user's attempt forbidden;
- Member never receives answer key;
- CS without answer-key permission cannot see key;
- resolving used question links new version;
- rate limiting works;
- structured audit contains report ID/request ID but not secrets.

## V4 — Required scenario additions

### Question navigation

- Next without durable current answer -> rejected for sequential-required;
- DOM/button manipulation cannot bypass API progression;
- numerical Enter only moves after save commit;
- early finish with unanswered is possible only via explicit confirmation;
- finish repeated request is idempotent.

### Question report

- modal submit does not pause timer;
- member reason stored safely;
- server derives exact question version;
- duplicate/rate limit works;
- report view does not expose answer key without permission;
- XSS payload in reason is rendered escaped/sanitized in backoffice.

### Live class

- unauthorized/free user cannot retrieve Zoom URL from list/detail/source;
- entitled user before join window cannot join;
- entitled live user can join via audited server redirect;
- ended/cancelled class denies join;
- recording entitlement enforced;
- YouTube iframe allowlist/CSP tested.

### Demo seed

- seed command hard-fails in production environment;
- idempotency tested;
- all role/subscription personas can reproduce expected state.

### Responsive

Use full matrix from spec 28, not only one mobile width.
