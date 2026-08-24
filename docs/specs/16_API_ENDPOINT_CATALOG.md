# 16 — API Endpoint Catalog v1

## 1. Conventions

Base:

```text
/api/v1
```

All protected endpoints:

- authenticated;
- request ID;
- JSON contract from spec 05;
- authorization/entitlement where applicable;
- rate limit by endpoint class.

For same-origin Blade/Livewire client, some CRUD can remain normal web/Livewire actions. This catalog defines canonical service/API capabilities and contracts where JSON is useful. Do not duplicate business rules in Livewire and API; call shared Actions/Services.

---

# 2. Auth

## POST `/auth/register`

Auth: guest  
Rate: strict registration limiter.

Request:

```json
{
  "full_name": "Member Example",
  "email": "member@example.com",
  "phone": "+62812...",
  "password": "...",
  "password_confirmation": "...",
  "terms_version_id": "01K...",
  "privacy_version_id": "01K..."
}
```

201:

```text
AUTH_REGISTERED_VERIFICATION_REQUIRED
```

Errors:

- `VALIDATION_FAILED`
- `AUTH_EMAIL_ALREADY_USED`
- `RATE_LIMIT_EXCEEDED`

## POST `/auth/email/otp/send`

Auth: temporary/unverified session or safe registration context.

202:

```text
AUTH_OTP_SENT
```

Errors:

- `AUTH_EMAIL_ALREADY_VERIFIED`
- `AUTH_OTP_RESEND_COOLDOWN`
- `RATE_LIMIT_EXCEEDED`

## POST `/auth/email/otp/verify`

Request:

```json
{
  "challenge_id": "01K...",
  "otp": "123456"
}
```

200:

```text
AUTH_EMAIL_VERIFIED
```

Errors:

- `AUTH_OTP_INVALID`
- `AUTH_OTP_EXPIRED`
- `AUTH_OTP_ATTEMPTS_EXCEEDED`
- `RATE_LIMIT_EXCEEDED`

## POST `/auth/login`

For JSON client if needed; normal Blade Fortify login route may coexist.

Errors:

- `AUTH_INVALID_CREDENTIALS`
- `AUTH_ACCOUNT_SUSPENDED`
- `AUTH_EMAIL_UNVERIFIED`
- `RATE_LIMIT_EXCEEDED`

## POST `/auth/logout`

204 or standard success.

## POST `/auth/forgot-password`

Always generic safe message.

## POST `/auth/reset-password`

Errors invalid/expired token through safe auth code.

---

# 3. Current user / profile / sessions

## GET `/me`

Returns safe current user + roles/permissions subset needed by client + subscription summary.

Do not return server internals.

## PATCH `/me/profile`

Own profile only.

## PATCH `/me/password`

Requires current password/re-auth policy.

## GET `/me/sessions`

Returns safe device/session summaries, not session IDs.

## DELETE `/me/sessions/{sessionPublicId}`

Revoke own other session.

## DELETE `/me/sessions/others`

Revoke all other sessions.

---

# 4. Public plans

## GET `/plans`

Public active plans. Cacheable carefully.

## GET `/plans/{slug}`

Public detail.

No protected entitlement internals beyond public feature list.

---

# 5. Member orders/subscription

## POST `/orders`

Auth: verified member.

Request:

```json
{
  "plan_id": "01K...",
  "coupon_code": "OPTIONAL",
  "idempotency_key": "uuid"
}
```

Server ignores any client price.

201 `ORDER_CREATED`.

Errors:

- `PLAN_UNAVAILABLE`
- `ORDER_NOT_PAYABLE`
- `VALIDATION_FAILED`

## GET `/orders`

Own orders paginated.

## GET `/orders/{order}`

Own only.

## POST `/orders/{order}/payment`

Creates/recreates provider session if allowed.

## GET `/subscriptions/current`

Current entitlement/subscription summary.

## GET `/subscriptions/history`

Own history.

## GET `/entitlements`

Returns member's resolved display-safe entitlements if client needs feature gates.

---

# 6. Payment webhook

Provider-specific public endpoint such as:

```text
POST /webhooks/payments/{provider}
```

No browser auth. Uses provider signature/authentication.

Response follows provider webhook requirements; internal event processing still normalized.

Must:

- signature verify;
- unique provider event;
- idempotent;
- audit;
- no CSRF where webhook route intentionally excluded and independently authenticated.

---

# 7. Learning

## GET `/learning/catalog`

Auth: member.

Returns items and lock/access state. Do not expose protected asset URL permanently.

## GET `/learning/materials/{material}`

Policy/entitlement.

## POST `/learning/materials/{material}/access`

Returns short-lived protected Cloudinary URL if entitled.

Codes:

- `MEDIA_ACCESS_GRANTED`
- `ENTITLEMENT_MISSING`
- `MEDIA_NOT_FOUND`

## GET `/learning/videos`

Entitlement-aware listing.

## GET `/learning/videos/{video}`

Returns provider-safe embed config.

## PUT `/learning/videos/{video}/progress`

Payload:

```json
{
  "position_seconds": 315,
  "event": "progress"
}
```

Throttle logical writes.

## GET `/learning/flashcards`

Filters category/stage.

## POST `/learning/flashcards/{card}/progress`

Optional spaced repetition/progress state.

## GET `/live-classes`

Member gets entitled/upcoming classes.

## GET `/live-classes/{class}`

Returns safe metadata + access state only. Raw provider join URL is never returned through generic detail. Joining uses the protected server action defined in the V4 section.

---

# 8. Booster

## GET `/boosters`

Member entitled listing.

## POST `/boosters/{booster}/attempts`

Creates practice attempt if practice engine modeled separately.

## PUT `/booster-attempts/{attempt}/answers/{item}`

Practice answer.

## POST `/booster-attempts/{attempt}/submit`

Practice result.

---

# 9. Exams / Tryouts

## GET `/exams`

Member-visible exams with:

- availability;
- entitlement state;
- remaining attempts;
- duration;
- last/best result summary;
- status.

No question bank payload.

## GET `/exams/{exam}`

Instructions/metadata only before start.

## POST `/exams/{exam}/attempts`

Start/resume.

Request optional idempotency token.

201/200:

```text
EXAM_ATTEMPT_STARTED
EXAM_ATTEMPT_IN_PROGRESS
```

Data includes:

```json
{
  "attempt_id": "01K...",
  "server_time": "...",
  "started_at": "...",
  "expires_at": "...",
  "status": "in_progress",
  "current_position": 1
}
```

Errors:

- `ENTITLEMENT_MISSING`
- `EXAM_NOT_AVAILABLE`
- `EXAM_MAX_ATTEMPTS_REACHED`
- `CONFLICT`

## GET `/exam-attempts/{attempt}`

Restore attempt metadata + current question/navigation state.

Must check owner.

## GET `/exam-attempts/{attempt}/items/{position}`

Returns one/small page of question content depending delivery design.

No correct answer.

## PUT `/exam-attempts/{attempt}/answers/{attemptItem}`

Request:

```json
{
  "option_id": "01K...",
  "client_seq": 17
}
```

200:

```json
{
  "success": true,
  "code": "EXAM_ANSWER_SAVED",
  "message": "Jawaban tersimpan.",
  "data": {
    "item_id": "01K...",
    "selected_option_id": "01K...",
    "accepted_client_seq": 17,
    "saved_at": "..."
  },
  "errors": null,
  "meta": {
    "request_id": "...",
    "timestamp": "..."
  }
}
```

Errors:

- `EXAM_STALE_ANSWER_REJECTED`
- `EXAM_ATTEMPT_EXPIRED`
- `EXAM_ATTEMPT_ALREADY_FINALIZED`
- `RESOURCE_NOT_OWNED`

## POST `/exam-attempts/{attempt}/heartbeat`

Returns server time/status; moderate limiter.

## POST `/exam-attempts/{attempt}/submit`

Idempotent.

Returns score according result policy.

Codes:

- `EXAM_SUBMITTED`
- `EXAM_AUTO_SUBMITTED`
- repeated call can return same result code/data.

## GET `/exam-attempts/{attempt}/result`

Own result.

## GET `/exam-attempts/{attempt}/review`

Only if review policy permits.

---

# 10. Rankings

## GET `/rankings/exams/{exam}`

Member permission/entitlement according product.

Query:

```text
?limit=20&cursor=...
```

Returns ranked entries + `last_updated_at`.

## GET `/rankings/exams/{exam}/me`

Own rank/neighbors.

## GET `/rankings/global`

Active season leaderboard.

## GET `/rankings/global/me`

Own global rank/contribution summary.

---

# 11. Notifications

## GET `/notifications`

Own notifications paginated.

## PATCH `/notifications/{id}/read`

## POST `/notifications/read-all`

Broadcast channel can update badge but GET remains source fetch.

---

# 12. Support member

## POST `/support/tickets`

Create ticket.

## GET `/support/tickets`

Own.

## GET `/support/tickets/{ticket}`

Own.

## POST `/support/tickets/{ticket}/messages`

Own open ticket.

## PATCH `/support/tickets/{ticket}/close`

If policy allows member closure.

---

# 13. Admin users

Prefix examples `/admin/...` under `/api/v1` if JSON.

## GET `/admin/users`

Permission `users.view`.

Filters:

```text
q,status,role,verified,subscription_status,page
```

## GET `/admin/users/{user}`

Permission + field-level safe response.

## PATCH `/admin/users/{user}/status`

Permission `users.suspend`/specific.

Reason required for suspend/disable.

## POST `/admin/users/{user}/sessions/revoke`

Permission `users.sessions.revoke`.

## POST `/support/users/{user}/verification/resend`

Customer Service safe action endpoint can be separate role namespace rather than generic user update.

---

# 14. Admin roles

## GET `/admin/roles`

`roles.view`.

## POST `/admin/roles`

`roles.manage`, normally Superadmin.

## PATCH `/admin/roles/{role}`

## PUT `/admin/roles/{role}/permissions`

Prevent last-superadmin unsafe result through domain rule.

---

# 15. Admin plans/subscriptions/orders

## CRUD `/admin/plans`

- `plans.view/create/update/publish`.

## CRUD `/admin/plans/{plan}/prices`

`prices.manage`.

## GET `/admin/orders`

`orders.view`.

## GET `/admin/payments`

`payments.view`.

## GET `/admin/subscriptions`

`subscriptions.view`.

## POST `/admin/subscriptions/{subscription}/adjust`

`subscriptions.adjust`, reason required.

## POST `/admin/subscriptions/{subscription}/revoke`

`subscriptions.revoke`, confirmation + reason.

---

# 16. Admin learning/media

## POST `/admin/media/upload-signature`

Permission based on intended content type.

Returns only safe signed upload params, never API secret.

## POST `/admin/media/finalize`

Validate provider result.

## CRUD `/admin/materials`

## CRUD `/admin/videos`

## CRUD `/admin/flashcards`

## CRUD `/admin/live-classes`

## CRUD `/admin/mentors`

Publishing actions separate when audit important.

---

# 17. Admin question bank

## GET `/admin/questions`

Filters category/topic/status/difficulty/search.

## POST `/admin/questions`

`questions.create`.

## PATCH `/admin/questions/{question}`

Creates new version when necessary.

## GET `/admin/questions/{question}/versions`

## POST `/admin/questions/imports`

Upload/import staging.

## GET `/admin/questions/imports/{batch}`

Validation errors.

## POST `/admin/questions/imports/{batch}/commit`

Commit accepted batch.

## GET `/admin/questions/{question}/answer-key`

Only `questions.answer_key`; never reuse generic detail response that leaks keys.

---

# 18. Admin exams

## CRUD `/admin/exams`

## PUT `/admin/exams/{exam}/items`

Builder assignment/order.

## POST `/admin/exams/{exam}/validate`

Returns blocking errors/warnings.

## POST `/admin/exams/{exam}/publish`

`exams.publish`, SweetAlert in UI, audit.

## POST `/admin/exams/{exam}/archive`

## GET `/admin/exams/{exam}/attempts`

`attempts.view`.

## POST `/admin/attempts/{attempt}/invalidate`

`attempts.invalidate`, reason.

## POST `/admin/attempts/{attempt}/reset-eligibility`

If business supports, reason and audit.

---

# 19. Admin rankings

## CRUD `/admin/ranking-seasons`

`seasons.manage`.

## PUT `/admin/ranking-seasons/{season}/exams`

weights/inclusion.

## POST `/admin/rankings/{scope}/{id}/rebuild`

`rankings.rebuild`, idempotent async job with status.

## GET `/admin/rankings/{scope}/{id}/health`

Compare durable/hot state summary.

---

# 20. Admin blog/CMS

## CRUD `/admin/blog/posts`

## POST `/admin/blog/posts/{post}/preview-token`

## POST `/admin/blog/posts/{post}/publish`

## POST `/admin/blog/posts/{post}/schedule`

## CRUD `/admin/blog/categories`

## GET/PATCH `/admin/cms/sections`

## GET/PATCH `/admin/site-settings`

Permissions split `blog.*`, `cms.manage`, `seo.manage`.

---

# 21. Support/CS

## GET `/support/member-search`

Permission `support.view` / safe dedicated permission.

Returns minimal safe list.

## GET `/support/members/{user}`

Includes:

- verification;
- subscription summary;
- order summary;
- session summary;
- attempt status summary;
- ticket history.

Explicitly excludes:

- answer key;
- password/auth secret;
- payment secret;
- unnecessary PII.

## POST `/support/tickets/{ticket}/reply`

## POST `/support/tickets/{ticket}/assign`

## POST `/support/tickets/{ticket}/escalate`

---

# 22. Admin operations

## GET `/admin/audit-logs`

`audit.view`, filters actor/action/entity/date.

## GET `/admin/health`

`health.view`.

## GET `/admin/queues/summary`

`queues.view`.

## POST `/admin/queues/failed/{id}/retry`

`queues.retry`; job must be safe/idempotent.

## POST `/admin/maintenance/enable`

`maintenance.manage`, reason + recent reauth/2FA.

## POST `/admin/maintenance/disable`

Same.

---

# 23. API documentation/test requirement

Every endpoint implemented must have:

- route name;
- auth requirement;
- permission/policy;
- request validation;
- success code;
- business error codes;
- rate-limit policy;
- feature tests;
- OpenAPI/spec generation optional but recommended once contracts stabilize.

## V3 — Member portal and question-report endpoints

### Member dashboard

`GET /member/dashboard-summary`

Returns display-safe summary only: profile completion, active season, subscription/trial summary, next learning/live class, XP/level, performance summary.

### Seasons

`GET /seasons`

Visible seasons for current member with display-safe access state.

`PUT /me/active-season`

```json
{"season_id":"01K..."}
```

Errors: `SEASON_NOT_AVAILABLE`, `PROFILE_INCOMPLETE` if policy requires.

### Stage catalog

`GET /seasons/{season}/stages`

`GET /stages/{stage}/resources`

Responses include entitlement state but no protected payload for locked resources.

### Tryout catalog/detail

`GET /stages/{stage}/tryouts`

`GET /tryouts/{tryout}`

Locked detail returns public metadata only.

### Progress current question

If dedicated progression endpoint exists:

`POST /exam-attempts/{attempt}/advance`

Server verifies current durable answer according navigation mode.

Error `EXAM_CURRENT_QUESTION_ANSWER_REQUIRED`.

### Create question report

`POST /exam-attempts/{attempt}/questions/{questionToken}/reports`

Request:

```json
{
  "issue_type": "ambiguous_question",
  "description": "..."
}
```

201:

```text
QUESTION_REPORT_CREATED
```

Errors:

- `QUESTION_REPORT_ALREADY_OPEN` 409;
- `QUESTION_REPORT_RATE_LIMITED` 429;
- `EXAM_ATTEMPT_NOT_FOUND` 404;
- `QUESTION_REPORT_FORBIDDEN` 403;
- `VALIDATION_FAILED` 422.

### Own question reports

`GET /me/question-reports` if product exposes status history. Response never includes answer key/reviewer secret notes.

### Admin question reports

```text
GET   /admin/question-reports
GET   /admin/question-reports/{report}
PATCH /admin/question-reports/{report}/assign
PATCH /admin/question-reports/{report}/status
POST  /admin/question-reports/{report}/resolve-with-version
```

All require granular permissions and audit.

# 20. V4 Member season / live class / recording / question report endpoints

## GET `/member/seasons`

Returns visible seasons and access state. Does not imply entitlement.

## PUT `/member/seasons/active`

Request:

```json
{"season_id":"01K..."}
```

Codes:

```text
SEASON_ACTIVE_UPDATED
SEASON_NOT_VISIBLE
SEASON_ENTITLEMENT_REQUIRED
```

When selected season is discoverable but not accessible, web flow may redirect to matching package instead of returning a generic page error.

## GET `/member/stages/{stage}`

Returns stage cards with safe state only:

```json
{
  "tryout":{"state":"available_free|available_premium|locked_subscription|locked_profile|upcoming"},
  "booster":{},
  "live_class":{},
  "recording":{},
  "material":{}
}
```

Locked resources must not include protected body/private URL.

## GET `/live-classes`

Query by season/stage/status. Member-safe response includes schedule, mentor, status, and CTA state. **No raw Zoom URL for unauthorized/not-open member.**

## GET `/live-classes/{liveClass}`

Returns detail-safe metadata and current access state.

## POST `/live-classes/{liveClass}/join`

For API/future client. Web may use protected route with 302 redirect.

Success example:

```json
{
  "success": true,
  "code": "LIVE_CLASS_JOIN_GRANTED",
  "message": "Akses kelas diberikan.",
  "data": {
    "redirect_url": "/member/live-classes/01K.../redirect/short-lived-token"
  },
  "errors": null,
  "meta": {"request_id":"01K...","timestamp":"..."}
}
```

`redirect_url` is an internal short-lived route; server performs final redirect to Zoom. Do not return permanent provider URL in generic listing.

Errors:

```text
LIVE_CLASS_SUBSCRIPTION_REQUIRED
LIVE_CLASS_NOT_OPEN
LIVE_CLASS_ENDED
LIVE_CLASS_CANCELLED
LIVE_CLASS_JOIN_RATE_LIMITED
```

## GET `/recordings`

Entitlement-aware listing by season/stage.

## GET `/recordings/{recording}`

Returns metadata + provider-safe player config only if entitled.

For YouTube:

```json
{
  "provider": "youtube",
  "video_id": "allowlisted-id",
  "embed_mode": "privacy_enhanced"
}
```

Do not return arbitrary iframe HTML.

For protected provider, return short-lived internal/player configuration after authorization.

## POST `/exam-attempts/{attempt}/question-reports`

Request:

```json
{
  "question_token": "opaque-current-item-token",
  "reason": "Menurut saya soal ini bermasalah karena..."
}
```

201:

```json
{
  "success": true,
  "code": "QUESTION_REPORT_CREATED",
  "message": "Laporan soal berhasil dikirim.",
  "data": {"report_id":"01K...","status":"open"},
  "errors": null,
  "meta": {"request_id":"01K...","timestamp":"..."}
}
```

Server derives exact `exam_attempt_item_id` and immutable `question_version_id`. Never trust a client-provided answer-key/question-version identifier.

## POST `/exam-attempts/{attempt}/finish-early`

Explicit destructive action distinct from progression.

Request:

```json
{
  "confirmation": true,
  "idempotency_key": "uuid"
}
```

Returns finalization result. It may finalize with unanswered questions according scoring policy.

It must **not** be used as a workaround for `EXAM_CURRENT_QUESTION_ANSWER_REQUIRED` on Next.

## POST `/admin/question-reports/{report}/triage`

Permission: `question_reports.review`.

May set issue classification, assignee, and status. Answer key requires separate permission.

## POST `/admin/question-reports/{report}/resolve`

Request may link `replacement_question_version_id` and resolution note. If historical scoring is affected, regrade is separate privileged action.

## POST `/admin/live-classes/{liveClass}/recording`

Maps/publishes recording metadata after class. Provider secret/raw credential never returned in response.
