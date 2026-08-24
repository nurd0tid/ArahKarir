# 00 — Product Scope & Reference Research

## 1. Product statement

Platform adalah web learning + assessment untuk persiapan karier/seleksi yang menggabungkan acquisition website, subscription, materi, video, live class, question bank, timed tryout, booster, leaderboard, mentor, dan backoffice.

Target implementasi bukan sekadar website marketing. Begitu member login, sistem menjadi learning platform yang memiliki durability, authorization, audit, dan capacity planning yang benar.

## 2. Goals

- public website cepat, SEO-friendly dan mudah diindeks;
- member dapat membeli/berlangganan paket;
- entitlement mengatur fitur yang boleh diakses;
- staff dapat mengelola ribuan/lebih soal dan materi tanpa hardcode;
- tryout menyerupai kondisi ujian dengan timer server-authoritative;
- answer tetap aman saat refresh/reconnect;
- ranking per tryout dan global tersedia near-real-time;
- role dashboard sesuai kebutuhan operasional;
- support/customer service dapat membantu member tanpa mendapat akses sensitif berlebih;
- platform mampu scale-out saat traffic ujian spike;
- error dapat ditelusuri dari `request_id` dan audit log.

## 3. Explicit non-goals initial release

- native mobile app;
- microservices;
- AI-generated scoring otomatis untuk essay;
- camera proctoring/biometric proctoring;
- DRM absolut yang mengklaim konten browser tidak dapat diekstrak;
- multi-tenant SaaS white-label;
- marketplace mentor;
- social network penuh.

Semua dapat menjadi future roadmap setelah core stabil.

## 4. Reference-site findings

Riset pada `berkarirbi.id` menemukan public/product pattern:

- header: Beranda, Keunggulan, Paket Belajar, FAQ, Blog, Login, Register;
- homepage anchor navigation;
- feature list: tryout, booster, masternotes, flashcard, CAT, masterclass, mentor;
- package cards dan package detail;
- ranking nasional;
- live/interactive class + recorded class;
- FAQ accordion;
- About page;
- Blog index/detail;
- Consumer Service;
- Terms & Condition;
- Privacy Policy;
- login/register/forgot password;
- text-size control.

Pada reference site, package detail juga menjelaskan simulasi bertimer, jumlah soal, ranking, kelas, rekaman, dan private group. Project baru harus membuat fitur tersebut data-driven, bukan marketing text yang tidak terhubung dengan access control.

## 5. Product differences to implement

### Blog

Reference layout menjadi inspirasi, tetapi project baru wajib:

- numbered pagination;
- category/filter;
- keyword search;
- featured/related article;
- consistent card image ratio;
- canonical;
- Article/Breadcrumb schema;
- sitemap;
- noindex untuk internal search bila perlu;
- image optimization.

### Package

- package memiliki entitlement snapshot;
- harga tersimpan server-side;
- access period configurable per plan/order;
- public features berasal dari data yang sama dengan entitlement mapping;
- purchase CTA mengikuti status availability.

### Tryout

- timed attempt;
- server-side expiry;
- autosave durable;
- question version snapshot;
- option randomization;
- max attempts configurable;
- ranking eligibility configurable;
- review policy configurable.

### Account sharing

Reference site menyebut satu akun untuk satu pengguna. Project baru menerapkannya sebagai configurable session/device policy, bukan hardcoded logout yang berisiko merusak UX.

## 6. Visual references

Semua image ada di `docs/references/`.

| No | File | Fungsi reference |
|---:|---|---|
| 01 | `01-home-hero.png` | header/hero/metric |
| 02 | `02-home-features-upper.png` | feature cards row 1 |
| 03 | `03-home-features-lower.png` | feature cards row 2 |
| 04 | `04-home-packages-upper.png` | pricing/package upper |
| 05 | `05-home-packages-lower.png` | package benefit list |
| 06 | `06-home-mentors.png` | mentor section |
| 07 | `07-home-mentor-cta.png` | mentor CTA |
| 08 | `08-home-faq-collapsed.png` | FAQ collapsed |
| 09 | `09-home-faq-expanded.png` | FAQ expanded |
| 10 | `10-home-final-cta.png` | CTA before footer |
| 11 | `11-home-footer.png` | footer |
| 12 | `12-blog-list-top.png` | blog index top |
| 13 | `13-blog-list-content.png` | blog list/sidebar |
| 14 | `14-blog-detail.png` | article detail |
| 15 | `15-auth-login.png` | login |
| 16 | `16-auth-register.png` | registration |
| 17 | `17-auth-forgot-password.png` | forgot password |
| 18 | `18-accessibility-text-size.png` | text size setting |
| 19 | `19-about-overview.png` | About hero/body |
| 20 | `20-about-core-values.png` | values cards |
| 21 | `21-about-founders.png` | people cards |
| 22 | `22-package-detail.png` | package detail |
| 23 | `23-consumer-service.png` | consumer service |
| 24 | `24-terms-condition.png` | terms |
| 25 | `25-privacy-policy.png` | privacy |
| 26 | `26-package-detail-full.png` | full package detail |

## 7. Copyright / brand handling

Reference screenshots mengandung brand, people images, pricing, marketing claims, dan copy milik reference site. Implementation baru wajib memakai:

- logo project sendiri;
- asset project sendiri;
- copywriting project sendiri;
- pricing/database project sendiri;
- mentor resmi project sendiri;
- legal copy yang sudah direview.

Jangan otomatis menyalin isi screenshot ke seed production.

## 8. Product terminology baseline

Gunakan istilah generik pada code/domain:

- Plan
- Subscription
- Entitlement
- Learning Material
- Video Lesson
- Live Class
- Question Bank
- Booster Set
- Exam/Tryout
- Attempt
- Leaderboard
- Ranking Season
- Mentor
- Support Ticket
- Blog Post
- CMS Section

Marketing label dapat diubah tanpa rename tabel/domain.

## V3 — Additional owner reference inventory (Member portal)

The following local files are part of the visual/flow reference set and must be reviewed when implementing related tasks:

- `27-member-login-active-device-modal.png`
- `28-member-login-success-loading.png`
- `29-member-profile-onboarding.png`
- `30-member-profile-onboarding-footer.png`
- `31-member-season-selector-modal.png`
- `32-avatar-preset-female.png`
- `33-avatar-preset-male.png`
- `34-member-dashboard-home.png`
- `35-performance-radar-stage1.png`
- `36-performance-radar-stage2.png`
- `37-flashcard-category-dropdown.png`
- `38-member-package-page.png`
- `39-member-transaction-empty-state.png`
- `40-member-performance-global-ranking.png`
- `41-member-performance-stage1-charts.png`
- `42-member-performance-stage2-charts.png`
- `43-member-performance-stage3-booster-charts.png`
- `44-member-group-learning-modal.png`
- `45-member-stage3-overview.png`
- `46-member-stage3-booster-category.png`
- `47-member-stage1-tryout-list.png`
- `48-member-free-tryout-subtest-picker.png`
- `49-member-tryout-general-instructions.png`
- `50-member-tryout-subtest-instructions.png`
- `51-member-exam-verbal-layout.png`
- `52-member-exam-numerical-layout.png`
- `53-member-exam-skeleton-loading.png`
- `54-member-subtest-ended-next-step.png`
- `55-member-tryout-instruction-variant.png`
- `56-member-stage2-overview.png`
- `57-member-stage2-tryout-list.png`

Owner also supplied a current `Laporkan Soal` interaction reference. Its required behavior is fully specified in spec 22 section 11 and section 20; implementation should follow that contract even if the raw screenshot itself is not available in this local pack.
- `58-member-stage3-booster-list.png`

## V4 reference-preference note

Visual reference inventory now covers 63 screenshots across public site, auth, onboarding, dashboard, packages, performance, stages, tryout, skeleton, question reporting, and end-exam flow. The canonical interpretation is `31_VISUAL_REFERENCE_PREFERENCE_MAP.md`; raw images are in `docs/references/`.

Latest owner decisions include:

- green modernized final palette;
- responsive all pages;
- Free may browse stage catalog;
- demo role/subscription personas;
- protected Zoom Join Now;
- recording/video flow;
- server-enforced answer-before-next;
- explicit early finish;
- simple report-question reason modal;
- skeleton loading;
- subtle SVG hover animation;
- TASK/DAILYLOG completion discipline.
