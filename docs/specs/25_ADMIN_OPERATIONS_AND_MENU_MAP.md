# 25 — Admin Operations, Dashboard Menu Map, dan Role-Specific UI

Dokumen ini memperjelas menu backoffice agar agent tidak membuat satu dashboard yang sama untuk semua role.

## 1. Shared backoffice shell

Desktop:

- left sidebar;
- top bar: breadcrumb, global search jika diaktifkan, notification, user menu;
- main content max-width fluid;
- table/filter layouts;
- drawer/modal hanya untuk bounded action.

Mobile/tablet:

- sidebar off-canvas;
- tables horizontal scroll;
- filter opens sheet;
- bulk actions remain discoverable;
- no admin action depends on hover.

## 2. Superadmin menu

```text
Overview
Identity & Access
  Users
  Roles
  Permissions
Members
  Member Directory
  Verification / Account Status
  Sessions / Security Events
Programs
  Seasons
  Stages
Commerce
  Plans & Pricing
  Coupons / Promotions
  Orders
  Payments
  Subscriptions
  Entitlement Grants
Learning Content
  Materials
  Videos / Recordings
  Flashcards
  Live Classes
  Group Links
Mentors
Exam
  Question Bank
  Question Imports
  Question Reports
  Tryout Builder
  Booster Builder
  Exam Publications
  Regrade Jobs
Performance
  Rankings
  Ranking Seasons
  XP / Gamification
CMS
  Homepage Sections
  About
  FAQ
  Blog
  Legal Pages
Support
  Tickets
  Member Lookup
  Escalations
Communication
  Email Templates
  Notifications
Reports
Audit & Security
  Audit Logs
  Login/Security Events
System
  Health
  Queues / Horizon
  Realtime / Reverb
  Cache / Redis diagnostics-safe
  Maintenance
  Feature Flags
  Settings
```

Superadmin can manage access control, but last-superadmin safety is mandatory.

## 3. Admin menu

```text
Dashboard
Members
Programs
  Seasons
  Stages
Commerce
  Plans & Pricing
  Orders & Payments
  Subscriptions
Learning Content
  Materials
  Videos / Recordings
  Flashcards
  Live Classes
  Group Links
Mentors
Exam
  Question Bank
  Question Reports
  Tryouts
  Boosters
Performance
  Rankings
  XP summary
CMS
  Homepage
  FAQ
  Blog
Support
Notifications
Reports
Audit Logs (business scope)
```

Admin does not automatically get system secret/config access. Permission still decides.

## 4. Staff menu

```text
Dashboard
Programs (read where needed)
Learning Content
  Materials
  Videos / Recordings
  Flashcards
  Live Classes
Exam
  Question Bank
  Question Reports
  Tryout Drafts
  Booster Drafts
Content Tasks
Blog/CMS (only if granted)
```

Staff focus: content operations, validation, schedules, report QA. No role management/payment mutation by default.

## 5. Customer Service menu

```text
Dashboard
Support Tickets
Member Lookup
Verification Assistance
Session Assistance
Subscription Lookup
Order / Payment Status
Question Report Escalations (support-safe view)
Knowledge Base
Escalations
```

CS can:

- resend verification under rate/cooldown rules;
- inspect safe account state;
- revoke user sessions if permission granted;
- see payment/subscription status;
- create internal note/escalation.

CS cannot by default:

- see question answer key;
- edit exam questions;
- mark payment paid manually;
- grant arbitrary roles;
- read raw secrets.

## 6. Mentor menu

```text
Dashboard
My Schedule
My Live Classes
My Recordings / Materials
Assigned Cohorts
Attendance
Announcements
Content Feedback / Assigned Reports (if granted)
My Profile
```

Mentor only sees assigned scope, not global members/finance.

## 7. Member is not backoffice

Member uses member portal from spec 20, never backoffice route namespace.

## 8. Dashboard widgets by role

### Superadmin

- active members;
- verified registrations;
- active subscriptions;
- order/payment summary;
- active exam attempts;
- answer-save error rate;
- open question reports;
- support backlog;
- failed jobs;
- Reverb/Horizon health;
- recent high-risk audit events.

### Admin

- member growth;
- active subscription mix;
- order/payment chart;
- upcoming classes;
- exam participation;
- open question reports;
- top content;
- recent support escalations.

### Staff

- pending content drafts;
- question reports waiting review;
- import validation errors;
- upcoming live-class content deadlines;
- unpublished exam sets.

### Customer Service

- open tickets;
- SLA overdue;
- verification requests;
- session/account access requests;
- payment lookup cases;
- escalations.

### Mentor

- next live class;
- attendance pending;
- assigned material tasks;
- assigned cohort activity;
- announcements.

## 9. Admin data-table contract

Every major admin list supports where relevant:

- server-side pagination;
- search;
- filter;
- sort;
- clear filter;
- stable query-string state;
- empty state;
- loading/skeleton;
- permission-aware action column;
- export only if role/permission permits and dataset is safe.

Do not load tens of thousands of rows into browser.

## 10. Sensitive action UX

SweetAlert2 confirmation for:

- disable/suspend user;
- revoke all sessions;
- cancel/revoke entitlement;
- publish/unpublish exam;
- regrade;
- close report as no issue;
- delete/archive content;
- maintenance mode.

Action confirmation contains consequence and target, not generic “Are you sure?”.

## 11. Admin question-report relation

`Question Reports` is under Exam, not Support, because it is content-quality workflow. CS gets an escalation/support-safe view, not content authority.

Relationship:

```text
Member report
  -> Question Report Queue
  -> Staff/Admin reviewer
  -> exact question_version snapshot
  -> no issue OR new question_version
  -> optional regrade workflow
  -> audit event
  -> closed
```

## 12. Route namespace baseline

```text
/admin/dashboard
/admin/users
/admin/members
/admin/seasons
/admin/stages
/admin/plans
/admin/orders
/admin/payments
/admin/subscriptions
/admin/entitlements
/admin/materials
/admin/videos
/admin/flashcards
/admin/live-classes
/admin/group-links
/admin/mentors
/admin/questions
/admin/question-reports
/admin/tryouts
/admin/boosters
/admin/rankings
/admin/xp
/admin/cms/*
/admin/support/*
/admin/audit-logs
/admin/system/*

/staff/* or same /admin/* shell with permission-driven navigation
/support/* optional namespace for CS
/mentor/*
```

Using one `/admin` namespace for multiple backoffice roles is acceptable if policy/middleware is granular. Do not infer authorization from URL prefix alone.

## 13. Acceptance

Backoffice task is not DONE until:

- role menu only shows allowed capabilities;
- direct URL negative tests pass;
- pagination/filter works server-side;
- responsive admin layout tested;
- sensitive action audited;
- CS/mentor least-privilege tests pass;
- no raw exception/secrets shown.

## V4 — Canonical role navigation + question/live-class operations

### Menu ownership matrix

| Menu area | Superadmin | Admin | Staff | Customer Service | Mentor |
|---|:---:|:---:|:---:|:---:|:---:|
| IAM roles/permissions | ✓ | optional read | — | — | — |
| Members | ✓ | ✓ | — | safe lookup | assigned cohort only |
| Plans/pricing | ✓ | ✓ | — | read summary | — |
| Orders/payments | ✓ | ✓ | — | safe status | — |
| Subscriptions | ✓ | ✓ | — | safe status/escalate | — |
| Seasons/stages | ✓ | ✓ | read/content | read | assigned/read |
| Materials/videos/recordings | ✓ | ✓ | ✓ | — | assigned |
| Live classes | ✓ | ✓ | manage | read schedule | own assigned |
| Question bank | ✓ | ✓ | ✓ | — | assigned feedback only |
| Answer key | ✓ | permission | permission | — | — by default |
| Question reports | ✓ | ✓ | review/resolve | support-safe/escalate | assigned if granted |
| Tryout/booster builder | ✓ | ✓ | draft | — | — |
| Rankings/performance admin | ✓ | ✓ | read | read-safe | cohort/assigned read |
| CMS/blog | ✓ | ✓ | permission | — | — |
| Audit/system/queues | ✓ | permission-limited | — | — | — |

### Live-class operations

Backoffice must provide:

- scheduled/upcoming/live/ended/cancelled filters;
- mentor assignment;
- Zoom/provider configuration hidden/masked;
- join-window configuration;
- entitlement feature mapping;
- recording state/link;
- reminder schedule;
- audit of sensitive reveal/edit.

### Question-report operations

Member reason arrives unclassified. Admin/Staff triage can set:

```text
typo_or_wording
ambiguous_question
option_problem
image_or_media_problem
suspected_answer_problem
technical_rendering_problem
other
```

Resolution never mutates a version already used by attempts. Create replacement version and link report resolution.
