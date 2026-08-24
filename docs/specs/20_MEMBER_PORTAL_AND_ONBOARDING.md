# 20 — Member Portal, Onboarding, Free Sample, Season, dan Learning Navigation

Dokumen ini adalah source of truth untuk pengalaman Member setelah autentikasi. Semua perilaku akses harus diputuskan server-side; tampilan frontend hanya merefleksikan keputusan tersebut.

## 1. Tujuan

Portal member harus:

- usable untuk user gratis, subscriber aktif, subscriber expired, dan account suspended;
- tetap memperlihatkan struktur pembelajaran Tahap 1, Tahap 2, Tahap 3 meskipun user belum membeli paket;
- membedakan **discoverability** dan **entitlement**: user boleh melihat katalog/outline, tetapi konten premium tidak boleh bocor;
- mendorong onboarding tanpa membuat user terjebak;
- mendukung season/session seperti PCPM 40 / PCPM 41 atau season lain yang dibuat admin;
- responsive dari mobile sampai desktop;
- mempunyai loading, empty, locked, error, and success state yang eksplisit;
- tidak mengandalkan nama paket untuk authorization. Gunakan entitlement.

## 2. State member

Canonical member state bukan hanya `free/premium`. Resolver server menghasilkan state gabungan:

```text
account_status
email_verification_status
profile_completion_status
active_season_id
subscription_status
entitlements[]
free_sample_availability
active_exam_attempt
```

### 2.1 Account state

| State | Makna | Akses |
|---|---|---|
| `email_unverified` | registrasi belum verifikasi OTP | hanya verify/resend/logout/legal |
| `profile_incomplete` | email verified tetapi field wajib belum lengkap | dashboard shell + profile + season picker + package discovery |
| `free_ready` | profile lengkap, belum subscription | dashboard Free + soal/rekaman contoh + katalog semua tahap |
| `subscribed_active` | subscription valid | fitur sesuai resolved entitlement |
| `subscription_expired` | pernah berlangganan tetapi expired | histori tetap terlihat; premium execution dikunci |
| `suspended` | akun dibekukan | halaman suspended dan support only |

Jangan menyimpan state gabungan sebagai satu string yang mudah stale. Derive dari source of truth.

## 3. First-login dan onboarding

### 3.1 Flow

```mermaid
flowchart TD
    A[Register] --> B[OTP email verification]
    B --> C{Verified?}
    C -- no --> B
    C -- yes --> D[Login / auto sign-in]
    D --> E[Session/device policy]
    E --> F{Profile complete?}
    F -- no --> G[Limited Member Dashboard + onboarding notice]
    G --> H{User action}
    H -- Open active season/discovery --> G
    H -- Gated learning action --> I[Toast: Lengkapi data diri]
    I --> J[CTA/Profile page]
    J --> K[Save + server validation]
    K --> L{Complete?}
    L -- no --> J
    L -- yes --> M[Full member dashboard]
    F -- yes --> M
```

### 3.2 Profile-completion gate

Field minimum yang membuat profile `complete`:

- full name;
- username;
- verified email;
- phone/WhatsApp;
- province;
- city/regency;
- university or explicit `other/not_applicable` choice;
- major or explicit `other/not_applicable` choice;
- graduation year;
- acquisition source (`know_us_from`);
- selected season;
- avatar/profile visual decision.

Server menghitung `profile_completion_percent` dan `profile_completed_at` saat threshold wajib tercapai.

User **tidak dipaksa redirect ke Profil segera setelah verifikasi**. Ia masuk limited dashboard. Jika user klik menu/action yang membutuhkan profile lengkap:

1. server action mengembalikan `PROFILE_INCOMPLETE`;
2. frontend menampilkan toast singkat;
3. CTA `Lengkapi profil` menuju `/member/profile`;
4. jangan hanya disable tombol secara visual tanpa guard server.

### 3.3 Visual reference

![Member profile onboarding](../references/29-member-profile-onboarding.png)

![Member profile onboarding footer](../references/30-member-profile-onboarding-footer.png)

## 4. Season / session selector

Season adalah konteks program, misalnya `PCPM 40`, `PCPM 41`.

### 4.1 Entity rule

Season memiliki:

- `id/public_id`;
- `code`;
- `name`;
- `starts_at`;
- `ends_at`;
- `status` (`draft`, `upcoming`, `active`, `archived`);
- `is_default`;
- display order;
- content mapping;
- plan/entitlement mapping.

Member menyimpan `active_season_id` sebagai preferensi, bukan sebagai sumber entitlement.

### 4.2 Interaction

Saat menu season diklik, buka modal:

- daftar season yang visible;
- periode season;
- active state;
- label jika premium-only;
- archived state tetap dapat terlihat jika product policy mengizinkan histori.

Reference:

![Season selector](../references/31-member-season-selector-modal.png)

### 4.3 Redirect behavior

Jika season lama/archived dipilih tetapi user tidak mempunyai entitlement untuk membukanya, arahkan ke halaman paket yang relevan, bukan error generik.

Untuk contoh flow owner saat ini:

- PCPM 41 = season aktif utama;
- PCPM 40 dapat menjadi discovery entry dan mengarah ke paket belajar apabila entitlement tidak tersedia.

Konfigurasi ini harus data-driven, bukan `if code == PCPM40` hardcoded.

Untuk owner-preferred onboarding state:

- active/current season entry (contoh PCPM 41) boleh dibuka sebagai season selector/discovery walau profile incomplete;
- learning execution yang membutuhkan profile tetap gate + toast;
- historical season (contoh PCPM 40) bila tidak entitled mengarah ke package page;
- rule tetap berdasarkan season metadata/entitlement, bukan literal code di controller.

## 5. Sidebar Member

Canonical menu:

```text
Dashboard
Season / Program aktif
Belajar di Sini
  Tahap 1
  Tahap 2
  Tahap 3
  Grup Belajar
Akun
  Paket Belajar
  Performaku
  Profil
Logout
```

Badge dapat berasal dari server:

- `Baru!`;
- `Upcoming`;
- `Trial`;
- `Premium`;
- `Locked`;
- `Expired`.

### 5.1 Visibility vs access

Tahap 1/2/3 **tetap visible** untuk free member agar mereka dapat memahami struktur produk. Item internal premium menampilkan lock/CTA beli paket.

Jangan menyembunyikan seluruh tahap hanya karena belum subscription.

## 6. Dashboard member

Reference:

![Dashboard member](../references/34-member-dashboard-home.png)

Desktop composition:

- sidebar kiri;
- content utama;
- right rail berisi performance summary, avatar/XP, flashcard preview;
- banner/event/live class di content utama.

Data panel:

- greeting;
- active season;
- subscription/access chip;
- onboarding reminder jika incomplete;
- next scheduled live class;
- continue learning;
- recent attempt / recommended activity;
- current XP/level;
- performance radar;
- flashcard quick access;
- announcements.

### 6.1 Free member dashboard

Free member tetap mendapatkan dashboard yang berguna:

- CTA soal contoh;
- sedikitnya satu exam publication free yang dikonfigurasi;
- preview flashcard;
- public/free live class jika ada;
- package CTA;
- limited performance data dari activity miliknya.

Tidak boleh membuat dashboard kosong yang hanya berisi “beli paket”.

## 7. Free sample model

Soal contoh adalah resource dengan access mode free untuk Member Free, bukan subscription trial berbatas hari dan bukan pengecualian di controller.

Recommended entitlement examples:

```text
exam.sample.execute
flashcard.preview.read
live_class.free.read
performance.own.read
season.catalog.read
```

Free sample policies:

- jumlah free set configurable;
- sample attempt count configurable;
- start/end policy configurable;
- answer/review policy configurable;
- free sample tidak mengaktifkan plan premium;
- attempt sample tetap dicatat durable agar batas attempt tidak dapat dimanipulasi client.

## 8. Tahap 1 / 2 / 3 overview

Setiap stage memiliki layout konsisten:

- title + intro;
- tryout card;
- booster card;
- live class card;
- recordings card;
- material card;
- possible stage-specific module;
- right rail performance + avatar + flashcard.

Reference Tahap 2:

![Tahap 2](../references/56-member-stage2-overview.png)

Reference Tahap 3:

![Tahap 3](../references/45-member-stage3-overview.png)

### 8.1 Entitlement rendering

Card selalu mengetahui state:

```text
available_free
available_premium
locked_subscription
locked_profile
upcoming
expired
completed
```

CTA sesuai state:

- `Mulai`;
- `Lanjutkan`;
- `Lihat Jadwal`;
- `Buka Rekaman`;
- `Buka Materi`;
- `Beli Paket`;
- `Lengkapi Profil`;
- `Segera Hadir`.

## 9. Tryout list

Reference Tahap 1:

![Tryout Tahap 1](../references/47-member-stage1-tryout-list.png)

Reference Tahap 2:

![Tryout Tahap 2](../references/57-member-stage2-tryout-list.png)

Setiap row/card minimal:

- title;
- status (`belum dikerjakan`, `sedang dikerjakan`, `selesai`);
- category badges;
- potential XP;
- lock state;
- attempt counter jika policy menampilkan;
- CTA.

Free tryout dibuat jelas, contoh label `[GRATIS]` atau chip `Trial`.

## 10. Free tryout subtest picker

Reference:

![Free subtest picker](../references/48-member-free-tryout-subtest-picker.png)

Set dapat memiliki beberapa subtest dengan:

- name;
- total questions;
- duration;
- instruction version;
- sequence order;
- completion state.

User dapat memulai subtest yang policy-nya tersedia. Result final set dapat ditahan sampai semua subtest wajib selesai.

## 11. Booster

Booster adalah practice set, secara domain berbeda dari ranked tryout walau keduanya memakai question engine.

Reference category:

![Booster category](../references/46-member-stage3-booster-category.png)

Reference package list / locked state:

![Booster list](../references/58-member-stage3-booster-list.png)

Booster list/item:

- category;
- package count;
- question count;
- potential XP;
- premium/free state;
- completion state.

## 12. Live class, recordings, material

Live class:

- title;
- mentor;
- schedule;
- timezone;
- meeting provider/link protected;
- entitlement;
- reminder;
- attendance if required.

Recording:

- recorded class relation;
- media asset;
- private delivery;
- entitlement;
- progress.

Material:

- type `article/pdf/video/link`;
- ordered within stage/topic;
- private/public flag;
- Cloudinary asset if media/file;
- view/progress audit.

## 13. Flashcard

Reference:

![Flashcard category](../references/37-flashcard-category-dropdown.png)

Example categories shown by owner reference:

- Hubungan Internasional;
- Kebanksentralan;
- Kebijakan Fiskal;
- Kebijakan Moneter;
- Makroprudensial;
- Mikroprudensial;
- Pengetahuan Umum;
- Sistem Pembayaran & Keuangan.

Actual category list is CMS/admin-managed.

Free state may expose a configurable preview count. Locked card must not fetch hidden card back content before entitlement check.

## 14. Group learning

Reference:

![Group learning modal](../references/44-member-group-learning-modal.png)

Group links are managed in admin and can be:

- public/free Telegram;
- public/free WhatsApp;
- premium WhatsApp/Telegram/Discord or future provider.

Endpoint resolves what member may see. Premium secret link is never included in initial page source for unauthorized users.

## 15. Package and purchase history

Reference package:

![Package member](../references/38-member-package-page.png)

Reference empty history:

![Transaction empty](../references/39-member-transaction-empty-state.png)

Package page:

- plan summary;
- final server-calculated price;
- feature list;
- duration;
- active offer;
- purchase CTA;
- transaction history shortcut.

Purchase history:

- pagination;
- order code;
- plan;
- amount;
- payment status;
- created date;
- paid date;
- invoice/receipt if supported;
- retry payment if policy permits.

## 16. Performaku

Global ranking reference:

![Global ranking](../references/40-member-performance-global-ranking.png)

Stage chart references:

![Stage 1 performance](../references/41-member-performance-stage1-charts.png)

![Stage 2 performance](../references/42-member-performance-stage2-charts.png)

![Stage 3 booster performance](../references/43-member-performance-stage3-booster-charts.png)

Page tabs:

- Global Ranking;
- Tahap 1;
- Tahap 2;
- Tahap 3.

Within stage:

- Tryout;
- Booster;
- Total;
- category/subtest tabs.

Charts:

- score trend;
- duration trend;
- user score versus cohort average;
- user duration versus cohort average;
- radar summary.

All chart datasets are server-filtered by season and entitlement/privacy policy.

## 17. Avatar dan XP

Preset reference:

![Avatar female](../references/32-avatar-preset-female.png)

![Avatar male](../references/33-avatar-preset-male.png)

Avatar system supports:

- profile photo;
- preset avatar;
- gamification avatar/skin;
- level/XP display.

XP event must be idempotent and ledger-based; do not directly increment arbitrary counters without event identity.

Recommended XP events:

- first profile completion;
- valid tryout completion;
- valid booster completion;
- material completion;
- live-class attendance;
- streak achievement.

## 18. Member footer

Member shell can include compact footer for:

- Customer Care;
- contact email;
- WhatsApp;
- social links;
- legal links;
- copyright.

On mobile it stacks vertically and never overlaps fixed bottom actions.

## 19. Mobile rules summary

At `<768px`:

- sidebar becomes drawer;
- right rail moves below primary content;
- large tables use horizontal scroll or card fallback;
- charts full-width, height adjusted;
- package cards one column;
- stage cards stack;
- modal becomes near-full-screen when content is long;
- exam uses dedicated mobile layout from spec 21/22;
- no control may require hover;
- tap target >= 44x44 px where practical.

## 20. Acceptance criteria

A Member portal task is not DONE until:

- desktop and mobile states verified;
- free member can discover all stages without gaining premium data;
- profile gate enforced server-side;
- free sample execution tested tanpa subscription;
- expired subscription tested;
- season switch tested;
- direct URL access cannot bypass locks;
- locked resource payload contains no protected content;
- loading/error/empty states exist;
- no broken layout at target breakpoints.

## V4 — Live Class/Recording and latest exam preferences

### Live Class card states

```text
upcoming -> show schedule/status; join only when join window opens
live     -> entitled member sees Join Now
ended    -> Join Now unavailable; show recording if published
cancelled-> disabled with cancellation message
```

Non-entitled member clicking premium class receives purchase flow; raw Zoom URL is not sent first.

Canonical live-class behavior is spec 27.

### Recording

Stage card `Rekaman Live Class` opens recording list. Detail may embed YouTube for demo/non-sensitive content or protected media provider for premium. Entitlement is checked server-side on list/detail/player config.

### Latest exam UX

Owner references 59–63 lock these states:

- skeleton before exam data ready;
- subtest-ended chooser after completion;
- numerical direct-input screen;
- simple `Laporkan Soal` reason modal;
- `Akhiri Ujian` modal with answered/total count.

Detailed behavior: spec 22 and responsive contract spec 28.
