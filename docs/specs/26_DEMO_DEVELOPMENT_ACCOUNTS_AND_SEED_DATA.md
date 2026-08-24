# 26 — Demo / Development Accounts, Seed Data, dan Scenario Fixtures

Dokumen ini mendefinisikan data demo yang **wajib tersedia di local/testing** agar setiap role, subscription state, onboarding state, live-class state, dan exam state bisa diuji tanpa menyiapkan data manual berulang kali.

> Demo credentials **tidak boleh** dibuat di production. Seeder demo harus menolak berjalan bila `APP_ENV=production` kecuali ada override maintenance yang eksplisit dan hanya untuk migration incident yang terdokumentasi.

## 1. Tujuan

Seed data harus membuat developer/AI mampu menguji:

- Superadmin, Admin, Staff, Customer Service, Mentor, Member;
- Member belum verifikasi email;
- Member belum melengkapi profile;
- Member Free;
- Member Free dengan soal contoh;
- Member subscription Tahap 1;
- Member subscription Tahap 2;
- Member Complete/Pejuang;
- Member expired;
- active-device takeover;
- package purchase history kosong dan berisi;
- live class upcoming, ongoing, ended;
- recording published dan locked;
- free tryout, premium tryout, booster, sequential question;
- global ranking dan per-tryout ranking;
- question report open/resolved;
- skeleton/error/loading path pada E2E menggunakan fixture/API delay flag khusus local/testing.

## 2. Cara menjalankan

Implementasi target:

```bash
php artisan migrate:fresh --seed
php artisan demo:seed
```

atau satu command wrapper:

```bash
php artisan app:bootstrap-demo
```

Command wajib:

1. memastikan environment bukan production;
2. idempotent — dijalankan dua kali tidak membuat duplicate plan/season/question;
3. mencetak ringkasan akun dan scenario yang dibuat;
4. tidak mencetak secret production;
5. menggunakan `DEMO_PASSWORD` dari `.env` local/testing.

Contoh local saja:

```env
DEMO_SEED_ENABLED=true
DEMO_PASSWORD=Demo123!ChangeMe
```

## 3. Demo user matrix

Gunakan domain reserved `.test`.

| Persona | Email | Role | State utama |
|---|---|---|---|
| Root Demo | `superadmin@career.test` | Superadmin | verified, profile complete, no subscription required for admin |
| Admin Demo | `admin@career.test` | Admin | verified |
| Staff Demo | `staff@career.test` | Staff | verified |
| CS Demo | `cs@career.test` | Customer Service | verified |
| Mentor Demo | `mentor@career.test` | Mentor | verified, assigned live classes |
| Free Member | `member.free@career.test` | Member | verified, profile complete, FREE |
| Sample Member | `member.sample@career.test` | Member | verified, profile complete, soal contoh tanpa subscription |
| Focus Stage 1 | `member.stage1@career.test` | Member | active Stage-1 subscription |
| Focus Stage 2 | `member.stage2@career.test` | Member | active Stage-2 subscription |
| Complete Member | `member.complete@career.test` | Member | full entitlement |
| Expired Member | `member.expired@career.test` | Member | prior subscription expired |
| Incomplete Profile | `member.incomplete@career.test` | Member | verified, profile incomplete |
| Unverified Member | `member.unverified@career.test` | Member | email not verified |
| Device Takeover | `member.device@career.test` | Member | has active demo session/device |

Password seluruh akun development berasal dari `DEMO_PASSWORD`; jangan hardcode password ke seeder production-capable.

## 4. Demo season / program

Seed minimal:

```text
Season PCPM 40
- status: archived / historical
- selectable: only according entitlement
- package route when user lacks historical entitlement

Season PCPM 41
- status: active
- is_default: true
- stages: Tahap 1, Tahap 2, Tahap 3
```

Nama final produk boleh berbeda. Seed menggunakan data generik yang legal; jangan menyalin soal/konten berhak cipta dari situs referensi.

## 5. Subscription / entitlement fixtures

Canonical plan codes:

```text
FREE
FOCUS_STAGE_1
FOCUS_STAGE_2
COMPLETE
```

### FREE

- melihat dashboard;
- melihat katalog Tahap 1/2/3;
- menjalankan resource yang `is_free=true`;
- satu free tryout seed;
- preview flashcard terbatas;
- group gratis;
- lihat jadwal live class, tetapi join premium redirect ke purchase.

### Soal/rekaman contoh Free

- bukan plan atau subscription terpisah;
- publication exam dan recording contoh ditandai free;
- dapat dijalankan Member Free tanpa batas trial harian;
- tetap mempunyai max-attempt dan kebijakan review server-authoritative bila dikonfigurasi.

### FOCUS_STAGE_1

- full Stage 1 tryout/booster/material/recording yang dipetakan;
- stage lain tetap discoverable tetapi locked.

### FOCUS_STAGE_2

- full Stage 2 content;
- stage lain discoverable tetapi locked.

### COMPLETE

- Stage 1/2/3;
- live class premium;
- recording;
- flashcard full;
- group premium;
- ranking/performance full.

## 6. Demo question bank

Question bank seed harus **original synthetic demo content**, bukan menyalin screenshot referensi.

### Stage 1

| Category code | Label | Seed question types |
|---|---|---|
| `S1_VERBAL` | Verbal | `single_choice`, `tri_state_statement` |
| `S1_NUMERICAL` | Numerical | `numeric_input`, `single_choice` |
| `S1_DIGIT_SYMBOL` | Digit Symbol | `single_choice`, media-assisted |
| `S1_DIAGRAMMATICAL` | Diagrammatical | `single_choice`, SVG/image-assisted |

### Stage 2

| Code | Label | Types |
|---|---|---|
| `S2_TPU` | TPU | single choice |
| `S2_TPK` | TPK | single choice |
| `S2_TBI_STRUCTURE` | TBI Structure | single choice |
| `S2_TBI_WRITTEN` | TBI Written Expression | single choice |
| `S2_TBI_READING` | TBI Reading | passage + single choice |

### Stage 3

| Code | Label | Types |
|---|---|---|
| `S3_SPEED` | Speed Test | rapid single choice / numeric depending seed |

## 7. Question version fixture

Untuk minimal satu question:

- v1 published dan dipakai attempt lama;
- v2 dibuat setelah report;
- v1 **tidak diedit**;
- attempt lama tetap menunjuk v1;
- attempt baru memakai v2.

Ini wajib menjadi fixture untuk menguji immutability.

## 8. Tryout fixtures

Seed minimal:

1. `FREE_STAGE1_TRYOUT_01`
   - free;
   - 4 subtests;
   - max attempt 3;
   - ranking attempt policy `first_valid_attempt`;
   - sequential rules dapat berbeda per subtest.

2. `PREMIUM_STAGE1_TRYOUT_01`
   - locked untuk Free;
   - executable Stage1/Complete.

3. `PREMIUM_STAGE2_TRYOUT_01`
   - categories TPU/TPK/TBI;
   - locked untuk Free.

4. `BOOSTER_STAGE3_SPEED_01`
   - Stage3 speed-test;
   - free member hanya melihat list/metadata.

## 9. Navigation fixtures

Setidaknya seed dua mode agar E2E menguji behavior berbeda:

```text
Verbal demo:
navigation_mode=sequential_answer_required

Numerical demo:
navigation_mode=sequential_no_backtrack
```

Rules:

- `Next` gagal sebelum answer tersimpan durable;
- Enter pada numerical = save lalu next bila sukses;
- `Akhiri Ujian` tetap boleh digunakan sebagai explicit early termination setelah confirmation, walaupun masih ada unanswered items;
- unanswered diberi score sesuai scoring rule (default 0) dan attempt finalized secara eksplisit.

## 10. Live class fixtures

Seed:

### Upcoming

```text
status=upcoming
starts_at=+2 days
join_window_open_at=starts_at - 15 minutes
```

CTA:

- entitled sebelum join window: `Belum Dimulai` / lihat jadwal;
- non-entitled: `Beli Paket`;
- tidak pernah expose raw Zoom URL.

### Ongoing

```text
status=live
starts_at=now - 10 minutes
ends_at=now + 50 minutes
```

CTA entitled: `Join Now`.

### Ended

```text
status=ended
ends_at=now - 1 day
```

CTA join hilang/disabled. Bila recording sudah published dan entitlement cocok, tampil `Tonton Rekaman`.

## 11. Recording fixtures

Seed dua provider:

- YouTube embed demo public/unlisted non-sensitive;
- Cloudinary protected video fixture bila credential tersedia.

Production policy ada di spec 11/27. Seeder tidak boleh memasukkan API secret.

## 12. Question report fixtures

Seed:

- report `open` dari Free Member;
- report `triaged` assigned Staff;
- report `resolved_fixed` yang menunjuk replacement version;
- report `rejected` dengan resolution note;
- report duplicate case.

## 13. Ranking fixtures

Minimal 30 member synthetic agar:

- pagination bekerja;
- top 3 podium terlihat;
- search bekerja;
- tie-break bisa diuji;
- global + per tryout ranking punya data.

Jangan gunakan nama/email real.

## 14. Demo media

Gunakan SVG/PNG synthetic lokal untuk:

- avatar male/female;
- category icon;
- question image;
- banner;
- skeleton tidak butuh media.

Aset screenshot di `docs/references` hanya referensi desain dan **bukan** seed production.

## 15. Demo email

Local/staging:

- Mailtrap Email Sandbox;
- OTP, verify email, reset password, subscription receipt, class reminder dikirim ke sandbox;
- test tidak boleh bergantung pada inbox manusia — notification/mail fake untuk automated test.

## 16. Acceptance

Demo seed dianggap selesai hanya bila:

- semua persona bisa login sesuai state;
- unverified member diblok sesuai flow;
- incomplete member mendapat profile gate;
- Free melihat tetapi tidak menjalankan premium content;
- Member Free dapat menjalankan soal contoh tanpa subscription;
- Stage plan isolation diuji;
- Complete member bisa menjalankan semua demo;
- device takeover flow bisa direproduksi;
- upcoming/live/ended class bisa direproduksi;
- free/premium exam path bisa direproduksi;
- report question masuk admin queue;
- ranking punya cukup row untuk pagination;
- seed command idempotent;
- production guard tested.
