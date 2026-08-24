# 02 — UI/UX, Page-by-Page Specification & Error Surfaces

## 1. Global shell

### Header public

Desktop:

```text
[Logo]      Beranda  Keunggulan  Paket Belajar  FAQ  Blog      [Login] [Register]
```

Mobile:

```text
[Logo]                                          [Menu]
```

Mobile drawer berisi semua nav + auth CTA.

Rules:

- sticky after initial load;
- active section optional through IntersectionObserver, tetapi navigation tetap bekerja tanpa JS;
- anchor target menggunakan `scroll-margin-top`;
- logo link ke `/`;
- logged-in member mengganti Login/Register menjadi `Dashboard` + user menu.

### Footer

- brand description;
- contact channels configurable;
- social links;
- quick links: About, Package, Consumer Service, Terms, Privacy;
- copyright dynamic year;
- legal/business identity jika diperlukan;
- tidak hardcode contact pada template.

## 2. Homepage `/`

Reference: 01–11.

### Section A — Hero

Content model:

- eyebrow optional;
- title;
- highlighted phrase;
- short body;
- primary CTA;
- secondary CTA;
- tertiary community link optional;
- hero asset;
- trust metric strip.

Desktop 2 columns. Mobile text first, image below atau image simplified.

### Section B — Metrics

4–5 metric maximum. CMS controls label/value/source note. Jangan memalsukan live number.

### Section C — Keunggulan `id=keunggulan`

Grid:

- Tryout;
- Booster;
- Master Notes;
- Flashcards;
- CAT simulation;
- Masterclass;
- Gamification optional;
- Mentor.

Feature card boleh link ke relevant detail jika feature aktif.

### Section D — Paket `id=paket-belajar`

- up to 3–4 featured plans;
- highlight best value purely presentation; server still calculates prices;
- availability state;
- original/discount price if configured;
- duration;
- top entitlements;
- compare/details CTA;
- purchase CTA.

### Section E — Promotion optional

CMS date range controls visibility. Countdown client display harus menggunakan server provided end timestamp. Expired promo cannot be revived by changing client clock.

### Section F — Mentor

Card mentor: photo, name, title, short credential, profile/detail optional.

### Section G — CTA

Modern split banner with project-owned visual.

### Section H — FAQ `id=faq`

Accordion server-rendered. FAQ content dapat menghasilkan FAQ schema hanya bila sesuai search-engine guideline dan konten benar-benar visible.

### Section I — Final CTA

Register/purchase CTA based on guest/member state.

## 3. About `/tentang-kami`

Reference 19–21.

Sections:

1. hero title/subtitle;
2. story/mission + owned visual;
3. vision/mission;
4. core values cards;
5. founders/team optional;
6. mentor/partner optional;
7. CTA.

Team data dari CMS. Do not hardcode image/name.

## 4. Package listing `/paket-belajar`

Reference 22/26.

- intro banner;
- tab/selector by stage/category;
- plan cards;
- feature comparison optional;
- plan detail content;
- FAQ;
- CTA.

Use normal linkable route for each plan. Tab state may update URL query/fragment.

## 5. Package detail `/paket-belajar/{slug}`

- breadcrumb;
- plan title;
- availability;
- price/discount;
- duration;
- primary CTA;
- benefit grid;
- entitlement list;
- exam/video/live class counts only if accurate from data;
- terms summary;
- FAQ plan;
- related/alternative plans.

If member already subscribed:

- CTA becomes `Buka Dashboard` / `Lihat Akses`;
- show expiry.

## 6. Consumer service `/layanan-konsumen`

Reference 23.

Sections:

- hero;
- “Butuh bantuan?” intro;
- contact cards: WhatsApp, Telegram/community, email if configured;
- logged-in CTA: `Buat Tiket`;
- response hours/SLA copy;
- FAQ support links;
- social links.

Contact values from settings/CMS.

## 7. Terms `/terms`

Reference 24.

- title;
- intro;
- `effective_at`;
- table of contents on long document;
- structured headings;
- revision identifier;
- previous version link optional;
- print-friendly CSS.

Register/purchase stores legal document version accepted by user.

## 8. Privacy `/privacy`

Reference 25.

Must cover final approved policy sections such as:

- data collected;
- purposes;
- security;
- cookies/session;
- third-party processors;
- retention;
- account/user rights;
- contact;
- effective date.

Noindex? Normally privacy can be indexable; decide SEO policy explicitly. Default index allowed.

## 9. Blog `/blog`

Reference 12–13.

Desktop recommended:

```text
[Hero / Blog intro]
[Search] [Category]
[Featured Article optional]
[Article cards 2 columns]  [Popular / Categories]
[1] [2] [3] ... [Next]
```

Mobile sidebar becomes blocks below content.

Each card:

- image;
- category;
- title;
- excerpt;
- date;
- read time;
- author optional;
- link.

## 10. Blog detail `/blog/{slug}`

Reference 14.

- breadcrumb;
- category;
- H1;
- metadata;
- cover;
- content body;
- heading anchors;
- TOC optional;
- quote/code/list styles;
- author box optional;
- share;
- related articles;
- CTA to product subtle, not interruptive.

## 11. Auth pages

### Login `/login`

Reference 15.

Fields:

- email/username if product supports username;
- password;
- remember me optional;
- show password;
- login CTA;
- forgot password;
- register link;
- social links not necessary unless useful.

States:

- invalid credentials;
- account suspended;
- unverified email -> offer resend OTP;
- rate limited;
- expired session.

### Register `/register`

Reference 16.

Minimum:

- full name;
- username optional if product truly needs it;
- email;
- phone/WhatsApp optional/required per business rule;
- password;
- password confirmation;
- terms checkbox;
- privacy checkbox;
- submit.

After success -> OTP verification page.

### Verify OTP `/verify-email`

New page:

- masked email;
- 6-digit segmented input;
- expiry countdown presentation;
- verify button;
- resend countdown;
- change email if permitted;
- help link.

### Forgot password `/forgot-password`

Reference 17.

Use generic success message to avoid email enumeration.

### Reset password

- new password;
- confirmation;
- password strength rules;
- revoke other sessions after successful reset by default.

## 12. Member dashboard visual pattern

Desktop shell:

```text
┌──────── Sidebar ────────┐ ┌──────── Header ─────────────────┐
│ Logo                    │ │ Search? Notifications Profile   │
│ Dashboard               │ └─────────────────────────────────┘
│ Belajar                 │ ┌─────────────────────────────────┐
│ Tryout                  │ │ Page content                    │
│ Booster                 │ │                                 │
│ Flashcard               │ │                                 │
│ ...                     │ └─────────────────────────────────┘
└─────────────────────────┘
```

Mobile: bottom navigation for primary 3–5 items + drawer for remainder, or compact top navigation. Exact choice should be validated in implementation.

## 13. Admin table pattern

Every management list:

- page title + primary action;
- filter/search;
- visible filter chips;
- table/card responsive;
- server pagination;
- row actions menu;
- bulk actions only when safe;
- empty state;
- loading skeleton;
- error state;
- destructive actions SweetAlert confirmation;
- success toast.

## 14. Modal / SweetAlert / Toast rule

### SweetAlert2

Use for:

- delete/archive;
- publish exam;
- revoke subscription;
- refund/manual adjustment;
- suspend account;
- reset attempt;
- dangerous setting.

Prompt includes consequence; important admin mutation can require reason text.

### Toast

Use for:

- saved;
- copied link;
- filter applied if needed;
- background task started;
- notification preference updated.

Toast does not replace validation errors near fields.

### Modal

Use for:

- short create/edit;
- preview;
- assignment;
- quick support detail;
- plan feature overview.

Use dedicated page for large form, rich editor, exam builder, or complex payment audit.

## 15. Accessibility

- semantic headings;
- skip-to-content;
- focus visible;
- form labels;
- `aria-expanded` accordion;
- sufficient contrast;
- no color-only status;
- keyboard operable;
- reduced motion;
- text scale Small/Normal/Large/XL;
- browser zoom 200% usable;
- exam anti-copy behavior must not make screen reader unusable; accessibility exception/policy may be needed.

## 16. Error pages

### 403 Forbidden

Message: user tidak punya akses. CTA dashboard/back. No permission internals.

### 404 Not Found

- friendly illustration/icon;
- “Halaman tidak ditemukan”;
- home/search/blog CTA;
- no stack details.

### 419 Page/Session Expired

- explain session/form expired;
- refresh/re-login CTA;
- for active exam, client should attempt state recovery through authorized endpoint instead of blindly losing work.

### 429 Too Many Requests

- safe message;
- `retry_after` display if available;
- no technical limiter details.

### 500 Internal Server Error

- apology/generic;
- request ID;
- retry/home/support;
- no exception.

### 502 Bad Gateway

Static Nginx fallback because PHP/Reverb upstream may be down. Brand minimal without DB/dependency.

### 503 Maintenance / Service Unavailable

Two modes:

1. Laravel maintenance view if framework reachable;
2. static Nginx fallback if app unavailable.

Include maintenance headline, estimated return only if known, status/support link.

### 504 Gateway Timeout

Static fallback. Retry CTA; do not automatically duplicate unsafe POST.

## 17. Loading/empty states

Examples:

- no active subscription -> package CTA;
- no tryout eligible -> explain access/availability;
- no ranking -> “belum ada peserta valid”;
- no notifications -> neutral;
- no blog search result -> suggest clear filter;
- no support ticket -> create CTA.

## 18. Responsive breakpoints

Use Tailwind defaults as base, then test real layout at approximately:

- 360/390px mobile;
- 768px tablet;
- 1024px laptop;
- 1280/1440px desktop;
- wide desktop.

Never design only for 1920px screenshots.

## V3 — Responsive member portal expansion

Member page map and responsive behavior are now canonical in spec 20 and 21.

New/clarified routes:

```text
/member/dashboard
/member/profile
/member/seasons
/member/stages/{stage}
/member/stages/{stage}/tryouts
/member/stages/{stage}/boosters
/member/tryouts/{tryout}
/member/attempts/{attempt}
/member/packages
/member/transactions
/member/performance
/member/groups
```

Every route must define loading, empty, locked, error, desktop, tablet, and mobile state. Trial/free and subscription states must be visible in design review.

## V4 — Canonical member route/page map

> Exact route naming may adapt to Laravel conventions, but page responsibility/state must remain.

```text
/member/dashboard
/member/profile
/member/security/sessions
/member/seasons
/member/stages/{stage}
/member/stages/{stage}/tryouts
/member/stages/{stage}/boosters
/member/stages/{stage}/live-classes
/member/stages/{stage}/recordings
/member/stages/{stage}/materials
/member/tryouts/{tryout}
/member/tryouts/{tryout}/subtests/{subtest}
/member/exam-attempts/{attempt}
/member/exam-attempts/{attempt}/completed
/member/live-classes/{liveClass}
/member/live-classes/{liveClass}/join
/member/recordings/{recording}
/member/flashcards
/member/groups
/member/packages
/member/transactions
/member/performance
/member/rankings
```

### `/member/dashboard`

States:

- profile incomplete notice;
- Free/Trial/subscribed/expired chip;
- current season;
- promo/next class;
- performance radar;
- avatar XP;
- flashcard preview;
- loading skeleton;
- degraded widget state independently.

### `/member/stages/{stage}`

Shows safe outline to Free users. Cards: Tryout, Booster, Live Class, Recording, Material. Lock/entitlement applies at action level.

### Tryout list/detail

- `[GRATIS]` / Trial / Premium labels;
- status belum dikerjakan/sedang/selesai;
- XP metadata;
- category badges;
- lock + purchase CTA;
- subtest picker when executable.

### Active exam page

Dedicated distraction-reduced shell; do **not** render regular member sidebar. Includes timer, question, answer, navigator, report, previous/next, finish, save/sync states.

### Live class

- upcoming schedule;
- live Join Now only when authorized;
- ended -> recording if available;
- non-entitled -> package flow.

### Recording

Responsive player + metadata + progress/related material. Provider details according spec 11/27.

### Performance

Global ranking + Stage 1/2/3 + Tryout/Booster, chart/table pagination/search.

## V4 — Canonical backoffice top-level routes

```text
/admin/dashboard
/admin/users
/admin/roles
/admin/permissions
/admin/seasons
/admin/stages
/admin/plans
/admin/orders
/admin/payments
/admin/subscriptions
/admin/materials
/admin/videos
/admin/live-classes
/admin/recordings
/admin/flashcards
/admin/mentors
/admin/questions
/admin/question-reports
/admin/tryouts
/admin/boosters
/admin/rankings
/admin/blog
/admin/cms
/admin/support
/admin/audit-logs
/admin/system/health
/admin/system/queues
/admin/system/realtime
/admin/system/maintenance
/admin/settings
```

Menu is permission-derived. Staff/CS/Mentor receive subsets defined by spec 25; direct route authorization still required.
