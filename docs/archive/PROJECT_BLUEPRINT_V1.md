# PROJECT BLUEPRINT — Learning, Subscription & Timed Tryout Platform

> **Status:** Architecture / product specification ready for implementation  
> **Document date:** 2026-08-23  
> **Primary stack:** Laravel 13 + PHP 8.3+ + PostgreSQL + Redis + Blade/Livewire 4 + Alpine.js + Tailwind CSS 4 + Vite  
> **Project type:** SEO-first public website + authenticated learning dashboard + timed tryout engine + subscription + RBAC + CMS  
> **Reference:** the screenshots supplied by the project owner and a functional review of `berkarirbi.id`.  
> **Important:** BerkarirBI is a **visual/product reference**, not a source to pixel-copy. Do not hardcode its brand name, logo, copyrighted copy, mentor names, phone numbers, prices, or proprietary content into the new product. All brand/content values must be configurable.

---

## 0. Executive Summary

This project is a modern web learning platform inspired by the information architecture and user journey visible in the supplied BerkarirBI references:

- a public, SEO-friendly landing page;
- header navigation that scrolls to sections on the homepage;
- a separate blog index and blog detail experience;
- dedicated package / subscription information;
- login, registration, forgot/reset password;
- an authenticated learning dashboard;
- embedded video learning;
- timed multiple-choice tryouts;
- package-based entitlements/subscriptions;
- role-based access control (RBAC);
- operational dashboards for staff;
- reliable behavior during traffic spikes around tests/exams.

The implementation must be a **modular monolith first**, not microservices. Laravel remains the application authority. PostgreSQL is the durable source of truth. Redis is used for cache, sessions, rate limiting, locks, and queues, but **Redis must never be the only durable store for an exam answer or a payment state**.

The public site is server-rendered for SEO. The dashboard is interactive through Livewire/Alpine and small JavaScript modules. The timed exam interface may use a dedicated JSON API/fetch layer for precise autosave, heartbeat, synchronization, and idempotency while still living in the same Laravel codebase.

---

# 1. Product Goals

## 1.1 Primary goals

1. Build a visually polished learning website in the same general category/style as the supplied reference, but cleaner and more modern.
2. Preserve the useful homepage behavior:
   - **Beranda** → top of homepage.
   - **Keunggulan** → smooth-scroll to `#keunggulan`.
   - **Paket Belajar** → smooth-scroll to `#paket-belajar`.
   - **FAQ** → smooth-scroll to `#faq`.
   - **Blog** → dedicated `/blog` page.
3. Provide a proper SEO-capable blog:
   - searchable;
   - category/tag filters;
   - numbered pagination;
   - clean article detail page;
   - canonical URL;
   - Open Graph;
   - JSON-LD Article/Breadcrumb schema;
   - sitemap.
4. Provide user authentication:
   - register;
   - login;
   - email verification;
   - forgot password;
   - reset password;
   - optional “remember me”;
   - device/session management.
5. Provide subscription/package access control.
6. Provide video learning.
7. Provide timed multiple-choice tryouts with server-authoritative timing.
8. Provide reliable autosave and resume behavior.
9. Provide role-based dashboards:
   - Superadmin
   - Admin
   - Staff
   - Customer Service
   - Mentor
   - Member
10. Make error handling diagnosable through stable API codes and `request_id`, while the frontend only shows safe human-readable messages.
11. Include audit logging for sensitive back-office actions.
12. Be horizontally scalable when exam traffic spikes.

## 1.2 Non-goals for v1

Do **not** start v1 with:

- microservices;
- Kubernetes;
- event sourcing;
- Kafka;
- a separate frontend repository unless a concrete future requirement makes it necessary;
- Redis as the source of truth for attempts/answers;
- unrestricted arbitrary HTML embeds;
- complex AI features;
- a dedicated search cluster before PostgreSQL search is proven insufficient.

---

# 2. Research Summary From the Reference Site

The reviewed reference site currently exposes the same broad experience seen in the screenshots:

- Homepage navigation contains Beranda, Keunggulan, Paket Belajar, FAQ, Blog, Login, and Register.
- Homepage includes hero CTA, proof/counter metrics, feature cards, packages, mentor promotion, FAQ, CTA, and footer.
- The homepage feature set currently mentions tryouts, booster questions, masternotes, flashcards, CAT simulation, RGD/interview masterclass, gamification, and mentors.
- Package pages distinguish focused stages and a complete package.
- Blog is a separate page and the existing reference uses a “Load More” style experience; this project intentionally replaces that with proper numbered pagination.
- Blog detail is a dedicated article page.
- The reference login lives on a dedicated learning subdomain; the new platform may start on one Laravel domain and can split public/app domains later without changing the domain model.
- The reference exposes an accessibility text-size selector. The new project should preserve this as an optional modern accessibility feature.
- The reference uses a six-month package concept in current homepage/FAQ content; the new project must not hardcode six months—duration belongs to package configuration.

Research URLs are listed in **Appendix C**.

---

# 3. Visual References Supplied by Project Owner

These screenshots are deliberately included in this specification so an implementation agent can inspect the desired visual direction.

## 3.1 Homepage — Hero and header

![Homepage hero](../references/01-home-hero.png)

Use as reference for:

- sticky white navbar;
- central navigation;
- Login/Register CTAs;
- split hero;
- strong heading and primary blue accent;
- metric strip under hero.

Modernization requirements:

- slightly more whitespace;
- stronger typography scale;
- accessible contrast;
- responsive hero;
- no fixed heights that crop content;
- optimize images to AVIF/WebP with explicit width/height;
- lazy-load non-LCP images;
- retain a single strong primary CTA and a lighter secondary CTA.

## 3.2 Homepage — Feature cards

![Homepage features upper](../references/02-home-features-upper.png)

![Homepage features lower](../references/03-home-features-lower.png)

The new page keeps this concept, but cards should use a consistent content height, modern iconography, cleaner shadows, and better responsive wrapping.

## 3.3 Homepage — Packages

![Homepage package section upper](../references/04-home-packages-upper.png)

![Homepage package section lower](../references/05-home-packages-lower.png)

Package cards must be database-driven and must not be static HTML. Availability, price, compare-at price, duration, highlighted plan, features, CTA state, and package ordering are admin-managed.

## 3.4 Homepage — Mentors and CTA

![Mentor section](../references/06-home-mentors.png)

![Mentor CTA](../references/07-home-mentor-cta.png)

Mentors are managed entities. Images, titles, credentials, biography, social links, active state, and sort order come from the CMS/back-office.

## 3.5 Homepage — FAQ

![FAQ collapsed](../references/08-home-faq-collapsed.png)

![FAQ expanded](../references/09-home-faq-expanded.png)

FAQ behavior:

- accordion;
- keyboard accessible;
- one or multiple items may be open (configurable; default one);
- question and answer are CMS-managed;
- optional `FAQPage` structured data only when visible content exactly matches schema content.

## 3.6 Homepage — Final CTA and footer

![Final CTA](../references/10-home-final-cta.png)

![Footer](../references/11-home-footer.png)

Footer must contain:

- brand area;
- concise platform description;
- support contact;
- social links;
- legal links;
- about;
- package;
- customer service;
- privacy;
- terms;
- copyright with dynamic year.

## 3.7 Blog index

![Blog list top](../references/12-blog-list-top.png)

![Blog list content](../references/13-blog-list-content.png)

New blog must improve this reference with:

- proper H1/title;
- optional hero;
- search;
- categories;
- tag filtering;
- card grid/list;
- featured article;
- popular/latest sidebar only on larger screens;
- **numbered pagination**;
- `rel=prev/next` where applicable;
- no infinite scrolling as the only navigation.

## 3.8 Blog detail

![Blog detail](../references/14-blog-detail.png)

New article detail must add:

- article title above fold;
- author;
- publish/update date;
- category;
- reading time;
- hero image;
- breadcrumb;
- optional table of contents;
- readable line width;
- related posts;
- share actions;
- Article schema;
- canonical URL;
- safe HTML sanitization.

## 3.9 Authentication

![Login](../references/15-auth-login.png)

![Register](../references/16-auth-register.png)

![Forgot password](../references/17-auth-forgot-password.png)

New auth screens retain the simple centered-card approach but improve:

- mobile layout;
- input validation;
- password rules and strength hint;
- email verification;
- loading state;
- error summary;
- accessible focus rings;
- rate limiting;
- optional bot protection;
- Terms/Privacy versioned consent.

## 3.10 Accessibility controls

![Text size control](../references/18-accessibility-text-size.png)

Provide:

- Small / Normal / Large / XL text setting;
- persisted locally and optionally in user preferences;
- dark/light/system theme;
- keyboard accessible popover;
- never break layout at XL text size.

## 3.11 About page

![About overview](../references/19-about-overview.png)

![Core values](../references/20-about-core-values.png)

![Founders](../references/21-about-founders.png)

About page content must be CMS-managed instead of hardcoded.

## 3.12 Package detail page

![Package detail](../references/22-package-detail.png)

Use the tab/category concept but modernize:

- plan tabs;
- benefit grid;
- comparison section;
- sticky purchase CTA on desktop;
- compact sticky bottom CTA on mobile;
- dynamic entitlement list;
- no tiny fixed-font layout.

---

# 4. Recommended Technology Stack

## 4.1 Core

| Layer | Recommendation | Reason |
|---|---|---|
| Backend | Laravel 13 | Current Laravel major in 2026, full-stack capability, queues, auth, rate limiting |
| PHP | PHP 8.3+ | Required by Laravel 13 |
| Public frontend | Blade SSR | Best simplicity and SEO |
| Interactive frontend | Livewire 4 + Alpine.js | Reactive UI without a separate SPA |
| CSS | Tailwind CSS 4 | Modern utility CSS, fast iteration |
| Assets | Vite | Laravel-recommended asset build path |
| Database | PostgreSQL 17+ | Durable relational source of truth, strong indexing and concurrency |
| Cache/session/locks | Redis | Fast atomic operations and shared state |
| Queue | Redis + Laravel Horizon | Background jobs, metrics, failure visibility |
| Auth | Laravel built-in auth + Sanctum for API | First-party web session + API-ready |
| RBAC | `spatie/laravel-permission` ^8 | Mature role/permission model |
| Audit log | `spatie/laravel-activitylog` ^5 | Back-office mutation history |
| Search | Laravel Scout database engine initially | PostgreSQL search without new infrastructure |
| JS confirmations | SweetAlert2 | Destructive/important confirmation dialogs |
| Icons | Lucide | Consistent modern icon set |
| Object storage | S3-compatible (Cloudflare R2 / S3 / MinIO) | Video thumbnails, PDFs, images, exports |
| CDN/WAF | Cloudflare or equivalent | Cache public assets, WAF/rate controls |
| Monitoring | Sentry + metrics stack (optional Grafana/Loki) | Error tracing and operational visibility |

### Why not Next.js for v1?

A separate Next.js public frontend plus Laravel API is valid, but it adds:

- another deployment unit;
- duplicated auth/session concerns;
- CORS/CSRF complexity;
- separate caching;
- separate release coordination.

This project does not need that complexity. Blade server rendering already provides SEO, while Livewire/Alpine covers the dashboard. A future mobile app can consume `/api/v1` via Sanctum/token auth.

### Why not Laravel Octane immediately?

Laravel Octane can improve throughput, but v1 should first:

1. implement correct caching;
2. optimize SQL/indexes;
3. enable OPcache;
4. use PHP-FPM app replicas;
5. add PgBouncer;
6. load-test.

Only introduce Octane after profiling proves the application worker model is the bottleneck.

---

# 5. Suggested Package Installation

Baseline composer dependencies:

```bash
composer require \
  livewire/livewire:^4.0 \
  laravel/sanctum \
  laravel/horizon \
  laravel/scout \
  spatie/laravel-permission:^8.0 \
  spatie/laravel-activitylog:^5.0
```

Frontend:

```bash
npm install
npm install alpinejs sweetalert2 lucide
npm install -D tailwindcss @tailwindcss/vite
```

Development quality tools:

```bash
composer require --dev \
  pestphp/pest \
  pestphp/pest-plugin-laravel \
  larastan/larastan
```

Use Laravel Pint for formatting.

**Rule:** do not add a package when Laravel core already solves the problem cleanly.

---

# 6. Application Architecture

## 6.1 Architectural style

Use a **modular monolith**.

Logical modules:

- Identity
- Authorization
- PublicSite
- CMS
- Blog
- Learning
- Video
- Materials
- Flashcards
- LiveClass
- Exams
- Results/Ranking
- Commerce
- Subscription/Entitlements
- CustomerSupport
- Notifications
- Audit
- Reporting

They live in one repository/database and communicate through explicit application services/events.

## 6.2 High-level context

```mermaid
flowchart LR
    U[Public Visitor / Member] --> CF[CDN + WAF]
    A[Admin/Staff/CS/Mentor] --> CF
    CF --> RP[Nginx or Traefik]
    RP --> APP1[Laravel App #1]
    RP --> APP2[Laravel App #2]
    APP1 --> PGBOUNCER[PgBouncer]
    APP2 --> PGBOUNCER
    PGBOUNCER --> PG[(PostgreSQL)]
    APP1 --> REDIS[(Redis)]
    APP2 --> REDIS
    APP1 --> OBJ[(S3/R2 Object Storage)]
    APP2 --> OBJ
    REDIS --> H[Horizon Workers]
    H --> PG
    H --> MAIL[Email / Notification Providers]
    PAY[Payment Gateway] --> CF
    CF --> WH[Payment Webhook]
    WH --> APP1
    APP1 --> OBS[Logs / Sentry / Metrics]
    APP2 --> OBS
    H --> OBS
```

## 6.3 Web request flow

```mermaid
sequenceDiagram
    participant B as Browser
    participant W as CDN/WAF
    participant L as Laravel
    participant R as Redis
    participant P as PostgreSQL

    B->>W: HTTPS request
    W->>L: Forward uncached request
    L->>R: Session / rate limit / cache
    L->>P: Query durable data when needed
    P-->>L: Data
    L-->>W: SSR HTML or JSON
    W-->>B: Response
```

---

# 7. Recommended Laravel Project Structure

Do not invent a non-Laravel framework inside Laravel. Keep conventional locations and use subdirectories for domains.

```text
app/
├── Actions/
│   ├── Auth/
│   ├── Exams/
│   ├── Subscriptions/
│   ├── Payments/
│   └── Blog/
├── Enums/
├── Events/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   ├── Web/
│   │   └── Api/V1/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Listeners/
├── Livewire/
│   ├── Public/
│   ├── Member/
│   ├── Admin/
│   ├── Staff/
│   ├── CustomerService/
│   └── Mentor/
├── Models/
├── Notifications/
├── Policies/
├── Providers/
├── Services/
│   ├── Exam/
│   ├── Entitlement/
│   ├── Payment/
│   ├── Media/
│   ├── Seo/
│   └── Support/
└── Support/
    ├── Api/
    ├── Logging/
    └── Security/

resources/
├── css/
├── js/
│   ├── app.js
│   ├── exam/
│   └── components/
└── views/
    ├── components/
    ├── layouts/
    ├── public/
    ├── auth/
    └── emails/

routes/
├── web.php
├── api.php
├── console.php
└── channels.php
```

Business rules must live in Actions/Services/Policies, **not** inside Blade views.

---

# 8. Public Information Architecture

## 8.1 Main header

Desktop:

- Logo
- Beranda
- Keunggulan
- Paket Belajar
- FAQ
- Blog
- Login
- Register

Recommended route behavior:

| Menu | On homepage | From another public page |
|---|---|---|
| Beranda | scroll/top | `/` |
| Keunggulan | `#keunggulan` | `/#keunggulan` |
| Paket Belajar | `#paket-belajar` | `/#paket-belajar` |
| FAQ | `#faq` | `/#faq` |
| Blog | `/blog` | `/blog` |
| Login | `/login` | `/login` |
| Register | `/register` | `/register` |

Implementation requirements:

```css
html {
  scroll-behavior: smooth;
}

section[id] {
  scroll-margin-top: 96px;
}
```

Respect `prefers-reduced-motion`; disable smooth animation when users request reduced motion.

## 8.2 Homepage section order

1. Header
2. Hero
3. Social proof / counters
4. `#keunggulan`
5. `#paket-belajar`
6. Optional promo/countdown
7. Mentor section
8. Mid-page CTA
9. `#faq`
10. Final CTA
11. Footer

Each section should be database-backed where business users are expected to change content.

## 8.3 Separate public pages

```text
/
 /tentang-kami
 /paket-belajar
 /paket-belajar/{slug}
 /blog
 /blog/kategori/{slug}
 /blog/tag/{slug}
 /blog/{slug}
 /layanan-konsumen
 /syarat-ketentuan
 /kebijakan-privasi
 /login
 /register
 /forgot-password
 /reset-password/{token}
```

---

# 9. Modern Design System

## 9.1 Color tokens

Use brand variables. Initial visual direction:

```css
@theme {
  --color-brand-50:  #F2F7FD;
  --color-brand-100: #E3EFFB;
  --color-brand-200: #C5DDF5;
  --color-brand-300: #98C1EA;
  --color-brand-400: #609DD9;
  --color-brand-500: #377BC3;
  --color-brand-600: #285F9F;
  --color-brand-700: #224E82;
  --color-brand-800: #203F69;
  --color-brand-900: #1F3758;

  --color-accent-500: #F4C95D;
  --color-surface-soft: #F7F7FF;
  --color-info-soft: #EAF7FB;
  --color-success: #16A34A;
  --color-warning: #D97706;
  --color-danger: #DC2626;
}
```

These are **starting design tokens**, not immutable product branding.

## 9.2 Typography

Recommended:

- `Plus Jakarta Sans` or `Inter`;
- headings weight 700/800;
- body 400/500;
- max readable article width: `68ch–76ch`.

Desktop scale:

- Display: 48–64
- H1: 40–52
- H2: 30–40
- H3: 22–28
- Body: 16–18
- Small/meta: 13–14

Use `clamp()` for responsive type.

## 9.3 Layout

- Max content width: `1280px`
- Article width: `760–820px`
- Grid gutter: 24–32px desktop
- Section padding: 80–112px desktop; 48–72px tablet/mobile
- Card radius: 18–24px for marketing
- Form radius: 10–14px
- Buttons: 10–14px radius
- Shadows: soft, low-opacity
- Avoid excessive gradients and glassmorphism.

## 9.4 Core reusable UI components

Create reusable Blade/Livewire components:

- Button
- LinkButton
- Badge
- Card
- MetricCard
- FeatureCard
- PricingCard
- Accordion
- Modal
- ConfirmDialog
- Toast
- Alert
- FormInput
- Select
- Checkbox
- Radio
- Pagination
- Breadcrumb
- EmptyState
- Skeleton
- DataTable
- Dropdown
- Tabs
- Avatar
- ProgressBar
- VideoEmbed
- ExamTimer
- StatusBadge

---

# 10. Modal, SweetAlert, and Toast Standards

## 10.1 SweetAlert2

Use SweetAlert2 for:

- deleting a record;
- publishing/unpublishing;
- cancelling a subscription;
- revoking sessions;
- resetting an exam attempt;
- destructive bulk actions.

Never use browser `confirm()` in production UI.

Example UX:

```text
Title: Hapus Soal?
Body: Soal akan dipindahkan ke arsip dan tidak muncul pada tryout baru.
Primary: Hapus
Secondary: Batal
```

## 10.2 Toast

Use non-blocking toast for:

- saved;
- copied;
- status changed;
- answer synced;
- draft published;
- minor error with recoverable action.

Position:

- desktop: top-right;
- mobile: top-center/bottom-center depending on context.

Toast categories:

- success
- info
- warning
- error

Do not place critical payment or exam-finalization errors only in a disappearing toast; use an inline alert/modal as well.

## 10.3 Modal

Use modal for:

- quick content preview;
- user detail summary;
- plan feature preview;
- payment detail;
- lightweight editing;
- embedded supporting content.

Do not put large CMS forms or entire complex workflows into nested modals.

---

# 11. Accessibility

Minimum target: WCAG 2.2 AA where practical.

Requirements:

- all input labels explicit;
- focus visible;
- keyboard navigation;
- skip-to-content link;
- alt text for meaningful images;
- decorative images empty alt;
- no color-only status meaning;
- minimum touch target ~44×44;
- semantic heading order;
- accessible accordion attributes;
- `aria-live` for autosave and timed warnings;
- screen-reader label on exam timer;
- reduced-motion support.

## 11.1 Text size selector

Provide:

- Kecil
- Normal
- Besar
- XL

Implementation:

```text
data-text-scale = sm | md | lg | xl
```

Store in:

1. `localStorage` for guests;
2. `user_preferences` for signed-in users.

## 11.2 Theme

Support:

- system
- light
- dark

Do not make dark mode mandatory for v1 public marketing if it delays launch; dashboard/auth may support it first.

---

# 12. Authentication and Account Lifecycle

## 12.1 Registration fields

Minimum:

- full name;
- username (optional if product needs it);
- email;
- phone/WhatsApp;
- password;
- password confirmation;
- accept Terms;
- accept Privacy Policy.

Recommended: email as the canonical sign-in identifier; username can be public/display identifier.

## 12.2 Consent versioning

Do not store only boolean consent.

`user_consents`:

- id
- user_id
- document_type (`terms`, `privacy`, `marketing`)
- document_version
- accepted_at
- ip_address
- user_agent
- created_at

This allows proof of which legal version was accepted.

## 12.3 Email verification

Members cannot purchase or start premium learning until email is verified unless product management explicitly permits otherwise.

## 12.4 Password

- minimum 10–12 characters;
- Laravel default hashing;
- no plaintext;
- password reset token one-time use;
- reset completion revokes other sessions if configured.

## 12.5 Administrative account security

For Superadmin/Admin:

- email verification required;
- 2FA strongly recommended;
- stricter rate limit;
- session inactivity timeout;
- password confirmation for critical actions.

---

# 13. RBAC

Use roles for grouping permissions, but **authorization decisions use permissions/policies**, not scattered `if role == ...` checks.

Roles:

1. Superadmin
2. Admin
3. Staff
4. Customer Service
5. Mentor
6. Member

## 13.1 Responsibility summary

### Superadmin

Platform owner/system authority.

Can:

- manage all users;
- manage roles and permissions;
- manage admins;
- manage all content;
- manage products/plans;
- view and manage payments/subscriptions;
- manage critical settings;
- view audit log;
- view system health/Horizon;
- manage feature flags;
- revoke sessions;
- perform controlled support overrides.

### Admin

Business administrator.

Can:

- manage members;
- manage staff/CS/mentor where permitted;
- manage learning content;
- manage exams/question bank;
- manage plans and promotions;
- view commerce;
- manage blog and landing content;
- view reports;
- view audit logs.

Cannot by default:

- alter Superadmin;
- change infrastructure secrets;
- change immutable audit history;
- grant itself additional permissions.

### Staff

Content/operations.

Can:

- create/edit questions;
- manage question categories;
- build exam drafts;
- manage videos/materials/flashcards;
- manage live-class schedules;
- manage blog drafts;
- import content;
- see operational content reports.

No default access to:

- role management;
- platform secrets;
- refunds;
- full payment data.

### Customer Service

Support-oriented role.

Can:

- search members;
- view account status;
- view subscription/order/payment status;
- resend verification;
- assist password reset flow;
- view/revoke sessions where policy allows;
- manage support tickets;
- grant a limited extension only if explicit permission exists and reason is mandatory.

Cannot:

- edit exam questions;
- view answer keys unnecessarily;
- edit roles;
- alter pricing;
- issue refund unless separate permission exists.

### Mentor

Instruction role.

Can:

- view own assigned classes;
- manage class links/attendance for assigned classes;
- publish mentor announcements where allowed;
- upload assigned learning/video draft;
- see aggregate student performance for assigned program;
- manage mentor profile.

Cannot:

- view payments;
- manage roles;
- see unrelated user PII;
- edit global pricing;
- edit an exam answer key unless separately assigned as question reviewer.

### Member

Customer/student.

Can:

- access unlocked learning;
- watch videos;
- read materials;
- use flashcards;
- join eligible live classes;
- take entitled tryouts;
- view own results/ranking;
- manage profile;
- view subscription/orders;
- manage sessions/devices;
- receive notifications.

## 13.2 Permission matrix

Legend: ✅ default allowed, 👁 read-only, ◐ limited/assigned scope, ❌ denied.

| Module | Superadmin | Admin | Staff | CS | Mentor | Member |
|---|---:|---:|---:|---:|---:|---:|
| System settings | ✅ | ◐ | ❌ | ❌ | ❌ | ❌ |
| Roles & permissions | ✅ | ◐ | ❌ | ❌ | ❌ | ❌ |
| Users | ✅ | ✅ | 👁 | ✅ | ◐ | own |
| Plans/packages | ✅ | ✅ | 👁 | 👁 | 👁 | 👁 |
| Orders | ✅ | ✅ | ❌ | 👁 | ❌ | own |
| Payments | ✅ | ✅ | ❌ | 👁 | ❌ | own |
| Subscription overrides | ✅ | ◐ | ❌ | ◐ | ❌ | ❌ |
| Question bank | ✅ | ✅ | ✅ | ❌ | ◐ | ❌ |
| Exams | ✅ | ✅ | ✅ | ❌ | ◐ | eligible |
| Correct answers | ✅ | ✅ | ✅ | ❌ | ◐ | only after allowed |
| Video/material | ✅ | ✅ | ✅ | ❌ | ◐ | eligible |
| Live classes | ✅ | ✅ | ✅ | 👁 | ◐ | eligible |
| Blog | ✅ | ✅ | ✅ | ❌ | ◐ | public |
| Landing CMS | ✅ | ✅ | ✅ | ❌ | ❌ | public |
| Support tickets | ✅ | ✅ | ◐ | ✅ | ◐ | own |
| Audit logs | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Reports | ✅ | ✅ | ◐ | ◐ | ◐ | own |

## 13.3 Suggested permission names

```text
system.settings.view
system.settings.update
roles.view
roles.manage
users.view
users.create
users.update
users.suspend
users.assign-role
users.sessions.revoke

plans.view
plans.manage
orders.view
payments.view
payments.refund
subscriptions.view
subscriptions.manage
subscriptions.extend

questions.view
questions.create
questions.update
questions.delete
questions.import
questions.review

exams.view
exams.create
exams.update
exams.publish
exams.archive
exam-attempts.view
exam-attempts.reset
rankings.view

videos.view
videos.manage
materials.view
materials.manage
flashcards.view
flashcards.manage

live-classes.view
live-classes.manage
live-classes.manage-assigned

blog.view
blog.create
blog.update
blog.publish
blog.delete

cms.view
cms.manage
support.view
support.manage
audit.view
reports.view
```

---

# 14. Dashboard Information Architecture

## 14.1 Member dashboard menu

```text
Dashboard
Belajar
  ├─ Video
  ├─ Materi
  ├─ Flashcard
Tryout
  ├─ Daftar Tryout
  ├─ Booster
  ├─ Riwayat & Hasil
  └─ Ranking
Live Class
  ├─ Jadwal
  └─ Rekaman
Langganan Saya
Pesanan & Pembayaran
Notifikasi
Profil
Perangkat & Sesi
Bantuan
```

### Member dashboard home

Cards:

- active plan + expiry;
- continue learning;
- next live class;
- available tryouts;
- latest result;
- progress summary;
- announcements;
- recommended content.

## 14.2 Mentor dashboard

```text
Dashboard
Kelas Saya
Jadwal
Materi Saya
Video Saya
Pengumuman
Peserta / Performance (assigned scope)
Profil Mentor
```

## 14.3 Customer Service dashboard

```text
Dashboard
Member
Subscription
Orders
Payments
Support Tickets
Session Assistance
Knowledge Base
```

Home widgets:

- open tickets;
- payment pending;
- failed payment;
- account verification issues;
- recently expiring subscriptions.

## 14.4 Staff dashboard

```text
Dashboard
Question Bank
Tryout
Booster
Video
Materials
Flashcards
Live Classes
Blog
Landing Content
Imports
Content Reports
```

## 14.5 Admin dashboard

```text
Dashboard
Users
Roles (if granted)
Learning Content
Question Bank
Exams
Videos
Materials
Flashcards
Live Classes
Packages
Subscriptions
Orders
Payments
Coupons
Blog
CMS
Mentors
Support
Notifications
Reports
Audit Logs
Settings
```

## 14.6 Superadmin additions

```text
Roles & Permissions
System Settings
Feature Flags
Queue/Horizon
System Health
Security Events
Integration Settings
```

Never show a menu item the user cannot access.

---

# 15. Subscription / Package Model

A package is a commercial offering. Access is controlled through entitlements.

## 15.1 Why entitlement-based access

Do not write checks like:

```php
if ($user->plan_name === 'Pejuang') { ... }
```

Instead:

```php
$entitlements->allows($user, 'exam.stage1');
```

This keeps package names independent from product features.

## 15.2 Entities

### `plans`

- id
- public_id
- name
- slug
- short_description
- description
- billing_type (`one_time`, `recurring`)
- duration_days nullable
- price
- compare_at_price nullable
- currency
- is_active
- is_featured
- sales_start_at nullable
- sales_end_at nullable
- sort_order
- seo_title nullable
- seo_description nullable
- created_at / updated_at / deleted_at

### `features`

Stable feature registry:

```text
exam.stage1
exam.stage2
booster.stage1
booster.stage2
video.all
material.masternotes
flashcard.all
liveclass.stage1
liveclass.stage2
masterclass.rgd
masterclass.interview
ranking
community
```

### `plan_features`

- plan_id
- feature_id
- value_json

`value_json` supports limits:

```json
{
  "enabled": true,
  "attempt_limit": 3
}
```

### `subscriptions`

- id
- public_id
- user_id
- plan_id
- order_id nullable
- status
- starts_at
- ends_at
- cancelled_at
- cancellation_reason nullable
- grace_ends_at nullable
- created_at / updated_at

Statuses:

```text
pending
active
grace
expired
cancelled
refunded
```

### `subscription_entitlements`

Snapshot the entitlement at activation:

- subscription_id
- feature_key
- value_json
- starts_at
- ends_at

**Reason:** changing a package later should not accidentally rewrite historical promises to existing buyers unless an explicit migration/business action does so.

## 15.3 Subscription access flow

```mermaid
flowchart TD
    A[Member chooses package] --> B[Create Order]
    B --> C[Create payment session]
    C --> D[Payment provider]
    D --> E[Signed webhook]
    E --> F{Valid + idempotent?}
    F -- No --> X[Reject/log]
    F -- Yes --> G[Mark payment paid]
    G --> H[Activate subscription]
    H --> I[Snapshot entitlements]
    I --> J[Dispatch receipt/notification]
    J --> K[Member access unlocked]
```

---

# 16. Commerce and Payment

Payment provider must be behind an interface.

```php
interface PaymentGateway
{
    public function createPayment(Order $order): PaymentSession;
    public function parseWebhook(Request $request): PaymentEvent;
    public function verifyWebhook(Request $request): bool;
}
```

Potential providers can be Midtrans, Xendit, Stripe, etc. Do not couple domain logic directly to one vendor.

## 16.1 Orders

`orders`:

- id
- public_id
- user_id
- number
- status
- subtotal
- discount
- total
- currency
- coupon_id nullable
- paid_at nullable
- expired_at nullable
- metadata jsonb
- created_at / updated_at

Statuses:

```text
draft
pending_payment
paid
expired
cancelled
refunded
partially_refunded
```

## 16.2 Payment safety

- verify webhook signature;
- provider event ID must be unique;
- webhook processing must be idempotent;
- never trust redirect/browser “payment success” as payment truth;
- transactionally update payment/order;
- activation job may be queued after durable payment status write;
- do not store raw card PAN/CVV.

---

# 17. Learning Content

## 17.1 Learning stages/tracks

`learning_stages`:

- stage code;
- name;
- description;
- order.

Example:

```text
stage_1
stage_2
stage_3
general
```

Do not hardcode PCPM-specific naming in core domain if the platform may later host other programs.

## 17.2 Materials

`materials`:

- public_id
- title
- slug
- type (`pdf`, `article`, `download`, `external`)
- description
- file_disk
- file_path
- stage_id
- status (`draft`, `published`, `archived`)
- published_at
- created_by
- updated_by

Files use private object storage and temporary signed URLs for premium content.

## 17.3 Flashcards

- flashcard_sets
- flashcards
- user_flashcard_progress

Track:

- last_seen_at;
- confidence (`again`, `hard`, `good`, `easy`) if spaced repetition is later added;
- completed_count.

v1 may use simple next/previous/swipe without implementing a full SM-2 scheduler.

---

# 18. Video Learning

## 18.1 Providers

Support a normalized provider field:

```text
youtube
vimeo
cloudflare_stream
mux
custom_signed
```

For premium video, prefer a provider supporting access restrictions. Unlisted YouTube is convenient but is not strong content protection.

## 18.2 Video record

`videos`:

- public_id
- title
- slug
- description
- provider
- provider_video_id
- thumbnail_path
- duration_seconds
- stage_id
- published_at
- status
- created_by
- updated_by

## 18.3 Security

Do not store admin-pasted arbitrary `<iframe>` HTML.

Store provider + video identifier and render with an allowlisted component.

CSP must allow only configured video domains.

## 18.4 Progress

`video_progress`:

- user_id
- video_id
- watched_seconds
- duration_seconds
- completion_percent
- completed_at
- updated_at

Throttle progress writes, e.g. every 15–30 seconds and on pause/end.

---

# 19. Live Class

`live_classes`:

- public_id
- title
- description
- mentor_id
- stage_id
- starts_at
- ends_at
- provider (`zoom`, `google_meet`, `other`)
- meeting_url_encrypted
- recording_video_id nullable
- capacity nullable
- status (`scheduled`, `live`, `completed`, `cancelled`)
- visibility
- created_by

Access URL must only be returned to entitled authenticated users.

Reminders:

- H-24h
- H-1h
- H-10m

Make reminder timings configurable.

---

# 20. Timed Tryout / Exam Engine

This is the highest-risk feature and must be implemented carefully.

## 20.1 Core requirements

- multiple choice;
- one or many sections;
- overall timer or per-section timer;
- server-authoritative `expires_at`;
- randomized question order;
- randomized option order if enabled;
- autosave;
- resume after refresh/network interruption;
- attempt limit from entitlement/exam rules;
- result and explanation visibility policy;
- ranking;
- no correct answer in pre-submit payload;
- idempotent submit;
- hard server enforcement after expiry.

## 20.2 Exam model

### `exams`

- id
- public_id
- title
- slug
- description
- stage_id
- exam_type (`tryout`, `booster`, `trial`)
- duration_seconds
- status (`draft`, `scheduled`, `published`, `closed`, `archived`)
- opens_at nullable
- closes_at nullable
- max_attempts_default
- shuffle_questions bool
- shuffle_options bool
- show_result_immediately bool
- show_correct_answers bool
- passing_score nullable
- created_by
- published_at
- version

### `exam_sections`

- exam_id
- title
- order
- duration_seconds nullable
- question_limit nullable
- score_weight
- negative_marking config nullable

## 20.3 Question versioning

Never mutate a question underneath an active attempt.

Use:

`questions`
- identity / classification

`question_versions`
- question_id
- version
- prompt_html
- explanation_html
- type
- metadata
- created_by
- published_at

`question_options`
- question_version_id
- option_key
- content_html
- is_correct
- order

An exam publication references immutable question versions.

## 20.4 Attempt snapshot

At attempt start create:

`exam_attempts`

- id
- public_id
- exam_id
- exam_version
- user_id
- status (`in_progress`, `submitted`, `expired`, `scored`, `invalidated`)
- attempt_number
- started_at
- expires_at
- submitted_at nullable
- score nullable
- max_score nullable
- percentage nullable
- client_info jsonb
- last_heartbeat_at
- created_at / updated_at

`exam_attempt_items`

- attempt_id
- question_version_id
- section_id
- display_order
- option_order jsonb
- points
- metadata jsonb

This freezes what the member actually saw.

## 20.5 Answer storage

`exam_attempt_answers`:

- attempt_id
- attempt_item_id
- selected_option_id nullable
- text_answer nullable
- client_seq
- answered_at
- updated_at

Unique:

```text
(attempt_id, attempt_item_id)
```

Answer update uses UPSERT.

## 20.6 Client sequence to prevent stale writes

Browser keeps incrementing `client_seq`.

Example:

```text
Q1 click A -> seq 11
Q1 click C -> seq 12
```

If request 12 reaches server before request 11, server keeps 12 and rejects/ignores 11.

## 20.7 Timer

The browser countdown is presentation only.

Authoritative formula:

```text
remaining_seconds = max(0, expires_at - server_now)
```

API returns:

```json
{
  "server_time": "2026-08-23T10:00:00Z",
  "expires_at": "2026-08-23T11:00:00Z"
}
```

On reconnect, browser recalculates from server time.

## 20.8 Attempt start flow

```mermaid
sequenceDiagram
    participant U as Member
    participant API as Laravel
    participant R as Redis
    participant DB as PostgreSQL

    U->>API: POST /exams/{id}/attempts
    API->>DB: Validate user + entitlement + attempt quota
    API->>R: Acquire start lock user+exam
    API->>DB: Transaction create attempt + snapshot items
    DB-->>API: attempt
    API->>R: Release lock
    API-->>U: attempt + expires_at + items (without answer key)
```

## 20.9 Answer autosave

Recommended UX:

- save immediately on answer selection;
- debounce rapid changes ~250–400ms;
- show `Menyimpan…`, then `Tersimpan`;
- retry transient network errors with exponential backoff;
- keep a local unsynced queue;
- reconcile on reconnect;
- never pretend saved if server has not acknowledged.

Endpoint:

```text
PUT /api/v1/exam-attempts/{attempt}/answers/{item}
```

Payload:

```json
{
  "selected_option_public_id": "opt_...",
  "client_seq": 42,
  "client_answered_at": "2026-08-23T10:14:28.123Z"
}
```

## 20.10 Heartbeat

```text
POST /api/v1/exam-attempts/{attempt}/heartbeat
```

Every ~30 seconds while active.

Do not rely on heartbeat to extend the test timer.

## 20.11 Submit

Submit endpoint must be idempotent.

```text
POST /api/v1/exam-attempts/{attempt}/submit
Idempotency-Key: <uuid>
```

Server:

1. lock attempt row;
2. if already submitted, return existing result;
3. if expired, mark expired/finalize according to policy;
4. calculate objective score;
5. commit;
6. queue leaderboard aggregation/notification;
7. return result policy.

## 20.12 Browser unload

Use `navigator.sendBeacon` as a best-effort flush signal, never as the only save mechanism.

## 20.13 Single concurrent attempt

Prevent two active attempts for the same user/exam through:

- Redis distributed lock for start;
- DB transaction check;
- unique/constraint strategy where practical.

## 20.14 Result policy

Configurable per exam:

- score only;
- score + section breakdown;
- correct/incorrect count;
- explanations immediately;
- explanations after close date;
- no answer key.

Trial exams may reveal explanations. Premium high-stakes tests may delay them.

---

# 21. Ranking

Do not recompute all ranking rows on every page load.

Flow:

1. attempt submitted;
2. durable score saved;
3. queue `UpdateExamRanking`;
4. update ranking projection/cache;
5. leaderboard reads projection.

Ranking keys:

- exam;
- best attempt or latest attempt (product rule);
- optional national/cohort segment.

PostgreSQL is durable ranking source. Redis can cache top N.

---

# 22. PostgreSQL Data Model Overview

The actual migrations remain the source of truth. This list defines required domains.

## 22.1 Identity / access

```text
users
user_profiles
user_preferences
user_consents
user_sessions
password_reset_tokens
roles
permissions
model_has_roles
model_has_permissions
role_has_permissions
```

## 22.2 Public/CMS

```text
site_settings
pages
features
faqs
banners
testimonials
mentors
media_assets
navigation_items (optional)
```

## 22.3 Blog

```text
posts
categories
category_post
tags
post_tag
```

## 22.4 Learning

```text
learning_stages
materials
videos
video_progress
flashcard_sets
flashcards
user_flashcard_progress
live_classes
live_class_attendance
announcements
```

## 22.5 Exams

```text
question_categories
questions
question_versions
question_options
exams
exam_sections
exam_question_versions
exam_attempts
exam_attempt_items
exam_attempt_answers
exam_results
exam_rankings
question_import_batches
```

## 22.6 Commerce

```text
plans
features_registry
plan_features
orders
order_items
payments
payment_events
coupons
coupon_redemptions
subscriptions
subscription_entitlements
```

## 22.7 Support / operations

```text
support_tickets
support_messages
notifications
activity_log
system_announcements
```

---

# 23. Database Conventions

## 23.1 IDs

Recommended:

- internal primary key: `bigint`;
- public-facing resources: `public_id` ULID/UUIDv7.

Never expose sequential IDs for sensitive resources if avoidable.

## 23.2 Money

Store as integer smallest currency unit when practical:

```text
price_amount = 399000
currency = IDR
```

Do not use floating point for money.

## 23.3 Timestamps

Store UTC in database. Render user timezone in frontend.

## 23.4 JSONB

Use JSONB only for variable metadata/config. Do not hide core relational data inside JSON.

Good JSONB:

- payment provider metadata;
- entitlement limits;
- exam client metadata;
- SEO extra data.

Bad JSONB:

- all order items;
- all permissions;
- all answers.

## 23.5 Important indexes

Examples:

```text
users(lower(email)) UNIQUE
users(status)
posts(status, published_at DESC)
posts(slug) UNIQUE
plans(slug) UNIQUE
subscriptions(user_id, status, ends_at)
orders(user_id, created_at DESC)
payments(provider, provider_transaction_id) UNIQUE
payment_events(provider, provider_event_id) UNIQUE
exams(status, opens_at, closes_at)
exam_attempts(user_id, exam_id, created_at DESC)
exam_attempt_answers(attempt_id, attempt_item_id) UNIQUE
live_classes(starts_at, status)
activity_log(created_at)
```

Run `EXPLAIN (ANALYZE, BUFFERS)` for slow queries before guessing.

---

# 24. API Philosophy

Even though the web is a Laravel monolith, expose versioned JSON APIs for:

- exam synchronization;
- future mobile clients;
- integrations;
- complex dashboard actions where JSON is clearer.

Base:

```text
/api/v1
```

API controllers must not return raw Eloquent models.

Use API Resources / explicit DTO response mapping.

---

# 25. Required API Response Contract

## 25.1 Success

```json
{
  "success": true,
  "code": "EXAM_ATTEMPT_STARTED",
  "message": "Tryout berhasil dimulai.",
  "data": {
    "attempt_id": "01K...",
    "status": "in_progress",
    "expires_at": "2026-08-23T11:00:00Z"
  },
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

## 25.2 List with pagination

```json
{
  "success": true,
  "code": "BLOG_POSTS_LISTED",
  "message": "Artikel berhasil dimuat.",
  "data": [],
  "meta": {
    "request_id": "01K...",
    "pagination": {
      "page": 1,
      "per_page": 12,
      "total": 84,
      "last_page": 7,
      "from": 1,
      "to": 12
    }
  }
}
```

## 25.3 Validation error

HTTP `422`

```json
{
  "success": false,
  "code": "VALIDATION_FAILED",
  "message": "Periksa kembali data yang Anda masukkan.",
  "data": null,
  "errors": {
    "email": [
      "Format email tidak valid."
    ]
  },
  "meta": {
    "request_id": "01K..."
  }
}
```

## 25.4 Business error

HTTP `409`

```json
{
  "success": false,
  "code": "EXAM_ATTEMPT_ALREADY_ACTIVE",
  "message": "Anda masih memiliki tryout yang sedang berjalan.",
  "data": {
    "active_attempt_id": "01K..."
  },
  "errors": null,
  "meta": {
    "request_id": "01K..."
  }
}
```

## 25.5 Internal error

HTTP `500`

```json
{
  "success": false,
  "code": "SYSTEM_INTERNAL_ERROR",
  "message": "Terjadi kendala pada sistem. Silakan coba kembali.",
  "data": null,
  "errors": null,
  "meta": {
    "request_id": "01K..."
  }
}
```

Never expose:

- SQL;
- stack trace;
- filesystem path;
- secret;
- internal service credential.

The frontend displays `message`, not `code`. For hard-to-diagnose support cases, the UI may display:

```text
Referensi: 01K...
```

This is the `request_id`, not an implementation trace.

---

# 26. Error Code Naming

Format:

```text
DOMAIN_REASON
```

Examples:

### Auth

```text
AUTH_INVALID_CREDENTIALS
AUTH_EMAIL_NOT_VERIFIED
AUTH_ACCOUNT_SUSPENDED
AUTH_RATE_LIMITED
AUTH_SESSION_REVOKED
AUTH_RESET_TOKEN_INVALID
```

### RBAC

```text
RBAC_PERMISSION_DENIED
RBAC_ROLE_NOT_ASSIGNABLE
```

### Subscription

```text
SUBSCRIPTION_REQUIRED
SUBSCRIPTION_EXPIRED
SUBSCRIPTION_FEATURE_NOT_INCLUDED
SUBSCRIPTION_ATTEMPT_LIMIT_REACHED
```

### Exam

```text
EXAM_NOT_AVAILABLE
EXAM_NOT_OPEN
EXAM_CLOSED
EXAM_ATTEMPT_ALREADY_ACTIVE
EXAM_ATTEMPT_NOT_FOUND
EXAM_ATTEMPT_EXPIRED
EXAM_ATTEMPT_ALREADY_SUBMITTED
EXAM_ANSWER_STALE_SEQUENCE
EXAM_SUBMIT_FAILED
```

### Payment

```text
PAYMENT_SESSION_CREATE_FAILED
PAYMENT_WEBHOOK_INVALID_SIGNATURE
PAYMENT_EVENT_DUPLICATE
PAYMENT_NOT_FOUND
PAYMENT_ALREADY_PAID
PAYMENT_REFUND_NOT_ALLOWED
```

### CMS

```text
CONTENT_SLUG_CONFLICT
CONTENT_NOT_FOUND
CONTENT_INVALID_STATE
```

### System

```text
SYSTEM_INTERNAL_ERROR
SYSTEM_DEPENDENCY_UNAVAILABLE
SYSTEM_MAINTENANCE
```

---

# 27. HTTP Status Rules

| HTTP | Meaning |
|---:|---|
| 200 | normal success |
| 201 | created |
| 202 | accepted/background processing |
| 204 | success with no body if intentionally used |
| 400 | malformed request |
| 401 | unauthenticated |
| 403 | authenticated but forbidden |
| 404 | resource not found |
| 409 | state conflict |
| 422 | validation/business input |
| 429 | rate limited |
| 500 | internal unexpected error |
| 503 | temporary dependency/maintenance |

Do not return HTTP 200 for failures.

---

# 28. Request Correlation and Logging

Every request receives a ULID `request_id`.

Incoming header:

```text
X-Request-ID
```

If absent, middleware creates one.

Response header:

```text
X-Request-ID: 01K...
```

Structured log example:

```json
{
  "timestamp": "2026-08-23T10:14:30.000Z",
  "level": "error",
  "request_id": "01K...",
  "user_id": 821,
  "route": "api.v1.exam-attempts.submit",
  "method": "POST",
  "path": "/api/v1/exam-attempts/01K.../submit",
  "status": 500,
  "duration_ms": 128,
  "error_code": "EXAM_SUBMIT_FAILED",
  "exception_class": "RuntimeException",
  "message": "Unable to finalize attempt"
}
```

Redact:

- passwords;
- reset tokens;
- access tokens;
- payment secrets;
- cookies;
- authorization headers;
- raw private question answer keys in general request logs.

---

# 29. Audit Logging

Request logs and audit logs are different.

Audit log records critical mutations such as:

- role assignment;
- permission change;
- user suspension;
- plan price change;
- subscription extension;
- refund;
- question answer-key change;
- exam publish/archive;
- blog publish;
- live-class URL update;
- setting change;
- manual result invalidation.

Audit fields:

- actor;
- action/event;
- subject;
- before/after changed fields;
- reason;
- request_id;
- IP;
- user-agent;
- created_at.

Any manual financial/subscription override requires a reason.

---

# 30. API Endpoint Catalog

This is the target API surface. It can evolve, but conventions must remain stable.

## 30.1 Auth

```text
POST   /api/v1/auth/register
POST   /api/v1/auth/login
POST   /api/v1/auth/logout
POST   /api/v1/auth/forgot-password
POST   /api/v1/auth/reset-password
POST   /api/v1/auth/email/resend
POST   /api/v1/auth/email/verify
GET    /api/v1/auth/me
```

## 30.2 Profile / sessions

```text
GET    /api/v1/me/profile
PATCH  /api/v1/me/profile
GET    /api/v1/me/preferences
PATCH  /api/v1/me/preferences
GET    /api/v1/me/sessions
DELETE /api/v1/me/sessions/{session}
DELETE /api/v1/me/sessions/others
```

## 30.3 Public plans

```text
GET    /api/v1/plans
GET    /api/v1/plans/{slug}
```

## 30.4 Member commerce

```text
POST   /api/v1/checkout
GET    /api/v1/me/orders
GET    /api/v1/me/orders/{order}
GET    /api/v1/me/subscription
GET    /api/v1/me/entitlements
```

## 30.5 Payment webhooks

```text
POST   /api/v1/webhooks/payments/{provider}
```

Not authenticated with user session; protected by provider signature/idempotency.

## 30.6 Learning

```text
GET    /api/v1/me/dashboard
GET    /api/v1/learning/materials
GET    /api/v1/learning/materials/{material}
GET    /api/v1/learning/videos
GET    /api/v1/learning/videos/{video}
PUT    /api/v1/learning/videos/{video}/progress
GET    /api/v1/learning/flashcard-sets
GET    /api/v1/learning/flashcard-sets/{set}
PUT    /api/v1/learning/flashcards/{flashcard}/progress
GET    /api/v1/learning/live-classes
GET    /api/v1/learning/live-classes/{class}
```

## 30.7 Exams

```text
GET    /api/v1/exams
GET    /api/v1/exams/{exam}
POST   /api/v1/exams/{exam}/attempts

GET    /api/v1/exam-attempts/{attempt}
PUT    /api/v1/exam-attempts/{attempt}/answers/{item}
POST   /api/v1/exam-attempts/{attempt}/heartbeat
POST   /api/v1/exam-attempts/{attempt}/submit
GET    /api/v1/exam-attempts/{attempt}/result

GET    /api/v1/exams/{exam}/leaderboard
GET    /api/v1/me/exam-history
```

## 30.8 Notifications

```text
GET    /api/v1/me/notifications
PATCH  /api/v1/me/notifications/{notification}/read
POST   /api/v1/me/notifications/read-all
```

## 30.9 Admin users

```text
GET    /api/v1/admin/users
GET    /api/v1/admin/users/{user}
POST   /api/v1/admin/users
PATCH  /api/v1/admin/users/{user}
POST   /api/v1/admin/users/{user}/suspend
POST   /api/v1/admin/users/{user}/activate
PUT    /api/v1/admin/users/{user}/roles
DELETE /api/v1/admin/users/{user}/sessions/{session}
```

## 30.10 Admin questions/exams

```text
GET    /api/v1/admin/questions
POST   /api/v1/admin/questions
GET    /api/v1/admin/questions/{question}
PATCH  /api/v1/admin/questions/{question}
DELETE /api/v1/admin/questions/{question}
POST   /api/v1/admin/questions/import

GET    /api/v1/admin/exams
POST   /api/v1/admin/exams
GET    /api/v1/admin/exams/{exam}
PATCH  /api/v1/admin/exams/{exam}
POST   /api/v1/admin/exams/{exam}/publish
POST   /api/v1/admin/exams/{exam}/archive
```

## 30.11 Admin learning

```text
CRUD /api/v1/admin/videos
CRUD /api/v1/admin/materials
CRUD /api/v1/admin/flashcard-sets
CRUD /api/v1/admin/live-classes
CRUD /api/v1/admin/mentors
```

## 30.12 Admin commerce

```text
CRUD   /api/v1/admin/plans
GET    /api/v1/admin/subscriptions
GET    /api/v1/admin/subscriptions/{subscription}
POST   /api/v1/admin/subscriptions/{subscription}/extend
GET    /api/v1/admin/orders
GET    /api/v1/admin/payments
POST   /api/v1/admin/payments/{payment}/refund   # permission-gated
CRUD   /api/v1/admin/coupons
```

## 30.13 CMS/blog

```text
CRUD   /api/v1/admin/posts
POST   /api/v1/admin/posts/{post}/publish
POST   /api/v1/admin/posts/{post}/unpublish
CRUD   /api/v1/admin/categories
CRUD   /api/v1/admin/tags
CRUD   /api/v1/admin/faqs
CRUD   /api/v1/admin/features
CRUD   /api/v1/admin/pages
CRUD   /api/v1/admin/banners
PATCH  /api/v1/admin/site-settings
```

## 30.14 Audit/reporting

```text
GET    /api/v1/admin/audit-logs
GET    /api/v1/admin/reports/overview
GET    /api/v1/admin/reports/exams
GET    /api/v1/admin/reports/subscriptions
GET    /api/v1/admin/reports/revenue
```

---

# 31. Validation Standards

Use Form Requests.

Rules:

- normalize email to lowercase;
- trim names/titles;
- phone normalize to E.164 when possible;
- never trust client-calculated price;
- never trust client entitlement;
- validate public IDs and resource ownership;
- HTML input is sanitized;
- upload content type validated by server;
- images re-encoded when appropriate;
- max upload sizes explicit.

All error messages are localized/user-safe.

---

# 32. SEO Requirements

Public SEO is a first-class requirement.

## 32.1 Server rendering

Marketing, package, about, blog listing, and blog detail render complete HTML server-side.

## 32.2 Metadata

Every indexable page supports:

- title;
- meta description;
- canonical;
- Open Graph title;
- Open Graph description;
- Open Graph image;
- Twitter card;
- robots;
- optional JSON-LD.

## 32.3 Structured data

Use where accurate:

- `Organization`
- `WebSite`
- `BreadcrumbList`
- `Article`
- `FAQPage`
- product/offering schema only when semantics genuinely match.

## 32.4 Sitemap

Generate:

```text
/sitemap.xml
```

Include:

- public pages;
- packages;
- published posts;
- categories if valuable.

Exclude:

- dashboard;
- auth;
- search result pages;
- private content;
- query/filter URLs.

## 32.5 robots

`/robots.txt`

Disallow private dashboard/API crawling.

## 32.6 Blog pagination

Canonical each page to itself:

```text
/blog
/blog?page=2
```

Provide crawlable links. Do not rely on JavaScript load-more.

## 32.7 Core Web Vitals

- hero image optimized/preloaded;
- avoid layout shift;
- server-side image dimensions;
- defer non-critical JS;
- lazy-load below fold;
- cache public pages/assets;
- avoid enormous third-party scripts.

---

# 33. Blog CMS

## 33.1 Post fields

`posts`:

- public_id
- title
- slug
- excerpt
- content
- featured_image
- author_id
- status
- published_at
- scheduled_at nullable
- seo_title
- seo_description
- og_image
- canonical_url nullable
- robots_index
- created_at
- updated_at
- deleted_at

Statuses:

```text
draft
review
scheduled
published
archived
```

## 33.2 Blog listing modern layout

Desktop:

- title/hero;
- search;
- category pills;
- featured article;
- 2–3 column grid or readable list;
- sidebar optional;
- numbered pagination.

Mobile:

- no fixed sidebar;
- filters in collapsible drawer;
- one-column cards.

## 33.3 Article detail

Recommended layout:

```text
Breadcrumb
Title
Author + date + category + reading time
Hero image
-------------------------------------
Article content        Optional TOC
Article content
Article content
-------------------------------------
Tags
Share
Related posts
CTA
```

## 33.4 Search

Initial:

Laravel Scout `database` driver + PostgreSQL full-text.

Upgrade to Meilisearch/Typesense only when:

- typo tolerance is needed;
- search data becomes large;
- filters become complex;
- measured DB search is insufficient.

---

# 34. Public CMS

Editable by Admin/Staff permissions:

- hero content;
- metrics;
- feature cards;
- package presentation;
- mentor section;
- banners/CTAs;
- FAQs;
- About;
- core values;
- founders/team;
- social links;
- support links;
- footer;
- SEO defaults.

Avoid a fully free-form page builder in v1. Structured content is easier to keep visually consistent.

---

# 35. Notification System

Channels:

- in-app;
- email;
- optional WhatsApp/provider integration later.

Events:

- registration/verification;
- password reset;
- payment received;
- subscription activated;
- subscription expiring;
- live class reminder;
- exam submitted;
- result available;
- system announcement.

Queue notifications. User-facing action should not wait on SMTP.

---

# 36. Redis Strategy

Use Redis for:

- cache;
- session;
- rate limiting;
- distributed locks;
- queues;
- leaderboard cache;
- temporary exam coordination.

Key namespaces:

```text
app:cache:*
app:session:*
app:lock:*
app:ratelimit:*
app:exam:*
app:leaderboard:*
```

Production recommendation:

- avoid memory eviction of critical sessions/locks;
- separate critical Redis workloads when scale justifies it;
- queue backlog monitored by Horizon.

**Important:** Horizon requires Redis for its queue workload and current Horizon documentation does not support Redis Cluster. Plan HA accordingly rather than assuming Redis Cluster is a drop-in.

---

# 37. Cache Policy

Cache:

- public settings: 10–60 min;
- homepage composed data: 5–15 min;
- FAQs/features: 15–60 min;
- plans: 5–15 min;
- popular posts: 10–30 min;
- blog detail SSR/CDN: cache with purge on publish/update;
- permission cache: package-managed;
- leaderboard top N: short TTL.

Do not blindly cache:

- member entitlements for very long;
- payment status;
- active attempt state;
- private meeting links.

Use explicit invalidation on admin updates.

---

# 38. Session and Account Sharing Controls

The reference product describes one-account behavior. Implement configurable controls.

Recommended:

- record active sessions;
- display sessions to member;
- ability to revoke others;
- optional maximum concurrent sessions for paid members;
- admin/CS can revoke with audit reason;
- step-up confirmation for suspicious login.

Avoid invasive browser fingerprinting unless legal/privacy requirements are reviewed.

---

# 39. Rate Limiting

Redis-backed rate limiter.

Examples:

| Endpoint | Initial policy |
|---|---|
| Login | strict per IP + account |
| Register | strict per IP |
| Forgot password | strict per email + IP |
| Verification resend | low frequency |
| Checkout | moderate |
| Payment webhook | provider IP/signature + high enough burst |
| Exam answer | high, member+attempt scoped |
| Exam start | low |
| Exam submit | low/idempotent |
| Public blog search | moderate |

Numbers should be validated by load test and product behavior rather than hardcoded from guesswork.

---

# 40. Traffic Spike Strategy

Exam windows create synchronized spikes.

## 40.1 Layered mitigation

1. CDN caches public assets/pages.
2. App servers stateless.
3. Redis-backed sessions.
4. Nginx/Traefik load balancing.
5. PHP-FPM worker tuning.
6. PgBouncer.
7. correct PostgreSQL indexes.
8. background queues for non-critical work.
9. app replicas scale horizontally.
10. load test before exam event.

## 40.2 What remains synchronous during exam

Synchronous:

- start attempt;
- load attempt;
- save answer;
- submit/finalize core score.

Asynchronous:

- emails;
- ranking aggregation;
- analytics;
- long exports;
- certificate/PDF generation;
- marketing events.

## 40.3 Avoid queueing answer persistence

Do not acknowledge an answer as saved when it only exists in an uncommitted queue.

---

# 41. Reverse Proxy and Deployment

Recommended production topology:

```mermaid
flowchart TB
    Internet --> Cloudflare
    Cloudflare --> Proxy[Nginx / Traefik]
    Proxy --> Web1[Laravel Web 1]
    Proxy --> Web2[Laravel Web 2]
    Web1 --> Pool[PgBouncer]
    Web2 --> Pool
    Pool --> PG[(PostgreSQL)]
    Web1 --> Redis[(Redis)]
    Web2 --> Redis
    Redis --> Worker1[Horizon Worker]
    Redis --> Worker2[Horizon Worker]
    Scheduler[Laravel Scheduler - single leader] --> PG
    Worker1 --> Storage[(R2/S3)]
    Worker2 --> Storage
```

If Docker is used, run distinct services:

```text
web
php-app
horizon
scheduler
postgres
pgbouncer
redis
```

At production scale PostgreSQL/Redis may move to managed services.

---

# 42. Queue Design

Queues:

```text
critical
payments
notifications
ranking
media
imports
exports
default
```

Critical jobs should not sit behind a huge media import.

Examples:

- ProcessPaymentEvent
- ActivateSubscription
- SendVerificationEmail
- SendReceipt
- UpdateExamRanking
- NotifyResultAvailable
- SendLiveClassReminder
- PublishScheduledPost
- RebuildPublicCache
- ImportQuestions
- ExportExamResults

Define:

- retry count;
- backoff;
- timeout;
- idempotency;
- failure notification.

---

# 43. Scheduler

Single scheduler leader.

Scheduled tasks:

```text
every minute:
- publish scheduled posts
- dispatch due live-class reminders

every 5 minutes:
- close/expire due payment intents if required

hourly:
- expire subscriptions
- reconcile stale in-progress exam attempts

daily:
- clean old temporary uploads
- aggregate reporting
- prune old notifications (policy based)
- optional sitemap refresh
```

Avoid two scheduler replicas firing the same work unless `onOneServer()`/locks are correctly configured.

---

# 44. Storage

Buckets/prefixes:

```text
public/
  site/
  blog/
  mentor/
private/
  materials/
  exports/
  imports/
  receipts/
```

Premium PDFs/videos are private.

Use signed URL expiration.

Do not expose raw internal storage keys to clients when avoidable.

---

# 45. Security Baseline

- HTTPS only.
- Secure/HttpOnly cookies.
- CSRF protection.
- CSP.
- X-Content-Type-Options.
- Referrer policy.
- frame restrictions except explicit video providers.
- email verification.
- admin 2FA recommended.
- password reset rate limit.
- parameterized queries/Eloquent.
- output escaping.
- HTML sanitization.
- file MIME sniffing/validation.
- webhook signatures.
- secrets in environment/secret manager.
- `.env` never committed.
- production `APP_DEBUG=false`.
- authorization policy on every protected action.
- background job authorization validated before dispatch where appropriate.
- security headers tested.

---

# 46. Observability

## 46.1 Application logs

JSON to stdout/file collector.

Track:

- request_id;
- route;
- latency;
- status;
- user ID when available;
- error code;
- exception class;
- queue job ID.

## 46.2 Metrics

Monitor:

- request rate;
- p50/p95/p99 latency;
- 4xx/5xx;
- DB connection count;
- slow SQL;
- Redis memory/latency;
- Horizon queue depth;
- failed jobs;
- exam answer save latency;
- exam start/submit error rate;
- payment webhook errors;
- active sessions.

## 46.3 Alerts

Alert when:

- 5xx spikes;
- answer-save failure rate spikes;
- queue latency high;
- payment webhooks failing;
- database saturation;
- disk/connection exhaustion.

---

# 47. Admin System Health

Superadmin-only system health page:

- app version/commit;
- DB reachable;
- Redis reachable;
- queue health;
- scheduler heartbeat;
- storage reachable;
- mail provider status;
- payment integration mode;
- latest failed jobs;
- latest error incident counts.

Never expose secrets.

---

# 48. SEO + Performance Cache Invalidation

When Admin publishes/updates:

### Blog post

- clear post cache;
- clear blog list cache;
- clear category cache;
- clear popular/latest cache;
- refresh sitemap asynchronously.

### Plan

- clear plan list/details;
- clear homepage pricing section.

### Feature/FAQ/Mentor

- clear homepage composed cache.

Use events/listeners rather than calling cache operations all over controllers.

---

# 49. Frontend State Rules

## 49.1 Public pages

Server state first. Avoid unnecessary client stores.

## 49.2 Livewire dashboard

Livewire owns server-driven component state.

## 49.3 Exam client

Use a small dedicated JS state module because the exam needs:

- countdown;
- local unsynced queue;
- client sequence;
- connection status;
- keyboard navigation;
- save status.

Do not make the entire dashboard a SPA only because the exam needs JavaScript.

---

# 50. Loading and Empty States

Every data view defines:

- loading;
- empty;
- error;
- success.

Examples:

Blog empty:
> Belum ada artikel pada kategori ini.

Tryout empty:
> Belum ada tryout yang tersedia untuk paket Anda.

No subscription:
> Belum ada paket aktif. Pilih paket belajar untuk mulai belajar.

---

# 51. UX Copy Rules

- Indonesian as primary product language.
- concise;
- avoid raw technical terms for member errors;
- consistent “Anda” or “kamu”; choose one in brand guide.
- admin may use more technical language.
- never expose `SQLSTATE`, exception class, or internal code to member UI.

---

# 52. Member Purchase UX

```mermaid
flowchart TD
    A[Public package card] --> B[Package detail]
    B --> C{Logged in?}
    C -- No --> D[Login/Register]
    C -- Yes --> E[Checkout]
    D --> E
    E --> F[Payment]
    F --> G{Webhook confirms paid}
    G -- Yes --> H[Subscription active]
    H --> I[Dashboard / unlocked content]
    G -- No --> J[Pending payment screen]
```

The success screen may poll order status, but only webhook/server reconciliation may activate paid access.

---

# 53. CMS Publishing Workflow

For blog/exams/content:

```text
draft -> review -> published -> archived
```

Staff can draft.

Admin/publisher permission can publish.

Use `published_at`.

Scheduled publishing supported for blog/marketing.

For exams, publishing freezes an exam version.

---

# 54. Question Bank Import

Support CSV/XLSX later through a validated import process:

1. upload;
2. create import batch;
3. parse in queue;
4. validate rows;
5. preview errors;
6. commit valid rows;
7. audit.

Never import directly into live exams without review.

---

# 55. Exam Authoring Rules

Question fields support:

- rich text;
- image;
- table;
- optional explanation;
- category;
- difficulty;
- stage;
- tags;
- source/internal note.

Editor must sanitize content.

Question correct option is admin-only.

Revision is immutable once referenced by a published exam.

---

# 56. Blog and CMS Rich Text

Preferred storage:

- sanitized HTML or structured editor JSON;
- if JSON editor format is used, render server-side to HTML for SEO.

Never allow script tags.

Allowed embeds must be explicit.

---

# 57. Data Retention

Define before launch.

Recommended starting policy (business/legal review required):

- payments/orders: retain according to accounting/legal need;
- audit log: at least 1 year;
- application debug logs: 30–90 days;
- security logs: 90–180 days;
- exam results: while account/product needs them;
- temporary uploads: purge quickly;
- revoked reset tokens: normal framework cleanup.

Privacy deletion should either delete or anonymize records where legal/accounting retention does not require preservation.

---

# 58. Backup / Disaster Recovery

PostgreSQL:

- automated daily backup minimum;
- production preferably continuous WAL/PITR;
- periodic restore test.

Object storage:

- versioning/lifecycle where appropriate.

Redis:

- never sole source of business-critical data;
- persistence/HA according to hosting.

Record target RPO/RTO before production.

---

# 59. Testing Strategy

## 59.1 Unit

Must cover:

- entitlement evaluation;
- price calculations;
- coupon rules;
- exam scoring;
- timer expiry logic;
- stale `client_seq`;
- subscription date logic;
- role permission helpers.

## 59.2 Feature/API

Must cover:

- auth;
- unauthorized access;
- RBAC matrix;
- checkout;
- webhook idempotency;
- subscription activation;
- exam start/save/submit;
- attempt limit;
- expiry;
- CMS publish;
- blog pagination.

## 59.3 Livewire/component

- form validation;
- modal actions;
- role-aware menus;
- filters/pagination.

## 59.4 End-to-end

Use Playwright or equivalent for critical flows:

1. register → verify → login;
2. purchase sandbox package;
3. access video;
4. take timed trial;
5. refresh mid-exam;
6. submit;
7. see result;
8. admin creates/publishes blog;
9. admin builds/publishes exam.

## 59.5 Load test

Use k6 (or equivalent) with profiles:

- public page spike;
- login spike;
- exam start wave;
- answer autosave sustained;
- simultaneous submit wave.

Test graduated concurrency (example 100 → 500 → 1000 → 2000) and record saturation point. These are test stages, not promised capacity.

---

# 60. Performance Acceptance Targets

Targets must be validated in real infrastructure.

Starting objectives:

- cached public HTML: P95 < 500 ms from origin;
- standard authenticated read API: P95 < 350 ms;
- exam answer save: P95 < 300 ms under planned load;
- submit: P95 < 1.5 s for objective scoring;
- no lost acknowledged answer;
- zero double subscription activation from duplicate webhook;
- zero cross-user private resource access.

---

# 61. CI Pipeline

On pull request:

```text
composer validate
composer install
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm ci
npm run build
```

Optional:

- dependency vulnerability scan;
- migration lint/smoke test;
- Playwright critical smoke tests.

---

# 62. Deployment Procedure

1. build artifact/container;
2. install production dependencies;
3. `npm run build`;
4. put app into safe deploy mode only if needed;
5. run backward-compatible migrations;
6. deploy app replicas;
7. cache config/routes/views;
8. restart/reload PHP workers;
9. `php artisan horizon:terminate`;
10. ensure scheduler leader healthy;
11. health check;
12. smoke test login/public/exam read;
13. remove old release after verification.

Never deploy a destructive migration that requires old and new app versions to disagree during rolling deploy.

---

# 63. Environment Variables

Example categories:

```dotenv
APP_NAME=
APP_ENV=
APP_KEY=
APP_URL=
APP_DEBUG=false

DB_CONNECTION=pgsql
DB_HOST=
DB_PORT=5432
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

REDIS_CLIENT=phpredis
REDIS_HOST=
REDIS_PASSWORD=
REDIS_PORT=6379

CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=
AWS_BUCKET=
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false

MAIL_MAILER=
MAIL_HOST=
MAIL_PORT=
MAIL_USERNAME=
MAIL_PASSWORD=

PAYMENT_PROVIDER=
PAYMENT_WEBHOOK_SECRET=

SENTRY_LARAVEL_DSN=
```

No secret belongs in markdown committed to a public repo.

---

# 64. API Middleware Stack

Example:

```text
RequestId
TrustProxies
CORS (API only if needed)
Sanctum/auth
VerifiedEmail
EnsureAccountActive
Throttle
Permission/Policy
Entitlement (premium endpoints)
```

Exam endpoint middleware additionally:

```text
EnsureAttemptOwner
EnsureAttemptActive
```

---

# 65. Domain Service Boundaries

Examples:

```php
EntitlementService
ExamAttemptService
ExamScoringService
PaymentService
SubscriptionService
MediaUrlService
SeoMetadataService
AuditService
```

Controllers should orchestrate request/response, not contain 200-line business rules.

---

# 66. Transaction Boundaries

Use DB transactions for:

- order creation with items;
- webhook payment status update;
- subscription activation;
- exam attempt creation snapshot;
- exam submit/final score;
- permission assignment changes when multi-write.

Do not keep transactions open while calling external APIs.

---

# 67. Idempotency

Mandatory for:

- payment webhook;
- checkout session creation where retries can duplicate;
- exam submit;
- subscription activation;
- refund action.

Store idempotency keys/result where needed.

---

# 68. Soft Delete Strategy

Soft delete:

- blog posts;
- questions;
- plans;
- content where recovery is useful.

Do not soft-delete immutable financial transactions; use statuses.

Do not let deleted questions break historical attempts because attempts reference immutable versions.

---

# 69. Status Enums

Use backed PHP Enums instead of arbitrary strings.

Examples:

```php
UserStatus
PostStatus
ExamStatus
AttemptStatus
OrderStatus
PaymentStatus
SubscriptionStatus
LiveClassStatus
```

Database constraints/checks may be used where beneficial.

---

# 70. Admin Tables

All admin data tables should support:

- server-side pagination;
- search;
- filters;
- sort;
- visible loading state;
- empty state;
- persisted page size optional;
- bulk action only where safe.

Never load tens of thousands of rows into browser memory.

---

# 71. Pagination Standard

Public blog:

- 9 or 12 posts/page.

Admin:

- default 20;
- options 20/50/100.

API pagination meta standardized under `meta.pagination`.

Use cursor pagination for very large append-only datasets where page numbers are not important; otherwise standard pagination is fine.

---

# 72. Search Standard

Public blog:

- title/excerpt/content full text;
- category/tag filter.

Admin users:

- name;
- email;
- phone;
- public_id.

Admin questions:

- text;
- category;
- tag;
- stage;
- status.

Use debounce 300–500ms in UI.

---

# 73. Customer Service Safety

CS tools are powerful and must be auditable.

Any CS action that changes access:

- requires permission;
- requires reason;
- creates audit log;
- never edits payment history;
- should show exactly what entitlement change will occur.

Optional “impersonate user” is **not recommended for v1**. If later added, it needs explicit banner, short expiration, 2FA, and full audit.

---

# 74. Superadmin Safety

Prevent accidental lockout:

- cannot remove final Superadmin;
- dangerous permission edits require confirmation;
- config secrets are not displayed in UI;
- destructive maintenance actions require password confirmation.

---

# 75. Public Trial

A free trial tryout is useful for conversion.

Rules:

- dedicated `exam_type=trial`;
- entitlement `public.trial` or verified-user access;
- strict attempt limit;
- no premium question leakage;
- after result, CTA to package.

---

# 76. Package Detail UX

Based on reference package detail:

- stage/package tabs;
- plan title;
- who it is for;
- benefit cards;
- exact entitlement list;
- duration;
- pricing;
- FAQ;
- sticky CTA;
- comparison;
- social proof.

Keep pricing data from backend.

Never place outdated price copy directly inside Blade template.

---

# 77. Homepage Metrics

Metrics may be:

- manually CMS-managed marketing statistics; or
- calculated system metrics.

Mark origin in configuration.

Do not claim a calculated metric the system cannot substantiate.

If manually managed, store label/value/suffix and update date.

---

# 78. Mentor Model

`mentors`:

- user_id nullable;
- name;
- slug;
- title;
- bio;
- credentials;
- image;
- social links;
- is_featured;
- sort_order;
- active.

A mentor profile may map to a login user but does not have to.

---

# 79. Support / Customer Service

`support_tickets`:

- public_id
- user_id
- type
- priority
- status
- subject
- assigned_to
- created_at
- resolved_at

Statuses:

```text
open
waiting_member
waiting_internal
resolved
closed
```

Message thread in `support_messages`.

---

# 80. Maintenance Mode

If exams are active, generic application maintenance can be dangerous.

Before planned maintenance:

- block new attempts;
- let active attempts finish if possible;
- publish notice;
- deploy backward-compatible changes;
- never invalidate active attempt sessions without a recovery plan.

---

# 81. Health Endpoints

Public infrastructure probe:

```text
GET /up
```

Detailed internal health:

```text
GET /internal/health
```

Protected/private.

Checks:

- app;
- DB;
- Redis;
- queue heartbeat;
- scheduler heartbeat;
- storage.

---

# 82. Feature Flags

Optional simple DB-configured feature flags:

```text
trial_exam_enabled
registration_enabled
checkout_enabled
liveclass_enabled
ranking_enabled
maintenance_exam_start_disabled
```

Cache briefly and invalidate on change.

Do not use feature flags instead of permissions.

---

# 83. Initial Seed Data

Seed:

- roles;
- permissions;
- role permission mapping;
- Superadmin account from environment/secure setup;
- basic learning stages;
- feature registry;
- system settings defaults.

Never seed a known production password into repository.

---

# 84. Suggested Build Order

## Phase 0 — Foundation

- Laravel 13
- PostgreSQL
- Redis
- Tailwind
- Livewire
- auth
- test setup
- request ID/error envelope
- roles/permissions

## Phase 1 — Public website + SEO

- header/anchors
- homepage
- about
- packages
- legal
- blog CMS
- blog pagination
- SEO metadata
- sitemap
- images

## Phase 2 — Auth + member shell

- register/login/reset
- verification
- profile
- preferences
- sessions
- role dashboards/navigation

## Phase 3 — Learning

- video
- materials
- flashcards
- mentor
- live class
- entitlement middleware

## Phase 4 — Commerce

- plans
- orders
- gateway abstraction
- webhook
- subscription activation
- member billing pages

## Phase 5 — Exam engine

- question bank/versioning
- exam authoring
- attempts
- timer
- autosave
- submit
- results
- ranking

## Phase 6 — Operations

- customer service
- support tickets
- audit
- reporting
- notifications

## Phase 7 — Hardening

- load test
- PgBouncer
- CDN caching
- security headers
- Sentry/metrics
- backup/restore drill
- E2E
- accessibility review

---

# 85. Definition of Done

A feature is not “done” until:

- authorization is implemented;
- validation exists;
- loading/empty/error states exist;
- success/error message follows standard;
- audit added if sensitive;
- tests added;
- mobile responsive;
- accessibility checked;
- logs do not leak secrets;
- indexes reviewed for new query pattern;
- API docs updated;
- screenshot or manual QA completed.

---

# 86. Coding Standards

- strict types where practical;
- typed method signatures;
- PHP Enums for statuses;
- Form Requests;
- Policies;
- API Resources;
- Services/Actions for business logic;
- jobs are idempotent;
- no direct `env()` outside config;
- no N+1;
- no raw SQL unless justified/tested;
- no business logic in Blade;
- no role-name condition if a permission is the real requirement;
- no magic status strings.

---

# 87. Naming Conventions

Routes:

```text
public.home
public.blog.index
public.blog.show
member.dashboard
admin.users.index
```

Events:

```text
PaymentConfirmed
SubscriptionActivated
ExamAttemptSubmitted
PostPublished
LiveClassScheduled
```

Jobs:

```text
ActivateSubscription
UpdateExamRanking
SendLiveClassReminder
RebuildSitemap
```

Error codes:

```text
UPPER_SNAKE_CASE
```

---

# 88. Frontend Authorization

Frontend menu hiding is convenience only.

Backend must enforce every permission again.

Never assume:

> “Button tidak terlihat berarti aman.”

---

# 89. API Authentication

For first-party browser:

- Laravel session cookie;
- CSRF;
- Sanctum-compatible first-party flow.

For future mobile/integration:

- Sanctum personal access tokens with abilities where appropriate.

Do not use JWT by default without a concrete need.

---

# 90. Blog SEO Acceptance Checklist

For every published post:

- unique title;
- meta description;
- canonical;
- valid slug;
- featured image;
- alt text;
- author;
- publish date;
- update date;
- category;
- Article JSON-LD;
- breadcrumb JSON-LD;
- internal links;
- no duplicate H1;
- mobile layout;
- appears in sitemap.

---

# 91. Public Site Acceptance Checklist

Homepage:

- header anchors work from `/`;
- header anchors work from `/blog` via `/#...`;
- no layout shift around hero;
- package prices match DB;
- package CTA state matches availability;
- FAQ accessible;
- footer links valid;
- Login/Register responsive;
- Core Web Vitals tested;
- robots/sitemap correct.

---

# 92. Exam Acceptance Checklist

Before production exam:

- server timer tested;
- answer autosave tested with packet loss;
- refresh/resume tested;
- stale sequence tested;
- double submit tested;
- expiry tested;
- cross-user access denied;
- correct answers not leaked;
- attempt quota tested;
- Redis outage behavior documented;
- DB load tested;
- synchronized submit spike tested;
- result correctness regression suite passes.

---

# 93. Subscription Acceptance Checklist

- duplicate webhook cannot activate twice;
- invalid signature rejected;
- payment redirect alone cannot unlock content;
- exact entitlements snapshot;
- expiry removes access;
- extension audited;
- refund policy status transition tested;
- order total server-calculated;
- coupon race/limit tested;
- member can see status.

---

# 94. UI Acceptance — Modernized Reference

The design should feel related to the reference screenshots through:

- blue-forward branding;
- soft blue/lavender backgrounds;
- rounded cards;
- human-centered photography;
- clear pricing cards;
- mentor-led social proof.

But it should improve:

- spacing consistency;
- responsive behavior;
- typography;
- pagination;
- accessibility;
- loading states;
- dashboard consistency;
- visual hierarchy;
- mobile conversion paths.

Do not reproduce the reference logo or copyrighted marketing copy unless the project owner has rights and explicitly provides the asset/copy for use.

---

# 95. Suggested Initial Blade Components

```text
<x-public.header />
<x-public.footer />
<x-public.section-heading />
<x-public.feature-card />
<x-public.pricing-card />
<x-public.mentor-card />
<x-public.faq-accordion />

<x-ui.button />
<x-ui.badge />
<x-ui.alert />
<x-ui.modal />
<x-ui.confirm />
<x-ui.toast />
<x-ui.input />
<x-ui.select />
<x-ui.pagination />
<x-ui.empty-state />

<x-dashboard.sidebar />
<x-dashboard.topbar />
<x-dashboard.metric />
<x-dashboard.data-table />
```

---

# 96. Suggested Service Contracts

```php
interface EntitlementChecker
{
    public function allows(User $user, string $feature, array $context = []): bool;
}

interface ExamScorer
{
    public function score(ExamAttempt $attempt): ExamScore;
}

interface PaymentGateway
{
    public function createPayment(Order $order): PaymentSession;
    public function verifyWebhook(Request $request): bool;
    public function parseWebhook(Request $request): PaymentEvent;
}

interface PrivateMediaUrlGenerator
{
    public function temporaryUrl(string $path, DateTimeInterface $expiresAt): string;
}
```

---

# 97. API Error Handling Pseudocode

```php
try {
    $result = $service->execute($request->validated());

    return ApiResponse::success(
        code: 'EXAM_ATTEMPT_STARTED',
        message: 'Tryout berhasil dimulai.',
        data: new ExamAttemptResource($result),
    );
} catch (ActiveAttemptExists $e) {
    return ApiResponse::error(
        code: 'EXAM_ATTEMPT_ALREADY_ACTIVE',
        message: 'Anda masih memiliki tryout yang sedang berjalan.',
        status: 409,
        data: ['active_attempt_id' => $e->attemptPublicId],
    );
}
```

Global exception handler maps unexpected exceptions to:

```text
SYSTEM_INTERNAL_ERROR
```

and writes full details to logs using `request_id`.

---

# 98. Example Permission Middleware + Policy

Route-level coarse permission:

```php
Route::post('/admin/exams/{exam}/publish', PublishExamController::class)
    ->middleware(['auth', 'verified', 'permission:exams.publish']);
```

Policy-level resource scope:

```php
$this->authorize('publish', $exam);
```

Both may be used when the policy needs ownership/state checks.

---

# 99. Example Entitlement Middleware Behavior

If member opens a premium resource without entitlement:

HTTP 403:

```json
{
  "success": false,
  "code": "SUBSCRIPTION_FEATURE_NOT_INCLUDED",
  "message": "Fitur ini belum termasuk dalam paket aktif Anda.",
  "data": {
    "upgrade_url": "/paket-belajar"
  },
  "errors": null,
  "meta": {
    "request_id": "01K..."
  }
}
```

Frontend:

- show message;
- show Upgrade CTA;
- do not display raw `code`.

---

# 100. First Production Capacity Checklist

Before a major test event:

```text
[ ] DB backup verified
[ ] Redis memory headroom verified
[ ] PgBouncer active
[ ] Horizon queue empty/healthy
[ ] App replicas healthy
[ ] CDN/WAF active
[ ] Load test result reviewed
[ ] Slow queries reviewed
[ ] Exam content frozen/versioned
[ ] Payment provider not part of exam critical path
[ ] Monitoring dashboard open
[ ] On-call/support procedure defined
[ ] Maintenance changes frozen during exam window
```

---

# Appendix A — Mermaid: Role View

```mermaid
flowchart LR
    SA[Superadmin] --> ALL[All platform capabilities]
    AD[Admin] --> OPS[Business administration]
    ST[Staff] --> CONTENT[Content / exam operations]
    CS[Customer Service] --> SUPPORT[Member & billing support]
    ME[Mentor] --> TEACH[Assigned learning/classes]
    MB[Member] --> LEARN[Entitled learning & exams]
```

---

# Appendix B — Suggested Repository Root

```text
.
├── AGENTS.md
├── PROJECT_BLUEPRINT.md
├── README.md
├── app/
├── bootstrap/
├── config/
├── database/
├── docs/
│   └── references/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── composer.json
├── package.json
└── vite.config.js
```

---

# Appendix C — Research Sources

Accessed 2026-08-23.

1. BerkarirBI homepage  
   `https://berkarirbi.id/`

2. BerkarirBI package page  
   `https://berkarirbi.id/paket-belajar/`

3. BerkarirBI blog index  
   `https://berkarirbi.id/blog-berkarirbi/`

4. Example BerkarirBI article detail  
   `https://berkarirbi.id/skill-yang-dicari-di-pcpm-bank-indonesia-cara-mengasahnya-sejak-mahasiswa/`

5. BerkarirBI about page  
   `https://berkarirbi.id/tentang-kami/`

6. BerkarirBI Terms  
   `https://berkarirbi.id/terms-condition/`

7. BerkarirBI Privacy Policy  
   `https://berkarirbi.id/privacy-policy-2/`

8. BerkarirBI login  
   `https://pejuang.berkarirbi.id/auth/login`

9. Laravel 13 documentation and release notes  
   `https://laravel.com/docs/13.x`

10. Laravel Horizon  
    `https://laravel.com/docs/13.x/horizon`

11. Laravel Rate Limiting  
    `https://laravel.com/docs/13.x/rate-limiting`

12. Laravel Scout  
    `https://laravel.com/docs/13.x/scout`

13. Livewire 4  
    `https://livewire.laravel.com/docs/4.x/quickstart`

14. Tailwind CSS 4  
    `https://tailwindcss.com/docs/installation/using-vite`

15. Spatie Laravel Permission  
    `https://spatie.be/docs/laravel-permission/v8/prerequisites`

16. Spatie Laravel Activitylog  
    `https://spatie.be/docs/laravel-activitylog/v5/installation-and-setup`

---

# Appendix D — Final Architecture Decision Record

## ADR-001 — Use Laravel full-stack modular monolith

**Decision:** Laravel 13 renders public SEO pages and authenticated dashboard.

**Why:** fewer moving parts, excellent SEO through SSR, direct integration with auth/queues/cache/database.

## ADR-002 — Use Blade + Livewire + Alpine instead of separate SPA

**Decision:** Livewire handles dashboard interactivity; small JS module handles exam timing/autosave.

**Why:** avoids unnecessary frontend/backend split while keeping the most interactive page reliable.

## ADR-003 — PostgreSQL is system of record

**Decision:** all durable business state lives in PostgreSQL.

**Why:** exam answers/payment/subscription state must survive cache/queue restarts.

## ADR-004 — Redis is acceleration/co-ordination, not business truth

**Decision:** Redis for sessions/cache/rate limits/locks/queues.

## ADR-005 — Entitlements separate package names from access

**Decision:** subscription snapshots explicit feature keys.

## ADR-006 — Immutable question versions

**Decision:** published exam attempts reference question versions rather than mutable question rows.

## ADR-007 — API errors carry stable code + request_id

**Decision:** users see safe messages; support/engineering can correlate incidents precisely.

---

# End

Any implementation agent must read `AGENTS.md` before modifying code and must treat this document as the architectural/product source of truth until a newer ADR explicitly supersedes it.
