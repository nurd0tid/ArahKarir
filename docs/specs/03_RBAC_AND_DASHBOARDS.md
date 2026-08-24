# 03 — RBAC, Role Responsibilities & Dashboard Menus

## 1. Model

Use Spatie Permission.

- Role = bundle permissions.
- Permission = actual capability.
- Policy/Gate = resource/business authorization.
- Menu = presentation derived from permissions.

Do not authorize only by checking role name.

## 2. Roles

### 2.1 Superadmin

System owner/technical-business authority.

Can:

- everything Admin can;
- role/permission management;
- privileged settings;
- integration credentials status (not plaintext secrets);
- feature flags;
- queue/health tools;
- sensitive audit;
- administrator account management;
- system maintenance controls.

Safety:

- last Superadmin cannot be removed/demoted/deactivated;
- sensitive actions require recent password/2FA and audit reason;
- secret values are write-only/masked.

### 2.2 Admin

Daily business administrator.

Can generally:

- member management;
- plans/prices/subscriptions;
- orders/payment review;
- learning content;
- question bank/exams;
- live classes;
- mentors;
- rankings/seasons;
- CMS/blog;
- support oversight;
- reports;
- notifications.

Cannot by default:

- edit role/permission definitions;
- change system secrets;
- remove last Superadmin;
- bypass audit.

### 2.3 Staff

Content/academic operation.

Default responsibility:

- learning materials;
- videos;
- flashcards;
- question bank create/edit;
- exam drafting;
- booster;
- schedule/live class assistance;
- blog/CMS if granted.

Exam publish may require Admin permission depending workflow.

No finance global, role management, system settings.

### 2.4 Customer Service

Member assistance with least privilege.

Can:

- search member by safe identifier;
- see account verification/status;
- see subscription summary;
- see order/payment status (masked provider data);
- see member access/entitlements;
- resend verification action through controlled workflow;
- revoke sessions if support policy allows;
- create/update support tickets;
- attach internal notes;
- escalate to Admin;
- see exam attempt metadata necessary for support: started/submitted/status, not answer key.

Cannot:

- edit questions/answer key;
- change final score;
- edit prices;
- refund unless explicit exceptional permission;
- modify roles;
- view secrets.

### 2.5 Mentor

Teaching role.

Can:

- own profile;
- assigned live class schedule;
- attendance for own class if enabled;
- upload/manage own approved learning attachments if permission;
- view assigned cohort/member list minimal;
- mentor announcement/comment if feature exists;
- feedback for assigned activity.

Cannot:

- global user management;
- global finance;
- answer-key management unless separately assigned academic permission;
- RBAC/system settings.

### 2.6 Member

Customer/subscriber.

Can:

- own dashboard;
- profile/security;
- purchase plan;
- own subscription/order;
- access entitled learning content;
- take entitled tryout/booster;
- see allowed result/review;
- leaderboard;
- live class schedule;
- support;
- notifications.

## 3. Suggested permission namespaces

```text
users.view
users.create
users.update
users.suspend
users.sessions.revoke

roles.view
roles.manage
permissions.view
permissions.manage

plans.view
plans.create
plans.update
plans.publish
prices.manage

orders.view
payments.view
payments.refund
subscriptions.view
subscriptions.adjust
subscriptions.revoke

learning.view
learning.create
learning.update
learning.publish
materials.manage
videos.manage
flashcards.manage

questions.view
questions.create
questions.update
questions.answer_key
questions.import
questions.archive

exams.view
exams.create
exams.update
exams.publish
exams.archive
attempts.view
attempts.reset
attempts.invalidate

boosters.manage

rankings.view
rankings.manage
rankings.rebuild
seasons.manage

mentors.view
mentors.manage
live_classes.view
live_classes.manage
attendance.manage

blog.view
blog.create
blog.update
blog.publish
blog.archive
cms.manage
seo.manage

support.view
support.reply
support.assign
support.escalate

notifications.manage
reports.view
reports.export

audit.view
health.view
queues.view
queues.retry
settings.manage
feature_flags.manage
maintenance.manage
```

## 4. Default permission matrix

Legend: `✓` default; `R` resource-own/assigned only; `—` no default.

| Capability | Superadmin | Admin | Staff | CS | Mentor | Member |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| User list/update | ✓ | ✓ | — | limited | — | own |
| Suspend member | ✓ | ✓ | — | — | — | — |
| Revoke member session | ✓ | ✓ | — | limited | — | own |
| Roles/permissions | ✓ | view optional | — | — | — | — |
| Plan/price manage | ✓ | ✓ | — | view | — | view |
| Orders/payment | ✓ | ✓ | — | view | — | own |
| Refund | ✓ | permission | — | — | — | — |
| Subscription adjust | ✓ | ✓ | — | escalate | — | own view |
| Learning content | ✓ | ✓ | ✓ | — | R | entitled |
| Question bank edit | ✓ | ✓ | ✓ | — | optional R | — |
| Answer key | ✓ | ✓ | permission | — | — | only after review policy |
| Exam draft | ✓ | ✓ | ✓ | — | — | — |
| Exam publish | ✓ | ✓ | permission | — | — | — |
| Attempt metadata | ✓ | ✓ | ✓ | limited | — | own |
| Change final score | controlled only | controlled only | — | — | — | — |
| Ranking manage | ✓ | ✓ | view | view | view | view |
| Live class manage | ✓ | ✓ | ✓ | view | R | attend |
| Mentor manage | ✓ | ✓ | limited | — | own profile | view |
| Blog/CMS | ✓ | ✓ | permission | — | — | public |
| Support | ✓ | ✓ | — | ✓ | limited | own |
| Audit | ✓ | ✓ limited | — | — | — | — |
| System health | ✓ | permission | — | — | — | — |
| Settings/secrets | ✓ | limited | — | — | — | — |

## 5. Superadmin dashboard menu

```text
Overview
Users
Access Control
  Roles
  Permissions
Plans & Pricing
Orders & Payments
Subscriptions
Learning
  Materials
  Videos
  Flashcards
  Live Classes
Mentors
Question Bank
Tryouts
Booster
Ranking & Seasons
Blog & CMS
Support
Notifications
Reports
Audit Logs
System
  Health
  Queues / Horizon
  Realtime / Reverb status
  Feature Flags
  Maintenance
  Settings
```

Overview cards:

- total/active members;
- new verified registrations;
- active subscriptions;
- pending/failed payments;
- revenue summary if applicable;
- active exam attempts;
- answer save error rate;
- support backlog;
- failed queue jobs;
- system health.

## 6. Admin dashboard menu

```text
Dashboard
Members
Plans & Pricing
Subscriptions
Orders & Payments
Learning Content
  Materials
  Videos
  Flashcards
  Live Classes
Mentors
Question Bank
Tryouts
Booster
Ranking & Seasons
Blog
CMS / Public Pages
Support
Notifications
Reports
Audit Logs (business scope)
```

Admin homepage widgets:

- member growth;
- subscription status breakdown;
- revenue/order chart;
- top plans;
- upcoming classes;
- exam participation;
- top tryout;
- latest support issues;
- recent critical audit events;
- failed integration cards.

## 7. Staff dashboard menu

```text
Dashboard
Learning Content
Question Bank
Tryout Drafts
Booster
Live Classes
Mentors / Assignments
Blog/CMS (if permission)
Content Tasks
```

Focus on pending drafts, content validation, upcoming schedules, import errors.

## 8. Customer Service dashboard menu

```text
Dashboard
Support Tickets
Member Lookup
Subscription Lookup
Order / Payment Status
Verification Assistance
Session Assistance
Knowledge Base / FAQ
Escalations
```

Member lookup detail masks unnecessary data.

CS actions requiring confirmation/audit:

- resend verification;
- revoke sessions;
- mark ticket resolved;
- escalate;
- add internal note.

CS must not receive a generic `users.update` that enables role/email/payment mutation.

## 9. Mentor dashboard menu

```text
Dashboard
My Schedule
My Live Classes
My Materials
Assigned Members / Cohorts
Attendance
Announcements
My Profile
```

Dashboard:

- next class;
- pending material review;
- attendance task;
- recent announcements.

## 10. Member dashboard menu

```text
Dashboard
Belajar
  Materi
  Master Notes
  Video Class
Tryout
Booster
Flashcard
Live Class & Calendar
Ranking
Paket & Subscription
Transaksi
Notifikasi
Support
Profile & Security
```

### Member dashboard home

Top area:

- greeting;
- subscription status + expiry;
- continue learning;
- next live class;
- nearest/available tryout;
- personal ranking summary.

Widgets:

- progress by content;
- recent attempts;
- average score trend;
- booster weak topics;
- recent material;
- announcements;
- support shortcut.

### Locked feature behavior

Jika entitlement tidak ada:

- menu boleh tetap terlihat dengan lock jika product ingin upsell;
- clicking shows short feature info + eligible plans;
- protected API still returns `ENTITLEMENT_MISSING`/403.

Do not rely on hiding menu.

## 11. Authorization examples

Controller/action:

```php
$this->authorize('publish', $exam);
```

Permission:

```php
abort_unless($request->user()->can('exams.publish'), 403);
```

Resource-specific policy can additionally require state:

```text
can('exams.publish')
AND exam.status == draft
AND validation_report has no blocking errors
```

## 12. Menu generation

Navigation items declare required permission/feature:

```text
label: Question Bank
route: admin.questions.index
permission: questions.view
```

Do not duplicate role name logic across Blade files.

## 13. Privilege escalation safety

- role changes audit old/new;
- privileged role assignment requires Superadmin by default;
- cannot self-grant permission unless Superadmin policy explicitly allows;
- email/identity change on privileged account triggers security alert;
- privileged sessions shorter / re-auth for sensitive action;
- 2FA recommended mandatory in production for Superadmin/Admin.

## V3 — Question Reports and member menu enforcement

> **Precedence:** bagian V3 ini menggantikan struktur menu Member pada section 10 untuk implementasi awal. Fitur Materi/Video/Live Class tetap ada, tetapi diakses dari dalam Tahap 1/2/3 agar sidebar tidak terlalu ramai.

### Member menu

- Dashboard
- Active Season
- Tahap 1
- Tahap 2
- Tahap 3
- Grup Belajar
- Paket Belajar
- Performaku
- Profil

Visibility does not equal execution entitlement.

### Content QA permissions

Recommended permissions:

```text
question_reports.read
question_reports.assign
question_reports.review
question_reports.resolve
question_reports.close
questions.answer_key.read
questions.version.create
questions.publish
exam_results.regrade
```

Role baseline:

- Superadmin: all above;
- Admin: all except restrictions explicitly configured by organization;
- Staff: read/review/resolve and question version create if assigned content role;
- Customer Service: can read support-safe report metadata and escalate; no answer key by default;
- Mentor: may read reports for assigned content if explicitly granted; no global permission by role name alone;
- Member: create own report and read limited own report acknowledgement/status if product exposes it.

`questions.answer_key.read` is separate from report access.

## V4 — Canonical menu ownership and state-driven Member access

Backoffice menu source of truth is `25_ADMIN_OPERATIONS_AND_MENU_MAP.md`. Member product access is **not** role permission; it is role `Member` + entitlement resolver.

### Role shell summary

| Role | Shell | Primary scope |
|---|---|---|
| Superadmin | Backoffice | system + business + IAM |
| Admin | Backoffice | business operations |
| Staff | Backoffice | content/exam operations |
| Customer Service | Backoffice | member/support safe view |
| Mentor | Mentor backoffice | assigned teaching scope |
| Member | Member portal | own learning/account |

### Member state does not create new RBAC roles

Do **not** create roles `FreeMember`, `PremiumMember`, `TrialMember`.

Use:

```text
role = Member
subscription/trial/entitlements = product access
```

Canonical member variants for demo/tests are defined in spec 26.

### Menu security

A menu may be visible because it is discoverable while its action is locked. Route/API still enforces policy. Example: Free Member sees Tahap 2 but a premium tryout start returns subscription-required and never sends question payload.
