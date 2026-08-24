# PROJECT BLUEPRINT v4 — Career Learning, Subscription & Timed Tryout Platform

**Status:** Canonical master overview  
**Target:** production-grade Laravel web platform  
**Reference site researched:** `https://berkarirbi.id/`  
**Reference purpose:** information architecture + visual direction only, not pixel-copy.

---

## 0. Executive decision

Project dibangun sebagai **Laravel monolith modular** yang SEO-first dan ringan:

- public website: **Blade SSR**;
- interaksi dashboard: **Livewire 4 + Alpine.js**;
- styling: **Tailwind CSS 4**;
- backend: **Laravel 13 / PHP 8.3+**;
- database: **PostgreSQL**;
- cache/session/rate-limit/locks/queue/leaderboard hot data: **Redis**;
- queue monitoring: **Laravel Horizon**;
- realtime leaderboard/notification: **Laravel Reverb**;
- web server: **Nginx + PHP-FPM**;
- media/file: **Cloudinary** dengan public/private/authenticated delivery sesuai jenis konten;
- mail: **Mailtrap SMTP** — Sandbox untuk local/staging, Transactional SMTP untuk production;
- auth: first-party secure session + CSRF, Fortify flow; Sanctum untuk `/api/v1`/future client;
- RBAC: **Spatie Laravel Permission** + Policy/Gate;
- deployment awal: VPS; arsitektur siap dipisah menjadi app/worker/db/redis nodes bila traffic meningkat.

Alasan frontend tidak memakai SPA besar: halaman publik dan blog harus cepat, mudah di-index, minim JavaScript, dan shared rendering dengan Laravel. Exam tetap menggunakan JavaScript kecil untuk timer/autosave/heartbeat tetapi **server tetap authority**.

---

# 1. Product scope

Platform mempunyai 5 domain utama:

1. **Public acquisition** — homepage, about, paket, blog, FAQ, legal, layanan konsumen.
2. **Identity & subscription** — register, OTP verification, login, payment, entitlement.
3. **Learning** — video, master notes, flashcard, booster, live class, mentor.
4. **Assessment** — question bank, timed tryout, autosave, score, review, ranking.
5. **Operations** — multi-role dashboard, CMS, finance, support, audit, health, queue.

Role awal:

- Superadmin
- Admin
- Staff
- Customer Service
- Mentor
- Member

Detail role/menu ada di `docs/specs/03_RBAC_AND_DASHBOARDS.md`.

---

# 2. Reference research summary

Reference site memperlihatkan pola produk berikut yang relevan untuk project baru:

- homepage satu halaman dengan anchor navigation untuk keunggulan, paket, FAQ;
- blog sebagai halaman tersendiri;
- package detail tersendiri;
- tryout bertimer dan ranking;
- booster;
- master notes;
- flashcard;
- live/interactive class dan rekaman;
- mentor;
- package/subscription;
- about;
- layanan konsumen;
- terms & condition;
- privacy policy;
- login/register/forgot password;
- text-size accessibility control.

Project baru mempertahankan konsep produk yang relevan, tetapi:

- UI dibuat lebih modern;
- blog mempunyai numbered pagination, search, category/filter, dan SEO metadata yang benar;
- dashboard dibangun berdasarkan tugas tiap role;
- backend/data/traffic/security dibuat untuk skala lebih besar;
- operational/error states ditambahkan;
- ranking dibuat deterministic dan near-real-time;
- protected content memakai signed delivery;
- exam state tahan refresh/reconnect.

---

# 3. Visual reference inventory

Semua screenshot di bawah wajib dibaca oleh implementer sebagai visual reference.

## 3.1 Homepage

### Hero, header, CTA, metrics

![Homepage hero](docs/references/01-home-hero.png)

Arah modernisasi:

- sticky header dengan blur tipis setelah scroll;
- max-width konsisten 1200–1280px;
- headline lebih ringkas;
- CTA primary/secondary dengan hierarchy kuat;
- metric bar dibuat card/strip yang tetap terbaca pada mobile;
- hero image project baru harus asset resmi milik project.

### Keunggulan — upper

![Homepage feature upper](docs/references/02-home-features-upper.png)

### Keunggulan — lower

![Homepage feature lower](docs/references/03-home-features-lower.png)

Card feature project baru:

- icon konsisten;
- title 1–2 line;
- copy lebih pendek;
- hover hanya enhancement;
- seluruh informasi tetap terbaca tanpa JS.

### Package cards

![Homepage packages upper](docs/references/04-home-packages-upper.png)

![Homepage packages lower](docs/references/05-home-packages-lower.png)

### Mentor

![Homepage mentors](docs/references/06-home-mentors.png)

### Mentor CTA

![Homepage mentor CTA](docs/references/07-home-mentor-cta.png)

### FAQ

![Homepage FAQ collapsed](docs/references/08-home-faq-collapsed.png)

![Homepage FAQ expanded](docs/references/09-home-faq-expanded.png)

### Final CTA + footer

![Homepage final CTA](docs/references/10-home-final-cta.png)

![Homepage footer](docs/references/11-home-footer.png)

## 3.2 Blog

![Blog listing top](docs/references/12-blog-list-top.png)

![Blog listing content](docs/references/13-blog-list-content.png)

Project baru wajib lebih rapi:

- hero blog singkat;
- search;
- category pills/select;
- featured article bila ada;
- card article konsisten;
- **numbered pagination**;
- canonical per page;
- no infinite-only UX;
- sidebar optional pada desktop, stacking pada mobile.

### Article detail

![Blog detail](docs/references/14-blog-detail.png)

Detail article baru wajib mempunyai:

- breadcrumb;
- H1 jelas;
- author/date/read-time/category;
- cover image;
- article content typography;
- table of contents untuk artikel panjang;
- related posts;
- share action;
- Article schema;
- canonical;
- Open Graph.

## 3.3 Authentication

![Login](docs/references/15-auth-login.png)

![Register](docs/references/16-auth-register.png)

![Forgot password](docs/references/17-auth-forgot-password.png)

Tambahan project baru:

- verify email OTP page;
- reset password page;
- session expired state;
- rate-limit feedback;
- device/session management.

## 3.4 Accessibility

![Text size](docs/references/18-accessibility-text-size.png)

Text size preference: Small / Normal / Large / XL, disimpan pada preference user atau cookie/local preference untuk guest. Jangan merusak layout pada 200% browser zoom.

## 3.5 About

![About overview](docs/references/19-about-overview.png)

![About core values](docs/references/20-about-core-values.png)

![About founders](docs/references/21-about-founders.png)

## 3.6 Package detail

![Package detail](docs/references/22-package-detail.png)

![Package detail full](docs/references/26-package-detail-full.png)

Package detail project baru harus data-driven: tab/selector paket, list benefit, eligibility, duration, CTA purchase/trial, FAQ package, dan SEO metadata. Tidak ada harga/feature hardcoded di Blade.

## 3.7 Consumer service

![Consumer service](docs/references/23-consumer-service.png)

Project baru menambahkan:

- WhatsApp/Telegram/social configurable dari CMS/settings;
- contact/support ticket untuk user login;
- response hours;
- status layanan bila ada incident;
- FAQ support shortcut.

## 3.8 Terms & Condition

![Terms](docs/references/24-terms-condition.png)

Legal content memakai CMS revision/version, `effective_at`, dan consent versioning untuk register/purchase bila diperlukan.

## 3.9 Privacy Policy

![Privacy](docs/references/25-privacy-policy.png)

Privacy page harus menjelaskan jenis data, purpose, retention, provider/subprocessor penting, rights/contact, dan tanggal efektif. Copy final wajib direview pemilik project/legal; spec ini bukan nasihat hukum.

---

# 4. Public information architecture

```text
/
├── #keunggulan
├── #paket-belajar
├── #mentor (optional nav hidden)
├── #faq
├── /tentang-kami
├── /paket-belajar
│   └── /paket-belajar/{slug}
├── /blog
│   ├── ?page=2
│   ├── ?q=...
│   ├── ?category=...
│   └── /blog/{slug}
├── /layanan-konsumen
├── /terms
├── /privacy
├── /login
├── /register
├── /forgot-password
├── /verify-email
└── /reset-password/{token}
```

Homepage navigation:

```text
BERANDA       -> /
KEUNGGULAN    -> /#keunggulan
PAKET BELAJAR -> /#paket-belajar
FAQ           -> /#faq
BLOG          -> /blog
```

Use `scroll-margin-top` pada section anchor agar sticky header tidak menutupi heading.

---

# 5. Homepage section order

1. Header
2. Hero
3. Trust/metrics strip
4. `#keunggulan`
5. social proof / benefit detail optional
6. `#paket-belajar`
7. promotion banner optional via CMS schedule
8. mentor
9. mentor/learning CTA
10. `#faq`
11. final CTA
12. footer

Semua section dapat dikontrol publish/order dari CMS tanpa membuat page builder bebas yang sulit dipelihara. Gunakan typed section configuration.

---

# 6. Design system

## 6.1 Design direction

- clean corporate learning;
- dominan white/very-light neutral;
- primary blue;
- cyan/sky accent;
- small warm accent hanya untuk promo/highlight;
- rounded 12–20px;
- shadow lembut;
- spacing lapang;
- visual tidak terlalu penuh;
- motion 150–250ms dan respect `prefers-reduced-motion`.

## 6.2 Token baseline

Nilai ini adalah starting point dan harus menjadi CSS variables/Tailwind theme, bukan literal tersebar.

```css
--color-primary-50:  #eff6ff;
--color-primary-100: #dbeafe;
--color-primary-500: #2563eb;
--color-primary-600: #1d4ed8;
--color-primary-700: #1e40af;
--color-accent-400:  #38bdf8;
--color-success-600: #16a34a;
--color-warning-600: #d97706;
--color-danger-600:  #dc2626;
--color-text:        #0f172a;
--color-muted:       #64748b;
--color-border:      #e2e8f0;
--color-surface:     #ffffff;
--color-bg:          #f8fafc;
--radius-sm: 8px;
--radius-md: 12px;
--radius-lg: 16px;
--radius-xl: 20px;
```

Brand final dapat mengganti token tanpa mengubah component contract.

## 6.3 Typography

Prefer self-hosted/system-safe font stack yang legal dan cepat. Jika memakai Google Font, preload hanya weight yang diperlukan dan pastikan privacy/performance policy.

Scale target desktop:

- display: 48–64px;
- h1: 40–48px;
- h2: 32–40px;
- h3: 24–28px;
- body: 16px;
- small: 14px.

Mobile memakai clamp responsive.

## 6.4 Reusable components

- Button
- IconButton
- Badge
- SectionHeading
- Card
- FeatureCard
- PlanCard
- MetricCard
- Avatar
- MentorCard
- Accordion
- Tabs
- Pagination
- Breadcrumb
- EmptyState
- ErrorState
- Skeleton
- DataTable
- FilterBar
- Modal
- Drawer
- Toast
- ConfirmDialog/SweetAlert adapter
- FormField
- OTPInput
- VideoPlayerShell
- ExamQuestionCard
- ExamNavigator
- Countdown
- LeaderboardTable
- SubscriptionStatus
- PermissionGuard (display only; backend remains authority)

---

# 7. Dashboard surfaces

High-level route groups:

```text
/member/*
/mentor/*
/staff/*
/support/*
/admin/*
/superadmin/*
```

Boleh memakai satu dashboard shell dengan navigation berdasarkan permissions, tetapi route authorization harus tetap explicit.

Member domain:

- overview/progress;
- learning;
- tryout;
- booster;
- flashcard;
- master notes/files;
- video class;
- live class/calendar;
- ranking;
- subscription/purchase;
- transactions;
- notifications;
- support;
- profile/security/devices.

Admin domain:

- business overview;
- users;
- plan/subscription;
- orders/payment;
- learning content;
- question bank;
- exam builder;
- booster;
- live class;
- mentor;
- ranking/seasons;
- blog/CMS/SEO;
- support;
- notifications;
- report/export;
- audit log;
- health/queues;
- settings/roles according to permissions.

Lihat matrix lengkap di `docs/specs/03_RBAC_AND_DASHBOARDS.md`.

---

# 8. Core architecture

```mermaid
graph TD
    U[Browser / Member] --> CF[CDN/WAF optional]
    CF --> N[Nginx]
    N --> P[PHP-FPM Laravel App]
    N --> R[Laravel Reverb]
    P --> PG[(PostgreSQL)]
    P --> RD[(Redis)]
    P --> C[Cloudinary]
    P --> M[Mailtrap SMTP]
    P --> Q[Redis Queue]
    Q --> H[Horizon Workers]
    H --> PG
    H --> RD
    H --> C
    H --> M
    R --> RD
```

Production principle:

- app nodes stateless;
- session/caches shared via Redis;
- DB durable state in PostgreSQL;
- public/media byte traffic sebanyak mungkin keluar dari PHP melalui CDN/Cloudinary;
- heavy async work ke queue;
- exam answer write tetap synchronous ke PostgreSQL;
- ranking hot read dari Redis, durable snapshot PostgreSQL;
- realtime event bukan source of truth.

---

# 9. Request flows that matter

## 9.1 Public page

```mermaid
sequenceDiagram
    participant B as Browser
    participant N as Nginx
    participant L as Laravel
    participant R as Redis
    participant P as PostgreSQL

    B->>N: GET /blog?page=2
    N->>L: PHP request
    L->>R: cache lookup
    alt cache hit
      R-->>L: rendered/data fragment
    else cache miss
      L->>P: published posts query
      P-->>L: rows
      L->>R: cache public data
    end
    L-->>B: SSR HTML + metadata
```

## 9.2 Exam answer

```mermaid
sequenceDiagram
    participant B as Browser
    participant A as Laravel API
    participant P as PostgreSQL
    participant R as Redis

    B->>A: PUT answer {option_id, client_seq}
    A->>A: auth + entitlement + attempt ownership + time check
    A->>P: atomic upsert answer if client_seq newer
    P-->>A: committed
    A->>R: optional heartbeat/cache refresh
    A-->>B: EXAM_ANSWER_SAVED
```

Tidak ada queue di jalur durability answer.

## 9.3 Payment activation

```mermaid
sequenceDiagram
    participant U as Member
    participant A as Laravel
    participant G as Payment Gateway
    participant P as PostgreSQL
    participant Q as Queue

    U->>A: Create order
    A->>P: Persist order pending
    A->>G: Create provider payment
    G-->>A: payment URL/token
    A-->>U: checkout info
    G->>A: signed webhook
    A->>A: verify signature + idempotency
    A->>P: mark paid + activate subscription/entitlements transaction
    A->>Q: notification/invoice jobs after commit
```

---

# 10. Data boundary

PostgreSQL stores durable:

- identity/profile;
- roles/permissions;
- consent;
- plans/features/entitlements;
- orders/payments;
- content metadata;
- question bank and versions;
- exam snapshots;
- answers;
- final score;
- leaderboard durable entries/snapshots;
- audit log;
- support tickets;
- CMS/blog;
- notification records.

Redis stores ephemeral/hot:

- cache;
- sessions;
- rate-limit counters;
- distributed locks;
- queue;
- OTP challenge short-lived state;
- exam heartbeat transient state;
- leaderboard sorted sets;
- Reverb pub/sub;
- selected short-lived idempotency/nonce cache.

Cloudinary stores bytes/media. PostgreSQL stores metadata/reference.

---

# 11. API strategy

Prefix JSON API: `/api/v1`.

First-party browser:

- secure HttpOnly session cookie;
- SameSite policy;
- CSRF;
- Sanctum stateful mode where `/api/v1` is used;
- no bearer token in localStorage.

Future trusted external/mobile client:

- Sanctum personal access token/abilities or dedicated OAuth decision later;
- explicit allowed scopes;
- rate limit.

Every response has machine `code` and human `message`. Frontend shows message, log/telemetry uses code/request_id.

See `docs/specs/05_API_CONTRACT_AND_SECURITY.md` and `docs/specs/16_API_ENDPOINT_CATALOG.md`.

---

# 12. Email and OTP

Register flow default:

1. create user pending verification;
2. generate 6-digit OTP cryptographically;
3. store **hashed OTP** + purpose + TTL in Redis;
4. queue transactional email;
5. verify endpoint enforces attempt limit;
6. mark email verified in PostgreSQL;
7. invalidate all outstanding registration OTP challenges.

Default:

- OTP TTL: 10 minutes;
- resend cooldown: 60 seconds;
- verification attempts: max 5 per challenge;
- resend window limit: configurable, e.g. 5/hour;
- never log OTP plaintext.

Mailtrap:

- local/staging -> Email Sandbox;
- production -> verified sending domain + Transactional SMTP;
- mail sending normally queued;
- account-security email can use higher-priority queue.

---

# 13. Exam security reality

UI boleh:

- disable text selection on question area;
- intercept copy/cut/context-menu;
- discourage common shortcut;
- optional fullscreen;
- watermark member identifier/timestamp;
- log `visibilitychange` / window blur;
- randomize question/option order;
- single active attempt/device policy;
- detect suspicious concurrent sessions.

Namun:

> **DevTools/Inspect Element tidak dapat diblok total di web.** Jika pertanyaan sudah dikirim ke browser, pengguna yang cukup teknis dapat melihat data tersebut atau mengambil screenshot. Keamanan yang benar adalah tidak pernah mengirim answer key/explanation lebih awal, menggunakan opaque IDs, server-side authorization, server timer, attempt snapshot, rate limits, watermark, audit, dan behavioral signals.

Project tidak boleh membuat klaim security palsu seperti “soal mustahil dicopy”.

Detail di `docs/specs/08_EXAM_QUESTION_BANK_AND_ANTI_CHEAT.md`.

---

# 14. Ranking

Dua leaderboard:

1. **Per Tryout** — best valid finalized attempt per member.
2. **Global/Season** — akumulasi normalized contribution dari exam yang `ranking_eligible=true` pada season aktif.

Near-real-time:

- Postgres remains truth;
- after successful finalization, leaderboard entry durable updated;
- Redis Sorted Set updated;
- Reverb broadcasts `leaderboard.updated`;
- browser patch row/top ranks;
- periodic reconciliation rebuilds Redis from PostgreSQL.

Formula dan tie-breaker wajib versioned. Detail: `docs/specs/09_RANKING_REALTIME_AND_REDIS.md`.

---

# 15. Security baseline

Minimum:

- TLS only;
- secure cookies;
- CSRF;
- server-side authorization;
- CSP;
- HSTS after HTTPS stable;
- frame restrictions;
- input validation;
- output escaping;
- sanitize rich text;
- no raw exception in production;
- rate limiting by endpoint risk;
- signed payment webhooks;
- signed/private media;
- password hashing using Laravel default secure hasher;
- admin/privileged 2FA recommended/required by production policy;
- security event audit;
- dependency scanning;
- backups encrypted/off-host;
- restore drills.

---

# 16. Error surfaces

Web branded pages:

- 401 -> login/session flow where applicable;
- 403 -> access denied;
- 404 -> page not found;
- 419 -> session/CSRF expired;
- 429 -> too many requests;
- 500 -> unexpected application error;
- 502 -> upstream unavailable, static Nginx fallback;
- 503 -> maintenance/service unavailable;
- 504 -> upstream timeout, static Nginx fallback.

Every 5xx page displays a safe `request_id` when available, never stack trace.

API returns JSON contract, never HTML error page.

---

# 17. Local and production environments

## Local recommended

**Most reproducible:** Docker Compose / Laravel Sail-style services:

- app;
- PostgreSQL;
- Redis;
- mail sandbox credentials;
- optional Reverb;
- Vite.

Windows convenience: Laragon boleh dipakai untuk PHP/Nginx convenience, tetapi developer tetap harus menjalankan PostgreSQL dan Redis yang versi/config-nya sesuai project. Jangan mengganti PostgreSQL menjadi MySQL hanya karena default Laragon.

macOS: Herd/Valet-style local development boleh, database/Redis tetap sesuai spec.

## Production initial

- Ubuntu LTS VPS;
- Nginx;
- PHP-FPM;
- app release directory;
- PostgreSQL;
- Redis;
- Horizon process;
- scheduler;
- Reverb process bila enabled;
- Cloudinary external;
- Mailtrap external;
- Cloudflare/CDN/WAF optional dan direkomendasikan untuk public traffic.

Saat load bertambah, pisahkan DB, Redis, worker, Reverb, dan app nodes tanpa mengubah domain model.

---

# 18. Operational rule

Critical dashboards wajib mempunyai:

- request/exception health;
- queue latency/failures;
- Redis availability;
- DB connection/slow query indicators;
- exam active attempts;
- answer save error rate;
- payment webhook failures;
- mail queue failures;
- Reverb connection/message metric bila dipakai;
- storage provider error rate.

Tidak semua metric harus dibuat custom; gunakan tooling Laravel + infrastructure metrics yang sesuai.

---

# 19. Definition of done master rule

Sebuah fitur belum selesai hanya karena UI terlihat.

Minimum “done” membutuhkan:

- schema/migration;
- domain rule;
- authorization;
- validation;
- happy/error state;
- tests;
- logging/audit bila kritis;
- API contract bila ada;
- responsive/accessibility bila UI;
- operational failure path;
- documentation update jika contract berubah.

Agent harus mengikuti `AGENTS.md` completion integrity protocol.

---

# 20. Canonical detailed documents

Detail implementasi tidak diduplikasi di master ini. Gunakan:

- [`00_PRODUCT_SCOPE_AND_REFERENCES.md`](docs/specs/00_PRODUCT_SCOPE_AND_REFERENCES.md)
- [`01_STACK_AND_ARCHITECTURE.md`](docs/specs/01_STACK_AND_ARCHITECTURE.md)
- [`02_UI_UX_AND_PAGE_MAP.md`](docs/specs/02_UI_UX_AND_PAGE_MAP.md)
- [`03_RBAC_AND_DASHBOARDS.md`](docs/specs/03_RBAC_AND_DASHBOARDS.md)
- [`04_DATABASE_AND_DATA_LIFECYCLE.md`](docs/specs/04_DATABASE_AND_DATA_LIFECYCLE.md)
- [`05_API_CONTRACT_AND_SECURITY.md`](docs/specs/05_API_CONTRACT_AND_SECURITY.md)
- [`06_AUTH_EMAIL_OTP_AND_SESSIONS.md`](docs/specs/06_AUTH_EMAIL_OTP_AND_SESSIONS.md)
- [`07_SUBSCRIPTION_COMMERCE_ENTITLEMENTS.md`](docs/specs/07_SUBSCRIPTION_COMMERCE_ENTITLEMENTS.md)
- [`08_EXAM_QUESTION_BANK_AND_ANTI_CHEAT.md`](docs/specs/08_EXAM_QUESTION_BANK_AND_ANTI_CHEAT.md)
- [`09_RANKING_REALTIME_AND_REDIS.md`](docs/specs/09_RANKING_REALTIME_AND_REDIS.md)
- [`10_CMS_BLOG_SEO.md`](docs/specs/10_CMS_BLOG_SEO.md)
- [`11_MEDIA_CLOUDINARY_AND_CONTENT_DELIVERY.md`](docs/specs/11_MEDIA_CLOUDINARY_AND_CONTENT_DELIVERY.md)
- [`12_INFRA_NGINX_VPS_SCALING.md`](docs/specs/12_INFRA_NGINX_VPS_SCALING.md)
- [`13_ERRORS_OBSERVABILITY_AUDIT.md`](docs/specs/13_ERRORS_OBSERVABILITY_AUDIT.md)
- [`14_TESTING_LOAD_SECURITY_ACCEPTANCE.md`](docs/specs/14_TESTING_LOAD_SECURITY_ACCEPTANCE.md)
- [`15_IMPLEMENTATION_PLAN.md`](docs/specs/15_IMPLEMENTATION_PLAN.md)
- [`16_API_ENDPOINT_CATALOG.md`](docs/specs/16_API_ENDPOINT_CATALOG.md)
- [`17_DATABASE_SCHEMA_CATALOG.md`](docs/specs/17_DATABASE_SCHEMA_CATALOG.md)
- [`18_RESEARCH_SOURCES.md`](docs/specs/18_RESEARCH_SOURCES.md)
- [`19_BOOTSTRAP_AND_CONFIGURATION.md`](docs/specs/19_BOOTSTRAP_AND_CONFIGURATION.md)

---

# 21. Research/reference URLs

These links are evidence/research inputs, not implementation dependencies:

- `https://berkarirbi.id/`
- `https://berkarirbi.id/paket-belajar/`
- `https://berkarirbi.id/terms-condition/`
- Laravel 13 deployment: `https://laravel.com/docs/13.x/deployment`
- Laravel Horizon: `https://laravel.com/docs/13.x/horizon`
- Laravel Redis: `https://laravel.com/docs/13.x/redis`
- Laravel Rate Limiting: `https://laravel.com/docs/13.x/rate-limiting`
- Laravel Fortify: `https://laravel.com/docs/13.x/fortify`
- Laravel Mail: `https://laravel.com/docs/13.x/mail`
- Laravel Reverb: `https://laravel.com/docs/13.x/reverb`
- Livewire 4: `https://livewire.laravel.com/docs/4.x/quickstart`
- Tailwind CSS 4 compatibility: `https://tailwindcss.com/docs/compatibility`
- Spatie Permission: `https://spatie.be/docs/laravel-permission/v8/introduction`
- Cloudinary PHP SDK: `https://cloudinary.com/documentation/php_integration`
- Cloudinary upload access: `https://cloudinary.com/documentation/upload_parameters`
- Nginx request limiting: `https://nginx.org/en/docs/http/ngx_http_limit_req_module.html`
- Mailtrap Laravel SMTP: `https://mailtrap.io/blog/send-email-in-laravel/`

## V3 Addendum — Member Portal & Exam UX

V3 expands the canonical pack with owner-observed member flows and strict implementation workflow.

### New canonical specs

- `20_MEMBER_PORTAL_AND_ONBOARDING.md`
- `21_DESIGN_SYSTEM_RESPONSIVE_AND_FEEDBACK.md`
- `22_EXAM_INTERACTION_QUESTION_REPORTING_AND_TRIAL.md`
- `23_SYSTEM_RELATIONSHIPS_AND_DATA_FLOWS.md`
- `24_AI_TASK_DAILYLOG_AND_COMPLETION_PROTOCOL.md`
- `TASKS.md`
- `DAILYLOG.md`

### Product decisions locked by V3

- all pages responsive;
- green modern design language instead of copying reference blue;
- free member can enter/discover Tahap 1/2/3;
- premium execution remains entitlement-protected;
- soal contoh Member Free menggunakan publication/resource free, bukan subscription berbatas hari atau controller exception;
- profile completion gate is server-side;
- season selector is data-driven;
- active-device login decision supported;
- skeleton states are required;
- sequential exam can require answer-before-next;
- accepted answer means PostgreSQL commit succeeded;
- question reporting is core, tied to exact question version and attempt;
- admin content-QA workflow handles reported questions;
- AI must use TASKS + DAILYLOG and cannot claim DONE early.

### Additional visual references

![Active device login](docs/references/27-member-login-active-device-modal.png)

![Login loading](docs/references/28-member-login-success-loading.png)

![Profile onboarding](docs/references/29-member-profile-onboarding.png)

![Season selector](docs/references/31-member-season-selector-modal.png)

![Member dashboard](docs/references/34-member-dashboard-home.png)

![Package member](docs/references/38-member-package-page.png)

![Global ranking](docs/references/40-member-performance-global-ranking.png)

![Stage 3 overview](docs/references/45-member-stage3-overview.png)

![Stage 1 tryout list](docs/references/47-member-stage1-tryout-list.png)

![Free subtest picker](docs/references/48-member-free-tryout-subtest-picker.png)

![Exam verbal](docs/references/51-member-exam-verbal-layout.png)

![Exam numerical](docs/references/52-member-exam-numerical-layout.png)

![Exam skeleton](docs/references/53-member-exam-skeleton-loading.png)

![Stage 2 overview](docs/references/56-member-stage2-overview.png)

![Stage 2 tryout list](docs/references/57-member-stage2-tryout-list.png)


# 22. V4 Integrated Addendum — Demo, Live Class, Exam Completion, Responsive Contract

V4 menggabungkan seluruh screenshot owner terbaru dan mengunci behavior yang sebelumnya masih terlalu umum.

## 22.1 New canonical specs

- `26_DEMO_DEVELOPMENT_ACCOUNTS_AND_SEED_DATA.md`
- `27_LIVE_CLASS_RECORDING_AND_LEARNING_EVENTS.md`
- `28_PAGE_BY_PAGE_RESPONSIVE_UI_MATRIX.md`
- `29_DEMO_ACCEPTANCE_SCENARIOS.md`
- `30_DATA_RELATION_ERD_AND_ACCESS_MODEL.md`
- `31_VISUAL_REFERENCE_PREFERENCE_MAP.md`
- `32_API_CODE_CATALOG_AND_FRONTEND_BEHAVIOR.md`

## 22.2 Demo personas

Development wajib menyediakan Superadmin, Admin, Staff, Customer Service, Mentor, dan Member dalam state Free/Trial/Stage1/Stage2/Complete/Expired/Incomplete/Unverified/Device-Takeover. Seeder hanya local/testing dan hard-fail production.

## 22.3 Member access

Free member tetap bisa membuka Tahap 1/2/3 sebagai katalog. Locked premium item hanya mengirim metadata aman + CTA purchase; question body/private media/Zoom URL tidak dikirim.

## 22.4 Live Class

Status: scheduled/upcoming/live/ended/cancelled.

`Join Now` adalah protected server action:

```text
member click
-> auth/profile/season/entitlement/time-window check
-> non-entitled: package
-> not-open: upcoming message
-> live: audit + server redirect Zoom
-> ended: recording/detail
```

Raw Zoom URL tidak boleh berada di generic member response/source sebelum authorization.

## 22.5 Recording

Recording dapat embed YouTube untuk demo/non-sensitive. Premium-sensitive content menggunakan protected media policy. Unlisted YouTube tidak dianggap DRM.

## 22.6 Question bank

Stage 1: Verbal, Numerical, Digit Symbol, Diagrammatical.
Stage 2: TPU, TPK, TBI Structure, TBI Written, TBI Reading.
Stage 3: Speed Test.

Question version immutable dan answer key dipisahkan dari member serializer boundary.

## 22.7 Exam interaction

- `Next`: server-enforced answer-before-next pada mode sequential.
- `Akhiri Ujian`: explicit destructive early finish, boleh dengan unanswered setelah confirmation.
- `Laporkan Soal`: modal reason sederhana; server resolve exact attempt item + question version.
- skeleton loading: required.
- timer: server-authoritative dan tidak pause saat modal terbuka.

## 22.8 Latest visual references

![Skeleton](docs/references/59-exam-skeleton-bootstrap-v2.png)

![Subtest ended](docs/references/60-subtest-session-ended-progress.png)

![Numerical exam](docs/references/61-exam-numerical-input-v2.png)

![Question report](docs/references/62-exam-question-report-modal.png)

![End confirmation](docs/references/63-exam-end-confirmation-modal.png)

Semua 63 screenshot + derived owner preference dipetakan di spec 31.

## 22.9 Responsive

Responsive bukan requirement global yang abstrak lagi. Spec 28 menentukan behavior **page per page**, termasuk mobile exam, modal, ranking, charts, sidebar/drawer, public pages, auth, admin, error pages.

## 22.10 AI execution

TASKS v4 + DAILYLOG menjadi execution contract. Agent tidak boleh lanjut ke task berikutnya bila current task masih punya acceptance yang applicable dan belum selesai. Status PARTIAL/BLOCKED harus eksplisit.
