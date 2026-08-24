# TASKS — Canonical Implementation Queue v4

> Rule: `AGENTS.md` + spec 24. Satu core task aktif pada satu waktu. Jangan tandai DONE tanpa acceptance evidence di `DAILYLOG.md`. Tidak boleh memindahkan unfinished acceptance ke “optional” tanpa persetujuan owner.

## Foundation

### TASK-001 — Repository bootstrap
Status: DONE
Spec: 01, 19, 24, 26
Acceptance:
- [x] Laravel 13 + PHP 8.3+ boots
- [x] PostgreSQL connection
- [x] Redis connection
- [x] Tailwind/Livewire build
- [x] health endpoint
- [x] CI baseline green
- [x] demo seed guard exists and refuses production

### TASK-002 — Shared API response + request ID
Status: DONE
Depends on: TASK-001
Spec: 05, 13, 16
Acceptance:
- [x] standard response envelope
- [x] `X-Request-ID` request/response/log
- [x] JSON error mapping
- [x] 2xx/4xx/5xx contract tests

### TASK-003 — Design system + responsive shells
Status: DONE
Depends on: TASK-001
Spec: 21, 28, 31
Acceptance:
- [x] green/emerald tokens
- [x] public/member/admin shells
- [x] accessible dialog/modal/toast/confirm primitives
- [x] skeleton/empty/error/locked components
- [x] Lucide/custom SVG hover animation pattern
- [x] reduced-motion behavior
- [x] 360/390/768/1024/1440 viewport evidence

## Public & SEO

### TASK-010 — Homepage + anchor navigation
Status: DONE
Depends on: TASK-003
Spec: 02, 10, 21, 28, 31
Acceptance:
- [x] hero/features/packages/mentor/FAQ/CTA/footer modernized
- [x] `/#keunggulan`, `/#paket-belajar`, `/#faq`
- [x] mobile responsive
- [x] SSR SEO content
- [x] hover SVG animations do not cause layout shift

### TASK-011 — About/Consumer/Terms/Privacy/Error pages
Status: DONE
Depends on: TASK-003
Spec: 02, 10, 13, 21, 28, 31
Acceptance:
- [x] all pages responsive
- [x] 403/404/419/429/500 app views
- [x] 502/503/504 infra fallback templates
- [x] request ID shown safely on server errors where applicable

### TASK-012 — Blog CMS + numbered pagination
Status: DONE
Depends on: TASK-010
Spec: 10, 21, 28, 31
Acceptance:
- [x] category/search/numbered pagination
- [x] detail SSR
- [x] canonical/OG/schema/sitemap
- [x] admin CRUD + draft/schedule
- [x] mobile blog/sidebar behavior

## Auth & member onboarding

### TASK-020 — Register + OTP email verification
Status: DONE
Depends on: TASK-002
Spec: 06, 16, 26, 29
Acceptance:
- [x] register consent version
- [x] Mailtrap Sandbox local
- [x] OTP hash/TTL/rate limit
- [x] verify/resend
- [x] unverified demo persona
- [x] E2E verified

### TASK-021 — Login/session/device takeover
Status: DONE
Depends on: TASK-020
Spec: 06, 20, 21, 26, 28, 29, 31
Acceptance:
- [x] login loading state
- [x] active-device modal
- [x] safe takeover/revoke + session rotation
- [x] brute-force limiter
- [x] audit login/security event
- [x] mobile modal verified

### TASK-022 — Member profile completion + avatar
Status: DONE
Depends on: TASK-021
Spec: 20, 21, 26, 28, 31
Acceptance:
- [x] required personal/education fields
- [x] province/city dependency
- [x] university/major flow
- [x] photo + male/female preset avatar
- [x] profile completion resolver
- [x] server gate + toast behavior
- [x] responsive form

### TASK-023 — Season selector
Status: DONE
Depends on: TASK-022
Spec: 20, 23, 26, 29, 30, 31
Acceptance:
- [x] season CRUD seed/admin baseline
- [x] member season modal
- [x] active season preference
- [x] historical/unauthorized season redirect package
- [x] direct URL authorization tests

## RBAC/admin

### TASK-030 — Roles/permissions + role dashboards
Status: DONE
Depends on: TASK-021
Spec: 03, 25, 26, 29, 30
Acceptance:
- [x] Superadmin/Admin/Staff/CS/Mentor/Member seeded
- [x] granular permission matrix
- [x] role-specific menus
- [x] direct URL/API negative tests
- [x] last-superadmin protection

### TASK-031 — Backoffice shell + admin tables/forms
Status: DONE
Depends on: TASK-030, TASK-003
Spec: 21, 25, 28, 31
Acceptance:
- [x] responsive admin drawer/sidebar
- [x] filter/search/pagination patterns
- [x] accessible confirmation/modal states
- [x] mobile table strategy

## Commerce

### TASK-040 — Plans/orders/payment/subscription/entitlement
Status: DONE
Depends on: TASK-030
Spec: 07, 16, 17, 23, 26, 29, 30
Acceptance:
- [x] FREE/FOCUS_STAGE_1/FOCUS_STAGE_2/COMPLETE demo state + free sample resource
- [x] server price snapshot
- [x] payment adapter sandbox
- [x] verified idempotent webhook
- [x] subscription + entitlement snapshot/grants
- [x] Redis cache invalidation
- [x] free sample/subscribed/expired tests

### TASK-041 — Member package + transaction history
Status: DONE
Depends on: TASK-040
Spec: 20, 21, 28, 31
Acceptance:
- [x] plan display
- [x] purchase CTA
- [x] history pagination
- [x] empty state
- [x] responsive

## Learning

### TASK-050 — Stage overview + content modules
Status: DONE
Depends on: TASK-040
Spec: 20, 21, 28, 30, 31
Acceptance:
- [x] Tahap 1/2/3 visible for Free
- [x] entitlement-aware cards
- [x] locked catalog payload contains no protected content
- [x] Tryout/Booster/Live Class/Recording/Material shells
- [x] right rail performance/avatar/flashcard
- [x] mobile responsive

### TASK-051 — Flashcards + group learning
Status: DONE
Depends on: TASK-050
Spec: 20, 21, 28, 31
Acceptance:
- [x] categories
- [x] preview lock without hidden payload leak
- [x] group links entitlement-safe
- [x] group modal

### TASK-052 — Live Class lifecycle + Zoom Join Now
Status: DONE
Depends on: TASK-050, TASK-040
Spec: 05, 07, 13, 16, 17, 20, 27, 28, 29, 30, 31
Acceptance:
- [x] draft/scheduled/upcoming/live/ended/cancelled states
- [x] server join-window resolver
- [x] unauthorized list/page does not expose raw Zoom URL
- [x] non-entitled Join -> package flow
- [x] entitled live Join -> audited server redirect
- [x] ended class cannot join
- [x] responsive cards

### TASK-053 — Live Class recordings / video embed
Status: DONE
Depends on: TASK-052, TASK-081
Spec: 11, 20, 27, 28, 29, 30
Acceptance:
- [x] recording lifecycle
- [x] YouTube allowlisted embed for demo/non-sensitive
- [x] protected provider path for premium-sensitive media
- [x] entitlement tests
- [x] responsive 16:9 player
- [x] progress behavior if enabled

## Question bank & exam

### TASK-060 — Question bank/versioning/type renderers
Status: DONE
Depends on: TASK-030
Spec: 08, 17, 23, 26, 30
Acceptance:
- [x] Stage1/Stage2/Stage3 category taxonomy
- [x] original synthetic demo questions
- [x] question identity + immutable version — PostgreSQL integration verified
- [x] protected answer-key boundary/table/service — PostgreSQL integration verified
- [x] type validators/renderers/scorers
- [x] import staging validation — PostgreSQL integration verified
- [x] audit changes — PostgreSQL integration verified

### TASK-061 — Exam set/subtest builder
Status: DONE
Depends on: TASK-060
Spec: 08, 22, 26, 30
Acceptance:
- [x] stage/category mapping — PostgreSQL integration verified
- [x] duration/navigation mode
- [x] instruction version — PostgreSQL immutability verified
- [x] max attempts/ranking policy
- [x] publication validation — PostgreSQL transaction/RBAC verified

### TASK-062 — Free sample catalog + subtest picker
Status: DONE
Depends on: TASK-061, TASK-040
Spec: 20, 22, 26, 28, 31
Acceptance:
- [x] free/locked catalog states — PostgreSQL entitlement integration verified
- [x] safe locked payload
- [x] subtest picker
- [x] general + subtest instruction modal

### TASK-063 — Timed attempt + durable answers
Status: DONE
Depends on: TASK-062
Spec: 08, 22, 23, 29, 30
Acceptance:
- [x] immutable attempt snapshot — PostgreSQL integration verified
- [x] server-authoritative timer — PostgreSQL expiry verified
- [x] `client_seq` — stale/concurrent writes verified
- [x] durable PostgreSQL ack — transaction integration verified
- [x] refresh/reconnect — endpoint and PostgreSQL restore verified
- [x] idempotent finalize — PostgreSQL integration verified
- [x] Redis outage does not lose accepted answer — recovery integration verified

### TASK-064 — Sequential navigation enforcement
Status: DONE
Depends on: TASK-063
Spec: 22, 29
Acceptance:
- [x] Next blocked before durable answer where configured — PostgreSQL verified
- [x] server progression guard — PostgreSQL row-lock verified
- [x] no-backtrack mode — UI and PostgreSQL verified
- [x] direct API bypass test — PostgreSQL execution verified
- [x] Enter numerical only advances after save success

### TASK-065 — Exam UI + skeleton + responsive
Status: DONE
Depends on: TASK-063, TASK-003
Spec: 21, 22, 28, 31
Acceptance:
- [x] verbal/numerical layouts
- [x] timer/save/sync state — UI and PostgreSQL acknowledgement verified
- [x] question navigator
- [x] skeleton closely matches final layout
- [x] mobile sticky timer/actions
- [x] all target viewports verified

### TASK-066 — Question reporting + content QA
Status: DONE
Depends on: TASK-060, TASK-063
Spec: 13, 16, 17, 22, 25, 28, 29, 30, 31
Acceptance:
- [x] member modal uses required reason textarea
- [x] exact attempt item/version resolved server-side — PostgreSQL verified
- [x] timer not paused
- [x] duplicate guard/rate limit — PostgreSQL verified
- [x] success toast/no reload
- [x] admin queue/filter/detail — PostgreSQL permission/query verified
- [x] answer-key permission separation — PostgreSQL RBAC verified
- [x] versioned fix relation — PostgreSQL verified
- [x] audited regrade pathway — PostgreSQL verified

### TASK-067 — Early finish + subtest completion flow
Status: DONE
Depends on: TASK-063, TASK-064, TASK-065
Spec: 22, 28, 29, 31
Acceptance:
- [x] finish modal shows answered/total
- [x] can explicitly finish with unanswered — PostgreSQL verified
- [x] Next remains blocked by answer-required policy
- [x] destructive confirmation idempotent — PostgreSQL verified
- [x] subtest-ended page + next-subtest flow — PostgreSQL transition verified
- [x] result visibility policy enforced — PostgreSQL score snapshot verified

## Ranking/gamification

### TASK-070 — XP ledger + avatar level
Status: DONE
Depends on: TASK-063
Spec: 20, 23, 26, 30
Acceptance:
- [x] idempotent XP ledger — PostgreSQL concurrency/constraint verified
- [x] level resolver
- [x] avatar widget
- [x] Free/paid display states

### TASK-071 — Per-tryout + global ranking
Status: DONE
Depends on: TASK-063
Spec: 09, 20, 23, 26, 29, 30
Acceptance:
- [x] ranking eligibility — PostgreSQL verified
- [x] first-valid/best/latest policy support — PostgreSQL verified
- [x] DB canonical materialization — PostgreSQL migration/query verified
- [x] Redis top-N hot store — Redis/PostgreSQL integration verified
- [x] pagination/search — browser and PostgreSQL query verified
- [x] deterministic tie-break — PostgreSQL window-order verified
- [x] Reverb update + HTTP fallback — broadcast contract/config and fallback verified
- [x] Redis rebuild test — PostgreSQL/Redis integration verified

### TASK-072 — Performaku analytics
Status: DONE
Depends on: TASK-071
Spec: 20, 21, 28, 31
Acceptance:
- [x] ranking overall — canonical PostgreSQL query and browser verified
- [x] stage tabs — PostgreSQL season/stage filtering and browser verified
- [x] tryout/booster charts — PostgreSQL attempt aggregation and browser verified
- [x] score/duration vs average — PostgreSQL cohort query verified
- [x] responsive charts/table/cards

## Demo / development

### TASK-075 — Demo accounts + scenario seeders
Status: DONE
Depends on: TASK-030, TASK-040, TASK-060
Spec: 26, 29, 30
Acceptance:
- [x] all demo personas created
- [x] demo password env-driven
- [x] production guard tested
- [x] seed idempotent
- [x] synthetic question bank
- [x] upcoming/live/ended classes
- [x] ranking rows enough for pagination
- [x] question reports fixtures

## Operations

### TASK-080 — Mail/notifications/reminders
Status: DONE
Depends on: TASK-020
Spec: 06, 12, 13, 27
Acceptance:
- [x] transactional templates
- [x] OTP/verification/reset mail
- [x] live-class reminders if enabled
- [x] queues/retry/idempotency
- [x] no secrets in logs

### TASK-081 — Cloudinary protected media
Status: DONE
Depends on: TASK-050
Spec: 11, 27, 30
Acceptance:
- [x] signed upload/delivery
- [x] private paid content
- [x] no API secret browser
- [x] MIME/size validation
- [x] media metadata canonical

### TASK-082 — Nginx/VPS/Horizon/Reverb production
Status: DONE
Depends on: core application tasks
Spec: 01, 12, 19
Acceptance:
- [x] Nginx config
- [x] PHP-FPM tuning baseline
- [x] Horizon worker separation
- [x] Reverb proxy + allowed origins
- [x] Redis connection isolation strategy
- [x] PgBouncer threshold/evaluation
- [x] health/maintenance/error fallback pages

### TASK-083 — Load/security acceptance
Status: DONE
Depends on: TASK-082
Spec: 14, 29
Acceptance:
- [x] login burst
- [x] exam-start burst
- [x] autosave concurrency
- [x] finalize wave
- [x] ranking spike
- [x] authorization/RBAC negative tests
- [x] live-class URL leakage test
- [x] OWASP-oriented security checks
- [x] evidence recorded

### TASK-084 — Full responsive regression
Status: DONE
Depends on: all user-facing tasks
Spec: 28, 31
Acceptance:
- [x] public pages matrix pass
- [x] auth/onboarding matrix pass
- [x] member stage/package/performance matrix pass
- [x] exam mobile/desktop pass
- [x] admin responsive pass
- [x] no global horizontal overflow
- [x] reduced-motion check

## Release gate

### TASK-090 — Demo acceptance run
Status: DONE
Depends on: TASK-083, TASK-084, TASK-075
Spec: 29
Acceptance:
- [x] Scenario A–N executed where applicable
- [x] failures resolved or owner-approved BLOCKED reason
- [x] DAILYLOG contains evidence
- [x] no core TODO disguised as optional

### TASK-091 — Owner polish dan final integration
Status: DONE
Spec: 20, 21, 22, 23, 24, 25, 27, 28, 31, 32

1. harusnya border focus dan semacamnya itu dibuat sesuai area inputnya
2. validasi inputan itu harusnya dibawah inputannya, dan border inputannya warna merah bukan diatas validasinya
3. sesuai refrensi yang ada gambar orang, kamu sebenernya bisa cari di google yang free license agar tetep bisa menggunakan gambar orang, kan banyak halaman halaman tertentu ada gambar orangnya itu gunakan cari google yang free license jadi jangan buat mockup sendiri, 
4. SVG untuk kaya dragmatical dll kan juga ada di svg-example dan dia bakalan nge animate itu kalau di hover
5. redis dan postgree kan sudah aktif di laragon saya
6. kredensial Mailtrap telah dipindahkan ke file .env lokal yang diabaikan Git; jangan simpan secret di dokumen/repository
7. link embed youtube unlisted, dan gak bisa lihat link youtube
8. pastikan gak bisa copypaste diweb/inspect element
9. bisa cek refrence folder di dalamnya ada mentahan itu ful screenshot ui sampe dashboard member dan jenis soal ada yang pilihan ganda numberin ada yang diinput juga di soal ada yang abcd dengan tulisan dan semacamnya lihat saja
10. url harus lebih rapih jangan sembarangan memberikan url karena supaya rapih dan profesional seperti kaata saya seo diperlukan disini, masa menyertakan /ui/ di url
11. bagian ke unggulan harus sama ada gambar nah gambar dan icon, gambar kamu cari yang free license kan sudah ada refrensinya
12. paket belajar juga designnya ahrus sama dengan refrensi dan yang diterima benefitnya apa aja sama kan kaya refrensi
13. section di home mentor terbaik adtau pendamping belajar kan seharusnya itu sesuai refrensi dibagian mentor ada gambar orangnya dan semacamnya
14. bagian banner investasi refrensi kan sudah jelas ada gambar orang cari refrensi yang free juga
15. bagian faq juga harus sama dengan refrensi
16. lalu bagian gabung nya setelah faq juga harus dibuat jelas lebih rapih sama kaya refrensi
17. bagian footer juga di halama depan kan berbeda dengan halaman dashboard harus sama dibuat mirip tapi tetap styling kaya gini udah rapih
18. untuk gambar yang dibutuhkan gak usah cari refrensi di google cek folder di root aja example itu sudah saya ambil gambar dari webnya langsung jadi kamu tinggal nyesuain aja sesuai asli webnya, btw itu web asli saya, cuma itu wordpress dan ini mau dijadikan laravel, jadi kamu bisa lihat per gambar dan letak gambarnya dikemanain nama foldernya example-gambar jadi kamu tinggal cocokan pergambar letaknya dimana
19. pastikan ada data demonya lengkap semua, karena saya mau diakhir saya bisa uji coba secara langsung, jadi dari exam dll semua berrfungsi tidak ada menu yang tidak berfungsi
20. kredensial Cloudinary telah dipindahkan ke file .env lokal yang diabaikan Git; jangan simpan secret di dokumen/repository
21. payment gateway subscription menggunakan Duitku; kredensial dan callback URL dipindahkan ke file .env lokal yang diabaikan Git; gunakan API versioning
https://arahkarir.local/api/v1/builder/webhooks/payments
22. pastikan kamu lihat dlu semua screenshot di folder bernama mentahan di dalam folder refrence
23. di dashboard admin/mentor scrollabel muncul mending kalau saat di hover
24. sisahnya kaya yang gak ada bisa cari di lottie file untuk kaya xp avatar level dll 
25. dan paling penting mitigasi spike traffic tinggi dikala ada pengerjaan tryout itu sangat diperhatikan
26. menu- menu yang masih segera, semua wajib dibuat dan difungsikan, ui/ux yang jelas baik dari pelaporan soal dan semacamnya, soal yang bisa ada gambar tentunya terkadang soal bisa ada gambar, soal dengan jawaban dan semacamnya dan masih banyak lainnya, loading indicator/skeleton yang clean, toast, sweetaelert, modal, border input, validasi input dll
27. yang masih blocker jangan sampe jadi blocked lagi semua wajib done dari task 1 - 91 ini

### TASK-092 — Owner visual correction, free sample access, and VPS demo deployment
Status: DONE
Depends on: TASK-091
Spec: 00, 01, 03, 14, 15, 20, 21, 22, 23, 24, 26, 27, 28, 29, 30, 31

### Objective
- Menyelaraskan surface public/member dengan referensi mentahan terbaru, mengoreksi makna trial menjadi soal contoh untuk Member Free, melengkapi demo content/account, dan men-deploy staging demo ke domain owner.

### Scope
- Mentor image flip, photographic public heroes, package comparison, public footer social links, blog seed, forgot/reset password, validation presentation, dashboard sticky footer, dan preset avatar resmi.
- Live-class calendar beserta loading/selected-date states dan group-learning modal sesuai referensi.
- Free sample exam tanpa subscription tujuh hari, termasuk seed, entitlement, UI copy, documentation, dan regression test.
- Provision/deploy staging VPS, TLS, PostgreSQL, Redis, queue/scheduler/realtime process, migration/demo seed, backup/rollback path, dan smoke/security verification.

### Acceptance criteria
- [x] mentor menampilkan gambar utama dan gambar flip saat hover/focus tanpa kehilangan informasi pada touch/reduced-motion
- [x] public page hero yang relevan memakai aset gambar orang, bukan icon tile sebagai visual utama
- [x] minimal satu artikel demo published tersedia dari seeder idempotent
- [x] login memiliki forgot-password link dan reset flow teruji; validation tidak memiliki focus-outline aneh
- [x] package comparison tiga kolom/recommended-first responsive dengan benefit included/excluded data-driven
- [x] Member Free dapat menjalankan soal contoh; tidak ada subscription/persona/label `TRIAL_7D`
- [x] footer public memiliki Instagram/TikTok SVG dan footer member/backoffice tetap di dasar viewport
- [x] avatar male/female dari aset mentahan tersedia dan persist
- [x] live class berupa kalender data-driven dengan loading, empty, selected-date, locked, live, ended, dan error state
- [x] klik Grup Belajar membuka modal accessible; link premium tidak bocor kepada user tanpa entitlement
- [x] responsive matrix 360/390/768/1024/1366/1440/1920 tanpa global overflow
- [x] formatter, static analysis, full test, build, migration/seed, authorization/API/security checks lulus
- [x] staging `https://demo.devb2b.com` aktif dengan TLS, `APP_DEBUG=false`, durable PostgreSQL, Redis, worker/scheduler, backup/rollback, dan smoke test
- [x] daftar akun demo dan cara memperoleh password diserahkan tanpa menulis secret ke repository/log
- [x] Origin tetap kompatibel dengan mode Cloudflare Flexible/Strict sesuai keputusan owner; `/robots.txt` diverifikasi ulang pada release berikutnya

### Required tests
- [x] public/auth/blog/package/member/live-class/group feature tests
- [x] free sample access + premium negative authorization tests
- [x] password reset valid/invalid tests
- [x] demo seed idempotency + production guard
- [x] browser responsive/state/keyboard/touch checks
- [x] deployment health/domain/security-header/RBAC smoke checks

### TASK-093 — Mentahan parity, complete demo content, GitHub source deployment
Status: DONE
Depends on: TASK-092
Spec: 00, 02, 03, 10, 14, 20, 21, 24, 25, 26, 27, 28, 29, 31

### Objective
- Menjadikan seluruh `docs/references/mentahan` sebagai sumber kebenaran hierarchy, layout, interaction, dan demo state; menutup seluruh ketidaksesuaian terbaru; lalu menjadikan GitHub sebagai source deploy VPS.

### Scope
- Public mentor/About/Layanan Konsumen/blog/package/footer/SEO dan image behavior.
- Member avatar, dashboard shell/sidebar scrollbar, Grup Belajar, serta data demo lengkap tanpa placeholder `Segera`.
- Seed artikel bergambar yang cukup untuk mengaktifkan pagination dan metadata OG artikel.
- Sinkronisasi repository melalui clone `nurd0tid/ArahKarir`, push revision terverifikasi, dan atomic VPS deploy dari Git clone.

### Acceptance criteria
- [x] mentor front/flip identik ukurannya dan footer hijau kedua kartu menutup bagian bawah secara konsisten
- [x] About dan Layanan Konsumen mengikuti hierarchy mentahan, memakai gambar berasio stabil, serta action bantuan benar-benar berfungsi
- [x] blog memiliki banyak artikel demo bergambar, numbered pagination aktif, detail SSR, canonical, schema, dan article-cover OG
- [x] homepage/root OG memakai visual logo brand; seluruh public hero tidak meregangkan gambar
- [x] grup belajar menyediakan Telegram Gratis, WhatsApp Gratis, dan WhatsApp Premium secara data-driven tanpa kebocoran link premium
- [x] preset avatar pria/wanita dipakai dan tersimpan pada persona demo yang sesuai
- [x] scrollbar sidebar member/backoffice/mentor hanya tampak pada hover/focus tanpa menghilangkan keyboard/touch usability
- [x] tidak ada menu/action user-facing `Segera`, placeholder mati, atau route palsu
- [x] responsive/state matrix public/member/backoffice lulus pada viewport canonical
- [x] formatter, static analysis, full PostgreSQL/Redis test, seed idempotency, dan production asset build lulus
- [x] repository GitHub berisi revision tanpa secret dan VPS menjalankan release hasil Git clone revision yang sama
- [x] domain, service, security header, SEO/OG, sitemap/robots, dan akun demo diverifikasi setelah deploy

### Required tests
- [x] public/blog/SEO/support/member/group/avatar/shell feature tests
- [x] full infrastructure test suite
- [x] browser visual, keyboard, hover, mobile, pagination, dan no-overflow checks
- [x] Git revision parity dan production smoke/security checks

### TASK-094 — Consumer service redesign, stage graduation, branded mail, and privileged login
Status: DONE
Depends on: TASK-093
Spec: 02, 03, 06, 07, 10, 14, 19, 20, 21, 23, 25, 28, 29, 30, 31

### Objective
- Menyamakan arah visual Layanan Konsumen/homepage dengan sumber mentahan dan berkarirbi.id tanpa mengorbankan fungsi tiket; menambahkan progression Tahap 1→2→3→lulus; merapikan seluruh email transactional; serta memisahkan login privileged dari recovery/registration member.

### Scope
- Public Layanan Konsumen dan audit hierarchy homepage sumber asli.
- Durable member stage progression yang tidak membocorkan atau memberikan entitlement premium.
- Template email HTML/text yang branded, responsive, accessible, dan aman untuk Mailtrap/SMTP.
- `/admin/login` khusus Superadmin/Admin/Staff/Customer Service; Mentor tetap memakai login member/mentor biasa.
- Normalisasi nama aplikasi, domain callback/webhook, Reverb/CORS, mail sender, dan kanal kontak melalui environment.

### Acceptance criteria
- [x] halaman Layanan Konsumen image-led, rapi, responsive, menampilkan kanal resmi yang aktif, dan tiket member tetap berfungsi
- [x] homepage asli diaudit dan hierarchy penting yang relevan dicatat pada DAILYLOG
- [x] progression Tahap 1→2→3 tersimpan di PostgreSQL, ter-update dari hasil ujian server, memiliki state current/completed/graduated, dan tidak mengubah entitlement
- [x] katalog member menunjukkan tahap aktif, selesai, berikutnya, serta status lulus secara jelas
- [x] semua email transactional memiliki preheader, brand header/footer, semantic heading, CTA/fallback URL, support link, mobile layout, dan plain-text alternative
- [x] `/admin/login` tidak menampilkan daftar/lupa password dan menolak Member/Mentor; reset privileged hanya dapat diminta dari dashboard oleh permission server-side
- [x] APP_NAME/sender/domain/callback/webhook/contact/realtime environment memakai ArahKarir dan `demo.devb2b.com` pada VPS tanpa menaruh secret di repository
- [x] formatter, static analysis, database/API/auth/mail/UI tests, asset build, browser responsive checks, Git parity, dan VPS smoke lulus

### Required tests
- [x] public consumer-service visual/content tests
- [x] PostgreSQL stage progression transaction/idempotency/authorization tests
- [x] mail HTML/plain-text snapshot/security tests
- [x] privileged login and dashboard-only reset positive/negative tests
- [x] responsive browser matrix and production deployment smoke

### TASK-095 — Error-page home-link regression and production demo credential recovery
Status: DONE
Depends on: TASK-094
Spec: 06, 13, 14, 21, 24, 28, 29, 31

### Objective
- Memperbaiki tautan Beranda pada seluruh halaman error agar tidak pernah merender directive Blade literal, serta memastikan akun demo produksi dapat diautentikasi memakai satu credential operasional yang tervalidasi tanpa membocorkannya ke repository/log.

### Scope
- Shared Laravel error layout dan regression test 403/404/419/429/500/503.
- Audit helper credential root-only, kecocokan `DEMO_PASSWORD` dengan hash seluruh persona demo, dan jalur login Member/Mentor versus backoffice.
- Push revision ke GitHub, atomic deploy dari Git clone, dan smoke browser produksi.

### Acceptance criteria
- [x] CTA utama semua halaman error memiliki URL beranda absolut yang valid dan tidak mengandung `@yield`, quote, atau nested path
- [x] halaman error responsive, noindex, tetap aman, dan tautan Layanan Konsumen tidak berubah
- [x] seluruh persona demo dan ranking account memiliki hash yang cocok dengan credential produksi
- [x] helper root-only menjelaskan URL login yang benar dan menampilkan credential hanya kepada operator VPS
- [x] test, formatter, static analysis, asset build, browser matrix, Git parity, dan production smoke lulus

### Required tests
- [x] feature regression seluruh error page dan negative malformed-link assertion
- [x] auth/hash audit produksi untuk akun Member, Mentor, dan privileged
- [x] browser click-through 404 ke `/` pada viewport canonical
- [x] production domain/release/service/security smoke

### TASK-096 — Dashboard flow clarity, detail navigation, favicon, and deterministic login redirect
Status: IN_PROGRESS
Depends on: TASK-095
Spec: 03, 06, 14, 20, 21, 23, 24, 25, 28, 29, 31

### Objective
- Menghilangkan login yang tertahan di state `Memeriksa…`, mengembalikan favicon seluruh dashboard, dan merapikan dashboard tiap role agar alur tindakan serta detail data jelas sesuai referensi mentahan.

### Scope
- Shared auth submit/loading/redirect behavior untuk Member, Mentor, Superadmin, Admin, Staff, dan Customer Service.
- Shared member/admin/mentor dashboard shell metadata dan favicon.
- Audit dashboard role-by-role: hierarchy, CTA, clickable details, breadcrumb, status, empty/error/loading, dan least-privilege.
- Detail drill-down atau modal bounded untuk widget/list yang semula hanya menampilkan angka/ringkasan tanpa jalur lanjut.
- Responsive/browser regression dan deploy Git-clone ke demo VPS.

### Acceptance criteria
- [ ] login sukses selalu menavigasi otomatis ke dashboard role yang benar tanpa refresh manual dan tanpa loading state menggantung
- [ ] login gagal/device-conflict mengembalikan kontrol form atau modal yang actionable
- [ ] favicon ArahKarir tersedia pada member, mentor, backoffice, auth, exam, dan error shell
- [ ] dashboard Member mengikuti hierarchy referensi: greeting/season, aksi lanjut belajar, live class/event, performa, avatar/XP, flashcard, serta detail/CTA eksplisit
- [ ] dashboard Superadmin/Admin/Staff/CS/Mentor menampilkan widget dan prioritas kerja sesuai role, bukan dashboard generik yang membingungkan
- [ ] setiap widget/list utama memiliki detail route/modal/action nyata atau label non-interaktif yang jelas
- [ ] direct detail URL tetap dilindungi policy/permission dan negative role tests lulus
- [ ] responsive/state/browser matrix, formatter, static analysis, full tests, build, Git parity, dan production smoke lulus

### Required tests
- [ ] login redirect E2E/feature untuk seluruh role dan regression loading-state
- [ ] dashboard route/detail positive + forbidden/guest tests
- [ ] favicon presence/HTTP asset tests pada seluruh shell
- [ ] browser member/backoffice/mentor click-through dan canonical responsive matrix
- [ ] production login/dashboard/service/security smoke
