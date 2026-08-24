# 21 — Design System, Responsive Rules, UI Feedback, dan Frontend Packages

## 1. Design direction

Referensi owner memakai biru. Product baru menggunakan identitas **hijau modern** agar tidak menjadi pixel-copy.

Default design tokens (boleh dipoles owner, tetapi satu source of truth):

```css
--color-primary-50:  #ecfdf5;
--color-primary-100: #d1fae5;
--color-primary-200: #a7f3d0;
--color-primary-300: #6ee7b7;
--color-primary-400: #34d399;
--color-primary-500: #10b981;
--color-primary-600: #059669;
--color-primary-700: #047857;
--color-primary-800: #065f46;
--color-primary-900: #064e3b;
--color-accent:      #f59e0b;
--color-danger:      #dc2626;
--color-info:        #0284c7;
--color-bg:          #f8fafc;
--color-surface:     #ffffff;
--color-text:        #0f172a;
--color-muted:       #64748b;
--color-border:      #e2e8f0;
```

Tailwind config/token layer harus menghasilkan classes konsisten; jangan menyebar hex random di Blade components.

## 2. Typography

Recommended:

- system font stack atau Inter/Manrope yang dilisensikan dan self-hosted/CDN sesuai performance policy;
- body 16px default;
- readable line-height 1.5–1.7;
- max article line length ~70–80 chars;
- `text-size` accessibility preference: kecil/normal/besar/XL dapat diterapkan via root class/token, bukan zoom layout hack.

## 3. Layout primitives

Create shared components:

- `PublicHeader`;
- `MemberHeader`;
- `AdminHeader`;
- `MemberSidebar`;
- `AdminSidebar`;
- `PageContainer`;
- `PageHeader`;
- `Card`;
- `StatCard`;
- `DataTable`;
- `EmptyState`;
- `Skeleton`;
- `StatusBadge`;
- `EntitlementLock`;
- `Modal/Dialog`;
- `ToastBridge`;
- `ConfirmAction`;
- `Pagination`;
- `FormField`;
- `SearchInput`;
- `Breadcrumb`.

## 4. Responsive breakpoint contract

Tailwind defaults may be used, but behavior is normative:

| Range | Target | Rule |
|---|---|---|
| `<640` | phone | single-column, drawer nav, compact controls |
| `640–767` | large phone | single-column with larger spacing |
| `768–1023` | tablet | two-column only where safe, collapsible sidebar |
| `1024–1279` | laptop | sidebar + main, right rail may collapse below |
| `>=1280` | desktop | full 3-zone member layout where applicable |

Every page ticket includes screenshots/test at minimum:

- 375x812;
- 768x1024;
- 1024x768;
- 1440x900.

Exam page additionally verify 360x800 and landscape if supported.

## 5. Responsive behavior per component

### Header

Desktop:

- logo left;
- navigation / account actions right.

Mobile:

- logo;
- menu button;
- accessibility/theme actions in menu or compact top bar;
- no horizontal overflow.

### Sidebar

Desktop: sticky column.

Tablet/mobile: off-canvas drawer with overlay, focus trap, ESC close, route change close.

### Data tables

Admin tables:

- desktop full table;
- mobile horizontal scroll for dense admin datasets;
- primary actions remain accessible;
- no data hidden only because viewport is small.

Member ranking may use horizontally scrollable table plus top-3 summary cards.

### Charts

- canvas/SVG container responsive;
- maintain readable labels;
- legend wraps;
- no clipped tooltips;
- provide textual summary for accessibility.

### Modal

- desktop bounded width;
- mobile width `calc(100vw - 24px)`;
- long content max-height and internal scroll;
- focus trap;
- initial focus deliberate;
- restore focus to trigger;
- ESC and close button unless action is intentionally blocking.

## 6. Required package policy

Frontend package baseline:

### Required

- Tailwind CSS 4;
- Livewire 4;
- Alpine.js bundled with Livewire;
- SweetAlert2 for destructive/high-consequence confirmation;
- Chart.js for radar/bar/line charts;
- Lucide icons or equivalent tree-shakeable icon set;
- DOMPurify only where client-side HTML sanitization is actually required; server sanitizer remains authority.

### Toast

Use one lightweight vanilla toast implementation such as `Notyf`, or a small project-owned Alpine toast component. Choose one and standardize; do not install multiple toast libraries.

### Modal

Prefer project-owned accessible `<dialog>`/Alpine component. Third-party modal package is not required unless clear missing behavior exists.

### Avoid

- jQuery-only UI plugins;
- multiple chart libraries;
- Bootstrap alongside Tailwind;
- multiple alert/toast systems;
- large SPA framework solely for dashboard interactivity.

## 7. Toast contract

Toast is non-blocking feedback.

Types:

```text
success
info
warning
error
```

Use for:

- profile saved;
- answer synced/reconnected;
- report submitted;
- locked menu explanation;
- clipboard action result;
- background refresh failure with safe retry.

Do not use toast for destructive confirmation or multi-step decisions.

Recommended duration:

- success/info 3–4s;
- warning 5s;
- error persistent enough to read or with close action.

Never display internal exception/SQL/stack trace.

## 8. SweetAlert2 contract

Use only for consequential actions:

- logout all devices;
- force current-device login takeover;
- submit/finalize exam early;
- cancel order if allowed;
- destructive admin action;
- revoke access;
- delete/publish critical content.

Confirm dialog must state consequence explicitly.

## 9. Modal contract

Modal is used for bounded tasks:

- season selector;
- device-active decision;
- group belajar selector;
- exam instruction;
- subtest instruction;
- report question;
- compact details.

Do not put entire CRUD admin page in modal if it becomes long/complex.

## 10. Loading contract

### Button loading

On submit:

- disable duplicate click;
- preserve width;
- spinner + action text;
- re-enable on failure;
- idempotency protects server for critical actions.

### Skeleton

Reference:

![Exam skeleton](../references/53-member-exam-skeleton-loading.png)

Skeleton required for page regions whose data load is asynchronous or delayed, especially:

- member dashboard widgets;
- ranking/charts;
- exam bootstrap before snapshot/timer state is ready;
- data tables;
- media cards.

Skeleton must approximate final layout to reduce layout shift. Do not show fake text/data.

### Full-page transition loading

Reference login success state:

![Login success loading](../references/28-member-login-success-loading.png)

If a short redirect state is used, it must not delay unnecessarily. Server response remains authoritative.

## 11. Empty state

Empty state contains:

- clear title;
- reason;
- single primary next action;
- no fake data.

Examples:

- no transactions -> `Beli Paket`;
- no reports -> explanation;
- no ranking yet -> `Selesaikan tryout`;
- no live class -> `Belum ada jadwal`.

## 12. Error state

Component-level errors:

- inline message;
- retry if safe;
- request ID optionally displayed under `Detail bantuan` for support.

Page-level errors follow spec 13.

## 13. Form design

- labels always visible;
- placeholder is not label;
- validation under field;
- `aria-invalid` and described-by;
- required marker consistent;
- phone input normalizes server-side;
- select searchable only where dataset needs it;
- no giant select with thousands of universities without search/pagination.

## 14. Theme

Light mode is required baseline. Dark mode can exist if implemented consistently.

If dark mode exists:

- all cards/charts/modals/exam states supported;
- no inaccessible contrast;
- preference stored in local preference and optionally account profile;
- no flash of incorrect theme if possible.

## 15. Accessibility

Minimum:

- keyboard navigable;
- visible focus;
- semantic headings;
- button vs link semantics correct;
- form errors announced;
- modal focus trap;
- color not sole status indicator;
- prefers-reduced-motion honored;
- contrast target WCAG AA where practical.

## 16. Performance UI rules

- no huge JS bundle on public pages;
- defer non-critical scripts;
- lazy-load below-fold images;
- Cloudinary responsive image transforms;
- explicit width/height/aspect-ratio to prevent CLS;
- chart code only loaded on pages that need charts;
- no source map exposed in production unless access-controlled observability requires it.

## 17. Error pages design

Required application views:

- 401 unauthorized/auth required;
- 403 forbidden;
- 404 not found;
- 419 session/CSRF expired;
- 422 validation handled inline, not generic full page;
- 429 too many requests;
- 500 unexpected error;
- 503 maintenance/service unavailable.

Infrastructure static fallback pages:

- 502 bad gateway;
- 503 maintenance/upstream unavailable;
- 504 gateway timeout.

All error pages use brand-neutral green system, concise copy, safe retry/home/support action, and never expose exception detail.

## 18. Acceptance criteria

UI work cannot be marked DONE until:

- target breakpoints checked;
- loading/skeleton checked;
- empty state checked;
- validation and API error checked;
- keyboard/focus checked for modal/form;
- no horizontal overflow on phone except intentional data-table container;
- build passes;
- screenshots or E2E evidence attached to task log.

## V4 — SVG hover animation and per-page responsive completion

### SVG/icon animation

Use subtle motion only:

```text
translateY: 0 -> -2/-4px
scale: 1 -> 1.03/1.05
optional rotate: <= 3deg
transition: 150–250ms
```

Tailwind example:

```html
<div class="group">
  <svg class="transition-transform duration-200 motion-safe:group-hover:-translate-y-1 motion-safe:group-hover:scale-105 motion-reduce:transition-none">
  </svg>
</div>
```

Rules:

- no layout shift;
- no essential content appears only on hover;
- no distracting infinite animation;
- live badge pulse must be subtle and motion-safe;
- mobile/touch receives same information without hover.

### Responsive completion source

All UI tasks must use the page matrix in `28_PAGE_BY_PAGE_RESPONSIVE_UI_MATRIX.md`. A generic “responsive” note is insufficient; DAILYLOG records viewport evidence and loading/success/empty/locked/error states.
