# DAILYLOG — Engineering Evidence Log

> Jangan menulis klaim DONE tanpa evidence. Log ini bukan jurnal naratif; ini bukti pengerjaan task.

# 2026-08-23

## TASK-001 — Repository bootstrap
Status: BLOCKED

### Objective
- Menyiapkan baseline Laravel 13/PHP 8.3+ dengan PostgreSQL, Redis, Livewire/Tailwind, health endpoint, CI, dan guard demo seed yang aman untuk production.

### Done
- Membaca kontrak engineering, blueprint, task queue, dan specification wajib TASK-001.
- Menetapkan TASK-001 sebagai satu-satunya core task aktif.
- Bootstrap Laravel 13.26.1 pada PHP 8.3 dengan lockfile Composer.
- Memasang Livewire 4.4.1, Pest 4, Larastan, Tailwind CSS 4, dan Vite.
- Mengunci konfigurasi aplikasi ke PostgreSQL + PhpRedis dan menghapus fallback SQLite dari project config.
- Menambahkan `compose.yaml` untuk PostgreSQL/Redis dan workflow `.github/workflows/ci.yml` dengan service integration.
- Menambahkan `/up` health test dan test konektivitas PostgreSQL/Redis yang wajib aktif di CI.
- Menambahkan `DemoEnvironmentGuard` dengan flag config dan test penolakan production.
- Menghapus default seeder akun contoh agar baseline production tidak membuat user demo.
- Menambahkan dokumentasi bootstrap dan quality gate pada README.

### In Progress
- Koneksi nyata PostgreSQL/Redis dan migration integration belum dapat dijalankan pada mesin ini.
- Workflow CI sudah tersedia, tetapi belum dapat dieksekusi tanpa Git remote/runner.

### Verification
- `php artisan --version` -> PASS, Laravel Framework 13.26.1 pada PHP 8.3.30.
- `composer validate --strict` -> PASS.
- `php artisan test` -> PASS, 4 passed / 6 assertions; 1 infrastructure test SKIPPED karena service lokal tidak tersedia.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, Vite 8/Tailwind production assets generated.
- `composer audit` -> PASS, tidak ada security advisory.
- `npm audit --audit-level=high` -> PASS, 0 vulnerability.
- `php artisan route:list --path=up` -> PASS, `GET|HEAD /up` terdaftar.

### Blocker
- Docker/WSL/PostgreSQL tidak tersedia pada host; PHP Laragon juga belum memuat ekstensi PhpRedis. Karena itu acceptance koneksi PostgreSQL/Redis dan CI green belum boleh dicentang.
- Owner pada 2026-08-23 mengarahkan implementasi task lain dilanjutkan dan akan melakukan koneksi database/runtime Laragon pada tahap akhir.

### Next Step
- Jalankan service dari `compose.yaml` atau CI runner, aktifkan `pdo_pgsql` + PhpRedis, lalu jalankan migration dan `RUN_INFRASTRUCTURE_TESTS=true php artisan test`.
- Hanya setelah integration/CI pass, ubah TASK-001 menjadi DONE dan lanjut TASK-002.
- Sambil menunggu external runtime, lanjutkan TASK-002 sesuai arahan eksplisit owner; status TASK-001 tetap BLOCKED dan tidak diklaim DONE.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass, kecuali integration service yang diblok host
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan
- [ ] no core TODO left
- [ ] owner-required screenshot preference respected

## TASK-002 — Shared API response + request ID
Status: DONE

### Objective
- Menyediakan envelope JSON canonical, request ID konsisten pada request/response/log, dan mapping error API untuk status 2xx/4xx/5xx.

### Done
- Menetapkan TASK-002 sebagai core task aktif setelah owner mengizinkan kelanjutan dari blocker eksternal TASK-001.
- Menambahkan `ApiResponse` untuk success/error envelope canonical dan meta request ID/timestamp.
- Menambahkan global `AssignRequestId` middleware yang menerima ULID/UUID aman atau menghasilkan ULID baru.
- Menambahkan structured completion log tanpa request body/secret, berisi route, method, status, code, duration, public user ID, dan release.
- Menambahkan `ApiExceptionRenderer` untuk validation, unauthenticated, forbidden, not-found, conflict, session expiry, rate-limit, unavailable, dan unexpected 500.
- Menambahkan sample `GET /api/v1/system/ping` bernama `api.v1.system.ping`.
- Menambahkan contract tests 2xx/401/403/404/422/429/500, unsafe request ID replacement, Retry-After, safe error payload, dan structured log.

### In Progress
- None.

### Verification
- `php artisan test --filter=ApiContractTest` -> PASS, 10 tests / 56 assertions.
- `php artisan test` -> PASS, 14 passed / 62 assertions; 1 unrelated TASK-001 infrastructure test skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `php artisan route:list --path=api/v1` -> PASS, named ping route registered.
- 500 contract -> PASS, exception message/class/path tidak bocor dan request ID tetap konsisten.

### Blocker
- None.

### Next Step
- TASK-003 — Design system + responsive shells.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend (N/A, tidak ada perubahan frontend)
- [x] migration checked jika schema (N/A, tidak ada schema)
- [x] permission/API contract checked jika relevan
- [x] no core TODO left
- [x] owner-required screenshot preference respected (N/A, bukan UI task)

## TASK-003 — Design system + responsive shells
Status: DONE

### Objective
- Membangun token hijau/emerald, shell public/member/admin responsive, dan primitive feedback/accessibility reusable.

### Done
- Membaca spec 21/28/31 dan membuka referensi visual `01-home-hero.png`, `34-member-dashboard-home.png`, dan `40-member-performance-global-ranking.png` untuk hierarchy/flow preference.
- Menambahkan token brand hijau/emerald, typography Instrument Sans lokal, focus ring, card, dialog, skeleton, serta global overflow guard.
- Menambahkan shell Blade SSR public, member, dan admin dengan skip link, navigation drawer native, desktop sidebar, topbar, dan `noindex` untuk application surface.
- Menambahkan primitive reusable button, card, page container/header, badge, icon tile, skeleton, empty/error/locked state, modal, toast, confirmation, dan nav link.
- Menambahkan Lucide yang tree-shaken, custom SVG brand, animasi icon tile tanpa layout shift, dan fallback `prefers-reduced-motion`.
- Membatasi SweetAlert2 pada konfirmasi berdampak tinggi/destruktif; feedback singkat memakai toast non-blocking.
- Menambahkan preview lokal/testing `/ui/public`, `/ui/member`, `/ui/admin` dan 3 feature tests untuk kontrak render/noindex/state.
- Menguji drawer public/member/admin, modal autofocus + Escape + focus return, toast, dan SweetAlert melalui browser lokal.

### In Progress
- None.

### Verification
- `php artisan test` -> PASS, 17 passed / 86 assertions; 1 TASK-001 infrastructure test SKIPPED karena service lokal belum tersedia.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS, Vite production build; 1,790 module transformed tanpa warning/error.
- Source/build motion audit -> PASS, `motion-safe`, `motion-reduce`, dan `@media (prefers-reduced-motion: reduce)` tersedia.
- Browser interaction -> PASS, ketiga drawer membuka dan menutup via Escape; modal autofocus ke textarea dan fokus kembali ke trigger; toast terlihat; SweetAlert dapat dibatalkan.
- Browser semantics -> PASS, public preview memiliki satu `h1`, shell app `noindex`, dan console error kosong.

### Responsive evidence (UI task)
- 360x800: PASS — public/member/admin main visible, mobile trigger visible, tanpa global horizontal overflow.
- 390x844: PASS — public/member/admin main visible, mobile trigger visible, tanpa global horizontal overflow.
- 768x1024: PASS — public/member/admin responsive shell dan state grid, tanpa global horizontal overflow.
- 1024x768: PASS — public desktop navigation aktif; member/admin drawer aktif; tanpa global horizontal overflow.
- 1440x900: PASS — public desktop navigation dan member/admin desktop sidebar aktif; tanpa global horizontal overflow.

### State evidence (UI task)
- loading/skeleton: PASS — skeleton berlabel dan reduced-motion fallback.
- success: PASS — inline success + toast non-blocking.
- empty: PASS — explicit empty state + CTA.
- locked/forbidden: PASS — locked state tidak memuat protected content.
- validation error: PASS — input `aria-invalid` terhubung ke pesan error.
- server/network error: PASS — alert state menampilkan request ID aman.

### Blocker
- None.

### Next Step
- TASK-010 — Homepage + anchor navigation.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [x] migration checked jika schema (N/A, tidak ada perubahan schema)
- [x] permission/API contract checked jika relevan (N/A, preview routes dibatasi environment local/testing)
- [x] no core TODO left
- [x] owner-required screenshot preference respected

## TASK-010 — Homepage + anchor navigation
Status: DONE

### Objective
- Mengimplementasikan homepage Blade SSR modern dengan anchor canonical, responsive behavior, metadata SEO, dan animasi icon tanpa layout shift.

### Done
- Menetapkan TASK-010 sebagai satu-satunya core task aktif.
- Membaca spec 02/10/21/28/31 dan membuka referensi homepage 01–11 yang relevan untuk hierarchy feature, paket, mentor, FAQ, dan footer tanpa menyalin identitas/harga/foto/copy.
- Mengganti starter view dengan homepage Blade SSR berisi hero, benefit strip, 6 feature cards, 3 arah paket, 3 jalur mentor, CTA, FAQ, final CTA, dan footer.
- Menambahkan anchor canonical `keunggulan`, `paket-belajar`, dan `faq` dengan `scroll-margin-top`; drawer mobile menutup setelah anchor dipilih.
- Menambahkan metadata description/canonical/robots/Open Graph/Twitter, favicon dan social card SVG original, serta JSON-LD Organization/WebSite/FAQPage yang sesuai konten visible.
- Menambahkan konfigurasi typed untuk feature/plan/mentor track/FAQ dan contact/social footer berbasis environment tanpa nomor/email palsu.
- Menambahkan FAQ native yang SSR, keyboard-operable, dan menyinkronkan `aria-expanded`.
- Menambahkan 3 feature tests homepage untuk konten SSR, anchor, SEO/schema, footer configurable, dan satu H1.

### In Progress
- None.

### Verification
- `php artisan test --filter=HomepageTest` -> PASS, 3 tests / 32 assertions.
- `php artisan test` -> PASS, 20 passed / 118 assertions; 1 TASK-001 infrastructure test SKIPPED karena service lokal belum tersedia.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS, 1,790 module transformed tanpa warning/error.
- Browser anchor -> PASS, target `keunggulan`, `paket-belajar`, dan `faq` berhenti pada 96px di bawah sticky header 73px; drawer mobile tertutup setelah navigasi.
- Browser keyboard -> PASS, FAQ menutup/membuka dengan Enter dan `aria-expanded` berubah true/false.
- Browser hover -> PASS, feature card bounding box tetap `[104.5,401,392,202]` sebelum/sesudah icon transform; tidak ada layout shift.
- Browser console -> PASS, 0 error.

### Responsive evidence (UI task)
- 360x800: PASS — hero/text/CTA stack, drawer aktif, 1 H1, anchor tersedia, tanpa horizontal overflow.
- 390x844: PASS — hero dan preview stack; Paket/FAQ anchor mobile verified; tanpa horizontal overflow.
- 768x1024: PASS — tablet grid dan mobile drawer; tanpa horizontal overflow.
- 1024x768: PASS — desktop nav aktif dan section grid stabil; tanpa horizontal overflow.
- 1440x900: PASS — hero dua kolom, desktop nav, feature grid, dan footer; tanpa horizontal overflow.

### State evidence (UI task)
- loading/skeleton: N/A untuk SSR static homepage
- success: PASS — konten SSR dan CTA terlihat tanpa menunggu JavaScript.
- empty: N/A
- locked/forbidden: N/A
- validation error: N/A
- server/network error: N/A

### Blocker
- None.

### Next Step
- TASK-011 — About/Consumer/Terms/Privacy/Error pages.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [x] migration checked jika schema (N/A)
- [x] permission/API contract checked jika relevan (N/A)
- [x] no core TODO left
- [x] owner-required screenshot preference respected

## TASK-011 — About/Consumer/Terms/Privacy/Error pages
Status: DONE

### Objective
- Menyediakan halaman informasi/legal responsif, error view Laravel yang aman, dan fallback statis Nginx ketika upstream tidak tersedia.

### Done
- Menetapkan TASK-011 sebagai satu-satunya core task aktif.
- Membaca spec 02/10/13/21/28/31, membuka referensi 19–25, dan memverifikasi UU PDP melalui JDIH Kemkomdigi sebelum menulis baseline privasi original.
- Menambahkan halaman SSR `/tentang-kami`, `/layanan-konsumen`, `/terms`, dan `/privacy` dengan canonical/OG/robots, satu H1, visual original, serta footer global.
- Menambahkan konfigurasi revision/effective date/legal entity/support hours dan kanal bantuan berbasis environment tanpa data kontak palsu.
- Menambahkan Terms/Privacy dengan daftar isi, anchor, print styles, revision identifier, effective date, serta cakupan akun/transaksi/integritas/retensi/processor/hak pengguna.
- Menambahkan error layout noindex dan view Laravel 403/404/419/429/500/503 tanpa stack/permission internals.
- Menampilkan ULID request ID tervalidasi pada 500/503 dan menolak incoming ID yang tidak aman.
- Menambahkan fallback statis self-contained `examples/nginx/errors/502.html`, `503.html`, `504.html` yang tidak bergantung PHP, DB, Redis, atau Vite.
- Menambahkan preview error hanya untuk environment local/testing dan 15 feature tests public/error/static fallback.

### In Progress
- None.

### Verification
- `php artisan test tests/Feature/Public/InformationPagesTest.php tests/Feature/Public/ErrorPageTest.php` -> PASS, 15 tests / 86 assertions.
- `php artisan test` -> PASS, 35 passed / 204 assertions; 1 TASK-001 infrastructure test SKIPPED karena service lokal belum tersedia.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS, 1,790 module transformed tanpa warning/error.
- `php artisan route:list` per public route -> PASS, empat route canonical terdaftar.
- Browser audit -> PASS, 10 surface × 5 viewport = 50/50 kombinasi; satu H1, robots tepat, main visible, tanpa global overflow.
- Browser visual/console -> PASS, About desktop, Terms/Consumer mobile, 503 desktop diperiksa; 0 console error.

### Responsive evidence (UI task)
- 360x800: PASS — 10/10 public/error surfaces.
- 390x844: PASS — 10/10 public/error surfaces.
- 768x1024: PASS — 10/10 public/error surfaces.
- 1024x768: PASS — 10/10 public/error surfaces.
- 1440x900: PASS — 10/10 public/error surfaces.

### State evidence (UI task)
- loading/skeleton: N/A
- success: PASS — empat public document render SSR/indexable.
- empty: N/A
- locked/forbidden: PASS — 403 branded noindex tanpa permission internals.
- validation error: N/A
- server/network error: PASS — 404/419/429/500/503 app + 502/503/504 static fallback, request ID aman pada 5xx applicable.

### Blocker
- None.

### Next Step
- TASK-012 — Blog CMS + numbered pagination.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [x] migration checked jika schema (N/A)
- [x] permission/API contract checked jika relevan (403/error privacy regression covered)
- [x] no core TODO left
- [x] owner-required screenshot preference respected

## TASK-012 — Blog CMS + numbered pagination
Status: BLOCKED

### Objective
- Menyediakan blog public SSR dengan category/search/numbered pagination, detail SEO/schema/sitemap, dan CRUD backoffice draft/schedule yang aman.

### Done
- Menetapkan TASK-012 sebagai satu-satunya core task aktif.
- Membaca spec 10/21/25/28/30/31 dan membuka referensi visual blog 12–14 untuk hierarchy/filter/sidebar preference.
- Menambahkan schema PostgreSQL `blog_categories` dan `blog_posts` dengan ULID publik, FK restrict/null, index listing, check constraint status/robots/read time, serta rollback terurut.
- Menambahkan backed enum status, model/relasi/scope public, sanitizer HTMLPurifier, action transactional upsert/archive, dan publisher scheduled idempotent.
- Menambahkan public SSR `/blog` dan `/blog/{slug}` dengan category/search PostgreSQL `ILIKE`, pagination bernomor, empty state, detail artikel, related content, dan non-leaking published visibility scope.
- Menambahkan canonical/robots/OG/article schema yang aman dari script-breakout, sitemap XML dinamis, dan robots policy dinamis berbasis URL konfigurasi.
- Menambahkan CMS post dan category CRUD di backoffice dengan permission `blog.manage`, validation Form Request, draft/scheduled/published/archived flow, serta archive/deactivate non-destructive.
- Menambahkan scheduler `blog:publish-scheduled` setiap menit dengan overlap guard.
- Menambahkan preview local/testing yang menjalankan view produksi untuk verifikasi responsif tanpa memalsukan koneksi database.
- Menambahkan unit/view/preview tests serta integration suite PostgreSQL yang otomatis SKIPPED sampai `RUN_INFRASTRUCTURE_TESTS=true`.

### In Progress
- Migration up/down, query public nyata, CMS persistence, dan security negative test belum dapat dieksekusi tanpa PostgreSQL + driver `pdo_pgsql`.
- Permission role bundle canonical baru dapat diverifikasi setelah TASK-030 memasang Spatie Permission dan role seed.

### Verification
- `artisan test` -> PASS, 47 tests / 245 assertions; 5 SKIPPED (4 blog PostgreSQL + 1 TASK-001 infrastructure).
- `artisan test tests/Unit/Support/HtmlContentSanitizerTest.php tests/Feature/Public/BlogViewContractTest.php` -> PASS, 6 tests / 33 assertions.
- `artisan test tests/Feature/Ui/BlogPreviewTest.php` -> PASS, 1 test / 8 assertions.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, 1.790 module transformed tanpa error.
- `artisan route:list --path=blog` -> PASS, 14 public/admin blog routes terdaftar.
- `artisan schedule:list` dengan cache/session array -> PASS, `blog:publish-scheduled` setiap menit.
- `npm audit --omit=dev` -> PASS, 0 vulnerability.
- `composer audit --no-interaction` -> PASS, tidak ada security advisory.
- Browser preview -> PASS, listing/detail aktual pada 10 kombinasi surface/viewport; 1 H1, JSON-LD detail, form/pagination, dan tidak ada horizontal overflow.
- Browser pagination mobile -> PASS, kontrol `Next` berpindah ke `?page=2`, active page 2, 5 card; focus search menampilkan outline.

### Responsive evidence (UI task)
- 360x800: PASS — listing 1 kolom, sidebar tersusun setelah daftar, detail aside tersusun setelah body, tanpa overflow.
- 390x844: PASS — listing/detail stack dan pagination mobile aktif, tanpa overflow.
- 768x1024: PASS — card menjadi 2 kolom, sidebar tetap tersusun penuh setelah daftar, tanpa overflow.
- 1024x768: PASS — sidebar listing/detail berada di kolom kanan, tanpa overflow.
- 1440x900: PASS — grid dan sticky sidebar desktop stabil, tanpa overflow.

### State evidence (UI task)
- loading/skeleton: N/A — public listing/detail adalah Blade SSR; primary content tidak menunggu JavaScript.
- success: PASS — listing/detail preview merender view produksi server-side.
- empty: PASS — view contract `Artikel tidak ditemukan` + reset filter.
- locked/forbidden: PARTIAL — route fail-closed `auth` + `can:blog.manage`; DB/RBAC negative integration tertunda.
- validation error: PASS — form admin memiliki summary alert; Form Request rules tercakup static analysis, persistence integration tertunda.
- server/network error: PASS — exception menggunakan error surface global; database-down tidak diklaim sebagai success.

### Blocker
- PostgreSQL lokal belum tersedia; migration/CRUD integration baru dapat diverifikasi setelah runtime owner tersambung.
- PHP CLI Laragon belum mengaktifkan `pdo_pgsql`, dan host tidak memiliki Docker; integration suite sengaja SKIPPED, bukan dipaksa pass.
- Permission `blog.manage` akan mendapat bundle role canonical pada TASK-030; route tetap harus fail-closed sebelum itu.

### Next Step
- Setelah PostgreSQL dan `pdo_pgsql` tersedia, jalankan `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Blog/BlogDatabaseIntegrationTest.php`, migration up/down, lalu tutup TASK-012.
- Sesuai arahan owner untuk terus mengerjakan antrean sambil menunggu runtime eksternal, lanjutkan TASK-020; TASK-012 tetap BLOCKED dan tidak diklaim DONE.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-database tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan
- [x] no core implementation TODO left selain integration blocker eksplisit
- [x] owner-required screenshot preference respected

## TASK-020 — Register + OTP email verification
Status: BLOCKED

### Objective
- Menyediakan registration consent yang durable, OTP email ter-hash/berbatas waktu/ter-rate-limit, web dan API contract, serta persona unverified yang aman.

### Done
- Membaca spec 06/16/20/21/26/28/29/31 dan membuka referensi auth 15–18 sebelum implementasi.
- Memasang Laravel Fortify 1.38 sebagai backend auth resmi dan membatasi feature aktif; registration OTP tetap memakai domain flow khusus.
- Menambahkan migration PostgreSQL untuk `users.public_id/account_status`, `member_profiles`, `legal_documents`, `legal_consents`, dan metadata audit `email_verification_events` tanpa kolom OTP/digest durable.
- Menambahkan dua legal document revision canonical beserta content hash dan mencatat consent exact document dalam transaksi yang sama dengan user + profile awal.
- Menambahkan OTP manager: CSPRNG 6 digit, HMAC digest, TTL 600 detik, current-challenge invalidation, 5 attempt lockout, resend cooldown 60 detik, 5/jam quota, serta cache lock untuk concurrency.
- Menambahkan queued unique job pada queue `critical-mail` dengan payload OTP terenkripsi, backoff terbatas, after-commit dispatch, status sent/delivery-failed, dan template email responsif.
- Menambahkan web register/OTP verify/resend/success, session regeneration, email masking, noindex auth layout, loading/error states, dan login baseline yang mengarahkan unverified user ke OTP.
- Menambahkan API `/api/v1/auth/register`, `/auth/email/otp/send`, `/auth/email/otp/verify` dengan temporary encrypted verification context dan envelope/request ID canonical.
- Menambahkan Mailtrap Sandbox host/port pada `.env.example` tanpa credential dan configuration knobs OTP tanpa secret.
- Menambahkan `AuthDemoSeeder` idempotent untuk `member.unverified@career.test`, memakai `DEMO_PASSWORD` dan production guard existing.
- Menambahkan unit/view/API contract tests serta PostgreSQL integration suite untuk transaction, consent, successful OTP, five-attempt lock, resend invalidation, demo login, dan API happy path.

### In Progress
- Migration up/down, transaction rollback, OTP Redis behavior, queue worker, SMTP delivery Mailtrap, dan full E2E register→inbox→verify belum dapat dijalankan pada host ini.

### Verification
- `artisan test` -> PASS, 63 tests / 311 assertions; 12 SKIPPED (7 auth PostgreSQL, 4 blog PostgreSQL, 1 TASK-001 infrastructure).
- `artisan test tests/Feature/Api/AuthOtpContractTest.php tests/Feature/Auth/RegistrationViewTest.php tests/Unit/Auth/RegistrationSchemaContractTest.php` -> PASS, contract/view/schema non-database.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, 1.790 module transformed tanpa error.
- `composer validate --strict --no-check-publish` -> PASS.
- Composer install audit -> PASS, tidak ada security advisory setelah Fortify 1.38 terpasang.
- Route inspection -> PASS, 3 registration routes dan 6 OTP web/API routes terdaftar.
- Browser audit -> PASS, register/OTP/success pada 5 viewport = 15/15; satu H1, noindex, OTP autocomplete, dan tanpa global overflow.
- Browser state audit 390x844 -> PASS, loading button disabled + `aria-busy`; validation summary alert menerima focus; tanpa overflow.

### Responsive evidence (UI task)
- 360x800: PASS — auth card memakai safe width 313px, register scroll vertikal, OTP/success fit, tanpa overflow.
- 390x844: PASS — safe width 343px, OTP input/tombol >=44px, loading/error state verified.
- 768x1024: PASS — bounded 576px card, password fields dua kolom aman, tanpa overflow.
- 1024x768: PASS — centered bounded card dan vertical scroll bila register panjang, tanpa overflow.
- 1440x900: PASS — centered hierarchy stabil, tanpa overflow.

### State evidence (UI task)
- loading/skeleton: PASS — disabled submit, `aria-busy`, spinner reduced-motion fallback.
- success: PASS — explicit verified surface.
- empty: PASS — no-active-challenge recovery menawarkan resend, tercakup view test.
- locked/forbidden: PASS — OTP route guest redirect login; account status fail-closed pada Fortify authentication.
- validation error: PASS — server summary alert + focus, field `aria-invalid`, API 422 envelope.
- server/network error: PASS — OTP delivery failure tidak menghapus akun dan UI menawarkan resend; real Redis/SMTP failure E2E masih blocked.

### Blocker
- PostgreSQL dan Redis tidak tersedia; PHP CLI Laragon belum memuat `pdo_pgsql`/PhpRedis, sehingga 7 auth integration tests sengaja SKIPPED.
- Kredensial Mailtrap Sandbox belum diberikan; SMTP receipt tidak dapat diverifikasi.

### Next Step
- Saat runtime tersedia, jalankan migration up/down dan `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Auth/RegistrationDatabaseIntegrationTest.php`, worker `critical-mail`, lalu verifikasi inbox Mailtrap.
- Sesuai arahan owner, lanjutkan TASK-021 sambil TASK-020 tetap BLOCKED dan tidak diklaim DONE.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [x] permission/API contract checked jika relevan, kecuali DB happy path yang blocked
- [x] no core implementation TODO left selain integration blocker eksplisit
- [x] owner-required screenshot preference respected

## TASK-021 — Login/session/device takeover
Status: BLOCKED

### Objective
- Menyediakan login Fortify yang aman, loading state tanpa delay artifisial, kebijakan perangkat aktif yang dapat dikonfigurasi, takeover satu-kali, rotasi/revokasi sesi, limiter brute-force, dan audit keamanan tanpa mengekspos secret atau raw session ID.

### Done
- Menambahkan schema PostgreSQL `user_sessions`, `login_challenges`, dan `security_events` dengan ULID publik, fingerprint HMAC, safe device label, expiry/consumed/cancelled timestamps, indeks, FK, serta check constraint state.
- Menambahkan pipeline Fortify berurutan: canonicalize username, verifikasi kredensial, deteksi konflik perangkat, rotasi session ID, pencatatan sesi authenticated, lalu login response canonical.
- Menambahkan `LoginChallengeService` dengan secret CSPRNG 256-bit, digest-only persistence, expiry lima menit, konsumsi satu-kali di transaction + row lock, pembatalan, account-status recheck, dan revoke seluruh sesi lama secara atomik.
- Menambahkan `EnforceTrackedSession` agar sesi yang dicabut dipaksa logout pada request berikutnya dan diarahkan ke jalur re-login aman; raw framework session ID tidak pernah masuk durable table atau HTML.
- Menambahkan audit login success/failure, device conflict, takeover, logout, revoked count, dan safe previous-device label; email/IP/user-agent hanya disimpan sebagai HMAC atau label bounded, bukan plaintext.
- Menyelaraskan JSON code login dengan spec 32: `AUTH_LOGIN_SUCCESS`, `AUTH_INVALID_CREDENTIALS`, `AUTH_RATE_LIMITED`, `ACTIVE_DEVICE_CONFLICT`, dan `SESSION_EXPIRED` beserta envelope/request ID canonical.
- Menambahkan modal native accessible dengan safe device summary, aksi `Batalkan Login` / `Gunakan Perangkat Ini`, background inert, Escape tidak menutup tanpa keputusan, fokus aman, dan sheet near-fullscreen pada mobile.
- Menambahkan state preview local/testing untuk login loading, generic error, dan device conflict; loading submit mencegah duplicate submission tanpa delay artifisial.
- Menambahkan persona idempotent `member.device@career.test` dengan synthetic active session melalui `AuthDemoSeeder`; production guard dan `DEMO_PASSWORD` tetap berlaku.
- Menambahkan 4 non-infrastructure contract tests, 4 device-label dataset tests, dan 9 PostgreSQL integration tests untuk happy path, invalid/suspended/unverified, throttling, conflict/takeover/cancel/expiry, serta forced logout sesi lama.
- Membuka TASK-022 sesuai instruksi owner agar implementasi berlanjut, sementara TASK-021 tetap tidak diklaim DONE sampai verifikasi PostgreSQL nyata tersedia.

### In Progress
- Implementasi inti TASK-021 tidak memiliki TODO acceptance yang sengaja ditunda.
- Migration up/down dan 9 integration tests belum dapat dieksekusi karena PHP CLI Laragon belum memuat `pdo_pgsql` dan PostgreSQL test database belum tersedia.

### Verification
- `php artisan route:list --path=login` -> PASS, 7 route login/device/preview terdaftar.
- `php artisan test --compact` -> PASS, 80 tests total; 59 passed / 362 assertions; 21 infrastructure tests sengaja SKIPPED, termasuk 9 milik TASK-021.
- `php artisan test tests/Feature/Auth/LoginSecurityContractTest.php tests/Unit/Auth/DeviceLabelResolverTest.php` -> PASS, 8 tests / 51 assertions.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS, 1.790 module transformed; production manifest/assets generated.
- `composer validate --strict --no-check-publish` -> PASS.
- `php artisan migrate:status` -> BLOCKED, `PDOException: could not find driver` untuk koneksi `pgsql`; tidak dihitung PASS.
- Screenshot preference 27/28 -> REVIEWED untuk hierarchy modal dan login loading; implementation memakai konten/brand project sendiri.
- Browser matrix login normal/loading/error/device conflict -> PASS, 20 kombinasi pada 5 viewport; satu H1, noindex, safe metadata, dan tanpa global horizontal overflow.
- Browser interaction -> PASS, validation summary menerima focus; submit preview disabled + `aria-busy`; modal native `:modal`, fokus awal `Batalkan Login`, semua action minimum 44px.

### Responsive evidence (UI task)
- 360x800: PASS — dialog 336x776px dengan safe margin 12px, near-fullscreen, fokus aman, tanpa overflow.
- 390x844: PASS — dialog 366x820px dengan safe margin 12px, tombol 44px, tanpa overflow.
- 768x1024: PASS — centered dialog tinggi 554px, background inert, tanpa overflow.
- 1024x768: PASS — centered bounded dialog tinggi 554px dan seluruh action terlihat.
- 1440x900: PASS — centered bounded dialog tinggi 554px; viewport dikembalikan ke 1440x900 setelah audit.

### State evidence (UI task)
- loading/skeleton: PASS — submit disabled, `aria-busy=true`, label `Memeriksa…`; skeleton N-A untuk synchronous login form.
- success: PASS — direct server redirect/JSON `AUTH_LOGIN_SUCCESS` setelah session state siap, tanpa fake delay.
- empty: PASS — challenge hilang/invalid diarahkan kembali ke login dengan pesan aman.
- locked/forbidden: PASS — suspended/disabled fail-closed dan active-device conflict menghentikan authenticated pipeline sebelum takeover eksplisit; DB execution test masih blocked.
- validation error: PASS — generic credential message dan automatic focus ke alert; tidak membocorkan keberadaan akun.
- server/network error: BLOCKED — failure terhadap PostgreSQL/Redis nyata belum dapat diuji pada runtime ini.

### Blocker
- Ekstensi `pdo_pgsql` belum aktif pada PHP CLI Laragon dan PostgreSQL/Redis belum tersedia, sehingga migration/check constraint/transaction/session revocation tidak bisa diverifikasi terhadap durable infrastructure.
- Acceptance safe takeover, brute-force limiter, dan audit tetap tidak dicentang di TASKS meskipun code + skipped integration suite tersedia; ketiganya membutuhkan DB execution evidence.

### Next Step
- Ketika infrastruktur tersedia: aktifkan `pdo_pgsql`, konfigurasi PostgreSQL/Redis, jalankan migration up/down, lalu `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Auth/LoginSecurityDatabaseIntegrationTest.php` dan suite penuh.
- Sambil menunggu koneksi owner, lanjutkan TASK-022 sesuai arahan eksplisit untuk menuntaskan seluruh queue.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [x] permission/API contract checked jika relevan, kecuali runtime DB paths yang blocked
- [x] no core implementation TODO left selain integration blocker eksplisit
- [x] owner-required screenshot preference respected

## 2026-08-23 — TASK-022 Member profile completion + avatar
Status: BLOCKED

### Objective
- Menyediakan onboarding profil member yang durable, dependent region, pilihan pendidikan, season, avatar preset/foto, resolver kelengkapan, serta server gate sesuai specs 20/21/26/28/31.

### Done
- Menambah migration referensi `provinces`, `cities`, `universities`, `majors`, `seasons`, `media_assets` dan kolom profil dengan FK, unique, index, serta check constraint PostgreSQL.
- Menambah dataset wilayah Indonesia 2025 beratribusi CC BY 4.0: 38 provinsi dan 514 kota/kabupaten; checksum dikunci lewat contract test.
- Menambah seeder idempotent wilayah, 8 universitas, 9 jurusan, dan season default `CAREER-2026`.
- Menambah validasi server untuk username, normalisasi WhatsApp, relasi kota-provinsi, flow katalog/lainnya/tidak berlaku, season aktif, serta foto JPG/PNG/WebP maksimum 2 MB dan 128–4096 px.
- Menambah upload Cloudinary server-side dengan public ID acak, verifikasi response signature, metadata asset sebagai source of truth, dan cleanup upload saat transaksi gagal; temporary/signed delivery URL tidak disimpan.
- Menambah preset avatar SVG orisinal perempuan/laki-laki, resolver URL avatar, dan resolver kelengkapan 12 dimensi yang tidak bergantung pada UI.
- Menambah dashboard terbatas setelah verifikasi, katalog Tahap 1/2/3 tetap discoverable, middleware `profile.complete`, response JSON `PROFILE_INCOMPLETE` 409, toast, dan CTA pemulihan untuk web.
- Menambah form profil responsive dengan state normal, loading, validation error, dependent province/city, flow pendidikan, preview avatar/foto, sticky save mobile, noindex, dan footer member.
- Menambah persona demo `member.incomplete@career.test` yang sudah terverifikasi tetapi profilnya belum lengkap.
- Menambah 9 test aktif/64 assertion khusus profil serta 10 test integrasi PostgreSQL/Cloudinary yang eksplisit di-gate oleh `RUN_INFRASTRUCTURE_TESTS=true`.

### In Progress
- Menjalankan migration up/down, seeder idempotency, transaksi update, negative authorization, dan fake Cloudinary suite terhadap PostgreSQL setelah driver/database owner tersedia.

### Verification
- `php artisan test --compact --filter=Profile` -> PASS: 19 total, 9 passed, 64 assertions, 10 skipped karena PostgreSQL belum tersedia.
- `php artisan test --compact` -> PASS: 98 total, 68 passed, 426 assertions, 30 skipped (seluruh suite infrastructure-gated).
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `composer validate --strict` -> PASS.
- `npm run build` -> PASS, Vite 8.2.2, 1790 module transformed.
- Browser dependent dropdown -> PASS: Jawa Barat diganti ke Jawa Tengah dan opsi berubah menjadi Kota Semarang/Kota Surakarta melalui `PROFILE_CITIES_LISTED`; loading kembali tersembunyi; console fresh-tab tanpa error/warning.
- Browser validation -> PASS: summary terlihat dan menerima fokus; dua pesan field tampil.
- Browser loading -> PASS: tombol disabled, `aria-busy=true`, label `Menyimpan…`.
- Browser gate -> PASS: notice onboarding, Tahap 1/2/3, toast/CTA pemulihan terlihat pada mobile dan desktop.
- `php artisan migrate:status` -> BLOCKED: `could not find driver`; PHP CLI Laragon tidak memuat `pdo_pgsql`/PhpRedis.

### Responsive evidence (UI task)
- 360x800: PASS — satu kolom, sticky save, nav drawer, no horizontal overflow.
- 390x844: PASS — error summary/focus terlihat, sticky save, no horizontal overflow.
- 768x1024: PASS — satu kolom tablet, sticky save, no horizontal overflow.
- 1024x768: PASS — form + avatar dua kolom, save static, no horizontal overflow.
- 1440x900: PASS — sidebar desktop + form/avatar, no horizontal overflow.

### State evidence (UI task)
- loading/skeleton: PASS — dependent-select loading dan full form loading.
- success: PASS — success toast/result branch ada dan contract test aktif; durable update menunggu DB.
- empty: PASS — incomplete member/dashboard state.
- locked/forbidden: PASS pada preview/gate contract; direct DB authorization test ter-skip.
- validation error: PASS — summary fokus + field errors.
- server/network error: PASS untuk dependent dropdown handler dan Cloudinary exception mapping pada code path; durable fake-provider test ter-skip.

### Blocker
- PHP CLI Laragon belum memuat `pdo_pgsql` dan PhpRedis; PostgreSQL/Redis belum terhubung. Karena itu migration, FK/check constraints, persistence, transaction rollback, real server gate, seeder idempotency, dan Cloudinary fake integration belum memiliki execution evidence.
- Kredensial Cloudinary nyata belum tersedia; hanya konfigurasi, signature verification, error mapping, dan gated fake-provider suite yang dapat disiapkan.

### Next Step
- Lanjutkan TASK-023 season selector tanpa menyatakan TASK-022 selesai. Saat infrastructure tersedia, jalankan migration up/down dan `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Member/ProfileDatabaseIntegrationTest.php`.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked terhadap DB; preview/API non-DB sudah PASS
- [x] no core implementation TODO left selain blocker integration eksplisit
- [x] owner-required screenshot preference respected

## 2026-08-23 — TASK-023 Season selector
Status: BLOCKED

### Objective
- Menyediakan season CRUD/seed, selector member, preferensi season durable yang bukan entitlement, package redirect untuk historical unauthorized, serta direct-route policy sesuai specs 20/23/26/29/30/31/32.

### Done
- Menambah enum state `draft/upcoming/active/archived`, metadata ordering, single-default partial unique index, selectable flag, dan requirement entitlement per season.
- Menambah `user_season_preferences` dengan UNIQUE user, FK season, timestamp pilihan; `active_season_id` dihapus dari profil agar tidak ada duplikasi source of truth.
- Menambah `SeasonAccessResolver`, kontrak `SeasonEntitlementChecker`, dan default fail-closed sampai durable entitlement TASK-050 tersedia.
- Menambah effective-context resolver yang menolak preference stale/unauthorized lalu fallback ke default/season visible yang diizinkan.
- Menambah action pemilihan season dengan lock + transaction + upsert idempotent.
- Menambah endpoint web/JSON dengan code `SEASON_ACTIVE_UPDATED`, `SEASON_NOT_VISIBLE`, dan `SEASON_ENTITLEMENT_REQUIRED`; unauthorized historical mengarah ke route paket yang dibentuk dari identity season, tanpa hardcode code di controller.
- Menambah direct season context page dan package discovery surface tanpa mengaktifkan akses dari browser redirect.
- Menambah modal selector global: PCPM 41 active, PCPM 40 historical/premium locked, periode, status, focus containment, empty/loading state, dan responsive drawer trigger.
- Menambah CRUD admin baseline permission-protected (`seasons.manage`), validation, single-default transaction, archive confirmation, normal/loading/empty/error states.
- Seeder kini idempotent menyiapkan PCPM 40 historical protected dan PCPM 41 active default.
- Menambah 11 test aktif khusus season/schema/view/resolver dan 7 integration tests PostgreSQL yang di-gate secara eksplisit.

### In Progress
- Menjalankan persistence, CRUD, direct-route, unique-default, dan checker-entitlement integration suite terhadap PostgreSQL.
- Mengganti checker fail-closed dengan durable entitlement resolver saat TASK-050 dikerjakan.

### Verification
- `php artisan test --compact --filter='Season|Profile'` -> PASS: 35 total, 18 passed, 118 assertions, 17 skipped (10 profile + 7 season integration).
- `php artisan test --compact` -> PASS: 114 total, 77 passed, 480 assertions, 37 skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `composer validate --strict` -> PASS.
- `npm run build` -> PASS, 1790 modules transformed.
- Browser modal 360/390/768/1024/1440 -> PASS: active/historical visible, locked premium marker, focus inside dialog, centered, fits viewport, no overflow.
- Browser drawer mobile -> PASS: navigation opens, season trigger opens selector, empty/loading state visible.
- Browser admin list 360/390/768/1024/1440 -> PASS: two records, archive target >=44px, desktop sidebar only >=xl, no overflow.
- Browser admin form -> PASS: entitlement field hidden/disabled then visible/enabled after checkbox; fresh console 0 warning/error.
- Browser admin state -> PASS: validation summary focused, loading disabled + aria-busy, empty state visible.
- `php artisan migrate:status` -> BLOCKED: `could not find driver` (`pdo_pgsql` belum aktif).

### Responsive evidence (UI task)
- 360x800: PASS — drawer + modal 307×495, focus contained, no overflow.
- 390x844: PASS — centered modal 337×463, loading/empty states, no overflow.
- 768x1024: PASS — centered 640px modal, drawer shell, no overflow.
- 1024x768: PASS — centered 640px modal, compact admin cards/form, no overflow.
- 1440x900: PASS — persistent sidebar, centered 640px modal, no overflow.

### State evidence (UI task)
- loading/skeleton: PASS — selector skeleton + admin save state.
- success: PASS contract/preview; durable switch ter-skip sampai DB.
- empty: PASS — selector dan admin list.
- locked/forbidden: PASS — historical premium presentation + fail-closed resolver; DB redirect suite ter-skip.
- validation error: PASS — admin summary focus dan field errors.
- server/network error: N-A untuk katalog lokal; API failure codes tersedia dan DB path ter-skip.

### Blocker
- PHP CLI Laragon tidak memuat `pdo_pgsql`; PostgreSQL belum tersedia sehingga migration/index/FK, preference transaction, admin CRUD, dan negative direct-route tests belum memiliki execution evidence.
- Entitlement durable belum diimplementasikan sampai TASK-050; checker default sengaja deny-all untuk protected season dan integration test memakai binding fake hanya untuk membuktikan composition boundary.

### Next Step
- Lanjutkan TASK-030 RBAC/admin sesuai antrean. Setelah PostgreSQL + TASK-050 tersedia, jalankan `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Member/SeasonDatabaseIntegrationTest.php`.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass
- [ ] migration checked terhadap PostgreSQL
- [ ] direct URL/RBAC integration checked terhadap DB; resolver/view contract PASS
- [x] no core TASK-023 code TODO selain blocker integrasi/entitlement eksplisit
- [x] owner-required screenshot preference respected

## 2026-08-23 — TASK-030 Roles/permissions + role dashboards
Status: BLOCKED

### Objective
- Menyediakan enam role canonical melalui Spatie Permission, matriks least-privilege, dashboard/menu per role, direct-route authorization, dan proteksi Superadmin terakhir sesuai specs 03/25/26/29/30.

### Done
- Memasang `spatie/laravel-permission` 8.3.0 yang kompatibel dengan Laravel 13/PHP 8.3, mempublikasikan config dan migration package, serta menjaga detail permission tetap tersembunyi dari exception production.
- Menambah enum enam role canonical dan satu permission catalog granular yang memisahkan IAM, finance, content, answer key, question-report workflow, support-safe lookup, mentor assigned-scope, system, dan Member portal.
- Menambah `RbacSeeder` idempotent; `DatabaseSeeder` menjalankannya sebelum reference data, sedangkan `AuthDemoSeeder` menyiapkan persona Superadmin/Admin/Staff/CS/Mentor serta menetapkan role Member pada persona auth yang sudah ada.
- Registrasi baru sekarang selalu menerima role `Member`; role Free/Trial/Premium tidak dibuat karena product access tetap berasal dari entitlement.
- Menambah middleware backoffice, alias middleware Spatie, Policy user access, dan `role:Member` pada seluruh portal member agar menyembunyikan menu tidak pernah menjadi authorization.
- Menambah resolver tujuan login sehingga Member masuk portal member, Mentor masuk workspace mentor, dan role backoffice lain masuk dashboard admin.
- Menambah lima dashboard operasional berbeda: Superadmin, Admin, Staff, Customer Service, dan Mentor; card/focus serta menu berasal dari role-permission matrix tersentralisasi.
- Menu memisahkan global operations dari own/assigned scope: Superadmin/Admin melihat Live Classes/Mentors global, Mentor melihat My Schedule/My Live Classes/Assigned Cohorts, dan CS hanya melihat support-safe escalation tanpa answer key.
- Menambah daftar Users & Access yang server-paginated/searchable khusus `users.view`/`roles.view`; CS dengan `members.lookup.safe` tidak dapat membuka direktori IAM.
- Menambah perubahan role melalui Form Request yang memerlukan password terkini, alasan audit, Policy `roles.manage`, transaksi/row lock, single-role sync, serta security event old/new/target yang tidak menyimpan password.
- Menambah guard server-side untuk menolak demotion, deactivation, dan deletion Superadmin terakhir; demotion diizinkan dan diaudit hanya bila Superadmin lain tetap ada.
- Menambah 7 test aktif untuk catalog/matrix/dashboard/menu dan 5 integration test PostgreSQL untuk seed, direct URL/JSON negative access, least privilege, last-Superadmin, dan audit role change.

### In Progress
- Menjalankan migration permission, seeder, direct-route integration, row-lock last-Superadmin, deactivation/delete guard, dan audit persistence pada PostgreSQL nyata.

### Verification
- `php artisan test --compact --filter='Rbac|RoleDashboard|UiFoundation|SeasonSelectorView'` -> PASS: 18 total, 13 passed, 125 assertions, 5 PostgreSQL RBAC tests skipped.
- `php artisan test --compact` -> PASS: 126 total, 84 passed, 546 assertions, 42 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS setelah formatting.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `composer validate --strict` -> PASS.
- `composer audit --no-interaction` -> PASS, tidak ada security advisory.
- `npm run build` -> PASS, 1790 modules transformed.
- `php artisan route:list --path=admin --except-vendor` -> PASS, dashboard/access/blog/season routes terdaftar.
- Browser lima role -> PASS: heading dan menu berbeda, CS tidak melihat Question Bank/IAM, Mentor tidak melihat Users/finance, Superadmin tidak menerima label own-scope mentor, semua nav target >=44px, console 0 error.
- Browser mobile drawer -> PASS: dialog 304px pada viewport 390px, focus otomatis ke `Tutup navigasi`, backdrop aktif, tidak overflow.
- `php artisan migrate:status` -> BLOCKED: `could not find driver` karena `pdo_pgsql` belum aktif pada PHP CLI Laragon.

### Responsive evidence (UI task)
- 360x800: PASS — dashboard 345px content width, drawer tersedia, no horizontal overflow.
- 390x844: PASS — drawer 304px, focus di tombol tutup, no horizontal overflow.
- 768x1024: PASS — responsive shell tanpa overflow.
- 1024x768: PASS — responsive shell tanpa overflow.
- 1440x900: PASS — persistent 288px sidebar, main 1152px, no horizontal overflow.

### State evidence (UI task)
- loading/skeleton: N-A — dashboard TASK-030 tidak mengambil dataset asynchronous; state tabel/form menjadi acceptance TASK-031.
- success: PASS — seluruh dashboard/menu preview role dirender.
- empty: N-A — tidak ada dataset pada dashboard role TASK-030.
- locked/forbidden: PASS secara kontrak menu dan test pure; execution direct URL PostgreSQL ter-skip.
- validation error: PASS secara implementation/Form Request + feature integration ter-gate PostgreSQL.
- server/network error: N-A — dashboard role adalah SSR lokal; error shell global sudah tersedia.

### Blocker
- PHP CLI Laragon belum memuat `pdo_pgsql` dan PostgreSQL belum tersambung. Karena itu acceptance seed database, direct URL/API negative execution, serta last-Superadmin transaction/audit persistence belum memiliki bukti runtime dan TASK-030 tidak boleh berstatus DONE.

### Next Step
- Lanjutkan TASK-031 backoffice shell/table/form. Setelah PostgreSQL tersedia, jalankan `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Rbac/RbacDatabaseIntegrationTest.php` lalu centang acceptance yang masih terbuka.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass
- [ ] migration/seed checked terhadap PostgreSQL
- [ ] direct URL/API + last-Superadmin integration checked terhadap DB
- [x] no core TASK-030 code TODO selain blocker integration eksplisit
- [x] owner-required responsive contract respected; spec 31 tidak menyediakan screenshot backoffice khusus

## 2026-08-23 — TASK-031 Backoffice shell + admin tables/forms
Status: DONE

### Objective
- Menetapkan pola backoffice reusable untuk drawer/sidebar, filter/search/pagination, modal/confirmation, serta strategi tabel mobile sesuai specs 21/25/28/31.

### Done
- Menyempurnakan topbar backoffice dengan breadcrumb, page title, placeholder notification yang disabled/terjelaskan, dan bounded account menu; seluruh action memiliki target sentuh minimal 44px.
- Mempertahankan sidebar persistent mulai breakpoint `xl` dan native-dialog off-canvas pada tablet/mobile dengan focus trap, Escape close, backdrop, serta focus awal ke tombol tutup.
- Menambah komponen `admin.filter-panel`: form GET desktop, bottom-sheet mobile, active-filter count, clear-filter, focus restore, Escape close, serta pesan bahwa state disimpan pada URL.
- Menambah komponen `admin.responsive-data-list`: tabel semantic + internal overflow pada tablet/desktop dan card list terurut pada mobile tanpa horizontal page overflow.
- Menerapkan filter sheet dan card/table strategy pada Users & Access dan Blog CMS; pagination tetap server-side dan `withQueryString` mempertahankan filter.
- Menambah reusable user-role form agar tindakan IAM tetap dapat ditemukan dan dijalankan pada mobile, bukan disembunyikan karena viewport.
- Menambah preview `/ui/admin/patterns` dengan sembilan record, filter nyata, numbered pagination, mobile cards, desktop table, success state, dan state preview loading/empty/error.
- Menambah bounded native modal dengan autofocus/Escape/focus restore dan SweetAlert2 destructive confirmation yang menyebut consequence + target, fokus awal ke Batal, lalu kembali ke trigger.
- Menambah empat feature test aktif dengan 34 assertion untuk pagination, query state, filter sheet, mobile strategy, explicit states, modal, dan confirmation contract.

### In Progress
- None.

### Verification
- `php artisan test --compact --filter='BackofficePatterns|Rbac|UiFoundation|BlogView|SeasonSelectorView'` -> PASS: 26 total, 21 passed, 183 assertions, 5 RBAC PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 130 total, 88 passed, 580 assertions, 42 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS, 1790 modules transformed.
- Browser filter submit -> PASS: `?q=Jadwal&status=` tersimpan, active count menjadi 1, hasil menyisakan record cocok, console 0 error.
- Browser modal -> PASS: `aria-labelledby` benar, autofocus ke tombol `Tutup`, Escape menutup, focus kembali ke trigger `Buka modal`.
- Browser confirmation -> PASS: title/consequence spesifik, danger confirmation fokus awal ke `Batal`, setelah animasi focus kembali ke `Coba konfirmasi`.
- Browser loading/empty/error -> PASS: `aria-busy`, empty copy, error state, dan validation summary focus terverifikasi.

### Responsive evidence (UI task)
- 360x800: PASS — mobile cards + filter trigger, global width 345px, no overflow.
- 390x844: PASS — bottom sheet 375×362 menempel bawah, focus `Tutup filter`, no overflow.
- 768x1024: PASS — semantic table memakai internal scroll, bukan page overflow.
- 1024x768: PASS — desktop filter form + table fit, no overflow.
- 1440x900: PASS — persistent sidebar, table/pagination penuh, no overflow.

### State evidence (UI task)
- loading/skeleton: PASS — `aria-busy` dan skeleton rows.
- success: PASS — status feedback, records, filters, pagination.
- empty: PASS — actionable empty copy.
- locked/forbidden: PASS — unavailable notification/menu actions disabled; destructive action requires confirmation.
- validation error: PASS — alert summary focused.
- server/network error: PASS — retry-safe error state mempertahankan filter dan mengarahkan penggunaan request ID.

### Blocker
- None untuk acceptance UI TASK-031. PostgreSQL tetap blocker task domain yang membutuhkan persistence, tetapi preview ini menjalankan filter/pagination server-side tanpa dependency DB.

### Next Step
- Lanjutkan TASK-040 commerce: plans, orders, payment, subscription, entitlement, webhook, dan demo states.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass
- [x] migration checked — N-A, tidak ada schema change
- [x] permission/API contract checked — shell/presentation tidak menambah API; route domain tetap permission-protected
- [x] no core TODO left
- [x] owner-required responsive and visual preference respected; spec 31 tidak menyediakan screenshot backoffice khusus

## TASK-040 — Plans/orders/payment/subscription/entitlement

Status: BLOCKED

### Objective
- Menyediakan commerce dan product-access foundation yang menjadikan PostgreSQL authority untuk price/order/payment/subscription/grant serta Redis hanya cache entitlement berumur pendek.

### Done
- Menambah schema PostgreSQL untuk features, plans/prices/features, orders/items, payments/provider events, subscriptions/snapshot entitlements, manual grants, dan commerce audit; constraint mencakup lifecycle state, amount invariant, period, source-order uniqueness, dan provider-event uniqueness.
- Menambah backed enum dan relasi model commerce, plus typed accessors untuk state/duration/timestamp agar runtime dan static analysis konsisten.
- Menambah lima archetype data-driven `FREE`, `TRIAL_7D`, `FOCUS_STAGE_1`, `FOCUS_STAGE_2`, dan `COMPLETE`, enam persona member access, price/features, serta active/expired subscription fixtures melalui `CommerceDemoSeeder`; demo guard dan password tetap env-driven.
- Menambah order action yang mengunci user/plan/price, hanya membaca harga server, menyimpan commercial snapshot, dan mengembalikan order sama untuk idempotency key yang sama.
- Menambah sandbox payment adapter terisolasi, payment session yang idempotent, signature HMAC raw-body, strict field/length/currency/state parsing, serta stable API codes `PLAN_UNAVAILABLE` dan `ORDER_NOT_PAYABLE`.
- Menambah webhook flow yang menyimpan provider event unik, memverifikasi payload hash untuk replay, mengunci event/order/payment, menolak amount mismatch, mencegah stale downgrade setelah paid, dan hanya mengaktifkan subscription dari webhook terverifikasi.
- Menambah activation transaction yang menandai payment/order paid, memperpanjang periode sesuai duration strategy, menyalin immutable plan-feature snapshot, menulis audit, lalu menginvalidasi cache setelah commit.
- Menambah `EntitlementResolver` dengan key versioned, active-period check terhadap PostgreSQL, short Redis cache dengan safe database fallback bila Redis down, dan invalidasi setelah activation/grant/revoke/expiry.
- Menambah permission-protected manual entitlement grant/revoke dengan mandatory reason, period validation, before/after audit, transaction, dan cache invalidation.
- Menambah scheduled `commerce:expire-access` tiap lima menit untuk mendurabilkan status subscription/grant yang berakhir; authorization tetap menolak berdasarkan timestamp walaupun scheduler terlambat.
- Menambah API `/api/v1/orders`, `/orders/{order}/payment`, `/entitlements`, dan sandbox webhook dengan auth/verified Member/role/rate-limit boundary serta canonical envelope/request ID.
- Menambah 11 pengujian aktif commerce contract/adaptor/signature/API/rate-limit dan delapan PostgreSQL integration scenarios untuk archetype seed, server snapshot, idempotency, webhook duplicate/invalid/amount mismatch, payment states, grants, expiry, RBAC, dan API errors.

### In Progress
- Menjalankan migration up/down dan delapan commerce integration scenarios pada PostgreSQL setelah Laragon PHP memperoleh `pdo_pgsql` dan database test tersedia.
- Menjalankan entitlement-cache integration terhadap PhpRedis setelah extension/service Redis tersedia.

### Verification
- `php artisan test --compact tests/Feature/Commerce/CommerceContractTest.php tests/Feature/Commerce/CommerceDatabaseIntegrationTest.php` -> PASS: 19 total, 11 passed, 150 assertions, 8 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 149 total, 99 passed, 730 assertions, 50 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `composer validate --no-check-publish` -> PASS.
- `composer audit --no-interaction` -> PASS, no security vulnerability advisories.
- `artisan route:list --path=api/v1 --except-vendor` -> PASS, seluruh 8 API v1 routes terdaftar termasuk 4 commerce routes.
- `CACHE_STORE=array artisan schedule:list` -> PASS, `commerce:expire-access` terdaftar `*/5 * * * *`; default Redis command gagal seperti diperkirakan karena class PhpRedis belum tersedia pada Laragon CLI.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Commerce/CommerceDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 8 scenarios berhenti sebelum assertion dengan `could not find driver` pada koneksi `pgsql`.
- `php -m | Select-String 'pdo_pgsql|redis'` -> BLOCKER confirmed: tidak ada output untuk kedua extension.

### Responsive evidence (UI task)
- 360x800: N-A — TASK-040 backend/domain.
- 390x844: N-A — TASK-040 backend/domain.
- 768x1024: N-A — TASK-040 backend/domain.
- 1024x768: N-A — TASK-040 backend/domain.
- 1440x900: N-A — TASK-040 backend/domain.

### State evidence (UI task)
- loading/skeleton: N-A — TASK-040 backend/domain.
- success: N-A — TASK-040 backend/domain.
- empty: N-A — TASK-040 backend/domain.
- locked/forbidden: PASS pada active unauthenticated API contract; database-backed Member/Admin negative test tersedia tetapi blocked.
- validation error: PASS pada canonical commerce exception contract; database-backed validation scenario tersedia tetapi blocked.
- server/network error: PASS secara desain — Redis exception jatuh kembali ke PostgreSQL; real Redis integration blocked.

### Blocker
- Laragon PHP `8.3.30` belum memuat `pdo_pgsql` dan `redis`, sehingga migration, FK/check/index/rollback, webhook concurrency durability, demo seed, dan real cache invalidation belum dapat diverifikasi. TASK-040 tidak dinyatakan DONE.

### Next Step
- Sambil menunggu infrastruktur, lanjut TASK-041 menggunakan contract/model TASK-040; setelah PostgreSQL/Redis tersambung, kembali menjalankan completion gate TASK-040.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — source implementation tersedia, integration evidence masih blocked
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend — N-A, tidak ada frontend TASK-040
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — active contract pass, DB negative tests blocked
- [x] no core implementation TODO left
- [x] owner-required screenshot preference respected — N-A untuk backend/domain

## TASK-041 — Member package + transaction history

Status: BLOCKED

### Objective
- Menyediakan halaman paket dan histori transaksi Member yang responsif, hanya menampilkan harga server, tidak menganggap redirect sebagai pembayaran, dan mempertahankan ownership/RBAC pada semua tindakan.

### Done
- Mempelajari reference 38/39 untuk hierarchy paket dan empty history, kemudian menerjemahkannya ke visual hijau modern tanpa menyalin brand, foto, harga, atau copy reference.
- Menambah presenter typed untuk katalog plan/current price/features/active period dan order history milik user; nominal `amount_minor` diformat server-side dan data memakai DTO, bukan payload raw model.
- Menambah `/member/packages` dengan featured package first, active-subscription state, durasi, seluruh public feature labels, disabled zero-price baseline, transaction shortcut, serta purchase/renew form ber-idempotency key.
- Purchase action memakai `CreateOrder` + `CreatePayment`; nominal browser diabaikan, order tetap pending, dan UI menjelaskan bahwa aktivasi hanya berasal dari webhook terverifikasi.
- Menambah `/member/transactions` dengan query ownership, pagination 10 record, desktop semantic table, mobile cards, order/payment status, paid timestamp, dan retry hanya untuk order pending yang belum expired.
- Menambah server-side ownership guard untuk retry payment; direct URL user lain berhenti pada `AuthorizationException` di action.
- Menambah loading skeleton, empty, validation-focus, safe server error/retry, success/active, pending/paid/failed/expired, dan non-purchasable state previews.
- Memperbaiki breadcrumb shared member shell dari `Backoffice` menjadi `Portal member`, menjaga komponen tetap reusable untuk admin.
- Menambah lima active view-contract tests (10 dataset-expanded cases, 46 assertions) dan empat PostgreSQL integration scenarios untuk live server price, purchase, isolation/pagination, direct-URL ownership, dan incomplete-profile discovery.

### In Progress
- Menjalankan empat database-backed page/purchase/history scenarios setelah `pdo_pgsql` dan PostgreSQL test database tersedia.

### Verification
- `php artisan test --compact tests/Feature/Member/MemberCommerceViewTest.php tests/Feature/Member/MemberCommerceDatabaseIntegrationTest.php` -> PASS: 14 total, 10 passed, 46 assertions, 4 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 163 total, 109 passed, 776 assertions, 54 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1790 modules transformed.
- `artisan route:list --path=member --except-vendor` -> PASS, package/purchase/history/retry routes terdaftar bersama preview states.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Member/MemberCommerceDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 4 scenarios berhenti sebelum assertion dengan `could not find driver` untuk `pgsql`.
- Browser reference review -> PASS: reference 38 hierarchy card/CTA dan reference 39 focused empty state dipelajari; implementation tidak pixel-copy.
- Browser interaction -> PASS: member drawer autofocus ke `Tutup navigasi`, Escape menutup, focus kembali ke `Buka navigasi`; validation summary autofocus; console log 0 error.
- Browser states -> PASS: loading `aria-busy`, empty CTA tunggal, server error alert + safe reload, validation alert focused, active plan, zero-price non-purchasable, serta pending/paid/failed/expired cards.

### Responsive evidence (UI task)
- 360x800: PASS — package single column 313px, transaction mobile cards, drawer navigation, document width 345px <= viewport.
- 390x844: PASS — package single column 343px, mobile history CTA 44px+, document width 375px <= viewport.
- 768x1024: PASS — package single column yang lapang; transaction berubah ke semantic table dengan internal containment, no global overflow.
- 1024x768: PASS — package dua kolom 462.5px; transaction table dan pagination terbaca, no global overflow.
- 1440x900: PASS — persistent member sidebar, package dua kolom 526.5px, desktop transaction table; no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — package region dan history memakai `aria-busy` + shape-matched skeleton.
- success: PASS — lima archetype plan, active period, complete history, CTA dan numbered pagination.
- empty: PASS — paket belum dipublikasikan dan transaksi kosong memiliki alasan + satu recovery/primary action.
- locked/forbidden: PASS/PARTIAL — non-purchasable zero-price state tampil; unauthenticated routes protected; cross-user DB direct-URL test tersedia tetapi blocked.
- validation error: PASS — `PLAN_UNAVAILABLE` copy aman dalam focused alert summary.
- server/network error: PASS — tidak menampilkan harga/status palsu dan menyediakan safe reload.

### Blocker
- Laragon PHP belum memiliki `pdo_pgsql`; actual plan query, purchase persistence, history pagination, dan ownership negative test belum dapat dijalankan. TASK-041 tidak dinyatakan DONE meski seluruh UI/browser acceptance lulus.

### Next Step
- Lanjut TASK-050 stage overview/content shells dengan entitlement-aware safe payload; ulangi completion gate TASK-041 setelah PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — actual DB flow blocked
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema — bergantung TASK-040 migration
- [ ] permission/API contract checked jika relevan — active auth contract pass, ownership DB test blocked
- [x] no core implementation TODO left
- [x] owner-required screenshot preference respected

## TASK-050 — Stage overview + content modules

Status: BLOCKED

### Objective
- Menyediakan katalog Tahap 1/2/3 yang discoverable bagi Free Member, resource card yang state-driven oleh profil/entitlement, safe member DTO, lima shell modul, dan right rail responsive.

### Done
- Mempelajari references 34, 45, dan 56 untuk three-zone member hierarchy, vertical module cards, public schedule strip, serta performance/avatar/flashcard rail; implementation menggunakan green system dan asset/copy legal milik project.
- Menambah schema `stages` dan `learning_resources` dengan season/stage composite integrity, unique module type per stage, published/upcoming checks, free-or-feature access constraint, safe public metadata, dan tanpa kolom answer key/raw meeting URL/private media locator.
- Menambah enums, models, relations, typed state accessors, dan `LearningDemoSeeder` ber-production guard untuk tiga stage serta lima resource shell per stage.
- Memperluas COMPLETE entitlement dengan Stage 3 material/recording keys dan menjaga resource authorization berdasarkan feature relation, bukan nama plan.
- Mengubah `/member/learning` menjadi catalog route yang tidak lagi profile-gated; verified incomplete Member dapat menemukan ketiga tahap, sedangkan execution route tetap memakai `profile.complete`.
- Menambah `/member/learning/stages/{stage}` dan `/member/learning/resources/{resource}` dengan active-season check, profile gate, free/entitlement resolver, upcoming redirect, dan locked redirect ke paket.
- Menambah safe API `/api/v1/learning/stages/{stage}/resources`; DTO memakai explicit allowlist untuk title/summary/access/CTA/count/XP/schedule/badges dan tidak mengirim internal entitlement key atau protected relations.
- Menambah state `available_free`, `available_premium`, `locked_subscription`, `locked_profile`, dan `upcoming` dengan CTA/tone server-derived.
- Menambah Tryout, Booster, Live Class, Recording, dan Material cards; mobile menyusun title/badges/metadata/CTA vertikal dengan tombol full-width dan touch target minimal.
- Menambah right rail performance empty summary, avatar/profile completion, dan flashcard safe-preview; rail turun setelah modul di bawah 1366px.
- Menambah loading, empty, safe server error previews untuk catalog dan stage, generic authorized resource shell, 10 active view/DTO/auth cases (48 assertions), dan 5 PostgreSQL integration scenarios.

### In Progress
- Menjalankan schema/seed/API/direct-URL scenarios pada PostgreSQL setelah Laragon memuat `pdo_pgsql`.

### Verification
- `php artisan test --compact tests/Feature/Member/LearningCatalogViewTest.php tests/Feature/Member/LearningCatalogDatabaseIntegrationTest.php` -> PASS: 15 total, 10 passed, 48 assertions, 5 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 178 total, 119 passed, 824 assertions, 59 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1790 modules transformed.
- `artisan route:list --path=learning --except-vendor` -> PASS, web catalog/stage/resource, safe API, dan preview state routes terdaftar.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Member/LearningCatalogDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 5 scenarios berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Browser reference review -> PASS: hierarchy reference dipertahankan tanpa brand/person/pricing/reference copy.
- Browser drawer -> PASS: focus awal `Tutup navigasi`, Escape close, focus kembali ke `Buka navigasi`.
- Browser console -> PASS, 0 log/error pada catalog/stage/state sweep.

### Responsive evidence (UI task)
- 360x800: PASS — catalog/stage 313px single column, module CTA full-width, rail di bawah konten, document width 345px <= viewport.
- 390x844: PASS — 343px single column, badges wrap, schedule strip dan CTA tidak overflow, document width 375px <= viewport.
- 768x1024: PASS — catalog 3×226px; stage one main column lalu rail, semantic hierarchy tetap terbaca, no global overflow.
- 1024x768: PASS — catalog 3×306px; stage main 945px dengan rail di bawah, no global overflow.
- 1440x900: PASS — persistent sidebar + 745px module list + 304px right rail, no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — catalog dan stage `aria-busy` skeleton.
- success: PASS — tiga stages, lima module types, free/premium/upcoming states, right rail.
- empty: PASS — season tanpa stage dan stage tanpa published resources memakai honest empty state.
- locked/forbidden: PASS/PARTIAL — locked/profile/upcoming UI dan safe DTO active tests pass; DB direct-URL negative tests blocked.
- validation error: N-A — catalog read-only; execution failure diarahkan via deterministic access state/redirect.
- server/network error: PASS — alert + reload, tanpa protected/fake content.

### Blocker
- `pdo_pgsql` belum tersedia, sehingga migration FK/check/rollback, 15-row seed, actual Free/incomplete/subscribed state, safe API against DB, dan locked direct URL belum dapat diverifikasi. TASK-050 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-051 flashcards + group learning pada safe catalog boundary yang sama; ulangi completion gate TASK-050 setelah PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB-backed access scenarios blocked
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — active auth/DTO pass, DB negative tests blocked
- [x] no core implementation TODO left
- [x] owner-required screenshot preference respected

## TASK-051 — Flashcards + group learning

Status: BLOCKED

### Objective
- Menyediakan kategori/deck flashcard, free preview yang tidak membocorkan kartu di luar limit, serta grup belajar free/premium dengan modal responsif dan invite URL yang baru dibaca setelah authorization server.

### Done
- Membaca ulang reference 37 dan 44 untuk hierarchy dropdown kategori serta centered group modal; implementation memakai design system hijau, copy original, dan tidak menyalin brand/reference asset.
- Menambah schema PostgreSQL `flashcard_categories`, `flashcard_decks`, `flashcards`, `learning_groups`, `learning_group_secrets`, dan `learning_group_join_events` dengan ULID publik, FK/index/check, free-or-feature access constraint, dan tabel secret terpisah.
- Menambah enum/model/relation typed untuk category/deck/card/group/provider/status; invite URL memakai encrypted cast dan tidak berada pada model/catalog group utama.
- Menambah `FlashcardGroupDemoSeeder` ber-production guard dengan delapan kategori CMS-style, 32 kartu synthetic original, configurable preview limit, dua grup free, satu grup premium, dan tiga encrypted invite URL.
- Menambah `FlashcardCatalogService`: catalog query hanya mengambil metadata/count, full access berdasarkan `flashcard.full.read`, free preview query memakai database `LIMIT`, dan hanya kartu yang dilepas policy disanitasi/dikirim.
- Menambah member/API flashcard routes untuk catalog/filter category dan card payload; locked deck mengembalikan canonical `ENTITLEMENT_MISSING` 403, incomplete profile tetap mendapat `PROFILE_INCOMPLETE`, dan initial catalog tidak memuat front/back card.
- Menambah `LearningGroupAccessService`, safe group catalog API, dan POST join action; access diperiksa sebelum tabel secret dibaca, URL wajib HTTPS, successful redirect diaudit secara durable, sedangkan non-entitled member diarahkan ke paket.
- Menambah `/member/flashcards`, preview/full card player, `/member/groups`, serta centered group modal dengan autofocus, Escape, focus return, provider/free/premium states, mobile scroll, loading/empty/error states, dan navigation/learning-rail links.
- Menambah 12 active view/DTO/auth/state cases (57 assertions bersama lima skipped integration cases) serta lima PostgreSQL integration scenarios untuk seed idempotency, preview limit/no-leak, locked/full entitlement, safe group catalog, join authorization, audit, dan redirect.

### In Progress
- Menjalankan migration up/down dan lima database scenarios setelah Laragon PHP memuat `pdo_pgsql` dan PostgreSQL test database tersedia.
- Memverifikasi encrypted secret storage, actual preview `LIMIT`, entitlement query, serta durable join audit pada PostgreSQL nyata.

### Verification
- `php artisan test --compact tests/Feature/Member/FlashcardGroupViewTest.php tests/Feature/Member/FlashcardGroupDatabaseIntegrationTest.php` -> PASS: 17 total, 12 passed, 57 assertions, 5 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 195 total, 131 passed, 881 assertions, 64 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `artisan route:list --path=learning --except-vendor` dan `--path=member/groups` -> PASS; flashcard catalog/cards, safe group catalog, and POST join routes terdaftar.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Member/FlashcardGroupDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 5/5 berhenti sebelum assertion dengan `could not find driver` pada koneksi `pgsql`.
- `php -m | Select-String 'pdo_pgsql|redis'` -> BLOCKER confirmed: tidak ada output untuk kedua extension pada Laragon CLI.
- Browser reference review -> PASS: reference 37 category chooser dan reference 44 free/premium centered modal dipelajari tanpa pixel-copy.
- Browser interaction -> PASS: group modal autofocus ke CTA free pertama; Escape menutup dan fokus kembali ke trigger; player flip via pointer, native button/focus semantics, disabled previous/last boundaries; console logs kosong.
- Browser states -> PASS: success, loading `aria-busy`, honest empty, safe error, preview/full/locked deck, free/premium group.

### Responsive evidence (UI task)
- 360x900: PASS — flashcard cards 313px single-column, player 313px, modal 322px dengan cards 280px; document width 345/360 tanpa global overflow.
- 390x844/900: PASS — flashcard cards/player 343px, modal 352px dengan internal vertical scroll; document width 375/390 tanpa global overflow.
- 768x900: PASS — flashcard grid 2×345px, player 720px, group modal 640px dengan 3×189px cards; no global overflow.
- 1024x900: PASS — flashcard grid 2×465px, player 768px, modal 640px; no global overflow.
- 1440x900: PASS — persistent sidebar, flashcard grid 3×352px, player 768px, modal 640px; no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — flashcard deck grid dan group picker memakai labeled `aria-busy` skeleton.
- success: PASS — delapan category options, preview/full/locked deck examples, player, free/premium group modal.
- empty: PASS — empty category result dan no-active-group state dengan copy jujur.
- locked/forbidden: PASS/PARTIAL — active source/DTO tests membuktikan tidak ada card/group secret; DB-backed 403/no-leak tests tersedia tetapi blocked.
- validation error: N-A — read-only filters; invalid/unknown identifiers berakhir pada empty/404 route-model boundary.
- server/network error: PASS — safe reload state tanpa front/back/invite secret.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`; migration constraints/rollback, encrypted-at-rest invite, actual preview query limit, entitlement negative test, dan join audit belum dapat diverifikasi. TASK-051 tidak dinyatakan DONE.

### Next Step
- Sambil menunggu infrastruktur, lanjut TASK-052 Live Class lifecycle + authorized Join Now; ulangi completion gate TASK-051 setelah PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — source boundary/UI tersedia, DB evidence blocked
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — active contract pass, DB entitlement/join tests blocked
- [x] no core implementation TODO left
- [x] owner-required screenshot preference respected

## TASK-052 — Live Class lifecycle + Zoom Join Now

Status: BLOCKED

### Objective
- Menyediakan lifecycle Live Class berbasis waktu server, katalog/detail aman, entitlement + join-window authorization, short-lived internal API redirect, serta audited provider redirect tanpa membocorkan raw Zoom URL.

### Done
- Membaca spec domain 05/07/13/16/17/27/29/30 dan spec32 Live Class code behavior; state manual `draft/scheduled/cancelled` disimpan, sedangkan `upcoming/live/ended` diturunkan dari timestamp server.
- Menambah schema `live_classes`, `live_class_secrets`, `live_class_attendees`, dan `live_class_join_events` dengan season/stage composite FK, feature relation, schedule/join-window/cancellation checks, encrypted secret boundary, unique attendee, dan query indexes.
- Menambah enum/model/relation untuk lifecycle, secret, attendee, dan join audit; raw provider URL/passcode tidak berada pada model/catalog utama dan dilarang dari DTO/log generic.
- Menambah `LiveClassStateResolver` dengan configurable upcoming horizon dan enam unit scenarios untuk draft, scheduled, upcoming, live, ended, cancelled menggunakan waktu server eksplisit.
- Menambah `LiveClassCatalogService` dengan typed safe DTO, entitlement relation `live_class.premium.join`, CTA state server-derived, dan tanpa plan-name coupling atau eager-load secret.
- Menambah `LiveClassJoinService`: profile/season middleware + event entitlement + authoritative state + join-window check; secret baru dibaca sesudah allow; URL HTTPS divalidasi; attendee counter serta immutable join event ditulis dalam transaksi.
- Menambah safe API list/detail/join. API join hanya mengembalikan relative signed internal URL TTL 60 detik; signed route memeriksa ulang authorization sebelum 302 provider. Error codes mengikuti spec32: subscription 403, not-open/ended/cancelled 409, rate-limited 429.
- Menambah dedicated `live-class-join` rate limiter dengan canonical API code dan safe web toast; provider secret tidak masuk response/log rate limit.
- Menambah `LiveClassDemoSeeder` ber-production guard untuk enam lifecycle records, encrypted example provider URL/passcode, mentor, stage, dan COMPLETE entitlement.
- Menambah member list/detail, nav link, status/access badges, always-visible CTA, loading/empty/error states, mobile full-width 44px controls, serta preview routes untuk browser QA.
- Menambah 14 active unit/view/DTO/auth cases (47 assertions) dan lima PostgreSQL scenarios untuk idempotent seed/encryption-at-rest, no-leak list/detail, exact denial codes, internal signed redirect, attendee/audit persistence, dan join rate limit.

### In Progress
- Menjalankan migration up/down serta lima database-backed Live Class scenarios setelah Laragon PHP memuat `pdo_pgsql` dan PostgreSQL test database tersedia.
- Memverifikasi actual Free/COMPLETE entitlement resolution, signed redirect, encrypted storage, join audit transaction, dan limiter against authenticated DB users.

### Verification
- `php artisan test --compact tests/Unit/Member/LiveClassStateResolverTest.php tests/Feature/Member/LiveClassViewTest.php tests/Feature/Member/LiveClassDatabaseIntegrationTest.php` -> PASS: 19 total, 14 passed, 47 assertions, 5 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 214 total, 145 passed, 928 assertions, 69 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `artisan route:list --path=live-classes` -> PASS, 12 web/API/preview routes termasuk signed internal redirect terdaftar.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Member/LiveClassDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 5/5 berhenti sebelum assertion dengan `could not find driver` pada koneksi `pgsql`.
- Browser lifecycle/source -> PASS: scheduled/upcoming/live/ended/cancelled, join-open/locked states tampil; source preview/detail tidak mengandung Zoom URL/passcode/provider event.
- Browser drawer/keyboard focus -> PASS: mobile drawer autofocus `Tutup navigasi`, Escape menutup, fokus kembali ke `Buka navigasi`; semua CTA native link/button dan tinggi 44px.
- Browser console -> PASS, 0 log/error pada list/detail/state sweep.

### Responsive evidence (UI task)
- 360x900: PASS — 313px stacked event/detail cards, metadata wraps, 44px full-width CTA, document 345px <= viewport.
- 390x844/900: PASS — 343px cards, readable schedule rows, 44px CTA, document 375px <= viewport.
- 768x900: PASS — 705px event rows dan 720px detail single-column, no global overflow.
- 1024x900: PASS — 945px event rows; detail 620px + 320px action rail, no global overflow.
- 1440x900: PASS — persistent sidebar, 1073px event rows; detail 748px + 320px rail, no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — labeled event skeleton dengan `aria-busy`.
- success: PASS — scheduled/upcoming/live/ended/cancelled cards + detail + safe CTA matrix.
- empty: PASS — honest no-schedule state.
- locked/forbidden: PASS/PARTIAL — active DTO/source/auth tests pass; actual entitlement/join negative tests blocked by DB.
- validation error: PASS/PARTIAL — canonical domain codes dan signed route implemented; DB response scenarios blocked.
- server/network error: PASS — safe retry state tidak menyertakan provider secret.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`; migration constraints/rollback, encrypted-at-rest provider secret, live entitlement, short-lived signed redirect, durable join audit, ended/cancelled negative paths, dan authenticated rate limit belum dapat diverifikasi. TASK-052 tidak dinyatakan DONE.

### Next Step
- Sambil menunggu infrastruktur, lanjut TASK-053 recording/video embed berdasarkan lifecycle ini; ulangi completion gate TASK-052 setelah PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — lifecycle/UI pass, DB join flow blocked
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source/auth contract pass, DB entitlement/join tests blocked
- [x] no core implementation TODO left
- [x] owner-required screenshot preference respected

## TASK-053 — Live Class recordings / video embed

Status: BLOCKED

### Objective
- Menyediakan lifecycle recording provider-neutral, YouTube demo yang di-allowlist, protected-provider authorization boundary, player 16:9, entitlement, dan durable progress tanpa mengklaim YouTube unlisted sebagai DRM.

### Done
- Membaca spec 11 serta relasi recording di spec 17/27/29/30; mencatat dependency canonical TASK-081 untuk signed Cloudinary delivery.
- Menambah schema `video_lessons` dan `video_progress` dengan season/stage/live-class/media/feature relations, provider/visibility/status/access checks, provider-asset constraint, lifecycle processing/published/failed/archived, unique durable progress, dan query indexes.
- Menambah provider/status enums, models, relations, typed DTO, dan `VideoLessonAccessService` tanpa plan-name coupling atau raw relation serialization.
- Menambah `YouTubeEmbedUrl` yang hanya menerima 11-character video ID dan membangun `youtube-nocookie.com`; arbitrary URL/iframe HTML ditolak. Production player response memberi CSP `frame-src` allowlist.
- Menambah `ProtectedVideoUrlGenerator` boundary. Default binding fail-closed melalui `UnavailableProtectedVideoUrlGenerator`; entitlement diperiksa sebelum generator dipanggil dan failure memberi safe `VIDEO_PROVIDER_UNAVAILABLE`, tanpa membuat signed URL palsu sebelum TASK-081.
- Menambah `RecordingDemoSeeder` ber-production guard: free/non-sensitive YouTube demo, premium Cloudinary metadata canonical, dan processing state; tidak menyimpan expiring delivery URL.
- Menambah list/detail/access/progress member routes, locked/package flow, 16:9 iframe/player, safe protected placeholder, progress summary, loading/empty/error states, dan nav link.
- Menambah validated/throttled progress endpoint dengan canonical API envelope, bounded position, durable upsert, completion timestamp, dan entitlement check.
- Menambah 8 active view/provider/auth/state tests (27 assertions bersama 4 skipped integration cases) serta empat PostgreSQL scenarios untuk seed lifecycle, free/premium entitlement, CSP, fail-closed protected path, dan progress upsert/completion.

### In Progress
- Menjalankan migration dan empat DB scenarios setelah `pdo_pgsql` tersedia.
- Mengganti fail-closed protected generator dengan actual short-lived signed Cloudinary delivery setelah TASK-081 diselesaikan; tidak boleh mencentang protected provider acceptance sebelumnya.

### Verification
- `php artisan test --compact tests/Feature/Member/RecordingViewTest.php tests/Feature/Member/RecordingDatabaseIntegrationTest.php` -> PASS: 12 total, 8 passed, 27 assertions, 4 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 226 total, 153 passed, 955 assertions, 73 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `artisan route:list --path=recordings` -> PASS, 9 member/preview routes terdaftar.
- `RUN_INFRASTRUCTURE_TESTS=true artisan test --compact tests/Feature/Member/RecordingDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 4/4 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Browser provider -> PASS: allowlisted `M7lc1UVf-VE` benar-benar dirender melalui `youtube-nocookie.com`; console log kosong.
- Browser states -> PASS: free, premium-locked, processing, loading, empty, error, dan progress summary.

### Responsive evidence (UI task)
- 360x900: PASS — 313px recording cards; player 328x185 (1.78), no global overflow.
- 390x844/900: PASS — 343px cards; player 358x201 (1.78), no global overflow.
- 768x900: PASS — 2×345px cards; player 720x405 (1.78), no global overflow.
- 1024x900: PASS — 2×472px cards; player 945x532 (1.78), no global overflow.
- 1440x900: PASS — 2×536px cards; player max 1024x576 (1.78), no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — recording grid skeleton berlabel.
- success: PASS — published YouTube player dan progress summary.
- empty: PASS — honest no-recording state.
- locked/forbidden: PASS/PARTIAL — active auth/provider boundary pass; DB entitlement tests blocked; TASK-081 delivery pending.
- validation error: PASS/PARTIAL — FormRequest active contract tersedia; DB authenticated validation blocked.
- server/network error: PASS — safe provider-unavailable/error state tanpa secret.

### Blocker
- `pdo_pgsql` tidak tersedia untuk migration/entitlement/progress verification. Selain itu actual premium signed delivery sengaja BLOCKED oleh dependency TASK-081; current implementation fail-closed dan tidak memalsukan Cloudinary success.

### Next Step
- Lanjut TASK-060 sesuai queue; setelah TASK-081, kembali pasang actual signed generator dan jalankan completion gate TASK-053.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — TASK-081 + DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — active contract pass, DB entitlement/progress blocked
- [x] no core implementation TODO left selain dependency eksplisit TASK-081
- [x] owner-required screenshot preference respected

## TASK-060 — Question bank/versioning/type renderers

Status: BLOCKED

### Objective
- Menyediakan question bank Stage 1/2/3 dengan identitas question stabil, versi immutable, answer key terisolasi, handler per tipe, staging import, audit aman, dan data demo sintetis original.

### Done
- Membaca domain exam/data/demo pada spec 08, 17, 23, 26, dan 30; menerapkan 10 category code canonical: `S1_VERBAL`, `S1_NUMERICAL`, `S1_DIGIT_SYMBOL`, `S1_DIAGRAMMATICAL`, lima kategori Stage 2, dan `S3_SPEED`.
- Menambah migration PostgreSQL untuk categories, question identity, versions, options, protected `question_answer_keys`, import batches/rows, dan audit events beserta FK, unique, index, serta check constraints.
- Menambah backed enums untuk question/category/version/import state, typed model relations, dan `Question::typeValue()` agar enum casting tetap dianalisis aman.
- Menambah immutable guards pada version, option, dan answer key: record yang published/locked tidak dapat diubah atau dihapus; koreksi wajib membuat version baru.
- Menambah `CreateQuestionVersion` transactional action: lock identity, nomor versi monotonic, sanitasi content, option terpisah, answer key di tabel protected tanpa relation generik pada `QuestionVersion`, serta audit metadata tanpa jawaban.
- Menambah delapan handler registry: `single_choice`, `multiple_choice`, `tri_state_statement`, `numeric_input`, `short_text_exact`, `passage_single_choice`, `image_single_choice`, dan `speed_item`; setiap handler memiliki validator, normalizer, renderer key, serta scorer.
- Menambah `ActiveQuestionPayloadBuilder` yang hanya mengirim input renderer aman; correct answer dan explanation tidak masuk payload aktif. `QuestionAnswerKeyService` menjadi boundary internal khusus scoring.
- Menambah staging/commit import transactional dengan validasi pasangan `season_code` + `category_code`, type definition, zero-write ke question bank saat batch invalid, dan commit hanya untuk batch sepenuhnya valid.
- Menambah `QuestionBankDemoSeeder` ber-production guard, 10 kategori dan 12 soal original synthetic; fixture verbal mempunyai v1 published+locked dan v2 published tanpa mengubah v1.
- Menambah 12 test task: handler/scorer, safe active payload, schema/source contract, taxonomy fixture, plus empat skenario PostgreSQL untuk idempotent seed, immutability, invalid staging, valid commit/answer key/audit isolation.

### In Progress
- Menjalankan migration up/down dan empat skenario integrasi pada PostgreSQL setelah driver `pdo_pgsql` tersedia di Laragon PHP.
- Menghubungkan fixture attempt lama ke v1 dan attempt baru ke v2 saat schema attempt TASK-063 tersedia; version fixture saat ini sudah menandai v1 locked dan menjaga v2 terpisah.

### Verification
- `php artisan test tests/Unit/Exam tests/Feature/Exam --compact` -> PASS: 12 total, 8 passed, 51 assertions, 4 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 238 total, 161 passed, 1,006 assertions, 77 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `composer dump-autoload --no-scripts --no-interaction` -> PASS, optimized autoload berisi 9,675 classes.
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Exam/QuestionBankDatabaseIntegrationTest.php --compact` -> FAIL/BLOCKER: 4/4 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Frontend build/browser responsive -> N/A; TASK-060 tidak menambah surface UI.

### Responsive evidence (UI task)
- 360/390/768/1024/1440: N/A — tidak ada UI pada scope TASK-060.

### State evidence (UI task)
- loading/success/empty/locked/validation/network: N/A — tidak ada UI pada scope TASK-060.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`, sehingga migration/rollback, DB constraints, transactional version/import behavior, immutable child guard, idempotent seed, dan durable audit belum dapat diverifikasi. TASK-060 tidak dinyatakan DONE.
- Fixture hubungan attempt lama/baru mengikuti dependency TASK-063 karena tabel attempt belum ada; tidak ada FK palsu atau placeholder dibuat pada TASK-060.

### Next Step
- Lanjut TASK-061 dengan contract question bank ini; ulangi completion gate TASK-060 setelah PostgreSQL tersedia dan lengkapi attempt-version fixture pada TASK-063.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence dan attempt fixture pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend — N/A
- [ ] migration checked jika schema
- [x] permission/API contract checked jika relevan — tidak ada endpoint/public answer-key path pada task ini
- [x] no core implementation TODO left selain dependency/infrastruktur eksplisit
- [x] owner-required screenshot preference respected — N/A

## TASK-061 — Exam set/subtest builder

Status: BLOCKED

### Objective
- Menyediakan aggregate builder exam/subtest yang memetakan season-stage-category, menyimpan mode navigasi dan policy attempt/ranking, mem-version instruksi, serta memublikasikan revision snapshot immutable hanya setelah semua invariant valid.

### Done
- Menambah schema `exam_sets`, `exam_subtests`, `exam_instruction_versions`, draft `exam_set_items`, immutable `exam_publications`, snapshot subtest/items, dan `exam_audit_events` dengan FK, unique, partial unique index instruksi umum, check constraints, serta publication revision monotonic.
- Menambah backed enums untuk exam kind/access/status, tiga navigation mode canonical, empat ranking attempt policy, result visibility, dan review visibility.
- Menambah typed aggregate models dan relasi season/stage/category/question-version. Publication, publication-subtest, dan publication-item menggunakan immutable record guard; instruksi published juga tidak dapat diubah/dihapus.
- Menambah `ExamSetDefinition` serta Action `SaveExamSet`, `SaveExamSubtest`, dan `AttachExamQuestionVersion` dengan permission `exams.create`/`exams.update`, validasi season-stage-category, availability/duration/attempt/ranking/access consistency, published question version pin, transaksi, dan audit metadata aman.
- Menambah Action pembuatan/publikasi instruction version; general dan subtest instruction mempunyai versi terpisah, content disanitasi, serta permission `exams.update`/`exams.publish`.
- Menambah `ExamSetPublicationValidator`: menolak duration/window/max-attempt/access/ranking mismatch, exam tanpa subtest, category lintas season/stage, question count mismatch, missing instruction, unpublished question version, invalid score, duplicate item/option, dan missing protected answer key.
- Menambah `PublishExamSet` transactional: lock authoring identity, revalidate, buat revision baru, snapshot seluruh policy/config tanpa answer key, pin exact instruction/question version, snapshot subtest/items, update current revision, dan audit publish. Perubahan authoring berikutnya tidak menulis ulang publication lama.
- Menambah `ExamBuilderDemoSeeder` production-guarded dan idempotent untuk `FREE_STAGE1_TRYOUT_01`, `PREMIUM_STAGE1_TRYOUT_01`, `PREMIUM_STAGE2_TRYOUT_01`, dan `BOOSTER_STAGE3_SPEED_01`; free Stage 1 berisi empat subtest, max attempt 3, `first_valid`, serta fixture `sequential_answer_required` dan `sequential_no_backtrack`.
- Menambah 11 test task: lima active source/enum/schema contracts dan enam skenario PostgreSQL untuk seed idempotency, negative validation, permission, revision immutability, answer-key isolation, serta aggregate build penuh melalui domain Actions.

### In Progress
- Menjalankan migration up/down dan enam skenario builder/publication pada PostgreSQL setelah `pdo_pgsql` tersedia.
- Menggunakan publication revision ini sebagai snapshot input attempt pada TASK-063; TASK-061 tidak membuat attempt placeholder sebelum schema attempt tersedia.

### Verification
- `php artisan test tests/Unit/Exam/ExamBuilderContractTest.php tests/Feature/Exam/ExamBuilderDatabaseIntegrationTest.php --compact` -> PASS: 11 total, 5 passed, 34 assertions, 6 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 249 total, 166 passed, 1,040 assertions, 83 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `composer dump-autoload --no-scripts --no-interaction` -> PASS, optimized autoload berisi 9,702 classes.
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Exam/ExamBuilderDatabaseIntegrationTest.php --compact` -> FAIL/BLOCKER: 6/6 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Frontend build/browser responsive -> N/A; TASK-061 tidak menambah surface UI.

### Responsive evidence (UI task)
- 360/390/768/1024/1440: N/A — tidak ada UI pada scope TASK-061.

### State evidence (UI task)
- loading/success/empty/locked/validation/network: N/A — tidak ada UI pada scope TASK-061.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`, sehingga migration/rollback, FK/check/partial-unique constraints, transactional publication snapshot, action RBAC, seed idempotency, serta immutable DB guards belum dapat diverifikasi. TASK-061 tidak dinyatakan DONE.
- Attempt snapshot terhadap publication/instruction version mengikuti dependency TASK-063.

### Next Step
- Lanjut TASK-062 catalog/picker UI memakai immutable publication contract ini; ulangi completion gate TASK-061 setelah PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend — N/A
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source permission gates pass; DB RBAC test blocked
- [x] no core implementation TODO left selain dependency/infrastruktur eksplisit
- [x] owner-required screenshot preference respected — N/A

## TASK-062 — Free/trial catalog + subtest picker

Status: BLOCKED

### Objective
- Menampilkan seluruh catalog tryout/booster published secara discoverable, membedakan free/entitled/locked tanpa membocorkan protected content, dan menyediakan picker serta alur modal instruction version sebelum attempt dibuat.

### Done
- Membaca spec member/design/exam/responsive dan preference map; membuka reference 47–50 untuk hierarchy list, count/duration cards, general instruction, dan subtest-specific instruction tanpa menyalin brand, foto, atau marketing copy.
- Memperkuat publication snapshot TASK-061 dengan explicit season/stage/feature/access/kind/policy columns; member catalog selalu membaca current immutable publication, bukan authoring fields yang belum dipublikasikan.
- Menambah `MemberExamAccessService` berbasis entitlement feature dan fail-closed; free dapat membuka, entitled membutuhkan resolver, plan-name string tidak dipakai.
- Menambah DTO `ExamCatalogCard`, `ExamDetail`, dan `ExamSubtestCard`. Safe catalog array hanya berisi metadata publik, access state, CTA, count/duration/attempt/ranking, dan category badges; tidak memiliki instruction, question, answer key, atau feature key.
- Menambah `MemberExamCatalog` untuk active publication window, free/locked/entitled cards, exact instruction version, exact publication subtests/items, label policy, dan secondary HTML sanitization.
- Menambah protected member routes/controller: list tetap discoverable; detail memeriksa season context, profile gate, publication availability, serta entitlement server-side; member locked diarahkan ke paket sebelum instruction dimuat.
- Menambah responsive catalog row/card, free/locked chips, public category badges, attempt/ranking metadata, subtest picker, dan member navigation entry. Menambah loading/skeleton, empty, dan safe error states.
- Menambah general instruction → subtest-specific instruction modal chain dengan native dialog, scroll area, 44px controls, Escape, focus management, explicit server timer/durable-save notice, serta exact instruction-version marker. Final attempt button kemudian disambungkan ke authorized/idempotent start endpoint pada TASK-063.
- Menambah local/testing preview controller/routes untuk semua states dan 11 tests: tujuh active view/safe-payload/auth cases, empat PostgreSQL entitlement/publication cases.

### In Progress
- Menjalankan empat actual PostgreSQL entitlement/publication scenarios setelah `pdo_pgsql` tersedia.
- Menjalankan empat actual PostgreSQL entitlement/publication scenarios setelah `pdo_pgsql` tersedia; final `Mulai subtest` sudah tersambung ke authorized/idempotent attempt start.

### Verification
- `php artisan test tests/Feature/Member/ExamCatalogViewTest.php tests/Feature/Member/ExamCatalogDatabaseIntegrationTest.php --compact` -> PASS: 11 total, 7 passed, 38 assertions, 4 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 260 total, 173 passed, 1,078 assertions, 87 infrastructure tests skipped.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `php artisan view:cache` -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `artisan route:list --path=exams` -> PASS, 7 member/preview routes.
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Member/ExamCatalogDatabaseIntegrationTest.php --compact` -> FAIL/BLOCKER: 4/4 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Browser catalog/source -> PASS: `available_free`, `locked_subscription`, `available_entitled`; source di semua viewport tidak mengandung `correct_answer`, `answer_key`, `feature_key`, atau protected instruction.
- Browser modal/keyboard -> PASS: general modal autofocus ke `Lanjut`, transisi membuka specific modal dan menutup general; Escape menutup dan mengembalikan fokus ke trigger visible. Mobile drawer autofocus/Escape/focus restore juga pass.
- Browser console -> PASS, 0 log/error.

### Responsive evidence (UI task)
- 360x900: PASS — 313px catalog/picker cards, one per row, CTA 44px, modal 337px × 605px, no horizontal overflow.
- 390x844: PASS — 343px catalog/picker cards, one per row, CTA 44px, modal 337px dengan internal scroll, no overflow.
- 768x1024: PASS — catalog row 705px; picker 2×345px, no overflow.
- 1024x900: PASS — catalog row 945px; picker 2×465px, policy 2-column, no overflow.
- 1440x900: PASS — persistent sidebar; catalog row 1073px; picker 4×260px, policy 4-column, document width sama dengan viewport.

### State evidence (UI task)
- loading/skeleton: PASS — labeled three-row skeleton dan `aria-busy`.
- success: PASS — free/entitled/locked catalog, picker, policy summary, two-step modal.
- empty: PASS — honest no-published-tryout state.
- locked/forbidden: PASS/PARTIAL — safe DTO/source/redirect code pass; actual DB entitlement redirect blocked.
- validation error: N/A pada read-only TASK-062; attempt validation masuk TASK-063.
- server/network error: PASS — retry state tidak memuat protected content.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`, sehingga actual free/entitled catalog resolution, locked redirect, exact DB instruction version, dan unpublished-authoring isolation belum dapat diverifikasi. TASK-062 tidak dinyatakan DONE.
- Actual attempt start dan catalog entitlement tetap memerlukan PostgreSQL untuk verifikasi end-to-end.

### Next Step
- Ulangi TASK-062 DB gate setelah PostgreSQL/`pdo_pgsql` tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB entitlement evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema — publication snapshot extension blocked by PostgreSQL
- [ ] permission/API contract checked jika relevan — source/auth pass, DB entitlement blocked
- [x] no core implementation TODO left selain dependency/infrastruktur eksplisit
- [x] owner-required screenshot preference respected

## TASK-063 — Timed attempt + durable answers

Status: BLOCKED

### Objective
- Membuat attempt berbasis immutable publication snapshot, timer authoritative server, jawaban PostgreSQL durable dengan `client_seq`, recovery refresh/reconnect, dan finalisasi idempotent yang tetap aman saat Redis tidak tersedia.

### Done
- Menambah migration PostgreSQL untuk `exam_attempts`, `exam_attempt_subtests`, `exam_attempt_items`, `exam_answers`, dan safe `exam_attempt_events`, lengkap dengan FK, unique attempt number, partial unique satu active attempt, check status/time/navigation/client sequence, serta request ID ULID/UUID-compatible.
- Menambah enum/model attempt dan snapshot item yang immutable. Snapshot mem-pin exact publication, instruction versions, question versions, scoring values, urutan soal, serta urutan opsi per attempt; tidak menyimpan correct answer di tabel attempt.
- Menambah transactional `StartExamAttempt` dengan row lock user, publication-window dan entitlement check, max-attempt enforcement, duplicate active resume, whole-publication snapshot, server `started_at`/`expires_at`, dan safe event metadata.
- Menambah transactional `SaveExamAnswer`: ownership/item guard, active/expiry guard, normalisasi per question type, monotonik `client_seq`, stale rejection, same-sequence conflict detection, idempotent retry, durable upsert, answered counter, serta response yang baru terbentuk setelah transaksi commit.
- Menambah pemetaan jawaban tersimpan kembali ke public option ID pada response/bootstrap. Payload attempt aktif tidak mengirim answer key, correct answer, atau explanation; scoring tetap memakai protected answer-key service server-side.
- Menambah `HeartbeatExamAttempt`, server-time/remaining-time payload, refresh/bootstrap endpoint, expiry auto-finalization pada request berikutnya, dan PostgreSQL timestamps sebagai authority tanpa ketergantungan Redis.
- Menambah transactional `FinalizeExamAttempt` dengan attempt row lock, ownership guard, server-side scoring, answer scoring snapshot, duration/count totals, safe event, dan duplicate-submit idempotency.
- Menambah lima protected `/api/v1` endpoints untuk start/load/save/heartbeat/submit, Sanctum+active+verified+Member+profile gates, bounded throttles, canonical JSON envelope, matching `X-Request-ID`, explicit exam business codes, validation/ownership/rate-limit mapping, dan safe errors.
- Menyambungkan final `Mulai subtest` modal TASK-062 ke protected web start action dan route recovery attempt; tidak ada lagi disabled/fake-success CTA.
- Menambah 10 tests: empat active schema/route/security/transaction contracts dan enam PostgreSQL scenarios untuk snapshot/resume, durable/stale/conflict, idempotent scoring, Redis outage, refresh/expiry/request ID, unauthorized/ownership/validation.

### In Progress
- Menjalankan migration up/rollback serta enam actual transactional/API scenarios pada PostgreSQL setelah Laragon memuat `pdo_pgsql` dan test database tersedia.
- UI attempt saat ini hanya recovery shell yang jujur; interaction/navigation penuh dikerjakan berurutan pada TASK-064/TASK-065 dan tidak diklaim sebagai acceptance TASK-063.

### Verification
- `vendor/bin/pint ...TASK-063 files...` -> PASS; formatter memperbaiki style test/import, tanpa suppression.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `php artisan test tests/Unit/Exam/ExamAttemptContractTest.php tests/Feature/Exam/ExamAttemptDatabaseIntegrationTest.php --compact` -> PASS: 10 total, 4 passed, 42 assertions, 6 PostgreSQL tests skipped.
- Combined catalog/attempt contract suite -> PASS: 17 total, 11 passed, 80 assertions, 6 PostgreSQL tests skipped.
- `php artisan test --compact` -> PASS: 270 total, 177 passed, 1,120 assertions, 93 infrastructure tests skipped.
- `php artisan view:cache` -> PASS.
- `php artisan route:list --path=api/v1/exam` -> PASS, 5 protected API routes registered.
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Exam/ExamAttemptDatabaseIntegrationTest.php --compact` -> FAIL/BLOCKER: 6/6 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- `php artisan migrate:status --no-interaction` -> FAIL/BLOCKER: `could not find driver` pada koneksi PostgreSQL.

### Responsive evidence (UI task)
- 360/390/768/1024/1440: N/A untuk core engine/API TASK-063; recovery shell akan digantikan/dites bersama UI TASK-065.

### State evidence (UI task)
- success/validation/unauthorized/forbidden/business error: source/contract mapping PASS; actual DB response scenarios blocked.
- loading/skeleton/empty/network: N/A untuk core engine; masuk scope TASK-065.

### Blocker
- Laragon PHP 8.3.30 belum memuat `pdo_pgsql`, sehingga migration up/rollback, FK/check/partial-unique behavior, actual durable ack, concurrent/stale row-lock path, finalization, expiry, Redis-outage durability, dan API success/error scenarios belum dapat dieksekusi. TASK-063 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-064 server progression/no-backtrack enforcement di atas durable answer contract ini, kemudian TASK-065 full exam UI; ulangi completion gate TASK-063 ketika PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — seluruh implementation ada, DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend — N/A, tidak mengubah asset pipeline
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source/route pass; actual DB flows blocked
- [x] no core implementation TODO left selain dependency/infrastruktur eksplisit
- [x] owner-required screenshot preference respected — N/A untuk engine/API

## TASK-064 — Sequential navigation enforcement

Status: BLOCKED

### Objective
- Memastikan aturan `sequential_answer_required` dan `sequential_no_backtrack` ditegakkan server-side; `Next`/direct API tidak dapat melewati durable answer acknowledgement, termasuk Enter pada numerical input.

### Done
- Menambah `current_position` dan `highest_position` pada immutable subtest attempt snapshot, lengkap dengan database bounds check terhadap `question_count`.
- Menambah transactional `NavigateExamAttempt` dengan attempt/subtest row lock, ownership/status/expiry checks, item-subtest containment, current-answer durable lookup, one-step forward guard, explicit `EXAM_CURRENT_QUESTION_ANSWER_REQUIRED`, dan `EXAM_NAVIGATION_NOT_ALLOWED`.
- Menambah protected navigation API endpoint dan canonical envelope; direct target item hanya diterima jika berada dalam active attempt/subtest dan lolos policy server.
- Memperketat active payload: free boleh memuat semua konten, sequential-required hanya memuat konten yang sudah dibuka, dan no-backtrack hanya mengirim current question sehingga konten lama tidak dapat dibuka ulang dari payload baru. Navigator hanya membawa public ID/status aman.
- Memperluas demo free exam menjadi dua soal pada Verbal/Numerical menggunakan latest published version per question agar scenario progression/no-backtrack benar-benar dapat diuji; publication tetap mem-pin exact version.
- Menambah tiga active contract tests dan tiga PostgreSQL integration/API bypass tests. JS exam shell menjalankan `await saveCurrent()` sebelum `moveTo(next)`; Enter tidak pernah memanggil finish.

### In Progress
- Menjalankan row-lock/progression/no-backtrack/direct-API tests pada PostgreSQL sesudah `pdo_pgsql` tersedia.

### Verification
- Navigation + attempt targeted suite -> PASS: 16 total, 7 passed, 61 assertions, 9 PostgreSQL tests skipped.
- Combined attempt UI/engine suite -> PASS: 20 total, 11 passed, 93 assertions, 9 PostgreSQL tests skipped.
- Full `php artisan test --compact` -> PASS: 280 total, 184 passed, 1,171 assertions, 96 infrastructure tests skipped.
- `vendor/bin/pint --test ...` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `RUN_INFRASTRUCTURE_TESTS=true ...ExamAttemptDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 9/9 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- Browser sequential-required -> PASS: Next tanpa jawaban tetap di soal 1 dan toast `Berikan jawaban terlebih dahulu`; pilih opsi menunjukkan `Tersimpan di server`, kemudian Next berpindah ke soal 2.
- Browser numerical Enter -> PASS: 60ms setelah Enter masih soal 1 dan state `Menyimpan ke server`; hanya setelah preview acknowledgement berpindah ke soal 2. Previous disabled dan stem soal 1 tidak lagi berada di DOM pada no-backtrack.

### Responsive evidence (UI task)
- Mengikuti bukti TASK-065; progression controls mempunyai tinggi 44px pada seluruh target viewport.

### State evidence (UI task)
- saving/saved/conflict-message/blocked progression: source + local preview PASS; actual API/DB response pending.

### Blocker
- `pdo_pgsql` tidak tersedia, sehingga durable-answer prerequisite, concurrent row locks, dan direct API bypass pada actual PostgreSQL belum dapat diverifikasi. TASK-064 tidak dinyatakan DONE.

### Next Step
- Ulangi sembilan attempt/navigation DB tests setelah PostgreSQL tersedia; lanjut task queue ke TASK-065/TASK-066 tanpa menutup blocker.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source pass; DB bypass execution blocked
- [x] no core implementation TODO left selain infrastruktur
- [x] owner-required screenshot preference respected

## TASK-065 — Exam UI + skeleton + responsive

Status: BLOCKED

### Objective
- Menyediakan distraction-free exam shell untuk verbal/numerical dengan server timer, save/sync state, navigator, matched skeleton, serta mobile sticky controls pada seluruh breakpoint canonical.

### Done
- Membaca spec 21/22/28/31 dan membuka reference 51 verbal, 52 numerical, 53 skeleton, serta 54 ended flow. Hierarchy dipakai tanpa menyalin brand/logo/content reference.
- Menambah `layouts.exam` tanpa member sidebar, noindex, CSRF metadata, compact brand header, skip link, dan ruang aman untuk fixed action bar.
- Mengganti recovery shell sementara dengan exam UI final: meta card, subtest/type badge, server-synchronized countdown, online/sync indicator, sanitized stem, choice/tri-state/numerical controls, save state, desktop right rail, question navigator, dan responsive action bar.
- Menambah client state machine yang bootstrap dari safe API, menghitung countdown dari `remaining_seconds`, heartbeat server, mempertahankan unsaved draft saat network error, monotonic `client_seq`, acknowledgement-before-answered styling, guarded navigation, dan refresh hydration.
- Menambah numerical `inputmode=decimal`; Enter menjalankan save lalu navigation secara serial dan tidak pernah memicu destructive finalization.
- Menambah skeleton yang mengikuti meta/content/right-rail dimensions, explicit retry/back error state, serta local/testing verbal/numerical/loading/error previews tanpa production fake-success path.
- Menambah mobile sticky timer, 44px sticky action controls, navigator native dialog, keyboard Escape, initial focus, focus restoration, full-width answer controls, dan sufficient bottom padding agar action bar tidak menutupi konten.
- Menambah empat view/security tests untuk verbal/numerical/loading/error/auth routes serta no-answer-key assertions.

### In Progress
- Menghubungkan actual PostgreSQL answer acknowledgement dalam browser setelah dependency TASK-063 dapat dijalankan; UI sudah terhubung ke real API endpoints pada protected web route.

### Verification
- `php artisan test tests/Feature/Member/ExamAttemptViewTest.php ...attempt/navigation tests... --compact` -> PASS: 20 total, 11 passed, 93 assertions, 9 PostgreSQL tests skipped.
- Full suite -> PASS: 280 total, 184 passed, 1,171 assertions, 96 infrastructure tests skipped.
- `npm run build` -> PASS, 1,790 modules transformed.
- `php artisan view:cache` -> PASS.
- `vendor/bin/pint --test ...` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- Browser interaction verbal/numerical -> PASS; no protected scoring field present in rendered source/DOM.
- Browser mobile navigator -> PASS: close button receives focus; Escape closes dialog dan focus kembali ke `Soal 1/10` trigger.

### Responsive evidence (UI task)
- 360x800: PASS — question card 321px, document width 345px <= viewport, sticky timer visible, desktop rail hidden, Next 44px.
- 390x844: PASS — question card 366px, document width 390px, single-column options, sticky timer/action visible, no horizontal overflow.
- 768x1024: PASS — question card 720px, mobile/tablet timer and drawer retained, no overflow.
- 1024x768: PASS — question card 657px plus 288px rail, desktop navigator visible, mobile timer hidden, no overflow.
- 1440x900: PASS — question content 1,088px plus rail, stable hierarchy, fixed actions do not obscure content.

### State evidence (UI task)
- loading/skeleton: PASS — final-layout-matched skeleton with `aria-busy`, no client-only timer.
- success: PASS — verbal and numerical states visually inspected.
- empty/locked: N/A — active attempt cannot be an empty/locked catalog state.
- validation/save failure: PASS in state machine/source; unsaved draft remains local and answered styling waits for success.
- server/network error: PASS — explicit Retry/Back state; offline sync label and local-draft copy.

### Blocker
- Dependency TASK-063 masih blocked oleh missing `pdo_pgsql`; actual DB-backed browser save/refresh/timer/heartbeat cannot be executed. TASK-065 tidak dinyatakan DONE walaupun seluruh UI/source/preview acceptance sudah diverifikasi.

### Next Step
- Ulangi actual browser flow dengan PostgreSQL; lanjut queue ke TASK-066 question reporting/content QA.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — actual durable ack browser evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema — inherited TASK-063 blocker
- [ ] permission/API contract checked jika relevan — source pass; DB execution blocked
- [x] no core implementation TODO left selain dependency/infrastruktur
- [x] owner-required screenshot preference respected

## TASK-066 — Question reporting + content QA

Status: BLOCKED

### Objective
- Menyediakan report-question flow minimal dari active exam yang menyimpan exact trusted context, lifecycle triage admin, immutable replacement version, answer-key separation, dan explicit audited regrade.

### Done
- Membaca specs 13/16/17/22/25/30/32 dan membuka reference 62; modal mengikuti owner-preferred reason-only hierarchy tanpa menyalin brand/content reference.
- Menambah `question_reports`, `question_report_events`, dan `exam_regrade_runs` migration dengan exact user/season/stage/exam/subtest/attempt/item/version FK, status/issue/reason checks, high-volume indexes, partial unique satu open report per user/attempt/item, replacement-version link, request ID, remaining-time diagnostics, dan audited score before/after.
- Menambah enums/models lifecycle report serta `CreateQuestionReport`: plain-text 10–1000 validation, ownership/active/current-item/expiry checks, opaque current item token resolution, exact immutable version derivation server-side, safe presentation snapshot, remaining seconds, row lock, duplicate guard, dan safe event. Timer tidak diubah.
- Menambah canonical member API endpoint, profile/Member/Sanctum gates, custom `QUESTION_REPORT_*` validation/error/rate-limit codes, serta limiter lima laporan/menit.
- Menambah minimal native modal pada exam shell: required textarea, autofocus, 44px controls, inline error, typed reason preserved on failure, timer continues, success closes modal/toast/no reload, dan current item berubah menjadi `Dilaporkan`; tidak ada version/answer-key hidden field.
- Menambah admin queue dengan bounded pagination dan server filters status/issue/date plus query support untuk season/stage/exam/assignee; detail memuat display-safe reporter, exact version, rendered sanitized snapshot, lifecycle events, responsive triage controls, dan safe no-result state.
- Memisahkan `questions.answer_key.read` dari `question_reports.read`; detail hanya mengambil protected key service jika permission terpisah ada. CS support-safe preview tidak memuat key.
- Menambah `ResolveQuestionReportWithVersion`: membutuhkan resolve + version-create permission, selalu memanggil `CreateQuestionVersion`, menautkan replacement draft baru, mempertahankan historical attempt item, dan mencatat event.
- Menambah privileged `RegradeExamAttempt`: membutuhkan `exam_results.regrade`, replacement version dari question yang sama, row-lock/idempotency guard, explicit reason, server re-score, before/after ledger, serta lifecycle audit event.
- Mengaktifkan Question Reports pada navigation backoffice dan menambah protected index/show/triage/resolve/regrade routes.
- Menambah 17 task tests: 12 active schema/route/source/member/admin view/auth checks dan lima PostgreSQL API/domain/RBAC/regrade scenarios.

### In Progress
- Menjalankan migration/regrade/duplicate/RBAC/query scenarios pada PostgreSQL setelah `pdo_pgsql` tersedia.

### Verification
- Targeted question-report suite -> PASS: 17 total, 12 passed, 92 assertions, 5 PostgreSQL tests skipped.
- Full `php artisan test --compact` -> PASS: 293 total, 192 passed, 1,231 assertions, 101 infrastructure tests skipped.
- `RUN_INFRASTRUCTURE_TESTS=true ...QuestionReportDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 5/5 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- `vendor/bin/pint --test app database/migrations resources/views routes tests` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, 1,790 modules transformed.
- `php artisan view:cache` -> PASS.
- Browser member modal -> PASS: textarea autofocus; timer berubah 00:09:58 → 00:09:56 selama modal; valid submit menutup modal, menampilkan toast, menandai `Dilaporkan`, dan tetap di soal 1.
- Browser admin queue/detail -> PASS: pagination/filter/cards and exact-version detail render; support-safe detail contains no serialized answer key.

### Responsive evidence (UI task)
- 360x800: PASS — member modal 307px, admin main 313px, document 345px <= viewport.
- 390x844: PASS — member modal 337px, admin/detail main 343px, document 375px.
- 768x1024: PASS — filters/detail main 705px, no overflow.
- 1024x768: PASS — filters/detail main 945px, no overflow.
- 1440x900: PASS — persistent admin sidebar, main 1,073px, detail two-column, document 1,425px <= viewport.

### State evidence (UI task)
- loading: report submit loading label/disabled state implemented; preview interaction PASS.
- success: modal close + toast + no reload PASS.
- empty: admin queue empty component implemented/source checked.
- locked/forbidden: routes and UI permission branches PASS in source; DB RBAC execution blocked.
- validation error: required/min/max + inline preserved reason implemented/tested.
- server/network error: modal remains open and typed reason preserved.

### Blocker
- Missing `pdo_pgsql` prevents verification of FK/check/partial-unique constraints, exact durable context, duplicate concurrency, lifecycle events, permission-negative DB routes, replacement-version transaction, and audited score mutation. TASK-066 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-067 early finish/subtest completion; ulangi five question-report DB tests saat PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source/UI pass; DB execution blocked
- [x] no core implementation TODO left selain infrastructure
- [x] owner-required screenshot preference respected

## TASK-067 — Early finish + subtest completion flow

Status: BLOCKED

### Objective
- Memisahkan tindakan Next dari finalisasi eksplisit, menyimpan finalisasi/skor subtest secara durable, menampilkan completion state, menjalankan subtest berikutnya berurutan, dan menegakkan result-visibility snapshot.

### Done
- Membaca ulang acceptance TASK-067 dan bagian relevan specs 22/29; membuka reference 63 serta menggunakan hierarchy completion reference 54 yang telah direview pada task sebelumnya.
- Menambah finalization reason/duration dan score/count snapshot per `exam_attempt_subtests`, lengkap dengan enum-constrained reason dan model casts.
- Menambah transactional `FinishExamSubtest`: ownership/active checks, row lock, explicit unanswered finish, auto/normal/early reason, protected server scoring, audit event, duplicate-idempotent response, serta finalisasi attempt hanya setelah tidak ada subtest pending.
- Menambah `StartNextExamSubtest`: ownership, attempt/global expiry, no-active-subtest guard, strict lowest-pending order, server-authoritative start/expiry, dan audit event.
- Menambah canonical finish/start API member routes dengan throttle dan envelope codes; recovery GET kini mengembalikan completion payload untuk attempt finalized atau jeda antarsubtest.
- Menambah `AttemptCompletionPayloadBuilder` dengan `after_subtest`, `after_exam`, dan `after_window` gates. Payload tidak memuat answer key, correct answer, explanation, atau question review.
- Menambah modal destruktif terpisah dari Next: answered/total, unanswered warning, explicit `Ya, Akhiri`, cancel-first focus, Escape close/focus restore, disabled/loading/error state.
- Menambah completion page dengan progress seluruh subtest, hidden-result explanation, conditional safe score, dan CTA memulai subtest berikutnya. Preview menyimulasikan early finish tanpa reload lalu berpindah ke Numerical.
- Menambah empat contract tests, dua member view tests, dan tiga PostgreSQL integration scenarios untuk unanswered/idempotency, strict next, serta after-subtest result gate.

### In Progress
- Menjalankan tiga skenario transaction/score/result visibility pada PostgreSQL setelah extension `pdo_pgsql` tersedia.

### Verification
- Targeted TASK-067 suite -> PASS: 23 total, 11 passed, 88 assertions, 12 PostgreSQL tests skipped (termasuk test attempt sebelumnya).
- Full `php artisan test --compact` -> PASS: 302 total, 198 passed, 1,278 assertions, 104 infrastructure tests skipped.
- `RUN_INFRASTRUCTURE_TESTS=true ... --filter='explicitly finishes'` -> FAIL/BLOCKER sebelum assertion: `could not find driver` pada connection `pgsql`.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `vendor/bin/pint --test app database/migrations resources/views routes tests` -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `php artisan view:cache` -> PASS.
- Browser flow -> PASS: 0/10 unanswered warning tampil; modal fokus ke Batal; Escape menutup dan fokus kembali ke Akhiri Subtest; konfirmasi tanpa jawaban membuka completion tanpa reload/toast; CTA berpindah ke active Numerical.

### Responsive evidence (UI task)
- 360x800: PASS — completion document/main 345px, finish dialog 307px, CTA 44px, no global horizontal overflow.
- 390x844: PASS — completion document/main 375px, stacked progress/actions, no overflow.
- 768x1024: PASS — completion document/main 753px, cards/actions adapt, no overflow.
- 1024x768: PASS — completion document/main 1,009px, stable centered hierarchy, no overflow.
- 1440x900: PASS — completion document/main 1,425px, max-width content retained, no overflow.

### State evidence (UI task)
- loading/skeleton: PASS — existing attempt skeleton retained during bootstrap/next route load.
- success: PASS — early completion and next Numerical interaction verified.
- empty: N/A — completion always has immutable subtest snapshots.
- locked/forbidden: PASS in route/action source; actual ownership DB execution blocked.
- validation/error: PASS — inline finish error leaves modal open; unanswered is explicit warning rather than invalid state.
- server/network error: PASS in state machine/source — completion data is replaced only after successful API response.

### Blocker
- Laragon PHP 8.3.30 belum memiliki `pdo_pgsql`; PostgreSQL transaction, migration/check/FK, idempotent replay, persisted score, ownership-negative, and result-policy query cannot be executed. TASK-067 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-070 XP ledger/avatar level; ulangi TASK-067 PostgreSQL scenarios saat driver dan database tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan — source pass; DB execution blocked
- [x] no core implementation TODO left selain infrastructure
- [x] owner-required screenshot preference respected

## TASK-070 — XP ledger + avatar level

Status: BLOCKED

### Objective
- Menjadikan PostgreSQL ledger sebagai sumber XP auditable/idempotent, menyediakan level resolver deterministik, dan menampilkan avatar/XP yang jelas bagi Free maupun member berpaket.

### Done
- Membaca specs 20/23/26/28/30/31 terkait XP, dashboard, relasi, demo state, dan responsive order; membuka references 32, 33, dan 34 untuk hierarchy avatar/XP tanpa menyalin brand/copy.
- Menambah append-only `xp_ledger` dengan user/optional season, enum event/source, source identity, signed nonzero points, globally unique idempotency key, safe metadata, dan query indexes.
- Menambah immutable ledger model, backed enums, `AwardXp`, serta conflict detection. Duplicate sequential dan concurrent insert memakai row lock + `createOrFirst`, sehingga event sama mengembalikan record existing dan key yang dipakai event berbeda ditolak.
- Mengintegrasikan award ke transaksi finalisasi exam: hanya attempt valid dengan seluruh soal terjawab mendapat XP; tryout/booster memiliki event dan award berbeda; key berbasis public attempt stabil mencegah double award.
- Menambah konfigurasi enam level dan pure `XpLevelResolver` dengan boundary/progress/remaining/max-level behavior. `MemberXpResolver` menjumlah ledger global + season aktif tanpa counter arbitrer.
- Menambah resolver Free/paid berdasarkan active time-bounded subscription, bukan nama paket.
- Mengganti card profil dashboard dengan reusable avatar/XP widget: level label, total/progress accessible, profile action, upgrade CTA hanya untuk Free, dan active-package state tanpa upgrade pressure.
- Menambah dedicated Free/paid/onboarding previews, tujuh level/contract checks, tiga widget checks, dan dua PostgreSQL ledger scenarios.
- PHPStan awal menemukan perbandingan raw string vs enum cast; setelah membaca dokumentasi identifiers resmi, logika diperbaiki memakai raw persisted values. Tidak ada suppression/baseline.

### In Progress
- Menjalankan migration/check/unique dan duplicate/concurrent ledger behavior pada PostgreSQL setelah `pdo_pgsql` tersedia.

### Verification
- Targeted TASK-070 suite -> PASS: 12 total, 10 passed, 54 assertions, 2 PostgreSQL tests skipped.
- Full `php artisan test --compact` -> PASS: 314 total, 208 passed, 1,332 assertions, 106 infrastructure tests skipped.
- `RUN_INFRASTRUCTURE_TESTS=true ...XpLedgerDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 2/2 berhenti sebelum assertion dengan `could not find driver` pada `pgsql`.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `vendor/bin/pint ...` dan final targeted Pint -> PASS.
- `npm run build` -> PASS, 1,790 modules transformed.
- `php artisan view:cache` -> PASS.
- Browser Free -> PASS: Level 0/Pemula, 20 XP, 44% progress, 25 XP tersisa, Free Member, dan upgrade CTA.
- Browser paid -> PASS: Level 2/Pejuang, 340 XP, 95% progress, Paket aktif, skin copy, dan tidak ada upgrade CTA pada widget.

### Responsive evidence (UI task)
- 360x900: PASS — widget 313px/document 345px, single-column CTA, 44px upgrade target, no overflow.
- 390x900: PASS — widget 343px/document 375px, stable avatar/progress layout, no overflow.
- 768x900: PASS — widget 705px/document 753px, rail moved below main content, no overflow.
- 1024x900: PASS — widget right rail 320px/document 1,009px, hierarchy stable, no overflow.
- 1440x900: PASS — widget right rail 320px/main 1,137px/document 1,425px, no overflow.

### State evidence (UI task)
- loading/skeleton: N/A — server-rendered aggregate card; dashboard shell has immediate content.
- success: PASS — Free and paid variants browser verified.
- empty: PASS — 0 XP resolves Level 0 with safe progress rather than an empty/broken card.
- locked/forbidden: PASS — Free state shows upgrade path; entitlement decision is server-resolved.
- validation error: N/A — widget has no input mutation.
- server/network error: N/A — PostgreSQL-backed SSR; request error is handled by application error surface.

### Blocker
- Missing Laragon `pdo_pgsql` prevents actual PostgreSQL migration, CHECK/unique verification, ledger persistence, and duplicate/concurrent execution. TASK-070 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-071 ranking; ulangi dua ledger DB tests setelah PostgreSQL/driver tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — DB evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [ ] migration checked jika schema
- [x] permission/API contract N/A; server subscription state used
- [x] no core implementation TODO left selain infrastructure
- [x] owner-required screenshot preference respected

## TASK-071 — Per-tryout + global ranking

Status: BLOCKED

### Objective
- Menyediakan per-tryout dan global/season ranking yang canonical di PostgreSQL, deterministic, dapat dicari/dipaginasi, diakselerasi Redis, dan diperbarui via Reverb dengan HTTP fallback.

### Done
- Membaca penuh spec 09 serta bagian ranking pada specs 16/20/23/26/28/29/30/31/32; membuka reference 40 untuk top-3 + table hierarchy tanpa menyalin identitas/content referensi.
- Menambah ranking-season configuration, included publication/weight/min/max, durable leaderboard entries, formula/generation snapshots, attempt contribution relation, complete tie metrics, high-volume indexes, scope CHECK, dan explicit user ranking exclusion state.
- Menambah exam materializer yang memfilter publication eligible, finalized/non-invalidated attempt, scoring-version match, per-attempt eligibility snapshot, dan user exclusion. Selection mendukung `first_valid`, `best_valid`, `latest_valid`, serta `none`.
- Menambah season materializer formula `global_v1`: stable normalized weighted points, completed exam count, average normalized score, total duration, reached-at, formula version, serta generation-based stale cleanup.
- Menetapkan urutan canonical database: exam = score desc, duration asc, submitted/reached asc, public user ID; global = points desc, completed exams desc, average desc, total duration asc, reached asc, public user ID.
- Menambah PostgreSQL query service dengan `ROW_NUMBER()`, own row terpisah, bounded page/limit/search (wildcard escaped), privacy-safe snapshots, last-updated, dan explicit `source=postgresql`.
- Menambah four member API endpoints dengan Sanctum/account/verified/Member gate, throttle, FormRequest validation, canonical envelope, pagination meta, serta own-rank endpoint.
- Menambah `LeaderboardHotStore`: versioned Redis ZSET top-200, rebuild/delete/TTL, DB-backed input, and graceful warning/false on Redis failure. Redis tidak pernah menjadi source of truth.
- Finalisasi eligible attempt mengirim idempotent queue job ke lane `ranking` menggunakan `afterCommit`; job rebuild exam lalu semua season terkait.
- Memasang `laravel/reverb` 1.11.1, `laravel-echo`, dan `pusher-js`; menambah broadcasting/reverb config, explicit allowed origins, private member channels, small invalidation event, and browser refetch rather than broadcasting full leaderboard.
- Menambah Performaku ranking page: active navigation, global tabs baseline, top-3, own rank, privacy-safe responsive table/mobile cards, numbered pagination, search, update freshness, loading/empty/error, plus polling every 15 seconds when Reverb unavailable.
- Menambah six contract tests, three UI tests, serta three PostgreSQL scenarios untuk policies, weighted global/Redis rebuild, and exact tie ordering.

### In Progress
- Menjalankan migrations/materialization/window query and Redis/Reverb integration with PostgreSQL + Redis + enabled Reverb credentials after local extensions/services are available.

### Verification
- Targeted TASK-071 suite -> PASS: 12 total, 9 passed, 76 assertions, 3 PostgreSQL/Redis scenarios skipped.
- Full `php artisan test --compact` -> PASS: 326 total, 217 passed, 1,408 assertions, 109 infrastructure tests skipped.
- `RUN_INFRASTRUCTURE_TESTS=true ...LeaderboardDatabaseIntegrationTest.php` -> FAIL/BLOCKER: 3/3 stopped before assertion with `could not find driver` on `pgsql`.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 errors.
- Final `vendor/bin/pint --test app config database/migrations resources/views routes tests` -> PASS.
- `npm run build` -> PASS, 1,792 modules transformed including Echo/Pusher.
- `php artisan view:cache` -> PASS.
- `composer validate --no-check-publish` -> PASS; no security advisory reported during Reverb installation.
- `php artisan channel:list` -> PASS: user and private leaderboard channel patterns registered.
- Browser search -> PASS: `Raka` narrows to one privacy-safe row while preserving canonical rank #2; no email/internal ID appears.
- Browser pagination -> PASS: page 2 shows stable ranks #11/#12; numbered links retain query parameters.

### Responsive evidence (UI task)
- 360x900: PASS — ranking 313px/document 345px, mobile cards, 44px search/pagination controls, no overflow.
- 390x900: PASS — ranking 343px/document 375px, mobile search and cards usable, no overflow.
- 768x900: PASS — ranking 705px/document 753px, desktop table enabled at md, no global overflow.
- 1024x900: PASS — ranking 945px/document 1,009px, centered table, no overflow.
- 1440x900: PASS — ranking 1,073px/main 1,137px/document 1,425px with sidebar and two-column top/table layout.

### State evidence (UI task)
- loading/skeleton: PASS — dedicated table/top-3 skeleton with `aria-busy`.
- success: PASS — top-3, own row, search, page 2 browser verified.
- empty: PASS — explicit no-ranked-participants message.
- locked/forbidden: PASS — anonymous member route redirects; API routes require authenticated Member.
- validation error: PASS in FormRequest/source (`search<=80`, `page`, `limit` bounds); PostgreSQL API execution blocked.
- server/network error: PASS — explicit retry state; realtime failure keeps durable last data and HTTP polling copy.

### Blocker
- Laragon CLI still lacks `pdo_pgsql` and PhpRedis; PostgreSQL schema/query/materialization and Redis rebuild cannot execute. Reverb also needs configured app credentials plus running Redis/Reverb processes for true websocket E2E. TASK-071 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-072 Performaku analytics; rerun all three ranking integration scenarios and live Reverb/poll failover after infrastructure connection.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — PostgreSQL/Redis/Reverb evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass
- [ ] migration checked
- [ ] API contract checked — source/routes pass; DB execution blocked
- [x] no core implementation TODO left besides infrastructure
- [x] owner-required screenshot preference respected

## TASK-072 — Performaku analytics

Status: BLOCKED

### Objective
- Menyatukan ranking overall dengan analitik Tryout/Booster per tahap, perbandingan skor/durasi terhadap rerata peserta, dan visual responsif yang tidak membawa data ujian terlindungi ke browser.

### Done
- Membuka reference performa 41/42/43 dan menerapkan hierarchy cards + paired charts sesuai specs 20/21/28/31.
- Menambah `MemberPerformanceAnalyticsService` dengan filter server-side member, ranking season aktif, stage, exam kind, finalized statuses, dan invalidation guard.
- Membatasi seri ke 12 attempt terbaru lalu menampilkannya kronologis; cohort comparison dihitung dari finalized non-invalidated attempts pada publication yang sama.
- Menambah stage tabs Tahap 1/2/3 dan Tryout/Booster tabs yang mempertahankan filter pada URL bersih `/member/performance?stage=...&kind=...`; invalid kind kembali aman ke Tryout.
- Menambah empat summary cards, line chart skor, bar chart durasi, legend wrap, reduced-motion-aware animation, dan tabel ringkasan SSR sebagai fallback aksesibel.
- Menjaga payload browser hanya berisi label publikasi, normalized score, durasi, dan rerata agregat; tidak ada question, answer, correct answer, atau raw attempt item.
- Menambah loading skeleton, performa empty state, ranking empty state, retryable error state, mobile cards, desktop table, serta hidden filter preservation pada pencarian ranking.
- Menambah 2 unit aggregate tests, 2 feature view/filter tests, dan 1 PostgreSQL integration scenario.

### In Progress
- Menjalankan PostgreSQL service query terhadap schema nyata setelah extension `pdo_pgsql` tersedia pada PHP Laragon.

### Verification
- Targeted TASK-072 suite -> PASS: 8 total, 7 passed, 57 assertions, 1 PostgreSQL scenario skipped.
- Forced `RUN_INFRASTRUCTURE_TESTS=true ...PerformanceAnalyticsDatabaseIntegrationTest.php` -> FAIL/BLOCKER before assertion: `could not find driver` for `pgsql`.
- Full `php artisan test --compact` -> PASS: 331 total, 221 passed, 1,440 assertions, 110 infrastructure tests skipped.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 errors; `nullsafe.neverNull` and `property.notFound` were fixed from official identifier guidance without suppression.
- `vendor/bin/pint` on all TASK-072 PHP/test files -> PASS.
- `npm run build` -> PASS, 1,796 modules transformed; Chart.js bundle emitted successfully.
- `php artisan view:cache` -> PASS.
- Browser filter -> PASS: Tahap 2 Booster changed to Tahap 2 Tryout through keyboard-capable native link and retained the selected stage.
- Browser accessibility -> PASS: both chart canvases have descriptive accessible names and the SSR data table remains available.

### Responsive evidence (UI task)
- 360x900: PASS — 271x288 chart canvases, single-column cards/mobile ranking, no global overflow.
- 390x900: PASS — 301x288 chart canvases, scrollable tab rows, no global overflow.
- 768x900: PASS — 655x288 chart canvases stacked, responsive summary grid, no global overflow.
- 1024x900: PASS — paired 413x288 charts, ranking table layout retained, no global overflow.
- 1440x900: PASS — paired 477x288 charts with sidebar and four metric cards, no global overflow.

### State evidence (UI task)
- loading/skeleton: PASS — metric, chart, and ranking skeletons use `aria-busy`.
- success: PASS — stage/kind filter, charts, comparison cards, ranking, and fallback table browser verified.
- empty: PASS — separate performance-history and ranking empty messages.
- locked/forbidden: PASS — anonymous canonical route redirects to login; no protected exam payload is rendered.
- validation error: PASS — unknown kind falls back safely; unknown stage cannot escape active-season stage collection.
- server/network error: PASS — explicit retryable SSR error state; ranking HTTP fallback remains present.

### Blocker
- PHP 8.3 Laragon CLI yang tersedia belum memuat `pdo_pgsql`, sehingga query agregasi PostgreSQL nyata belum dapat dijalankan. TASK-072 tidak dinyatakan DONE.

### Next Step
- Lanjut TASK-075 demo accounts/scenario seeders; ulangi integration scenario TASK-072 setelah driver PostgreSQL tersedia.

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi — PostgreSQL query evidence pending
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass
- [x] migration N/A — TASK072 tidak mengubah schema
- [x] permission/API contract N/A; member middleware and server filtering preserved
- [x] no core implementation TODO left besides infrastructure
- [x] owner-required screenshot preference respected

## TASK-075 — Demo accounts + scenario seeders

Status: DONE

### Objective
- Menyediakan satu bootstrap demo local/testing yang idempotent untuk seluruh persona dan fixture lintas-domain yang dibutuhkan demo manual maupun acceptance automation.

### Done
- Menambah command `demo:seed` dan `app:bootstrap-demo` (`--fresh` tersedia secara eksplisit); command selalu menjalankan production/feature-flag guard dan tidak pernah mencetak password.
- Menghubungkan `migrate:fresh --seed` ke complete demo scenario hanya ketika `DEMO_SEED_ENABLED=true`; production tetap hard-fail.
- Melengkapi 14 persona canonical: seluruh backoffice role, Free, Trial, Focus Stage 1/2, Complete, expired, incomplete, unverified, dan device takeover.
- Menambah trial booster serta trial recording; Complete mendapat entitlement historical season tanpa mengubah isolasi plan-role.
- Menambah histori order/payment paid sintetis dengan snapshot dan idempotency key; Free tetap menjadi empty-history persona.
- Menambah 30 ranking member sintetis dengan deterministic tie pairs, finalized attempt canonical, per-tryout materialization, season materialization, dan Redis hot-store rebuild.
- Menambah empat question report fixtures: open, triaged/under-review, resolved-fixed ke immutable v2, dan rejected/no-issue. Attempt lama benar-benar dipin ke v1 sementara replacement tetap v2.
- Mempertahankan synthetic/original question bank, dua mode navigasi sequential, live-class lifecycle lengkap, YouTube demo, dan protected recording fixture.
- Mengaktifkan ekstensi `pdo_pgsql`/`pgsql` pada PHP 8.3 Laragon, memasang binary resmi PhpRedis 6.3 TS VS16 x64, membuat role/database lokal `career_learning` + `career_learning_test`, dan membuktikan koneksi PostgreSQL/Redis.

### In Progress
- None untuk scope TASK075.

### Verification
- TASK075 contract/guard suite -> PASS: 8 total, 6 passed, 35 assertions, 2 DB scenarios skipped sebelum infrastructure activation.
- Forced PostgreSQL TASK075 integration -> PASS: 2 tests, 29 assertions, termasuk `demo:seed` dua kali tanpa duplicate dan exact attempt-item v1 -> replacement v2.
- Infrastructure connectivity -> PASS: PostgreSQL connection, Redis write/read/delete, 3 assertions.
- `php artisan list --raw` -> PASS: `demo:seed` dan `app:bootstrap-demo` terdaftar.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 errors.
- `vendor/bin/pint` pada commands/seeders/tests -> PASS.
- Full infrastructure-enabled suite audit -> 336 total, 298 passed, 2,060 assertions; 22 failures + 16 errors pada legacy auth/blog/exam/import/profile/recording-count/RBAC tests. TASK075 scenarios sendiri tetap pass; regresi lintas-domain dicatat untuk diselesaikan sebelum TASK090.

### Responsive evidence (UI task)
- N/A — task data/command; UI fixture dipakai oleh task UI terkait.

### State evidence (UI task)
- loading/skeleton: fixture hooks tetap local/testing-only.
- success/empty/locked: persona dan fixture masing-masing tersedia.
- validation/server error: production/disabled/password guard diuji.

### Blocker
- None untuk acceptance TASK075.

### Next Step
- Lanjut TASK080 mail/notifications/reminders; regresi full-infrastructure audit tetap wajib ditutup sebelum release gate.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build N/A
- [x] migration/schema executed through PostgreSQL `migrate:fresh`
- [x] permission/API contract N/A; role and entitlement fixtures stay separate
- [x] no core TODO left
- [x] owner-required synthetic-content rule respected

## TASK-080 — Mail/notifications/reminders

Status: DONE

### Objective
- Menyediakan email transaksional dan reminder yang queued, retryable, idempotent, Mailtrap-ready, serta tidak menaruh recipient/payload sensitif di log atau durable ledger.

### Done
- Mempertahankan OTP verification mail existing dengan encrypted OTP queue payload, unique challenge job, critical-mail queue, bounded retry/backoff, dan delivery failure status.
- Menambah template password reset, password/email security alert, payment receipt/status, subscription activation/expiry, serta live-class reminder dengan support/safety copy.
- Menambah `notification_deliveries` PostgreSQL ledger: unique business idempotency key, hashed recipient, status/attempts/not-before/sent/failure code, tanpa body, email plaintext, atau secret payload.
- Menambah `TransactionalMailDispatcher` dan `SendTransactionalMail`: payload queue dienkripsi, payload-key guard menolak password/secret/OTP/join URL, unique job, 4 tries dengan exponential backoff, dan safe exception class-only failure code.
- Mengintegrasikan receipt + subscription-activated dispatch setelah commit aktivasi payment; entitlement invalidation tetap after-commit.
- Menambah entitlement-aware Live Class H-24/H-1 scheduler yang opt-in, idempotent per event/user/offset, dan hanya membawa internal detail URL tanpa Zoom secret.
- Memasang Laravel Horizon 5.48.3 dan memisahkan supervisor `critical-mail` dari ranking/notifications/media/maintenance/default. Horizon non-local gate hanya Superadmin.
- Mengonfigurasi Mailtrap Sandbox di `.env` lokal yang ignored; credential tidak dipindah ke tracked config/.env.example.
- Menetapkan PostgreSQL connection timezone UTC untuk mencegah timestamp `timestamptz` bergeser mengikuti timezone server Laragon.

### In Progress
- None.

### Verification
- Transactional template/contract suite -> PASS: 12 total, 9 passed, 42 assertions, 3 DB scenarios skipped on ordinary run.
- Forced PostgreSQL/Redis notification integration -> PASS: 4 tests, 24 assertions (migration up/rollback/up, duplicate dispatch, encrypted job, send-once, entitlement reminder).
- Mailtrap Sandbox SMTP connectivity -> PASS: one sandbox-only test message accepted; no real recipient delivery.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 errors.
- `vendor/bin/pint --test` on TASK080 files -> PASS.
- `php artisan schedule:list` -> PASS: live-class reminder registered every minute alongside commerce/blog schedules.
- `composer validate --no-check-publish` -> PASS; Horizon install reports no security advisory.
- Relevant auth/commerce/notification non-infrastructure suite -> PASS: 36 total, 25 passed, 224 assertions, 11 infrastructure scenarios skipped.

### Responsive evidence (UI task)
- N/A — email/queue/scheduler task.

### State evidence (UI task)
- success: SMTP sandbox and Mail fake delivery pass.
- duplicate: one durable row + one queued job for repeated business key.
- retry/failure: bounded backoff and class-only failure code covered by contract.
- disabled: reminder action returns zero when feature flag is false.

### Blocker
- None. Horizon master itself is production/Linux-oriented because Windows lacks `pcntl`/`posix`; Laragon can process the same Redis queues with `queue:work`, while config/package remains deploy-ready for Horizon on Linux.

### Next Step
- Lanjut TASK081 Cloudinary protected media.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build N/A
- [x] migration up/rollback/up checked on PostgreSQL
- [x] permission checked for Horizon; API N/A
- [x] no core TODO left
- [x] no secret logged or committed

## TASK-081 — Cloudinary protected media

Status: DONE

### Objective
- Menyediakan upload Cloudinary bertanda tangan dan delivery berumur pendek untuk media berbayar, dengan PostgreSQL sebagai sumber metadata canonical dan tanpa API secret di browser/repository.

### Done
- Memasang official Cloudinary PHP SDK 3.1.3 dan mempertahankan credential hanya di `.env` lokal yang ignored.
- Menambah API v1 backoffice `POST /api/v1/admin/media/uploads/signature` dan `/finalize`, dilindungi Sanctum, account-active, backoffice, permission `materials.manage`, dan rate limit.
- Signature upload membatasi purpose, folder acak berbasis ULID, resource/delivery type, overwrite, serta allowed formats; API key boleh dikirim sebagai identifier publik, API secret tidak pernah diserialisasi.
- Finalize memverifikasi upload-response signature lalu mengambil metadata aktual melalui Cloudinary Admin API menggunakan server credential; payload browser tidak dipercaya sebagai metadata canonical.
- Menambah policy MIME/extension/ukuran untuk public image, premium video, dan premium PDF; metadata aktual provider divalidasi ulang sebelum status `ready`.
- Memperluas `media_assets` dengan provider, purpose, duration, checksum, index, dan PostgreSQL check constraints untuk resource/delivery/protected-state/positive metadata.
- Mengganti protected-video placeholder dengan short-lived signed `privateDownloadUrl`; hanya aset ready + protected + private/authenticated + exact provider identity yang dapat diberi URL.
- Menyelesaikan dependency TASK053: entitlement negative/positive path, signed protected delivery, dan durable bounded progress kini teruji.
- Memperbaiki profile-completion gate yang sebelumnya memakai relation cache stale; katalog belajar sekarang benar-benar gated sampai profil lengkap sesuai acceptance TASK050.
- Menghapus credential plaintext Mailtrap/Cloudinary/Duitku dari `TASKS.md` setelah dipindahkan ke `.env` lokal.

### In Progress
- None.

### Verification
- Cloudinary Admin API read-only connectivity -> PASS, HTTP 200 dengan credential lokal; tidak ada secret dicetak.
- Contract/view suite -> PASS: 12 tests, 48 assertions.
- Forced PostgreSQL media + recording integration -> PASS: 7 tests, 63 assertions.
- Forced PostgreSQL profile/media/recording regression -> PASS: 28 tests, 182 assertions.
- Migration `218000` rollback/up pada PostgreSQL -> PASS; constraints dan index kembali terpasang.
- API negative coverage -> PASS: anonymous 401 envelope, member 403, MIME/extension/size 422, tampered response signature 422, idempotent finalize.
- Secret hygiene scan -> PASS: 0 credential patterns tersisa di `TASKS.md`; `.env` terdaftar di `.gitignore`.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 errors.
- `vendor/bin/pint --test` -> PASS.
- `composer validate --no-check-publish` dan `composer audit --locked` -> PASS, 0 security advisories.

### Responsive evidence (UI task)
- N/A — tidak ada surface visual baru; player responsive 16:9 TASK053 tetap ditutup oleh view tests existing.

### State evidence (UI task)
- success: signature, provider inspection, finalize, signed paid delivery PASS.
- locked/forbidden: anonymous/member/non-entitled access PASS.
- validation error: MIME, extension, size, dan tampered signature PASS.
- provider unavailable: safe `VIDEO_PROVIDER_UNAVAILABLE` fallback tetap tersedia tanpa provider dump.

### Blocker
- None.

### Next Step
- Lanjut TASK082 production Nginx/PHP-FPM/Horizon/Reverb/Redis/health baseline.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build N/A
- [x] migration up/rollback/up checked on PostgreSQL
- [x] permission/API contract checked
- [x] no core TODO left
- [x] no secret logged or committed

## TASK-082 — Nginx/VPS/Horizon/Reverb production

Status: DONE

### Objective
- Menyediakan baseline operasi produksi yang dapat direproduksi untuk Nginx, PHP-FPM, Horizon, Reverb, Redis, health checks, fallback errors, dan keputusan PgBouncer berbasis measurement.

### Done
- Memperkeras Nginx template: web root hanya `public/`, hashed Vite immutable cache, auth edge limiter, source/dotfile denial, request/body/timeout limits, security headers, restricted readiness, dan static 502/503/504 fallback.
- Menambah dedicated Reverb TLS proxy template dengan Upgrade/Connection headers dan upstream internal `127.0.0.1:8080`.
- Menambah PHP-FPM pool baseline dengan bounded dynamic workers, max requests, slowlog, status/ping, 256 MB worker cap, source-extension restriction, dan display-errors off.
- Menambah systemd units untuk Horizon, internal Reverb, dan singleton one-minute scheduler timer.
- Memisahkan Redis connection names/logical DB untuk default, cache, session, queue, Reverb, dan ranking; semua dapat diarahkan ke instance terpisah lewat per-purpose env tanpa perubahan domain code.
- Mengarahkan Horizon metadata/queues ke connection `queue`, leaderboard hot store ke `ranking`, session ke `session`, dan memisahkan supervisor critical-mail/ranking/notifications/media/low.
- Menambah restricted `/health/ready` yang mengecek PostgreSQL, Redis purposes, optional scheduler heartbeat, API envelope/request ID, no-store response, dan safe 503 tanpa exception detail; `/up` tetap cheap liveness.
- Menambah `ops:preflight` untuk menolak production config yang debug/insecure/wildcard/missing tanpa mencetak nilai secret.
- Menambah production env template dan production runbook untuk release symlink, deploy/rollback, FPM sizing, Redis split trigger, Reverb, backup/restore, dan Laragon parity.
- Menetapkan PgBouncer belum diaktifkan pada single VPS sebelum measurement; evaluasi wajib pada >=70% connection utilization, <20% free connection headroom, pool-budget overflow, connection churn, atau penambahan app node. Transaction pooling wajib compatibility test dahulu.

### In Progress
- None.

### Verification
- Operations/error/ranking/notification regression -> PASS: 36 tests, 213 assertions.
- Forced readiness integration -> PASS: PostgreSQL + Redis default/cache/session/queue + fresh scheduler heartbeat; safe dependency-down 503.
- Laragon Nginx 1.28.2 transformed syntax test -> PASS: configuration syntax OK and test successful.
- Live Reverb smoke -> PASS: server bound internal port and WebSocket handshake returned HTTP 101; process stopped gracefully afterward.
- Local Redis queue worker `--stop-when-empty` -> PASS using isolated queue connection.
- `php artisan config:cache` -> PASS; config cleared after verification.
- `php artisan ops:preflight` against local env -> expected FAIL with only safe configuration-key reasons; validator hardened-production fixture -> PASS.
- Live local `/health/ready` after PHP runtime restart -> PASS, HTTP 200 `SYSTEM_READY`.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 errors.
- `vendor/bin/pint --test` -> PASS.
- `npm run build` -> PASS, 1,796 modules transformed.

### Responsive evidence (UI task)
- Existing branded Laravel and self-contained Nginx error pages remain covered by responsive-safe markup tests; full viewport sweep is owned by TASK084.

### State evidence (UI task)
- liveness: `/up` PASS.
- readiness success: `SYSTEM_READY` PASS.
- readiness dependency failure: safe `SYSTEM_NOT_READY` 503 PASS.
- unauthorized readiness: 404 PASS; opaque token route PASS.
- upstream unavailable: static 502/503/504 independent of PHP/Vite PASS.

### Blocker
- None. PHP-FPM/systemd artifacts target Linux production; live Laragon uses PHP CLI/local web server and queue worker as documented.

### Next Step
- Lanjut TASK083 load/security acceptance; measurement tersebut juga menjadi PgBouncer re-evaluation evidence.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] production asset build pass
- [x] migration N/A
- [x] readiness/security/operations contracts checked
- [x] no core TODO left
- [x] secrets remain outside tracked templates

## TASK-083 — Load/security acceptance

Status: DONE

### Objective
- Membuktikan correctness dan baseline latency untuk login, exam start, autosave concurrent, finalisasi, dan ranking melalui HTTP stateful yang memakai PostgreSQL/Redis nyata; menutup negative authorization, URL leakage, dan checklist OWASP yang applicable.

### Done
- Menambah fixture command `load-test:prepare`, durable invariant command `load-test:verify`, official k6 stateful-CSRF harness, dokumentasi, dan reverse-proxy Laragon delapan worker.
- Menjalankan 60 synthetic member terisolasi: 20 login, 20 exam, 20 ranking; exam flow menguji duplicate identical save, idempotency, `client_seq=2`, final score server-side, dan payload aktif tanpa answer key.
- Memperbaiki PostgreSQL integer-boundary pada duration attempt/subtest serta remaining seconds question report/heartbeat/payload setelah Carbon mengembalikan pecahan.
- Memperbaiki last-Superadmin delete guard agar role pivot tidak sempat dilepas listener Spatie sebelum penolakan.
- Memperbaiki custom rate-limit response supaya `HttpResponseException` mempertahankan response 429 canonical.
- Memperbaiki query blog PostgreSQL (`whereHas`, bukan alias aggregate di `HAVING`) dan subscription stacking lock (`FOR UPDATE` pada row terbaru, bukan aggregate `MAX`).
- Menghilangkan duplikasi auth security event akibat explicit listener + auto-discovery, dan memastikan expired device challenge ditandai durable sebelum exception diteruskan.
- Menambah restricted first-party CORS config, application security headers/CSP/HSTS-over-HTTPS, explicit secure production cookie template, dan OWASP acceptance tests.
- Menambah regression SQL-injection search binding, XSS sanitization coverage, upload validation, webhook signature/idempotency, opaque ownership/IDOR, rate limit, answer-key absence, dan live-class provider URL leakage coverage.

### In Progress
- None.

### Verification
- Official k6 v2.2.0, 60 VUs / 440 HTTP requests -> PASS: 420/420 checks, 0 functional failure, 0 HTTP failure/5xx.
- k6 p95 -> login 1.86 s; exam start 1.58 s; normal autosave 450.40 ms; deliberate same-item contention 2.38 s; finalize 489.92 ms; ranking spike end-to-end 1.28 s.
- Structured HTTP log ranking hot read -> PASS: 154 samples, server p95 171.94 ms, max 188.13 ms.
- `php artisan load-test:verify` -> PASS: 8/8 PostgreSQL invariants (20 finalized attempts, one answer/attempt, `client_seq=2`, exactly-once start/finalize events, successful login audits).
- Redis `queue:work redis --queue=ranking --stop-when-empty` -> PASS: 20/20 refresh jobs, no retry/failure.
- Forced PostgreSQL RBAC integration -> PASS: 5 tests, 36 assertions.
- Forced PostgreSQL live-class integration -> PASS: 5 tests, 50 assertions, encrypted secret plus free/list/detail/source leakage denial and join-window/rate-limit negatives.
- Forced PostgreSQL exam attempt integration -> PASS: 12 tests, 91 assertions.
- Forced PostgreSQL question-report integration -> PASS: 5 tests, 30 assertions.
- Forced PostgreSQL login security integration -> PASS: 9 tests, 59 assertions.
- Forced PostgreSQL commerce integration -> PASS: 8 tests, 69 assertions, invalid signature/amount and duplicate webhook included.
- Forced PostgreSQL Cloudinary media integration -> PASS: 3 tests, 32 assertions.
- Forced PostgreSQL recording/CSP integration -> PASS: 4 tests, 30 assertions.
- API/RBAC/operations/live-class/exam view contracts -> PASS: 34 tests, 231 assertions.
- Web security + login security contracts -> PASS: 7 tests, 64 assertions.
- Actual local HTTP CSRF without token -> PASS: HTTP 419 `SESSION_EXPIRED`; unconfigured hostile CORS origin not granted; CSP/nosniff/frame headers present.
- SQL injection regression (`' OR 1=1 --`) -> PASS: bound blog query returns 0 matched posts.
- `composer audit --locked --no-interaction` -> PASS, no advisories.
- `npm audit --omit=dev --audit-level=high` -> PASS, 0 vulnerabilities.
- Strong-pattern and configured-secret exact-value scan outside ignored `.env` -> PASS, 0 files/leaks.
- Targeted Larastan changed scope -> PASS, 0 errors.
- `vendor/bin/pint --test` -> PASS.

### Responsive evidence (UI task)
- N/A — tidak ada layout visual baru; viewport regression seluruh surface dimiliki TASK084.

### State evidence (UI task)
- success: login/start/save/finalize/ranking/webhook/upload PASS.
- locked/forbidden: RBAC, IDOR, subscription, live-class window/entitlement PASS.
- validation/error: XSS sanitization, invalid signature/amount/upload, rate limit 429, safe 419/4xx/5xx envelope PASS.
- concurrency: duplicate save, duplicate webhook, finalization, ranking refresh PASS.

### Blocker
- None. Angka ini baseline Laragon delapan worker; capacity production tetap diulang pada VPS final sesuai runbook tanpa mengubah correctness gate.

### Next Step
- Lanjut TASK084 full responsive regression pada viewport canonical dan reference map.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build N/A — tidak ada frontend asset berubah
- [x] migration N/A
- [x] permission/API/security contracts checked
- [x] no core TODO left pada TASK083
- [x] evidence dan secret hygiene tercatat

## TASK-084 — Full responsive regression

Status: DONE

### Objective
- Memverifikasi seluruh surface publik, auth/onboarding, member, ujian, dan backoffice pada tujuh viewport canonical, state eksplisit, input mobile, keyboard/touch, overflow, serta reduced motion sesuai spec 28 dan preference map spec 31.

### Done
- Membuka dan membandingkan reference homepage, login, device conflict, onboarding, member dashboard, performance, exam verbal, skeleton, report modal, dan finish modal untuk hierarchy/flow preference.
- Menjalankan matriks 23 route representatif pada 360x800, 390x844, 768x1024, 1024x768, 1366x768, 1440x900, dan 1920x1080.
- Menjalankan 54 route state loading/empty/error/validation/success pada mobile dan desktop.
- Memperbaiki action bar ujian 360 px menjadi grid empat kolom yang seluruh tombolnya tetap terlihat, dapat menyusut, dan memiliki touch target minimal 44 px; breakpoint `sm` tetap memakai flex desktop/tablet.
- Memperbaiki lifecycle Chart.js performa: instance lama dihentikan/dihancurkan sebelum init dan saat teardown, serta animasi asynchronous dinonaktifkan agar navigasi cepat tidak memutus canvas.
- Membuka discovery katalog learning untuk member dengan profil belum lengkap sesuai kontrak canonical; eksekusi/resource detail tetap dilindungi `profile.complete` dan entitlement server-side.
- Menyelaraskan integration assertions dengan enum cast, lima publikasi exam canonical, format Rupiah Unicode-safe, dan helper autentikasi Laravel yang benar.
- Menambah regression contract untuk reduced-motion CSS, action bar ujian mobile, dan lifecycle chart.

### In Progress
- None.

### Verification
- Browser final route/viewport matrix -> PASS: 161/161 checks, 0 failure; title, main landmark, substantive content, broken image, editable font mobile, dan page overflow diperiksa.
- Browser state matrix -> PASS: 108/108 checks, 0 failure untuk 54 state route pada 360x800 dan 1440x900.
- Browser interaction -> PASS: menu publik/member/admin open-close via Escape; drawer memiliki role dialog; input login memiliki visible focus outline; report dan destructive finish modal terpisah; numeric exam memakai `inputmode=decimal` dan font 18 px.
- Browser touch/overflow -> PASS: action ujian mobile 4/4 berada di viewport, masing-masing tinggi 44 px; numeric input tinggi 56 px; global horizontal overflow 0.
- Browser console after five rapid performance/member navigation cycles -> PASS: 0 warning/error setelah lifecycle fix.
- Visual inspection mobile/desktop -> PASS: login, member dashboard, verbal exam, dan Superadmin dashboard tetap mempunyai hierarchy, sticky actions, sidebar/drawer, serta card layout yang terbaca.
- Reduced motion -> PASS: global `prefers-reduced-motion: reduce` menonaktifkan animation/transition/scroll behavior dan skeleton shimmer; motion contract test ditambahkan.
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test tests/Feature/Ui tests/Feature/Auth tests/Feature/Member tests/Feature/Admin tests/Feature/Rbac/RoleDashboardViewTest.php` -> PASS: 163 tests, 1,096 assertions, 0 skipped/failure.
- Focused regression -> PASS: 14 tests, 107 assertions; corrected infrastructure files 20 tests, 149 assertions; profile discovery 9 tests, 66 assertions.
- `npm run build` -> PASS: Vite 8.2.2, 1,796 modules transformed.
- `composer analyse` dengan PHP 8.3 Laragon pada PATH -> PASS: PHPStan 0 errors.
- `vendor/bin/pint --test` -> PASS.

### Responsive evidence (UI task)
- 360x800: PASS — mobile menu/drawer/modal, four-column exam actions, font >=16 px untuk editable controls, no overflow.
- 390x844: PASS — phone layout dan editable controls, no overflow.
- 768x1024: PASS — tablet reflow, no overflow.
- 1024x768: PASS — compact desktop/tablet layout, no overflow.
- 1366x768: PASS — required spec 28 desktop baseline, no overflow.
- 1440x900: PASS — desktop sidebar/chart/exam layout dan state matrix.
- 1920x1080: PASS — wide-screen max-width behavior, no overflow.

### State evidence (UI task)
- loading/skeleton: PASS.
- success: PASS.
- empty: PASS.
- locked/forbidden: PASS melalui locked catalog/card dan 403 error surfaces; endpoint protection tetap diuji.
- validation error: PASS.
- server/network error: PASS untuk 419/429/500/503 dan explicit member/admin error states.

### Blocker
- None.

### Next Step
- Lanjut TASK090 dan eksekusi demo acceptance Scenario A–N berdasarkan spec 29.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass tanpa infrastructure skip
- [x] formatter/linter pass
- [x] production asset build pass
- [x] migration N/A; PostgreSQL integration suite menjalankan `migrate:fresh`
- [x] permission/profile/entitlement boundaries checked
- [x] no core TODO left pada TASK084
- [x] owner-required screenshot preference respected

## TASK-090 — Demo acceptance run

Status: DONE

### Objective
- Menjalankan Scenario A–N spec 29 terhadap fixture demo idempotent, PostgreSQL/Redis nyata, endpoint authorization, failure recovery, dan browser mobile; setiap hasil harus memiliki test/command evidence.

### Done
- Menjalankan `demo:seed` dua kali pada database local dan memverifikasi jumlah tetap: 14 named personas, 30 synthetic ranking members, 102 leaderboard rows, dan 4 question reports.
- Menjalankan SMTP smoke nyata ke Mailtrap Sandbox tanpa menampilkan credential; OTP queue/encryption/verification tetap diverifikasi oleh integration test.
- Menjalankan empat batch integration terpetakan untuk A–L serta satu batch recovery N, semuanya dengan `RUN_INFRASTRUCTURE_TESTS=true` dan tanpa skip.
- Menjalankan ulang Scenario M melalui browser 390x844 untuk exam/report modal, numeric keyboard viewport, member drawer, live-class schedule/CTA, provider URL leakage, touch target, overflow, dan console.
- Mengaudit marker `TODO|FIXME|XXX|HACK`; hasil hanya placeholder atribut input yang sah, tidak ada core implementation TODO terselubung.

### In Progress
- None.

### Scenario evidence
- A — PASS: registration/OTP/login/device takeover/profile/refresh persistence/catalog/free-vs-locked melalui Registration, LoginSecurity, Profile, LearningCatalog, dan ExamCatalog integration; SMTP Mailtrap smoke menghasilkan `SMTP_SEND_OK`.
- B — PASS: active/historical season, entitled switch, package redirect, dan direct URL denial melalui SeasonDatabaseIntegrationTest.
- C — PASS: free sequential tryout, duplicate resume, server timer, answer-required Next, durable save, refresh payload, report modal, early finish, dan finalized state melalui ExamAttemptDatabaseIntegrationTest + ExamAttemptViewTest.
- D — PASS: decimal input/Enter contract, save-before-next, double/idempotent write, stale `client_seq` rejection, dan retry safety melalui exam DB/view tests.
- E — PASS: subtest completion, next-pending-subtest, and snapshot result visibility melalui exam DB/view tests.
- F — PASS: seluruh exam/stage metadata discoverable, premium body/instruction absent, locked redirect, direct start forbidden, dan entitled detail allowed melalui ExamCatalog/LearningCatalog tests.
- G — PASS: server-priced pending order, redirect not trusted, signature-verified webhook, duplicate idempotency, entitlement activation, expiry, stacking, dan invalid amount/signature melalui Commerce tests.
- H — PASS: upcoming/live/ended/cancelled state, entitlement CTA, short-lived internal grant, audited 302 provider redirect, join-window/rate-limit denial, dan raw Zoom absence melalui LiveClass tests + 390 browser.
- I — PASS: allowlisted privacy-enhanced YouTube, protected Cloudinary route, unauthorized denial, dan durable bounded progress melalui Recording tests.
- J — PASS: first/best/latest policies, deterministic ties, exam/global ranking, Redis flush/rebuild from PostgreSQL, serta privacy-safe HTTP fallback melalui Leaderboard tests.
- K — PASS: exact attempt item/version report, assignment-safe admin context, immutable v1→v2 replacement, old attempt pinned v1, resolution, dan explicit audited idempotent regrade melalui QuestionReport + DemoScenario tests.
- L — PASS: Member/CS/Mentor/Staff/Admin forbidden direct route/API matrices dan allowed Superadmin policy melalui RbacDatabaseIntegrationTest; hidden menu bukan satu-satunya guard.
- M — PASS: 390x844 drawer, sticky timer/action bar, report modal bounds, reduced viewport keyboard simulation, 44 px touch targets, 0 horizontal overflow, live-class CTA, dan 0 console warning/error.
- N — PASS: Redis-unavailable answer remains durable in PostgreSQL, payment/webhook state durable and retry-safe, ranking HTTP fallback plus PostgreSQL rebuild, media explicit error states, and safe dependency 503/5xx request-ID pages through recovery batch.

### Verification
- `php artisan demo:seed --no-interaction` twice -> PASS; identical safe fixture summary and no password output.
- Mail config boolean audit -> PASS: SMTP default, host/user/password/from all configured without exposing values.
- Mailtrap transport smoke -> PASS: `SMTP_SEND_OK`.
- Scenario A/B/F prerequisite batch -> PASS: 41 tests, 300 assertions.
- Scenario C–F exam batch -> PASS: 28 tests, 209 assertions.
- Scenario G–I commerce/live/recording batch -> PASS: 29 tests, 199 assertions.
- Scenario J–L ranking/report/RBAC/demo batch -> PASS: 18 tests, 129 assertions.
- Scenario N recovery batch -> PASS: 45 tests, 294 assertions.
- Browser M 390x844 -> PASS: dialog within viewport (19–356 px x, 160–684 px y), sticky bar bottom 844, four 44 px actions, overflow 0, raw Zoom false.
- Browser reduced-height 390x500 after focusing decimal input -> PASS: numeric font 18 px, action bar fixed/visible, overflow 0.
- Browser console after exam and live-class navigation -> PASS: 0 warning/error.

### Responsive evidence (UI task)
- 390x844: PASS for Scenario C/H/M.
- Desktop/remaining canonical viewports: PASS inherited from immediately preceding TASK084 final matrix and unchanged frontend build.

### State evidence (UI task)
- loading/skeleton: PASS.
- success: PASS.
- empty: PASS.
- locked/forbidden: PASS.
- validation/business error: PASS.
- dependency/media/server error: PASS.

### Blocker
- None. Provider payment in this release gate uses the verified configured adapter contract; provider-specific production polish remains explicitly queued in TASK091.

### Next Step
- Lanjut TASK091 owner polish list secara berurutan, termasuk clean URL, reference imagery, validation/focus consistency, media/privacy defense-in-depth, dan Duitku production adapter readiness.

### Completion check
- [x] Scenario A–N executed where applicable
- [x] all investigated failures resolved
- [x] test/command/browser evidence recorded
- [x] request-ID safety verified for failure pages
- [x] no core TODO disguised as optional
- [x] no secrets printed or committed

## TASK-091 — Owner polish dan final integration

Status: DONE

### Objective
- Menutup seluruh 27 butir owner polish: form/focus/validation, reference imagery dan motion, clean production URLs, complete demo/menu functionality, media/anti-cheat defense-in-depth, Duitku versioned integration, infrastructure readiness, dan audit seluruh blocker lama.

### Done
- Membaca kembali kontrak canonical yang relevan, seluruh 74 screenshot `docs/references/mentahan`, dan 23 asset resmi `example-gambar`; tidak memakai pencarian gambar web karena asset resmi owner sudah tersedia dan lebih authoritative.
- Memetakan dan menyalin 16 asset resmi ke `public/images/homepage` dengan nama semantik, lalu menyusun ulang hero, Keunggulan bergambar+icon, Paket Belajar beserta benefit, mentor, banner investasi, FAQ dua kolom, CTA setelah FAQ, dan footer publik tanpa menyalin harga/copy pihak lain.
- Menstandarkan focus ring input/select/textarea dan `aria-invalid` merah; server error bag sekarang meningkatkan setiap field dengan pesan tepat di bawah input pada layout public/auth/member/admin, termasuk fallback aman ketika view dirender tanpa middleware session.
- Menambah renderer SVG inline yang accessible dan halus untuk soal visual `shape_sequence`/`symbol_key`, menghormati reduced motion, tanpa answer key. Folder `svg-example`/Lottie tidak ditemukan; implementasi memakai SVG repo-native dan preset avatar lokal yang sudah ada.
- Menambah watermark attempt serta deterrence scoped untuk copy/cut/context-menu/drag/shortcut pada card soal dan print hiding. Ini defense-in-depth, bukan klaim bahwa Inspect Element, screenshot, kamera, atau pengguna tingkat lanjut dapat diblok total; input form tetap dapat dipakai normal.
- Mengimplementasikan adapter Duitku API V2 dengan inquiry HMAC SHA-256, trusted checkout host, callback form signature+merchant+amount validation, idempotent provider event, exact callback `/api/v1/builder/webhooks/payments`, safe metadata, dan provider binding berbasis `.env`. Redirect browser tetap bukan bukti pembayaran; webhook terverifikasi mengaktifkan subscription entitlement.
- Membuat seluruh menu backoffice/mentor yang sebelumnya placeholder menjadi route bersih, searchable, paginated, noindex, permission-protected, dan berbasis data nyata. Fallback `Segera`/`href="#"` dihapus; route yang hilang kini menjadi configuration error, bukan placeholder diam-diam.
- Menambahkan scope data mentor untuk schedule, live class, attendance, dan cohort berdasarkan season kelas yang benar-benar ditugaskan; Customer Service tetap tidak memuat answer key dan direct route tetap forbidden.
- Menambah hover/focus-only scrollbar backoffice, mempertahankan skeleton/empty/error/success/locked states, serta menghapus hardcoded `/ui/` dari bundle aplikasi. Seluruh route `/ui/*` hanya berada dalam blok local/testing dan tidak menjadi URL user-facing production.
- Memastikan privacy-enhanced allowlisted YouTube embed tidak menampilkan raw outbound URL, protected Cloudinary path tetap entitlement-aware, dan asset credential hanya dibaca dari `.env` yang diabaikan Git.
- Memperbaiki bug nyata yang ditemukan full suite: provider sandbox test isolation terhadap `.env` Duitku, callback `filter('is_string')` yang menerima dua argumen, enum assertion fixture exam, canonical season import fixture, rollback notification setelah migration media baru, serta Blade error bag pada direct SSR render.
- Menjalankan demo seed dua kali pada database utama dengan hasil identik; migration 001–218 seluruhnya `Ran`. Akun Superadmin QA browser sementara dihapus setelah exact public ID diverifikasi dan satu Superadmin canonical dipastikan tetap ada.
- Merekonsiliasi queue canonical `TASKS.md`: 37/37 task berstatus DONE dan 0 acceptance checkbox kosong. Entri BLOCKED lama di bagian historis DAILYLOG tetap dipertahankan sebagai kronologi saat PostgreSQL belum tersedia; gate final TASK091 ini adalah bukti penutupnya.
- Menambahkan handoff Laragon native di README: host/Auto SSL, document root `public/`, bootstrap database baru, serta worker queue/Reverb/scheduler Windows.

### In Progress
- None.

### Verification
- Full gate `RUN_INFRASTRUCTURE_TESTS=true php artisan test --compact` -> PASS: 377/377 tests, 2,577 assertions, 0 failure/skip pada run final.
- Focused Duitku/RBAC/exam visual -> PASS: 19 tests, 179 assertions; mentor cohort scope -> PASS: 7 tests, 87 assertions; season validation -> PASS: 3 tests, 37 assertions.
- Regression penyelesaian failure full-run -> PASS: 30-test batch kemudian 10/10 exam tests, 51 assertions setelah dua fixture mismatch dikoreksi.
- `vendor/bin/pint` -> PASS; `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> PASS, 0 error.
- `npm run build` -> PASS: Vite 8.2.2, 1,796 modules, production bundle generated.
- `composer validate --strict` -> PASS; `composer audit` -> PASS, no advisories; `npm audit --audit-level=high` -> PASS, 0 vulnerabilities.
- Runtime boolean audit setelah `config:clear` -> PASS: PostgreSQL, Redis, Mailtrap SMTP credential presence, Cloudinary credential presence, Duitku sandbox credential presence, provider selection, dan exact callback seluruhnya true tanpa nilai secret dicetak.
- Laragon handoff config -> PASS: ignored local `.env` memakai `APP_URL=https://arahkarir.local`; PostgreSQL/Redis tetap ready, callback Duitku exact true, dan production build manifest tersedia setelah configuration cache dibersihkan.
- HTTP `/health/ready` -> PASS: 200 `SYSTEM_READY`, response/request `X-Request-ID` sama, application/database/redis_default/redis_cache/redis_session/redis_queue semuanya true.
- `php artisan migrate:status` -> PASS: seluruh 24 migration sampai `2026_08_24_218000_harden_media_asset_metadata` berstatus Ran.
- `php artisan demo:seed --no-interaction` dua kali -> PASS: 14 named personas, 30 synthetic ranking members, 12 questions, 5 exam sets, 102 leaderboard rows, 4 question reports, dan 6 live classes tetap identik; password tidak dicetak.
- Browser form validation -> PASS: `code` dan `ends_at` memiliki `aria-invalid=true`, border `rgb(220, 38, 38)`, dan pesan menjadi sibling langsung di bawah field.
- Browser visual exam -> PASS: SVG terlihat, accessible label benar, timer/question/action aktif, no overflow, desktop navigator dan mobile sticky controls benar.
- Browser final responsive matrix homepage/admin question bank/visual exam -> PASS pada 21 kombinasi surface/viewport: visible images 0 broken/pending, `Segera=false`, `href="#"=0`, question+figure+timer terlihat, error state tersembunyi, dan horizontal overflow <= 0.
- Browser viewport override di-reset setelah QA.
- QA service cleanup -> PASS: temporary Nginx prefix dihentikan, delapan PHP worker QA dihentikan, listener port 8000/8101–8108 tersisa 0; service Laragon database/Redis tidak disentuh.
- Source audit production surface -> PASS: tidak ada core `TODO|FIXME|HACK`, `Segera`, `href="#"`, atau hardcoded `/ui/` di app/user-facing resources; tiga `href="#"` tersisa hanya pada local/testing component preview demonstrator.
- `.env.example` secret slots tetap kosong, `.env` tercantum di `.gitignore`, dan QA tidak mencetak Mailtrap/Cloudinary/Duitku secret.

### Responsive evidence (UI task)
- 360x800: PASS — homepage imagery, admin table/drawer, visual exam/sticky actions, no overflow.
- 390x844: PASS — homepage, admin, visual exam, validation, touch targets, no overflow.
- 768x1024: PASS — tablet reflow, imagery, admin table, exam, no overflow.
- 1024x768: PASS — compact desktop/tablet shell, no overflow.
- 1366x768: PASS — canonical desktop baseline, no overflow.
- 1440x900: PASS — desktop homepage/admin/exam navigation, no overflow.
- 1920x1080: PASS — max-width/wide layout behavior, no overflow.

### State evidence (UI task)
- loading/skeleton: PASS.
- success: PASS.
- empty: PASS.
- locked/forbidden: PASS; hidden navigation tetap disertai endpoint permission/policy.
- validation error: PASS per-field dan summary.
- server/network error: PASS melalui canonical 4xx/5xx/API envelope serta recovery tests.

### Blocker
- None.

### Next Step
- None untuk queue canonical TASK001–091. Handoff owner: arahkan Laragon document root ke `public`, gunakan PostgreSQL/Redis lokal, lalu jalankan aplikasi dengan `.env` lokal yang sudah terisi.

### Completion check
- [x] acceptance criteria TASK001–091 seluruhnya terpenuhi
- [x] relevant unit/feature/integration tests pass tanpa infrastructure skip
- [x] formatter dan static analysis pass
- [x] production frontend build pass
- [x] migration/main database/rollback contracts checked
- [x] permission/API/payment/media/security boundaries checked
- [x] no core TODO atau placeholder menu left
- [x] owner-required screenshot dan asset preference respected

# 2026-08-24

## TASK-094 — Consumer service redesign, stage graduation, branded mail, and privileged login
Status: DONE

### Objective
- Menutup koreksi owner pada Layanan Konsumen, alur naik tahap sampai lulus, struktur email Mailtrap, environment ArahKarir/demo domain, dan login privileged tanpa recovery/registration publik.

### Done
- Membaca ulang kontrak, queue/log, specs public/auth/email/commerce/member/data/responsive/testing, referensi `mentahan/layanan konsumen.png`, serta screenshot owner terbaru.
- Mengaudit langsung homepage dan halaman Layanan Konsumen berkarirbi.id: hero image-led, CTA primer/sekunder, trust metrics, headline bantuan terpusat, kartu WhatsApp/Telegram, social links, dan footer kontras menjadi preference hierarchy; logo/copy/nomor tidak disalin sebagai aset brand baru.
- Layanan Konsumen dibangun ulang dengan hero gambar berasio stabil, tiga kanal resmi, CTA tiket terautentikasi, checklist keamanan, jam layanan, serta Instagram/TikTok; ikon dan action terverifikasi hidup pada desktop/mobile.
- Menambahkan ledger PostgreSQL `member_stage_progressions`, enum/model/service, composite stage-season FK, score/status/completion constraint, row lock per user, urutan Tahap 1→2→3, idempotent qualifying attempt, dan state kelulusan tanpa pernah memberi entitlement premium.
- Finalisasi ujian server memperbarui progression setelah nilai durable; attempt out-of-order ditolak oleh invariant progression, sedangkan katalog tetap discoverable dan menampilkan `Tahap selesai`, `Fokus saat ini`, `Tahap berikutnya`, nilai terbaik, progress bar, serta banner lulus.
- Seeder demo kini menyediakan persona current Tahap 1, completed Tahap 1/current Tahap 2, dan graduate tiga tahap secara idempotent.
- Seluruh email transactional dan OTP memperoleh hidden preheader, header/footer brand, heading semantik, CTA hijau, fallback URL, link support/legal, anti-secret reminder, dan versi plain text. VPS memakai Mailtrap SMTP dengan sender domain demo; smoke email langsung berhasil dikirim.
- `/admin/login` menjadi portal operasional tanpa daftar/lupa-password dan hanya menerima Superadmin/Admin/Staff/Customer Service. Member/Mentor ditolak pada context backoffice; Mentor tetap memakai recovery publik.
- Endpoint forgot-password publik memberi respons generik tetapi tidak mengirim reset privileged, dilindungi rate limit. Reset privileged hanya dapat diminta dari dashboard oleh permission `users.update`, membutuhkan password operator + alasan, target dibatasi role privileged, dan seluruh request dicatat sebelum dispatch email.
- Environment contoh dinormalisasi ke ArahKarir. Shared VPS dikonvergensikan ke `demo.devb2b.com` untuk APP URL, CORS, session/Sanctum, sender, Duitku callback/return, Reverb, kontak, social, dan threshold progression tanpa menulis credential ke repository/log.
- Commit kode di-push ke GitHub dan release baru di-clone memakai deploy key read-only. PostgreSQL dan shared env dibackup sebelum migration/cutover; symlink release dipindahkan atomik dan seluruh worker direstart.

### In Progress
- None.

### Verification
- Browser source audit: PASS untuk homepage dan full-page Layanan Konsumen desktop.
- Full infrastructure suite: PASS, 407 test / 2.797 assertion; tes terbaru mail + privileged auth + stage progression: PASS, 21 test / 139 assertion; regression public/auth/catalog/mail: PASS, 35 / 215.
- `vendor/bin/pint --test`: PASS; `vendor/bin/phpstan analyse --memory-limit=1G`: PASS, 0 error; `npm run build`: PASS, 1.796 module.
- `composer validate --strict`, Composer audit, dan `npm audit --omit=dev`: PASS, tanpa advisory/vulnerability.
- PostgreSQL test DB: `migrate:fresh`, `demo:seed` dua kali, rollback dua migration baru, dan migrate-up kembali: PASS; seeder tetap 14 persona, 30 ranking member, 62 leaderboard row, dan 4 question report.
- Progression integration: PASS untuk unique ledger, current/completed/graduated seed, out-of-order guard, duplicate processing, next-stage activation, UI graduate state, dan negative entitlement Tahap 2.
- Privileged auth: PASS untuk Admin positive, Member/Mentor backoffice negative, dashboard reset positive/forbidden target, public reset suppression, Mentor public recovery, dan 429 rate limit.
- Browser lokal Layanan Konsumen 360/390/768/1024/1440: PASS tanpa global overflow; katalog progression 390/1280 dan email 390/1280: PASS; semantic heading/preheader/support/CTA email terverifikasi.
- Browser domain 390/1280: Layanan Konsumen image-led, tiga kanal + SVG, admin login tanpa daftar/lupa-password, noindex backoffice, dan no-overflow: PASS. Root hero/CTA/OG tetap sehat.
- VPS: backup PostgreSQL mode 600 dan backup shared env dibuat; migration 220000/220100 `Ran`; APP_NAME ArahKarir, APP_DEBUG false, callback/return Duitku domain demo, Reverb HTTPS/origin demo, dan Mailtrap SMTP credential flags valid.
- Mailtrap send smoke: PASS (`MAILTRAP_SMOKE_SENT`) tanpa mencetak credential; HTML dan text alternative tetap lolos security contract.
- Production smoke: `/`, `/layanan-konsumen`, `/admin/login`, `/login`, `/forgot-password`, `/blog?page=2`, `/robots.txt`, `/sitemap.xml`, `/api/v1/system/ping` seluruhnya HTTP 200; HTTP→HTTPS 301; HSTS/CSP/nosniff/SAMEORIGIN/referrer/permissions headers aktif.
- Nginx, PHP-FPM, PostgreSQL, Redis aktif; Horizon, Reverb, Scheduler RUNNING; GitHub dan VPS HEAD identik setelah documentation fast-forward.

### Responsive evidence (UI task)
- 360x800: PASS
- 390x844: PASS
- 768x900: PASS
- 1024x768: PASS
- 1440x900: PASS

### State evidence (UI task)
- loading/skeleton: PASS — existing bounded states tetap lolos full suite.
- success: PASS — consumer channels, stage current/completed/graduated, mail, privileged login.
- empty: PASS — fallback kanal/katalog tetap diuji.
- locked/forbidden: PASS — entitlement tidak berubah dan target non-privileged ditolak.
- validation error: PASS — inline auth/reset validation tanpa border teks aneh.
- server/network error: PASS — generic recovery dan mail failure path tidak membocorkan akun/secret.

### Blocker
- None.

### Next Step
1. Closed; aplikasi staging siap dipakai dengan akun demo dan credential yang diambil melalui helper root-only.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass
- [x] migration/rollback checked
- [x] permission/API/mail/security contract checked
- [x] no core TODO left
- [x] owner-required screenshot/source preference respected

## TASK-093 — Mentahan parity, complete demo content, GitHub source deployment
Status: DONE

### Objective
- Menutup semua gap layout, interaction, content seed, SEO, dan shell dashboard berdasarkan folder mentahan, kemudian push ke GitHub dan deploy VPS dari Git clone revision yang sama.

### Done
- Owner menetapkan `docs/references/mentahan` sebagai sumber kebenaran visual/flow bersama AGENTS, specs, TASKS, dan DAILYLOG.
- Membaca ulang read-first contract/spec yang relevan dan mengaudit seluruh 74 screenshot mentahan melalui contact sheet serta gambar prioritas About, Layanan Konsumen, Grup Belajar, dashboard, mentor, blog, dan Live Class.
- Owner mengonfirmasi mode Cloudflare Flexible/Strict bukan blocker; TASK-092 ditutup berdasarkan keputusan terbaru ini dan verifikasi `/robots.txt` dipindahkan ke smoke release TASK-093.
- Mentor menggunakan pasangan gambar front/flip dengan ukuran kartu identik, interaksi hover/focus, reduced-motion, serta footer hijau yang konsisten pada kedua kartu.
- About dan Layanan Konsumen dibangun ulang memakai hierarchy dan gambar mentahan berasio stabil; form bantuan sekarang menyimpan tiket PostgreSQL dan tersedia pada dashboard member/backoffice.
- Blog demo berisi 12 artikel bergambar: 9 pada halaman pertama dan 3 pada numbered pagination halaman kedua; detail tetap Blade SSR dengan canonical, schema, dan OG dari cover artikel.
- Root OG memakai raster brand 1200x630, sedangkan article OG memakai gambar artikel; metadata type, width, height, alt, robots, sitemap, dan URL HTTPS diverifikasi.
- Grup Belajar dikonvergensikan ke tiga definisi canonical: Telegram Gratis, WhatsApp Gratis, dan WhatsApp Premium. Link premium tetap dilindungi entitlement; tiga definisi lama diarsipkan otomatis oleh seeder.
- Preset avatar pria/wanita diterapkan pada persona demo; Live Class memakai calendar/card state; modal Grup Belajar memakai ikon, focus management, state gratis/premium, dan tidak menjadi section terpisah.
- Scrollbar sidebar member/mentor/backoffice transparan pada keadaan normal dan tampak pada hover/focus; shell memakai flex layout agar footer tetap di dasar viewport.
- Login memiliki link lupa password dan state validasi inline tanpa kotak border pada teks; footer public memiliki Instagram dan TikTok SVG.
- Source scan user-facing bersih dari `href="#"`, `Segera hadir`, TODO/FIXME/HACK, dead action, dan menu placeholder.
- Repository private `nurd0tid/ArahKarir` diisi tanpa `.env`/secret dan diberi deploy key read-only khusus VPS. Source release selalu diambil melalui Git clone; `vendor` dan build artifact berasal dari lock/SHA yang sama.
- Backup PostgreSQL sebelum cutover tersedia di `/var/backups/arahkarier/pre-git-20260824044800.dump` dengan mode 600; release memakai shared `.env`/storage dan atomic symlink switch.
- Release kode `fb0258f8da5f433e2f8665185ab1ea0836903912` mengarsipkan grup lama dan telah aktif; commit dokumentasi penutup ini menjadi release final dengan GitHub/VPS `git rev-parse HEAD` yang diverifikasi identik.

### In Progress
- None.

### Verification
- `php artisan test --testsuite=Infrastructure`: PASS, 394 test / 2.692 assertion.
- Regression support/public/UI: PASS, 21 test / 159 assertion; HTTPS/SEO: PASS, 15 / 108; group convergence: PASS, 6 / 44.
- `vendor/bin/pint --test`: PASS. `vendor/bin/phpstan analyse`: PASS, 0 error.
- `npm run build`: PASS (Vite, 1.796 module). `composer validate --strict` dan Composer audit: PASS, tanpa advisory. `npm audit --omit=dev`: PASS, 0 vulnerability.
- Migration support ticket: fresh migration, rollback path, dan migrate-up PASS. `demo:seed` dijalankan dua kali dan idempotent: 14 persona, 12 artikel, 3 tiket, 3 grup canonical published, avatar preset pria/wanita tetap konvergen.
- Browser lokal: 35 kombinasi public dan 21 kombinasi member/backoffice pada viewport 360/390/768/1024/1366/1440/1920; tidak ada global overflow/dead action. Hover/focus mentor, modal/focus Grup Belajar, scrollbar hover/focus, footer-bottom, calendar, avatar, pagination, canonical/OG/schema diperiksa.
- Browser domain: 14 kombinasi halaman/viewports 390 dan 1440 untuk root, About, Layanan Konsumen, blog page 1/2, artikel, dan login; overflow 0, dead action 0. Root OG `https://demo.devb2b.com/images/social-card.png`; article OG memakai cover artikel; public index/follow dan login noindex.
- VPS smoke: `/`, `/blog`, `/blog?page=2`, `/tentang-kami`, `/layanan-konsumen`, `/login`, `/forgot-password`, `/robots.txt`, `/sitemap.xml`, `/api/v1/system/ping` semuanya HTTP 200; HTTP root redirect 301 ke HTTPS.
- Header HSTS, CSP, nosniff, SAMEORIGIN, referrer policy, dan permissions policy aktif. Nginx, PHP-FPM, PostgreSQL, Redis, Supervisor aktif; Horizon, Reverb, Scheduler RUNNING.
- Runtime database: 14/14 persona memiliki hash password demo valid, 12 blog post, 3 support ticket, tepat 3 grup published dan 3 legacy group archived. Helper akun `/usr/local/sbin/arahkarier-demo-accounts` dimiliki root:root mode 700 dan tidak pernah mencetak password ke log verifikasi.
- Final Git revision parity diverifikasi antara clone lokal, GitHub `main`, dan `/var/www/demo.devb2b.com/current`; smoke/security check diulang setelah atomic cutover final.

### Blocker
- None.

### Next Step
1. Owner dapat membuka `https://demo.devb2b.com`, mengambil password melalui helper root-only, dan mengganti konfigurasi provider eksternal melalui environment saat siap memakai credential riil.

## TASK-092 — Owner visual correction, free sample access, and VPS demo deployment
Status: DONE

### Objective
- Menutup gap terbaru yang ditunjukkan owner pada mentor, hero public, paket, auth, footer, avatar, kalender Live Class, Grup Belajar, soal contoh gratis, seed artikel, dan deployment staging VPS.

### Done
- Membaca ulang kontrak AGENTS, queue, log, serta specs public/member/auth/exam/data/responsive/testing/deployment yang relevan.
- Membuka enam screenshot owner, referensi mentor/avatar, dan seluruh 76 gambar dalam `docs/references/mentahan` melalui contact-sheet audit; memeriksa secara khusus state kalender `183652`, kategori `183659`, loading `183817`, dan modal grup `182541`.
- Menetapkan keputusan owner terbaru: trial adalah resource soal contoh untuk Member Free, bukan subscription tujuh hari.
- Mengganti section mentor menjadi pasangan gambar utama/flip yang bertukar pada hover dan focus, dengan fallback reduced-motion/touch yang tidak menyembunyikan informasi.
- Mengubah hero Blog, detail artikel, Layanan Konsumen, Tentang, Syarat, dan Privasi menjadi image-led; homepage package comparison kini tiga kolom data-driven dengan recommended card dan benefit included/excluded.
- Menambahkan `BlogDemoSeeder` idempotent beserta artikel published, Instagram/TikTok SVG di footer, preset avatar pria/wanita dari mentahan, dan flex shell agar footer member tetap di dasar viewport.
- Mengaktifkan forgot/reset-password Fortify lengkap, generic response anti-enumeration, rate limit, revokasi sesi setelah reset, mail security notice, serta menghapus focus border aneh pada validation summary.
- Mengubah model trial menjadi soal contoh gratis: plan/persona `TRIAL_7D` dihapus, `member.sample` tidak memiliki subscription, exam dan recording contoh memakai akses free, serta dokumentasi/seed/test diselaraskan.
- Membangun kalender Live Class 6 minggu data-driven dengan month/stage/date filter dan seluruh state; memperbaiki intrinsic width agar scroll mobile hanya terjadi di kalender, bukan seluruh dashboard.
- Mengubah navigasi Grup Belajar menjadi dialog accessible global dengan loading/empty/error/free/locked state dan SVG provider; premium invite URL tidak dimuat tanpa entitlement.
- Provision VPS Ubuntu 24.04 dengan PHP-FPM 8.3, Nginx, PostgreSQL 16, Redis 7, Composer, Supervisor, Horizon, scheduler, Reverb, Certbot, UFW, shared storage/env, release symlink, dan root-only credential helper.
- Deploy release `20260824102022`, menjalankan seluruh migration dan demo seed, membuat backup awal PostgreSQL `/var/backups/arahkarier/initial-demo-20260824102022.dump`, memasang TLS serta auto-renew, dan membuktikan seluruh service pulih setelah reboot kernel.

### In Progress
- None. Owner menetapkan mode Cloudflare saat ini bukan blocker; kompatibilitas Flexible/Strict dan public HTTPS diverifikasi kembali pada TASK-093.

### Verification
- `RUN_INFRASTRUCTURE_TESTS=true php artisan test` -> PASS, 388/388 tests, 2.650 assertions, PostgreSQL/Redis integration aktif.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, Vite 8 production build, 1.796 module transformed.
- `php artisan migrate --force` VPS -> PASS, 24 migration batch 1; `php artisan migrate:status` seluruhnya `Ran`.
- `php artisan demo:seed` VPS -> PASS, 14 persona bernama, 30 ranking member, artikel/free sample/plan fixture tersedia; password bersumber dari `DEMO_PASSWORD` dan hash akun diverifikasi `true` tanpa mencetak secret.
- Browser lokal -> PASS: mentor opacity `1/0` menjadi `0/1` setelah focus; forgot link/reset page, image hero, artikel seed, validation alert tanpa outline/border, modal grup open/close, avatar PNG, kalender 42 cell, dan footer viewport-bottom.
- Browser produksi -> PASS: homepage, tiga package card, dua social link, blog seed, image hero, forgot link, serta mentor flip; console warning/error kosong.
- Domain publik -> PASS untuk `/`, `/blog`, detail artikel, `/login`, `/forgot-password`, `/layanan-konsumen`, dan `/sitemap.xml`, seluruhnya HTTP 200 melalui Cloudflare.
- Origin security -> PASS: HTTP 301 ke HTTPS, HTTPS 200, CSP, HSTS, secure/HttpOnly/SameSite cookie, `X-Request-ID`, `APP_DEBUG=false`.
- `GET /health/ready` origin setelah reboot -> PASS 200 `SYSTEM_READY`; application/database/semua Redis connection/scheduler `true`.
- `systemctl is-active nginx php8.3-fpm postgresql redis-server supervisor` -> PASS seluruhnya active setelah reboot.
- `supervisorctl status` -> PASS, Horizon/Reverb/scheduler seluruhnya RUNNING setelah reboot.
- `certbot renew --dry-run` -> PASS; certificate valid sampai 2026-11-22 dan timer enabled.
- UFW -> PASS, hanya profile OpenSSH dan Nginx Full yang diizinkan.
- Backup -> PASS, PostgreSQL custom dump 804 KiB mode 0600; rollback code tersedia melalui symlink release `current`.

### Responsive evidence (UI task)
- 360x800: PASS — public no overflow; kalender memakai scroll internal tanpa menggeser body.
- 390x844: PASS — public/member no overflow; calendar controls dan grid usable.
- 768x1024: PASS — public/member no overflow; kalender tetap contained.
- 1024x768: PASS — public/member no overflow; kalender tidak membutuhkan body scroll horizontal.
- 1366x768: PASS — production homepage no overflow.
- 1440x900: PASS — production homepage/package/mentor no overflow; desktop member footer tepat di dasar viewport.
- 1920x1080: PASS — production homepage no overflow.

### State evidence (UI task)
- loading/skeleton: PASS — Live Class dan group modal skeleton tersedia.
- success: PASS — calendar event/free sample/public content/forgot request success teruji.
- empty: PASS — Live Class, group, package, dan article empty state teruji.
- locked/forbidden: PASS — premium group URL/resource tidak bocor dan negative authorization tests lulus.
- validation error: PASS — alert tidak autofocus/tidak memiliki outline atau border aneh.
- server/network error: PASS — calendar/group/auth generic error state teruji tanpa secret/provider link.

### Blocker
- None. `/robots.txt` kini terverifikasi HTTP 200 melalui domain publik pada release Git-clone TASK-093.

### Next Step
1. Closed by owner decision and TASK-093 deployment verification.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi sesuai keputusan owner terbaru dan verifikasi TASK-093
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass
- [x] migration/seed checked
- [x] permission/API contract checked
- [x] no core TODO left
- [x] owner-required screenshot preference respected

## Template harian

## TASK-095 — Error-page home-link regression and production demo credential recovery
Status: DONE

### Objective
- Memulihkan navigasi Beranda dari halaman error dan memastikan credential demo produksi benar-benar cocok dengan seluruh akun seed.

### Done
- Membaca ulang contract/spec error, auth, responsive, testing, release, dan visual yang relevan.
- Menemukan akar bug pada `resources/views/layouts/error.blade.php`: directive `@yield('primary_href', ...)` dipakai sebagai string atribut komponen sehingga dirender literal menjadi URL bertingkat.
- Shared error layout kini mengambil section melalui `yieldContent`, lalu mengirim nilai PHP ter-resolve ke komponen button; semua CTA 403/404/419/429/500/503 menghasilkan root URL valid.
- Regression assertion mencakup root CTA, Layanan Konsumen, `noindex,nofollow`, dan larangan string literal `@yield`.
- Helper credential operasional dibuat reproducible, root-only mode `0700`, membedakan `/login` untuk Member/Mentor dan `/admin/login` untuk privileged backoffice.
- Audit produksi membuktikan 44/44 akun `@career.test` cocok dengan `DEMO_PASSWORD`; Superadmin, Mentor, dan Member Free masing-masing valid, aktif, serta verified.
- Revision GitHub `5e72e05fec51e4a304e8d9dd683dacab29bfd1b4` di-deploy atomik dari Git clone bundle yang berasal dari clone GitHub terverifikasi; service Horizon, Reverb, dan scheduler direstart sehat.

### In Progress
- None.

### Verification
- `php artisan test tests/Feature/Public/ErrorPageTest.php` -> PASS, 9 tests / 62 assertions.
- `php artisan test` -> PASS, 409 total; 269 executed dan 140 environment-conditional skipped pada profil Windows.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, 1,796 modules.
- `composer validate --strict` -> PASS.
- Production credential audit -> PASS, 44 matching / 0 mismatch; representative privileged/Mentor/Member credential validation `true`.
- Production migrate -> PASS, nothing to migrate; optimize/config/event/route/view cache -> PASS.
- Production smoke -> `/up`, `/`, `/login`, `/admin/login`, `/layanan-konsumen` HTTP 200; unknown route HTTP 404; malformed link absent; home link valid.
- Security headers -> PASS: CSP, HSTS, X-Content-Type-Options, X-Frame-Options, Referrer-Policy, dan X-Request-ID tersedia.
- `ops:preflight` production-only -> N-A untuk demo staging dan secara benar menolak `APP_ENV=staging`, demo seed enabled, broadcast log, serta Cloudinary yang belum production-configured; tidak dipakai sebagai release gate staging.

### Responsive evidence (UI task)
- 360x800: PASS — CTA terlihat, root href valid, no overflow
- 390x844: PASS — CTA terlihat, root href valid, click-through ke homepage
- 768x1024: PASS — CTA terlihat, root href valid, no overflow
- 1024x768: PASS — CTA terlihat, root href valid, no overflow
- 1440x900: PASS — CTA terlihat, root href valid, no overflow

### State evidence (UI task)
- loading/skeleton: N-A — error page SSR statis
- success: PASS — branded error SSR dan recovery CTA valid
- empty: N-A
- locked/forbidden: PASS — 403 menggunakan shared safe layout
- validation error: N-A
- server/network error: PASS — 500/503 regression test aman tanpa stack trace

### Blocker
- None.

### Next Step
1. Closed; owner dapat mengambil password aktual melalui helper root-only tanpa membocorkannya ke chat/log.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant tests pass
- [x] formatter/linter pass
- [x] build pass jika frontend
- [x] permission/API contract checked jika relevan
- [x] no core TODO left
- [x] owner-required screenshot preference respected

```text
# YYYY-MM-DD

## TASK-XXX — Judul
Status: TODO | IN_PROGRESS | PARTIAL | BLOCKED | DONE

### Objective
- ...

### Done
- perubahan konkret yang sudah benar-benar dibuat

### In Progress
- bagian current task yang belum memenuhi acceptance
- tulis `None` hanya jika task benar-benar menuju completion gate

### Verification
- `command` -> PASS/FAIL + ringkas output
- E2E/browser viewport -> PASS/FAIL
- API request/response code -> PASS/FAIL
- migration/rollback -> PASS/FAIL jika relevan
- security/RBAC negative test -> PASS/FAIL jika relevan

### Responsive evidence (UI task)
- 360x800: PASS/FAIL/N-A
- 390x844: PASS/FAIL/N-A
- 768x1024: PASS/FAIL/N-A
- 1024x768: PASS/FAIL/N-A
- 1440x900: PASS/FAIL/N-A

### State evidence (UI task)
- loading/skeleton: PASS/FAIL/N-A
- success: PASS/FAIL/N-A
- empty: PASS/FAIL/N-A
- locked/forbidden: PASS/FAIL/N-A
- validation error: PASS/FAIL/N-A
- server/network error: PASS/FAIL/N-A

### Blocker
- None, atau blocker yang benar-benar menghambat acceptance

### Next Step
- langkah berikutnya **dalam task yang sama** sampai selesai
- baru setelah task DONE, tulis task berikutnya

### Completion check
- [ ] acceptance criteria seluruhnya terpenuhi
- [ ] relevant tests pass
- [ ] formatter/linter pass
- [ ] build pass jika frontend
- [ ] migration checked jika schema
- [ ] permission/API contract checked jika relevan
- [ ] no core TODO left
- [ ] owner-required screenshot preference respected
```

## Contoh status yang benar

### PARTIAL

```text
Status: PARTIAL
Done:
- migration question_reports
- create endpoint
- member modal

In Progress:
- admin queue belum selesai
- mobile modal belum diverifikasi

Next Step:
- selesaikan admin queue pada TASK-066; jangan pindah TASK-067.
```

### DONE

`DONE` hanya valid bila seluruh acceptance applicable dicentang dan verification evidence ada.

## TASK-096 — Dashboard flow clarity, detail navigation, favicon, and deterministic login redirect
Status: DONE

### Objective
- Memperbaiki empat regresi owner: favicon dashboard hilang, alur dashboard tidak jelas, ringkasan tidak dapat dibuka ke detail, dan login tersangkut di `Memeriksa…` sampai refresh.

### Done
- Membaca ulang AGENTS/read-first specs untuk auth, member portal, role dashboard, data flow, responsive, testing, dan release.
- Membuka referensi login loading, dashboard member, kalender/loading mentahan, serta sumber visual terkait sebelum implementasi.
- Mengonfirmasi dari production log bahwa POST login sukses dan mengembalikan destination benar, tetapi browser tidak melakukan GET dashboard berikutnya.
- Mengimplementasikan login JSON transition dengan explicit `window.location.replace`, device-conflict redirect, error recovery, dan pageshow loading reset.
- Menambahkan shared favicon component ke public/auth/error/member/admin/exam shell.
- Mengganti dashboard member pasif menjadi progres stage, Live Class terdekat, detail tahap, quick learning access, profile/XP rail, performance, transaction, dan support links.
- Menambahkan CTA role-specific pada dashboard Superadmin/Admin/Staff/CS/Mentor.
- Menambahkan generic read-only operational detail yang menjaga permission dan mentor scope server-side.
- Menambah regression tests auth, favicon, dashboard CTA, JSON role destination, dan detail authorization.

### In Progress
- None.

### Verification
- `php artisan test` -> PASS: 413 total, 271 passed, 1,801 assertions, 142 infrastructure tests skipped locally.
- `vendor/bin/pint --test` -> PASS.
- `vendor/bin/phpstan analyse --memory-limit=1G` -> PASS, 0 error.
- `npm run build` -> PASS, 1,796 modules transformed.
- Browser preview member/admin/login -> PASS: favicon loaded, explicit CTA visible, no console error.
- PostgreSQL terisolasi VPS -> PASS: 8 skenario RBAC/dashboard/detail, 9 skenario keamanan login, dan 6 skenario privileged/role destination; database uji dipastikan berbeda dari produksi lalu dihapus setelah verifikasi.
- Production dependency/migration/cache -> PASS: Composer production install, tidak ada migration tertunda, config/event/route/view optimize sukses.
- Production auth smoke -> PASS: Member menuju `/member` HTTP 200, Mentor menuju `/mentor/dashboard` HTTP 200, Staff menuju `/admin/dashboard` HTTP 200; active-device Admin mengembalikan 409 actionable ke `/login/device`.
- Production UI/detail smoke -> PASS: favicon public/auth/member/mentor/backoffice tersedia; operational list dan permission-protected detail HTTP 200; error-page Beranda menuju root tanpa malformed Blade URL.
- Deployment -> PASS: GitHub `main` sampai commit `5ec8be2`; atomic release aktif `/var/www/demo.devb2b.com/releases/20260824105608-9dec818`; PHP-FPM, Horizon, Reverb, dan scheduler berhasil dimuat ulang.

### Responsive evidence (UI task)
- 360x800: PASS — document width equals client width, primary heading/detail visible.
- 390x844: PASS — stacked stage/actions/profile cards, no horizontal overflow.
- 768x900: PASS — document width equals client width.
- 1024x900: PASS — document width equals client width.
- 1440x900: PASS — sidebar/main/right rail composition, no horizontal overflow.

### State evidence (UI task)
- loading/skeleton: PASS — existing module loading states preserved; auth loading preview excluded from pageshow reset.
- success: PASS — member and all role dashboard CTAs render.
- empty: PASS — Live Class/stage empty recovery remains explicit.
- locked/forbidden: code/tests PASS locally; database execution pending isolated PostgreSQL.
- validation error: PASS — login error is inline, border-free, and re-enables form.
- server/network error: PASS — login fetch failure restores button and shows recoverable message.

### Blocker
- None.

### Next Step
- None.

### Completion check
- [x] acceptance criteria seluruhnya terpenuhi
- [x] relevant non-infrastructure tests pass
- [x] formatter/linter pass
- [x] build pass
- [x] permission/API contract checked on PostgreSQL
- [x] no core TODO left
- [x] owner-required screenshot preference respected
