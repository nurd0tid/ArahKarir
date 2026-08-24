# Specification Index — v4

Gunakan index ini untuk menentukan dokumen yang wajib dibaca sebelum coding.

| Spec | Domain | Must read when |
|---|---|---|
| 00 | Product scope/reference | any product/UI work |
| 01 | Stack/architecture | bootstrap, dependencies, infra |
| 02 | UI/page map | public/auth/error route |
| 03 | RBAC/dashboards | roles, menus, permissions |
| 04 | DB/data lifecycle | schema/data retention |
| 05 | API/security | JSON endpoints, authz, rate limit |
| 06 | Auth/OTP/sessions | register/login/device security |
| 07 | Commerce/entitlements | package/payment/subscription/trial |
| 08 | Question bank/exam integrity | question/exam backend |
| 09 | Ranking/Redis/realtime | ranking/performance/realtime |
| 10 | CMS/blog/SEO | public content/blog |
| 11 | Cloudinary/media | upload/file/video/image |
| 12 | VPS/Nginx/scaling | production/runtime/spike |
| 13 | Errors/logging/audit | failures/support/observability |
| 14 | Test/load/security acceptance | before marking implementation DONE |
| 15 | Milestone plan | implementation sequencing |
| 16 | API catalog | route/contract implementation |
| 17 | DB schema catalog | migrations/models/indexes |
| 18 | Research sources | source trace |
| 19 | Bootstrap/config | local/production setup |
| 20 | Member portal/onboarding | member dashboard, season, stage pages |
| 21 | Design/responsive/feedback | every frontend task |
| 22 | Exam interaction/reporting | timed UI, sequential answers, report question |
| 23 | System relationships | cross-domain change |
| 24 | AI task/dailylog | every AI coding session |
| 25 | Admin operations/menu | admin/staff/CS/mentor backoffice |
| 26 | Demo/dev seed data | local/testing accounts/scenarios |
| 27 | Live class/recording | Zoom join, event state, recording |
| 28 | Page responsive matrix | every UI completion gate |
| 29 | E2E demo scenarios | release/demo verification |
| 30 | ERD/access model | relationships/high-volume boundaries |
| 31 | Visual preference map | UI implementation based on owner screenshots |
| 32 | API code/frontend behavior | API error/success code handling and UI reactions |

## Cross-domain examples

### Implement `Laporkan Soal`

Read: `03`, `05`, `08`, `13`, `14`, `16`, `17`, `21`, `22`, `23`, `24`, `25`, `28`, `30`, `31`.

### Implement Stage 2 member page

Read: `03`, `07`, `20`, `21`, `23`, `27`, `28`, `30`, `31`.

### Implement login device takeover

Read: `05`, `06`, `13`, `14`, `20`, `21`, `24`, `28`, `29`, `31`.

### Implement Live Class Join Now

Read: `03`, `05`, `07`, `11`, `13`, `16`, `17`, `20`, `21`, `27`, `28`, `29`, `30`.

### Implement ranking page

Read: `03`, `09`, `14`, `20`, `21`, `23`, `24`, `28`, `29`, `30`, `31`.

### Bootstrap demo data

Read: `03`, `06`, `07`, `08`, `17`, `20`, `26`, `27`, `29`, `30`.
