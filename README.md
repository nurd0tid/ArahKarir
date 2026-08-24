# Career Learning & Timed Tryout Platform — Specification Pack v4

Blueprint implementasi **Laravel modular monolith** untuk public SEO website, member learning portal, RBAC, subscription dan resource contoh Free, question bank, timed tryout, ranking realtime, live class Zoom, recording/video, flashcard, CMS/blog, support, question reporting, dan operasi admin.

> Seluruh screenshot di `docs/references/` adalah **reference hierarchy/flow/layout dari owner**. Implementasi final wajib dimodernisasi, responsive, memakai branding/copy/aset sendiri yang sah, dan **tidak pixel-copy**. Base design final diarahkan ke **green/emerald**, bukan blue reference.

## Read order wajib untuk AI/developer

1. `AGENTS.md`
2. `PROJECT_BLUEPRINT.md`
3. `docs/SPEC_INDEX.md`
4. `docs/specs/31_VISUAL_REFERENCE_PREFERENCE_MAP.md`
5. `TASKS.md`
6. `docs/specs/00_PRODUCT_SCOPE_AND_REFERENCES.md`
7. `docs/specs/01_STACK_AND_ARCHITECTURE.md`
8. `docs/specs/03_RBAC_AND_DASHBOARDS.md`
9. domain spec sesuai task
10. `docs/specs/23_SYSTEM_RELATIONSHIPS_AND_DATA_FLOWS.md`
11. `docs/specs/30_DATA_RELATION_ERD_AND_ACCESS_MODEL.md`
12. `docs/specs/14_TESTING_LOAD_SECURITY_ACCEPTANCE.md`
13. `docs/specs/24_AI_TASK_DAILYLOG_AND_COMPLETION_PROTOCOL.md`
14. `docs/specs/29_DEMO_ACCEPTANCE_SCENARIOS.md`
15. `docs/specs/15_IMPLEMENTATION_PLAN.md`
16. `DAILYLOG.md`

## Core stack

- PHP 8.3+
- Laravel 13
- Blade SSR + Livewire 4 + Alpine.js
- Tailwind CSS 4 + Vite
- PostgreSQL durable source of truth
- Redis untuk cache/session/rate-limit/locks/queue/OTP/hot leaderboard/Reverb pub-sub
- Laravel Horizon
- Laravel Reverb
- Spatie Permission + audited activity layer
- Laravel Sanctum untuk `/api/v1` first-party/future client
- Cloudinary untuk media/file dengan public/protected policy
- Mailtrap Sandbox local/staging + Transactional SMTP production
- Nginx + PHP-FPM pada VPS production
- SweetAlert2, satu toast layer, native accessible modal/dialog, Chart.js, Lucide SVG
- Pest + Larastan + Pint + browser E2E + k6

## Frontend decision

Public page dan blog memakai **Blade SSR** agar HTML SEO tersedia langsung tanpa menunggu SPA hydration. Livewire hanya dipakai untuk UI yang memang interaktif. Alpine untuk state kecil. Tidak ada React/Next/Vue secara default.

## V4 locked product decisions

- semua page wajib responsive, bukan desktop-only;
- user Free tetap dapat masuk Tahap 1/2/3 dan melihat katalog; premium execution tetap locked;
- profile incomplete mendapat server-side gate + toast;
- active season/session data-driven; historical season dapat redirect package bila entitlement tidak ada;
- demo/development seed tersedia dari Superadmin sampai berbagai state Member;
- Member plan examples: FREE, FOCUS_STAGE_1, FOCUS_STAGE_2, COMPLETE; soal/rekaman contoh melekat pada akses Free dan bukan subscription berbatas hari;
- question bank dibagi Stage 1/2/3 + type renderer/scorer yang eksplisit;
- answer-before-next enforced server-side untuk subtest sequential;
- early `Akhiri Ujian` tetap boleh dengan confirmation answered/total;
- skeleton loading exam adalah required state;
- `Laporkan Soal` member menggunakan modal sederhana textarea reason; exact question/version di-resolve server;
- Live Class memiliki status scheduled/upcoming/live/ended/cancelled;
- `Join Now` hanya menghasilkan redirect Zoom setelah entitlement + time-window check;
- raw Zoom URL tidak boleh bocor ke unauthorized page/API;
- recording dapat embed YouTube untuk demo/non-sensitive atau protected provider untuk premium;
- ranking: per-tryout + global/season; PostgreSQL canonical, Redis hot store;
- SVG/icon card boleh punya subtle hover animation dan harus respect reduced motion;
- AI wajib TASK + DAILYLOG dan tidak boleh menyatakan DONE tanpa verification evidence.

## Visual references

Ada **63 screenshot reference** yang telah diindex di:

- `docs/references/INDEX.md`
- `docs/specs/31_VISUAL_REFERENCE_PREFERENCE_MAP.md`

AI wajib membuka screenshot terkait sebelum mengimplementasikan surface UI tersebut.

## Demo/dev accounts

Canonical seed design ada di:

- `docs/specs/26_DEMO_DEVELOPMENT_ACCOUNTS_AND_SEED_DATA.md`
- `examples/demo/`

Demo seed **dilarang** aktif di production.

## Exam critical rules

1. server-authoritative `started_at/expires_at`;
2. answer sukses hanya setelah commit PostgreSQL;
3. `client_seq` menolak stale write;
4. correct answer tidak ada di active-exam payload;
5. attempt snapshot/version immutable;
6. finalization idempotent + lock;
7. Redis failure tidak boleh menghilangkan answer final;
8. sequential Next tidak bisa dibypass dengan DOM/API manipulation;
9. question report tidak pause timer;
10. early finish adalah explicit finalization, bukan navigation bypass.

## API response contract

```json
{
  "success": true,
  "code": "EXAM_ANSWER_SAVED",
  "message": "Jawaban tersimpan.",
  "data": {},
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T11:00:00Z"
  }
}
```

Frontend menampilkan `message`; `code` digunakan untuk branching, log, support, dan test.

## Local development

Reproducible baseline: Docker Compose/Sail-style untuk PHP/PostgreSQL/Redis. Windows developer boleh memakai Laragon untuk PHP/web runtime, **tetapi PostgreSQL dan Redis tetap wajib**; infra dependency dapat dijalankan di Docker/WSL agar parity production terjaga.

## Production initial target

```text
Internet / optional CDN-WAF
        ↓
      Nginx
        ↓
 Laravel PHP-FPM ─── PostgreSQL
        │
        ├─────────── Redis
        ├─────────── Horizon workers
        ├─────────── Reverb
        ├─────────── Cloudinary
        └─────────── Mailtrap Transactional SMTP
```

Scale-out dilakukan berdasarkan measurement; architecture tidak boleh memaksa rewrite ketika app node ditambah.

## Completion rule

Tidak ada task “selesai sebagian tetapi disebut selesai”. Jika acceptance criteria atau test yang applicable belum terpenuhi, status hanya boleh:

```text
TODO
IN_PROGRESS
PARTIAL
BLOCKED
```

`DONE` hanya setelah evidence tercatat di `DAILYLOG.md`.

## Application bootstrap

Baseline aplikasi berada langsung di root repository dan membutuhkan:

- PHP 8.3+ dengan `mbstring`, `openssl`, `pdo_pgsql`, dan `redis` (PhpRedis);
- Composer 2;
- Node.js 22+ dan npm;
- PostgreSQL serta Redis.

Untuk profil Laragon + Docker infra:

```bash
docker compose up -d postgres redis
composer install
npm ci
php artisan key:generate
php artisan migrate
npm run build
php artisan test
```

### Laragon native (Windows)

Workspace ini sudah diverifikasi dengan PHP Laragon 8.3, PostgreSQL, dan PhpRedis. Buat site Laragon dengan host `arahkarir.local`, arahkan document root ke folder `public/` repository ini, lalu aktifkan Auto SSL karena `APP_URL` dan callback Duitku lokal memakai `https://arahkarir.local`.

Untuk database baru, jalankan satu kali:

```bash
php artisan app:bootstrap-demo
npm run build
```

Database workspace saat ini sudah termigrasi dan memiliki fixture demo idempotent. Untuk fitur asynchronous/realtime pada Windows, jalankan terminal terpisah:

```bash
php artisan queue:work redis --queue=critical-mail,ranking,notifications,media,maintenance,default
php artisan reverb:start
php artisan schedule:work
```

Horizon production membutuhkan `pcntl`/`posix`, sehingga worker langsung di atas adalah jalur local Windows; konfigurasi Horizon tetap digunakan pada Linux production.

Salin `.env.example` menjadi `.env` dan ubah credential lokal bila perlu. Nilai database pada contoh adalah credential development dari `compose.yaml`, bukan credential production.

Demo seed harus tetap `DEMO_SEED_ENABLED=false` kecuali sedang mengerjakan fixture local/testing. `DemoEnvironmentGuard` selalu menolak environment production, termasuk ketika flag tidak sengaja diaktifkan.

Perintah quality gate lokal:

```bash
composer validate --strict
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
npm run build
```
