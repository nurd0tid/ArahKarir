# 28 — Page-by-Page Responsive UI Matrix

Dokumen ini adalah **contract**, bukan saran. Setiap screen di bawah harus diverifikasi pada mobile, tablet, laptop, desktop sebelum task UI boleh DONE.

## 1. Breakpoints dan test viewports

Tailwind breakpoints boleh mengikuti default, tetapi acceptance minimal:

```text
360 × 800   small mobile
390 × 844   modern mobile
768 × 1024  tablet portrait
1024 × 768  tablet/laptop compact
1366 × 768  laptop
1440 × 900  desktop baseline
1920 × 1080 wide desktop sanity
```

Tidak boleh ada horizontal overflow global selain area table/carousel yang memang sengaja scroll.

## 2. Global behavior

### Header public/auth/member

Mobile:

- logo tidak terpotong;
- navigation public menjadi drawer/menu;
- text-size/theme controls tetap reachable;
- touch target >= 44px.

Desktop:

- navigation horizontal;
- action login/register terlihat.

### Sidebar member/backoffice

Desktop >= xl:

- persistent sidebar.

Tablet/mobile:

- off-canvas drawer;
- current page title tetap di topbar;
- drawer focus trap dan Escape close;
- route change closes drawer.

## 3. Public pages

| Page | Desktop | Mobile |
|---|---|---|
| Home hero | 2-column copy + visual | single-column, copy first, CTA stack |
| Metrics | horizontal row | 2-column / scroll-safe cards |
| Keunggulan | 3–4 cards row | 1 card/row or 2 compact |
| Packages | comparison cards | cards stack, recommended first |
| Mentors | side-by-side | stack |
| FAQ | 2 columns | 1 column accordion |
| Blog list | content + sidebar | search/filter top, single list |
| Blog detail | article + sidebar | article only then related |
| About | alternating image/text | single column |
| Consumer service | two contact cards | stacked full width |
| Terms/Privacy | readable max width | 16px min body, no squeezed columns |

## 4. Auth pages

Login/register/forgot/OTP:

- card width `min(100%-32px, target)`;
- input never zoom-trigger tiny font on iOS;
- password controls remain accessible;
- loading overlay does not hide error recovery;
- active-device modal becomes near-fullscreen sheet on small mobile;
- OTP boxes wrap/scale without overflow.

## 5. Member profile/onboarding

Desktop:

```text
sidebar | form content | avatar card
```

Tablet:

```text
drawer sidebar
form content | avatar card
```

Mobile:

```text
topbar
notice
profile identity
form fields single column
avatar selector
save sticky-or-bottom action
footer
```

Dependent province/city dropdown loading must show inline skeleton/spinner.

## 6. Member dashboard home

Desktop:

```text
sidebar | main banner/live content | right performance/avatar/flashcard rail
```

Mobile order:

1. welcome;
2. active season compact card;
3. promo/banner;
4. next live class;
5. quick learning actions;
6. performance summary;
7. avatar/XP;
8. flashcard;
9. footer.

Right rail may never become a 300px narrow column on mobile; it moves below main content.

## 7. Stage overview

Cards Tryout/Booster/Live Class/Recording/Material:

Desktop: vertical list with right CTA/count.

Mobile:

- title first;
- badges wrap;
- metadata second;
- CTA full width below;
- schedule upcoming strip wraps;
- locked state obvious without hover.

## 8. Tryout / booster list

Desktop:

- item title + status + category badges + XP + CTA.

Mobile:

- category badges wrap max 2 lines then accessible expand if many;
- lock + CTA below metadata;
- no tiny XP column squeezed right;
- list item min touch height.

## 9. Tryout subtest picker

Desktop: up to 3–4 cards row according screen width.

Mobile: one card/row.

Each card:

- icon/illustration;
- subtest label;
- question count;
- duration;
- Start action.

## 10. Instruction modal

Desktop: centered max 720–840px.

Mobile:

- top/bottom margin 12–16px;
- max-height `calc(100dvh - 24px)`;
- body scroll internal;
- footer action sticky;
- buttons stack if width insufficient.

## 11. Exam shell — highest priority

### Desktop

```text
exam meta/content  | timer + question navigator
question body
bottom actions: report | previous/current/next | finish
```

### Mobile

Order:

1. compact exam meta;
2. **sticky timer**;
3. question body;
4. answer controls;
5. compact navigator drawer/sheet;
6. sticky action bar.

Rules:

- question text/images scale to viewport;
- tables/matrices use internal overflow only if mathematically necessary;
- options >=44px touch height;
- no horizontal page overflow;
- report/finish accessible but separated to avoid accidental tap;
- timer never hidden by browser chrome assumptions; use `dvh` safe layout;
- connection/save status visible.

## 12. Numerical input exam

Mobile:

- numeric input uses appropriate `inputmode`;
- image max width 100%;
- equation/matrix readable;
- Enter shortcut has visible alternative Next button;
- keyboard opening must not cover answer or Next.

## 13. Question report modal

Reference target:

![Report modal](../references/62-exam-question-report-modal.png)

Mobile:

- sheet/near-fullscreen;
- textarea >= 120px;
- timer keeps running;
- submit button loading state;
- error inline, modal stays open.

## 14. End exam modal

Reference:

![End confirmation](../references/63-exam-end-confirmation-modal.png)

Mobile:

- show answered/total count;
- warning clear;
- destructive action visually distinct;
- confirmation does not auto-trigger from Enter;
- unanswered is allowed only as explicit early-finish action; Next remains blocked when answer-required.

## 15. Skeleton

Reference:

![Exam skeleton](../references/59-exam-skeleton-bootstrap-v2.png)

Skeleton must mimic final widths on every breakpoint to reduce layout shift. `prefers-reduced-motion` disables pulsing animation or uses low-motion fade.

## 16. Subtest ended/progress

Reference:

![Subtest ended](../references/60-subtest-session-ended-progress.png)

Mobile:

- subtest cards stack;
- completed state accessible by text + icon, not color only;
- next subtest CTA prominent;
- no result leakage before policy allows.

## 17. Package / transaction

Package card mobile:

- full width;
- price prominent;
- features not clipped;
- purchase CTA sticky only if it does not cover content.

History table:

- desktop table;
- mobile cards or horizontal scroll with key columns pinned by design.

## 18. Performaku / ranking

Charts:

- each chart own container;
- responsive width;
- min height;
- legends wrap;
- tab row horizontally scrollable if needed.

Ranking table mobile:

Preferred compact cards:

```text
#12 Username
Total score · Average · Exams
```

Desktop uses sortable table + pagination.

## 19. Flashcard

Mobile:

- deck selector full-width;
- card fills safe width;
- swipe interaction always has button alternative;
- locked overlay does not hide upgrade explanation.

## 20. Live class/recording

- video aspect-ratio 16:9;
- Join Now full-width on small mobile;
- schedule metadata wraps;
- ended/recorded state clearly differentiated.

## 21. Admin/backoffice

Desktop optimized but fully usable on tablet/mobile:

- sidebar -> drawer;
- data table -> scroll or cards;
- filter -> sheet;
- create/edit form -> single column mobile;
- bulk action must not be hover-only;
- permission matrix on mobile uses grouped role/permission sections, not 30-column grid.

## 22. Error pages

403/404/419/429/500/502/503/504:

- centered readable message;
- safe recovery CTA;
- request ID on 5xx/429 support-friendly view;
- no stack trace;
- responsive illustration optional but must not push CTA below viewport.

## 23. Acceptance checklist per page

Every UI task must record in DAILYLOG:

```text
Responsive verified:
- [ ] 360x800
- [ ] 390x844
- [ ] 768x1024
- [ ] 1024x768
- [ ] 1440x900

States verified:
- [ ] loading/skeleton
- [ ] success
- [ ] empty
- [ ] validation error
- [ ] authorization/locked
- [ ] network/server error
```

Task cannot be DONE if an applicable box is unchecked without owner-approved scope change.
