# 15 — Implementation Plan with Exit Criteria

## Rule

Jangan membangun seluruh platform dalam satu giant task. Setiap milestone harus menghasilkan foundation yang diuji sebelum fitur berikutnya bergantung padanya.

---

# Milestone 0 — Repository & Engineering Foundation

## Tasks

- Laravel 13 bootstrap;
- PHP version/extensions check;
- PostgreSQL connection;
- Redis/PhpRedis;
- Blade/Livewire 4;
- Tailwind 4 + Vite;
- Fortify/Sanctum baseline;
- Horizon;
- Reverb optional installed/configured but not necessarily used everywhere;
- Spatie Permission;
- activity/audit package/layer;
- Pest;
- Pint;
- Larastan;
- Request-ID middleware;
- JSON API responder;
- exception mapping;
- health route;
- seed roles/permissions;
- CI pipeline;
- `.env.example`.

## Exit criteria

- fresh install instructions work;
- migrate/seed clean;
- PostgreSQL/Redis reachable;
- `/up` works;
- API sample has `request_id`;
- role seed test passes;
- CI green.

---

# Milestone 1 — Design System + Public Website

## Tasks

- design tokens;
- shared header/footer;
- homepage all sections;
- anchor navigation;
- responsive;
- text-size preference;
- About;
- Package listing/detail shell;
- Consumer Service;
- Terms;
- Privacy;
- 403/404/419/429/500 pages;
- static Nginx 502/503/504 templates source files;
- base SEO metadata.

## Exit criteria

- screenshot references represented as modernized flow;
- mobile/desktop acceptance;
- anchors correct;
- no copied reference brand assets/copy in final seed unless authorized;
- performance build works.

---

# Milestone 2 — CMS + Blog + SEO

## Tasks

- CMS typed sections;
- media assets public;
- blog category/post;
- rich text sanitizer;
- blog index;
- numbered pagination;
- search/category;
- detail;
- canonical/OG/schema;
- sitemap/robots;
- preview;
- schedule publish;
- cache invalidation.

## Exit criteria

- view-source contains article;
- page 2 crawlable;
- draft hidden;
- schema/canonical tests;
- unsafe HTML test.

---

# Milestone 3 — Auth, OTP, Sessions, RBAC Shell

## Tasks

- register;
- consent versioning;
- OTP challenge Redis;
- Mailtrap Sandbox;
- verification email;
- verify/resend;
- login;
- forgot/reset;
- profile;
- session/device list/revoke;
- privileged 2FA policy;
- role dashboards + permission-aware nav;
- unauthorized tests.

## Exit criteria

- complete register->OTP->dashboard E2E;
- rate limits;
- no OTP logs;
- CS/Staff/Admin negative permission tests.

---

# Milestone 4 — Plans, Orders, Subscription, Entitlement

## Tasks

- plans/features/prices;
- public package data from DB;
- order create;
- payment adapter abstraction;
- sandbox provider flow;
- webhook verify/idempotency;
- subscription activation;
- entitlement snapshot;
- cache invalidation;
- member package/subscription/transactions;
- admin commerce views;
- manual adjustment audit.

## Exit criteria

- duplicate webhook safe;
- client price tampering impossible;
- expired entitlement blocked;
- member sees accurate access.

---

# Milestone 5 — Learning & Cloudinary

## Tasks

- media asset model;
- Cloudinary upload/signature;
- public/private access;
- learning categories/materials;
- Master Notes;
- video provider abstraction;
- video progress;
- flashcards;
- mentors;
- live classes/calendar;
- entitlement middleware/policy;
- notifications/reminders.

## Exit criteria

- protected file inaccessible without entitlement;
- signed delivery works;
- video progress persists;
- live schedule permission correct.

---

# Milestone 6 — Question Bank + Booster

## Tasks

- taxonomy;
- question CRUD;
- immutable versions;
- answer keys permissions;
- import staging/validation;
- duplicate warning;
- booster sets;
- practice result;
- audit question changes.

## Exit criteria

- editing used question creates version;
- CS cannot answer key;
- import handles invalid rows without bad partial state.

---

# Milestone 7 — Timed Exam Engine

## Tasks

- exam builder;
- publication validation;
- availability;
- entitlement;
- max attempts;
- attempt snapshot;
- randomization;
- server timer;
- answer API;
- client_seq;
- local unsynced queue;
- heartbeat;
- refresh restore;
- idempotent submit;
- scoring;
- auto-submit;
- review policy;
- anti-copy/watermark/telemetry.

## Exit criteria

All mandatory exam tests in spec 14 pass, including concurrency and Redis failure behavior.

---

# Milestone 8 — Ranking & Realtime

## Tasks

- durable leaderboard entries;
- per-exam formula;
- ranking seasons;
- global formula v1;
- Redis ZSET;
- Reverb event/channels;
- member leaderboard;
- admin ranking;
- reconciliation/rebuild;
- privacy.

## Exit criteria

- best attempt/ties correct;
- Redis rebuild from PG works;
- Reverb down fallback works;
- formula version tested.

---

# Milestone 9 — Support & Operations

## Tasks

- support tickets;
- CS dashboard/member lookup;
- safe verification/session assistance;
- reports;
- exports queue;
- audit UI;
- health UI;
- Horizon access;
- scheduler heartbeat;
- failure alerts integration.

## Exit criteria

- CS least privilege verified;
- high-risk actions reason+audit;
- failed queue visible/actionable.

---

# Milestone 10 — Production Infrastructure

## Tasks

- VPS provisioning;
- Nginx;
- PHP-FPM;
- PostgreSQL backup;
- Redis private;
- Horizon process;
- Reverb process;
- scheduler;
- TLS;
- Cloudinary production env;
- Mailtrap production domain;
- logging/metrics;
- static error pages;
- deploy/rollback scripts;
- secrets management;
- CDN/WAF optional.

## Exit criteria

- staging deploy reproducible;
- rollback exercised;
- backup restore exercised;
- `APP_DEBUG=false`;
- security headers validated.

---

# Milestone 11 — Load & Security Hardening

## Tasks

- k6 public/login/start/autosave/submit/ranking scenarios;
- query profiling;
- PgBouncer decision;
- PHP-FPM tune;
- Redis isolation decision;
- Nginx limit policy;
- Reverb connection capacity;
- dependency/secret audit;
- IDOR/RBAC regression;
- exam leakage check;
- incident runbooks.

## Exit criteria

- chosen target concurrency passes agreed SLO;
- no answer loss;
- no duplicate finalization;
- failover/degradation behavior documented;
- operational alerting ready.

---

# Milestone 12 — Launch Checklist

- legal text approved;
- plan/pricing correct;
- payment live credentials;
- email domain verified;
- Cloudinary folders/access policy;
- SEO production domain/canonical;
- sitemap/robots;
- backup success;
- admin 2FA;
- initial content/question validation;
- load baseline;
- monitoring;
- support contact;
- maintenance page;
- release tag;
- go/no-go owner approval.

## V3 — Added milestones/tasks

Implementation queue is now normalized in root `TASKS.md`.

Mandatory additions to previous milestone plan:

- design-system responsive shell before member feature pages;
- active-device login modal;
- member profile completion gate;
- preset avatar + profile photo;
- season selector;
- free sample/stage discovery;
- stage 1/2/3 overview;
- package + transaction empty/history states;
- performance/ranking responsive UI;
- skeleton states;
- sequential answer-before-next server rule;
- question reporting modal + admin QA queue;
- TASKS/DAILYLOG execution evidence.

## V4 — Milestone refinements

### Milestone 0 additionally

- demo seeder framework with production guard;
- base UI primitives for modal/toast/skeleton/locked state;
- responsive acceptance harness/browser config.

### Milestone 3 additionally

- active-device takeover UI/backend;
- profile completion gate;
- avatar presets;
- season selector;
- demo personas for unverified/incomplete/free/member variants.

### Milestone 4 additionally

- FREE/FOCUS_STAGE_1/FOCUS_STAGE_2/COMPLETE demo archetypes + persona Member Free untuk soal contoh tanpa subscription;
- catalog visibility separated from execution entitlement.

### Milestone 5 split learning events explicitly

- stage overview;
- flashcards/groups;
- Live Class status lifecycle;
- protected Join Now server redirect;
- recording lifecycle;
- YouTube demo embed + protected premium provider strategy.

### Milestone 6 question bank explicitly

- Stage 1/2/3 taxonomy;
- renderer/validator/scorer per question type;
- answer-key protected boundary;
- synthetic demo questions;
- immutable v1/v2 correction fixture.

### Milestone 7 exam explicitly

- skeleton bootstrap;
- answer-before-next;
- numerical Enter save+next;
- report-question minimal reason modal;
- early finish answered/total confirmation;
- subtest-ended chooser;
- mobile exam shell.

### Milestone 9 additionally

- Question Reports queue and content-QA workflow;
- versioned fix + audited regrade path.

### Final pre-launch gate

Run `docs/specs/29_DEMO_ACCEPTANCE_SCENARIOS.md` A–N plus full responsive regression task. No owner-required flow may remain under generic “future/optional” wording unless owner explicitly defers it.
