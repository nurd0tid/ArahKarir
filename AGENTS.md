# AGENTS.md — Mandatory Engineering Contract

Dokumen ini mengikat semua AI coding agent dan developer yang mengerjakan repository ini.

## 1. Read-first rule

Sebelum mengubah kode, baca berurutan:

1. `README.md`
2. `PROJECT_BLUEPRINT.md`
3. `docs/specs/00_PRODUCT_SCOPE_AND_REFERENCES.md`
4. `docs/specs/01_STACK_AND_ARCHITECTURE.md`
5. `docs/specs/03_RBAC_AND_DASHBOARDS.md`
6. `docs/specs/31_VISUAL_REFERENCE_PREFERENCE_MAP.md` untuk UI/product task
7. dokumen domain terkait task
8. `docs/specs/28_PAGE_BY_PAGE_RESPONSIVE_UI_MATRIX.md` untuk semua UI task
9. `docs/specs/30_DATA_RELATION_ERD_AND_ACCESS_MODEL.md` untuk cross-domain/data task
10. `docs/specs/14_TESTING_LOAD_SECURITY_ACCEPTANCE.md`
11. `docs/specs/29_DEMO_ACCEPTANCE_SCENARIOS.md` bila flow demo/release terdampak
12. `docs/specs/15_IMPLEMENTATION_PLAN.md`

Jika ada konflik, prioritas sumber kebenaran adalah:

1. instruksi eksplisit terbaru dari project owner;
2. `AGENTS.md`;
3. dokumen canonical di `docs/specs/`;
4. `PROJECT_BLUEPRINT.md`;
5. kode/tests existing yang belum diperbarui;
6. archive tidak pernah mengalahkan spec v4.

---

## 2. Stack yang disetujui

- PHP 8.3+
- Laravel 13
- Blade SSR
- Livewire 4
- Alpine.js yang dibundel Livewire untuk interaksi ringan
- Tailwind CSS 4
- Vite
- PostgreSQL sebagai durable source of truth
- Redis + PhpRedis
- Laravel Horizon untuk Redis queue
- Laravel Reverb untuk realtime yang memang membutuhkan WebSocket
- Laravel Fortify / starter-kit auth flow
- Laravel Sanctum untuk `/api/v1` stateful first-party dan future token client
- Spatie Laravel Permission
- Spatie Activitylog atau audit layer ekuivalen yang disetujui
- Nginx + PHP-FPM pada production VPS
- Cloudinary untuk media/file sesuai policy spec
- Mailtrap SMTP: Sandbox local/staging, Transactional SMTP production
- SweetAlert2 hanya untuk confirmation penting/destruktif
- toast non-blocking untuk feedback singkat
- modal untuk bounded interaction, bukan seluruh halaman
- Pest + Larastan + Pint + browser/E2E + k6

Dilarang memperkenalkan React, Vue, Next.js, Nuxt, microservice, Kafka, database kedua, atau framework CSS besar lain tanpa architecture decision yang disetujui.

---

## 3. Prinsip arsitektur wajib

1. PostgreSQL adalah sumber data durable utama.
2. Redis tidak boleh menjadi satu-satunya tempat menyimpan jawaban ujian, payment state, subscription, role/permission, atau final score.
3. Controller tipis; business rule ada pada Action/Service/Domain layer.
4. Semua authorization dicek server-side dengan Policy/Gate/Permission.
5. Menyembunyikan tombol di frontend **bukan** authorization.
6. Form Request / DTO validation wajib untuk input kompleks.
7. API tidak mengembalikan raw Eloquent model secara sembarang.
8. Gunakan backed Enum untuk state/status yang terbatas.
9. Multi-record invariant menggunakan transaksi database.
10. External API yang lambat tidak boleh ditahan di dalam transaksi database panjang.
11. Queue job wajib idempotent atau memiliki duplicate guard.
12. Job dikirim setelah commit ketika datanya bergantung pada transaksi.
13. Exam answer yang dibalas `saved=true` harus sudah durable di PostgreSQL.
14. Correct answer tidak pernah dikirim sebelum result/review policy mengizinkannya.
15. Payment browser redirect tidak pernah dianggap bukti pembayaran.
16. Webhook payment harus diverifikasi signature dan idempotent.
17. Subscription access berdasarkan entitlement, bukan string nama paket.
18. URL Cloudinary bertanda tangan/temporary tidak disimpan sebagai source of truth; simpan `public_id` + metadata asset.
19. Secret tidak boleh muncul di repository, response, screenshot, audit generic, atau log.
20. Production `APP_DEBUG=false`.
21. Raw Zoom/live-class join URL tidak boleh muncul di response/page unauthorized; join melalui server authorization/redirect.
22. Demo seed harus hard-fail di production.
23. Question report dari member harus resolve exact attempt item + immutable question version server-side.
24. `Next` sequential dan `Akhiri Ujian` adalah dua action berbeda: Next dapat diwajibkan answer; early finish hanya lewat explicit destructive confirmation.
25. Semua UI task wajib responsive sesuai spec 28 dan screenshot preference map spec 31.
26. Protected learning resource tidak boleh dibocorkan hanya karena katalog visible.

---

## 4. Frontend / SEO rule

Public pages harus server-rendered oleh Blade. Livewire hanya dipakai saat benar-benar membutuhkan reactivity.

Primary public content tidak boleh menunggu JavaScript untuk muncul.

Header homepage:

- `Beranda` -> `/`
- `Keunggulan` -> `/#keunggulan`
- `Paket Belajar` -> `/#paket-belajar`
- `FAQ` -> `/#faq`
- `Blog` -> `/blog`

Blog wajib memiliki numbered pagination, category, search, canonical, Open Graph, sitemap, structured data yang valid, dan detail article server-rendered.

Dashboard/auth/error pages diberi `noindex` kecuali ada alasan eksplisit.

### Visual reference rule

Sebelum mengubah surface yang punya screenshot referensi, agent wajib membuka gambar relevan dari `docs/references/` dan membaca `docs/specs/31_VISUAL_REFERENCE_PREFERENCE_MAP.md`. Screenshot menentukan hierarchy/flow preference, bukan pixel-copy.

SVG/icon hover animation boleh subtle dengan Tailwind `group-hover`/CSS transition dan wajib menghormati `prefers-reduced-motion`. Informasi/action tidak boleh hanya muncul lewat hover.

---

## 5. API contract wajib

Semua JSON API mengikuti bentuk:

```json
{
  "success": true,
  "code": "EXAM_ANSWER_SAVED",
  "message": "Jawaban tersimpan.",
  "data": {},
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

Failure:

```json
{
  "success": false,
  "code": "EXAM_ATTEMPT_EXPIRED",
  "message": "Waktu tryout telah berakhir.",
  "data": null,
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T10:00:00Z"
  }
}
```

Frontend menampilkan `message`; `code` adalah machine-readable untuk log, branching aman, test, dan tracing.

Dilarang mengembalikan HTTP 200 untuk business failure yang seharusnya 4xx/5xx.

Setiap request mempunyai `X-Request-ID`; ID sama harus ada di response dan structured log.

---

## 6. RBAC rule

Role awal:

- Superadmin
- Admin
- Staff
- Customer Service
- Mentor
- Member

Gunakan permission granular seperti `exams.publish`, bukan `if ($role === 'Admin')` untuk business authorization.

Role hanya bundle permission. Backend policy tetap authority.

Dilarang:

- menghapus/demote Superadmin terakhir;
- CS membaca answer key;
- Mentor melihat finance global;
- Staff mengubah role/permission kecuali diberi permission eksplisit;
- Member mengakses endpoint admin walaupun tahu URL-nya.

---

## 7. Exam integrity rule

Wajib:

- `started_at` dan `expires_at` server-authoritative;
- attempt snapshot immutable;
- question version immutable ketika sudah dipakai attempt;
- option order dapat diacak per attempt;
- answer upsert dengan `client_seq` untuk menolak stale write;
- idempotent submit;
- finalization lock;
- refresh/reconnect dapat restore state;
- correct answer/explanation tidak ada di payload exam aktif;
- server menghitung score;
- browser timer hanya display;
- setiap save response hanya sukses setelah commit PostgreSQL;
- ranking hanya menggunakan attempt valid yang sudah finalized.

**Penting:** tidak ada teknik web yang bisa benar-benar mencegah DevTools/Inspect Element, screenshot, kamera, atau pengguna tingkat lanjut membaca data yang memang sudah dikirim ke browser. Jangan pernah mengklaim “inspect element diblok total”. Gunakan defense-in-depth dari spec anti-cheat.

---

## 7A. Live class / recording security rule

- event status berasal dari server timestamp/state;
- `Join Now` hanya setelah entitlement + join-window authorization;
- list API tidak mengembalikan raw Zoom URL kepada unauthorized member;
- ended class tidak dapat di-join;
- recording punya entitlement sendiri;
- YouTube unlisted tidak boleh disebut DRM; premium-sensitive content gunakan protected delivery sesuai spec 11/27.

## 8. Completion integrity — AI dilarang mengaku selesai palsu

AI **tidak boleh** menulis “selesai”, “done”, “complete”, “sudah beres”, atau padanan seolah task tuntas jika belum memenuhi semua acceptance criteria task.

Sebelum menyatakan task selesai, agent wajib:

1. membaca acceptance criteria yang relevan;
2. memeriksa file yang benar-benar diubah;
3. menjalankan formatter/linter yang relevan;
4. menjalankan test terkait;
5. menjalankan build asset bila frontend berubah;
6. menjalankan migration/test migration bila schema berubah;
7. memeriksa authorization test bila permission berubah;
8. memeriksa API contract test bila API berubah;
9. memastikan tidak ada placeholder palsu, hardcoded bypass, atau TODO yang sebenarnya bagian scope task;
10. melaporkan command verifikasi dan hasilnya.

Jika ada yang belum dapat diverifikasi, status harus ditulis **BLOCKED** atau **PARTIAL**, bukan DONE.

Contoh status valid:

```text
Status: PARTIAL
Sudah: migration, model, policy, feature test.
Belum: E2E checkout karena payment sandbox credential belum tersedia.
Tidak boleh disebut selesai sampai E2E tersebut dapat diverifikasi atau scope didefer eksplisit.
```

Agent tidak boleh membuat fake success response, dummy implementation, hardcoded test pass, atau menghapus test yang gagal hanya untuk mengklaim task selesai.

---

## 9. Required verification by task type

### Database

- migration up berjalan;
- rollback atau backward plan masuk akal;
- FK/unique/check/index diverifikasi;
- transaction boundaries diuji.

### API

- read `docs/specs/32_API_CODE_CATALOG_AND_FRONTEND_BEHAVIOR.md`;
- success + validation + unauthorized + forbidden + business error test;
- response contract + `request_id` benar;
- rate limit penting diuji.

### UI

- relevant screenshot references opened/reviewed;
- 360/390/768/1024/1440 viewport checks recorded;
- loading/skeleton, empty, locked, error, success states checked where applicable;
- no global horizontal overflow;
- keyboard/touch interaction verified for forms/exam mobile;

- desktop/mobile;
- loading/empty/error/success;
- keyboard/focus;
- unauthorized menu tidak terlihat, tetapi endpoint juga tetap terlindungi.

### Exam

- refresh;
- reconnect;
- duplicate start;
- duplicate submit;
- stale answer;
- timer expiry;
- concurrent answer;
- Redis down behavior;
- ranking update.

### Payment/subscription

- duplicate webhook;
- invalid signature;
- payment pending/paid/failed/expired;
- entitlement activation/expiry;
- manual override audit.

---

## 10. Logging and privacy

Log structured minimal:

- request_id;
- route name;
- method;
- status;
- duration_ms;
- authenticated user public id jika ada;
- exception class/internal fingerprint pada server log;
- deployment release/version.

Jangan log:

- password;
- OTP plaintext;
- session cookie;
- Authorization header;
- API secret;
- Cloudinary secret;
- payment secret;
- raw correct-answer payload;
- full sensitive request body.

---

## 11. Visual reference rule

Screenshot di `docs/references/` wajib dipelajari untuk flow, hierarchy, dan arah visual.

Tidak boleh menyalin logo, nama brand, foto orang, harga, nomor telepon, atau copyrighted marketing copy ke implementation baru tanpa asset/content resmi project owner.

Modernisasi yang diinginkan:

- spacing lebih konsisten;
- hierarchy typography lebih jelas;
- card lebih ringan;
- responsive lebih baik;
- blog lebih modern;
- pagination bernomor;
- error/loading/empty states lengkap;
- dashboard lebih produktif, bukan sekadar clone public site.

## 21. V3 mandatory execution additions

1. Before implementation, read specs `20` through `24` when task touches member UI, exam, responsive behavior, relations, or workflow.
2. `TASKS.md` is the canonical implementation queue. `DAILYLOG.md` is mandatory execution evidence.
3. Responsive state is part of acceptance, never optional polish.
4. All Tahap 1/2/3 catalog pages remain discoverable to free members; authorization protects execution/content.
5. For configured sequential subtests, Next is server-blocked until current answer is durably saved.
6. Skeleton/loading/empty/error states are part of feature completeness.
7. `Laporkan Soal` is core exam functionality and must persist exact question-version/attempt context without leaking answer key.
8. Question-report resolution that changes a used question must create a new immutable version.
9. Agent may not move a required acceptance item to “optional/future” solely to close a task.
10. Every DONE task must have matching DAILYLOG verification evidence.

### Required V3 read order additions

After spec 03, read as applicable:

- `docs/specs/20_MEMBER_PORTAL_AND_ONBOARDING.md`
- `docs/specs/21_DESIGN_SYSTEM_RESPONSIVE_AND_FEEDBACK.md`
- `docs/specs/22_EXAM_INTERACTION_QUESTION_REPORTING_AND_TRIAL.md`
- `docs/specs/23_SYSTEM_RELATIONSHIPS_AND_DATA_FLOWS.md`
- `docs/specs/24_AI_TASK_DAILYLOG_AND_COMPLETION_PROTOCOL.md`
- `docs/specs/25_ADMIN_OPERATIONS_AND_MENU_MAP.md` for backoffice tasks
- `TASKS.md`
- `DAILYLOG.md`
