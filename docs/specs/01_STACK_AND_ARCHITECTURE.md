# 01 — Technology Stack & Architecture

## 1. Chosen frontend: Blade SSR + Livewire 4 + Tailwind CSS 4

### Why

Untuk public website dan blog, server-rendered Blade memberikan HTML utama langsung dari Laravel sehingga:

- SEO tidak bergantung pada hydration SPA;
- time-to-content ringan;
- deploy satu application stack;
- auth/session/CSRF konsisten;
- lebih sedikit bundle JavaScript;
- component dashboard tetap reactive melalui Livewire;
- Alpine dipakai hanya untuk micro-interaction/client state yang ringan.

Livewire 4 secara resmi mendukung full-page components dan memuat Alpine bersama Livewire. Tailwind v4 dipakai sebagai utility/design token layer.

### JavaScript policy

Gunakan JS hanya untuk:

- exam countdown presentation;
- autosave scheduler/local unsynced buffer;
- visibility/fullscreen anti-cheat telemetry;
- Reverb/Echo realtime update;
- modal/accordion/dropdown jika Alpine lebih tepat;
- analytics consent-aware.

Tidak perlu membuat public site menjadi SPA.

## 2. Core versions

- PHP `>=8.3` sesuai Laravel 13 requirement;
- Laravel `13.x`;
- Livewire `4.x`;
- Tailwind CSS `4.x`;
- Node.js current supported LTS for asset build;
- PostgreSQL stable supported major chosen by infrastructure;
- Redis current supported stable with PhpRedis client;
- Nginx stable/mainline package from trusted OS/vendor repo.

Pin exact versions di `composer.lock` / `package-lock.json` atau equivalent lockfile.

## 3. Laravel packages

Recommended:

```text
laravel/framework
livewire/livewire
laravel/fortify
laravel/sanctum
laravel/horizon
laravel/reverb
spatie/laravel-permission
spatie/laravel-activitylog
cloudinary/cloudinary_php
pestphp/pest (dev)
larastan/larastan (dev)
```

Tambahan package harus punya alasan jelas. Jangan menambah package hanya karena convenience bila Laravel core sudah cukup.

## 4. Modular monolith domains

```text
app/
├── Domain/
│   ├── Identity/
│   ├── Access/
│   ├── Subscription/
│   ├── Commerce/
│   ├── Learning/
│   ├── Exam/
│   ├── Ranking/
│   ├── CMS/
│   ├── Support/
│   └── Operations/
├── Actions/
├── Services/
├── Policies/
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Events/
├── Listeners/
├── Notifications/
└── Models/
```

Folder boleh mengikuti Laravel convention existing, tetapi boundary domain harus tetap jelas.

## 5. Application topology — local

```mermaid
graph LR
    B[Browser] --> L[Laravel dev/Nginx]
    L --> P[(PostgreSQL local)]
    L --> R[(Redis local)]
    L --> C[Cloudinary dev folder/cloud]
    L --> M[Mailtrap Sandbox]
    L --> V[Vite dev server]
    L --> W[Reverb optional]
```

### Recommended local option A — Docker/Sail-style

Paling reproducible untuk agent/team:

- app/php;
- PostgreSQL;
- Redis;
- node/Vite;
- queue worker optional;
- Reverb optional.

### Local option B — Laragon on Windows

Laragon boleh dipakai untuk PHP/Nginx convenience. Wajib tetap:

- PostgreSQL, bukan mengganti ke MySQL;
- Redis aktif;
- extension PhpRedis bila possible;
- `.env` identik secara semantic dengan Docker environment;
- test suite sama.

### Local option C — Herd/Valet on macOS

Boleh untuk web runtime; PostgreSQL/Redis tetap layanan sesuai spec.

## 6. Production topology — initial VPS

```mermaid
graph TD
    I[Internet] --> D[DNS/CDN/WAF optional]
    D --> N[Nginx 443]
    N --> F[PHP-FPM Laravel]
    N --> RV[Reverb :8080 internal]
    F --> PG[(PostgreSQL)]
    F --> RD[(Redis)]
    F --> CL[Cloudinary]
    F --> MT[Mailtrap SMTP]
    F --> Q[Redis queues]
    Q --> H[Horizon workers]
    H --> PG
    H --> RD
```

Process manager (systemd/Supervisor) menjaga:

- Horizon;
- Reverb;
- scheduler runner bila bukan cron `schedule:run`;
- optional long-running monitor.

## 7. Scale-out topology

Saat spike nyata menunjukkan single VPS bottleneck:

```mermaid
graph TD
    C[CDN/WAF] --> LB[Load Balancer / Nginx]
    LB --> A1[App 1]
    LB --> A2[App 2]
    LB --> A3[App N]
    LB --> R1[Reverb 1]
    LB --> R2[Reverb N]
    A1 --> PB[PgBouncer]
    A2 --> PB
    A3 --> PB
    PB --> PG[(PostgreSQL Primary)]
    A1 --> RC[(Redis Cache/Session/Rate)]
    A2 --> RC
    A3 --> RC
    A1 --> RQ[(Redis Queue)]
    A2 --> RQ
    RQ --> W[Worker Pool]
    R1 --> RR[(Redis Reverb PubSub)]
    R2 --> RR
```

Tidak wajib langsung memisahkan semua node. Design harus membuat pemisahan ini tidak membutuhkan rewrite aplikasi.

## 8. PostgreSQL responsibilities

PostgreSQL adalah authority untuk:

- account;
- authorization assignment;
- business data;
- subscription/payment state;
- CMS;
- exam snapshot/answers/final score;
- durable ranking entries;
- audit.

High-write table seperti `exam_answers` wajib memiliki index dan query pattern yang dirancang dari awal.

## 9. Redis responsibilities

Redis dipakai karena latency rendah dan struktur data cocok untuk:

1. **Cache** public/config frequently-read data.
2. **Session** supaya app node stateless dan account/session policy cepat.
3. **Rate limiting** login/OTP/exam start/search/API abuse.
4. **Distributed lock** exam start/finalize/payment processing/idempotent jobs.
5. **Queue** email, notification, ranking reconciliation, export, media background work.
6. **Leaderboard hot store** via Sorted Set.
7. **OTP short-lived challenge state**.
8. **Reverb Pub/Sub** untuk horizontal realtime.
9. **Temporary exam heartbeat/presence**.

Redis **bukan** durable source of truth untuk final answer/payment/subscription.

### Redis isolation

Initial VPS dapat memakai satu Redis instance dengan separate database/prefix/connection names. Saat traffic besar, prefer separate instances untuk:

- queue/Horizon;
- cache/session/rate limit;
- realtime/leaderboard/pubsub.

Redis logical DB tidak memberikan memory/CPU isolation nyata.

### Horizon caveat

Laravel Horizon membutuhkan Redis queue dan dokumentasi Laravel menyatakan Horizon saat ini tidak kompatibel dengan Redis Cluster. Jangan mengubah queue Redis menjadi cluster tanpa desain ulang/validasi compatibility.

## 10. Laravel Reverb responsibilities

Reverb untuk:

- leaderboard changed;
- notification badge;
- live-class operational event jika dibutuhkan;
- admin operational counters yang tidak critical.

Reverb tidak dipakai untuk menyimpan answer. Jika WebSocket putus, client fallback ke HTTP state refresh/poll.

Untuk horizontal Reverb, gunakan central Redis Pub/Sub dan allowed origins ketat.

## 11. Queue design

Queue names:

```text
critical-mail
notifications
ranking
media
exports
maintenance
low
```

### Synchronous critical path

Tidak di-queue:

- exam answer persistence;
- exam start record creation;
- payment webhook state transition;
- final subscription activation transaction;
- authorization decision.

### Queue candidates

- verification email sending;
- notification mail;
- leaderboard broadcast/reconciliation;
- PDF/report export;
- Cloudinary metadata sync/cleanup;
- blog image transformation warmup;
- analytics aggregation.

## 12. Nginx responsibilities

- TLS termination;
- static assets;
- reverse proxy ke PHP-FPM/Reverb;
- request body size limits;
- request/connection limiting tertentu;
- security headers yang tepat;
- branded static fallback 502/504 ketika Laravel unavailable;
- compression;
- caching policy static assets.

Nginx rate limiting tidak boleh membabi buta pada exam autosave; limiter application-aware di Laravel lebih tepat untuk user/attempt keys.

## 13. Cloudinary responsibilities

Cloudinary menurunkan bandwidth/storage burden VPS untuk:

- public images;
- blog covers;
- mentor/avatar;
- learning file/media;
- protected downloadable assets;
- optional owned video.

Protected content harus menggunakan `private`/`authenticated` access + signed/time-limited delivery sesuai kebutuhan.

## 14. Mailtrap responsibilities

- local/staging: Email Sandbox agar email tidak benar-benar sampai user;
- production: verified domain + transactional SMTP;
- OTP verification;
- password reset/security alert;
- purchase/subscription notification;
- live class reminder optional.

## 15. Why no Octane first

Mulai PHP-FPM karena lebih sederhana dan operationally predictable. Tambahkan Octane hanya setelah profiling menunjukkan request bootstrap/runtime menjadi bottleneck dan team siap mengelola long-lived worker state.

## 16. Source links

- Laravel deployment: `https://laravel.com/docs/13.x/deployment`
- Horizon: `https://laravel.com/docs/13.x/horizon`
- Redis: `https://laravel.com/docs/13.x/redis`
- Reverb: `https://laravel.com/docs/13.x/reverb`
- Livewire: `https://livewire.laravel.com/docs/4.x/quickstart`
- Tailwind: `https://tailwindcss.com/docs/compatibility`

## V3 — Frontend package matrix and local environment

### Frontend/UI

| Need | Choice | Notes |
|---|---|---|
| SSR/SEO | Blade | public content exists in HTML response |
| Reactive forms/dashboard | Livewire 4 | no SPA requirement |
| Micro interaction | Alpine.js | use bundled Livewire Alpine |
| CSS | Tailwind CSS 4 | green design tokens from spec 21 |
| Confirm dialog | SweetAlert2 | destructive/high-consequence only |
| Toast | one standardized lightweight toast layer | choose one implementation, do not duplicate |
| Modal | accessible project `<dialog>` + Alpine/Livewire | focus trap/ESC/mobile rules |
| Charts | Chart.js | radar, bar, line; lazy load per page |
| Icons | Lucide | tree-shakeable SVG icons |
| Build | Vite | hashed production assets |

### Laravel/server packages

| Need | Choice |
|---|---|
| RBAC | `spatie/laravel-permission` |
| Audit | `spatie/laravel-activitylog` or approved equivalent |
| API auth | Laravel Sanctum |
| Auth flow | Fortify/starter-kit compatible Laravel auth |
| Queue monitor | Laravel Horizon |
| WebSocket | Laravel Reverb |
| Test | Pest |
| Static analysis | Larastan/PHPStan |
| Formatting | Laravel Pint |

Package versions must be compatible with the selected Laravel/PHP version and pinned through Composer/npm lock files.

### Local development supported profiles

Windows developer may use Laragon for PHP/Nginx/Apache convenience, but PostgreSQL and Redis versions must match project expectations. Cross-platform Docker Compose is the reproducible baseline when team consistency matters.

Supported local choices:

1. **Laragon profile**: PHP 8.3+, project host, PostgreSQL service, Redis service, Node/npm, Mailtrap Sandbox credentials.
2. **Docker Compose profile**: app/PHP, Nginx, PostgreSQL, Redis; worker/Reverb can run as separate services.

Do not develop against SQLite if production behavior depends on PostgreSQL-specific constraints/indexes/jsonb/locking.

## V4 — UI runtime, animation, and development parity

### UI packages locked

| Purpose | Choice | Rule |
|---|---|---|
| Confirm destructive/high-consequence | SweetAlert2 | do not use for ordinary success |
| Toast | one vanilla/lightweight toast implementation | one global API only |
| Modal | native `<dialog>` + Alpine/Livewire wrapper | focus trap/ESC/ARIA |
| Chart | Chart.js | lazy-load only pages that need it |
| Icons | Lucide SVG + project SVG | do not ship giant icon set |
| Hover animation | Tailwind/CSS transition | no heavy animation dependency required |

Suggested project primitives:

```text
resources/views/components/ui/
  button.blade.php
  badge.blade.php
  card.blade.php
  modal.blade.php
  toast-region.blade.php
  skeleton.blade.php
  empty-state.blade.php
  locked-state.blade.php
  error-state.blade.php
  icon-tile.blade.php
```

SVG hover animation uses `group-hover`, `motion-safe:*`, and no layout shift. Never require hover for content/access.

### Local Windows profile

Preferred parity:

```text
Laragon: PHP + local virtual host convenience
Docker/WSL: PostgreSQL + Redis
Node: Vite
Mailtrap: Email Sandbox
Cloudinary: dev folder/account
```

Alternative all-Docker/Sail is fully supported and is the CI-like reference. Do not silently use MySQL/SQLite because production is PostgreSQL.

### Traffic spike rule

Exam hot path must remain small:

```text
Nginx -> PHP-FPM -> PostgreSQL answer write
                   -> Redis only for non-durable assist
```

Ranking, email, analytics, notifications, media processing go after commit/queue. Scale PHP-FPM/Horizon independently before introducing architectural rewrites.
