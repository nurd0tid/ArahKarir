# 32 — API Code Catalog & Frontend Behavior

`code` adalah machine-readable stable contract. `message` adalah user-facing string yang boleh berubah/diterjemahkan. Frontend **jangan** menampilkan `code` sebagai pesan utama kepada user, tetapi simpan/ikutkan ke observability dan support context bersama `request_id`.

## 1. Envelope

```json
{
  "success": false,
  "code": "PROFILE_INCOMPLETE",
  "message": "Lengkapi data diri terlebih dahulu.",
  "data": {
    "action": "complete_profile",
    "route": "/member/profile"
  },
  "errors": null,
  "meta": {
    "request_id": "01K...",
    "timestamp": "2026-08-23T11:00:00Z"
  }
}
```

UI may branch on code/action, but authorization still server-side.

## 2. Authentication / verification

| Code | HTTP | Meaning | Frontend behavior |
|---|---:|---|---|
| `AUTH_LOGIN_SUCCESS` | 200 | credential accepted | loading -> redirect/device flow |
| `AUTH_INVALID_CREDENTIALS` | 422/401 | invalid login | inline error; do not reveal account existence excessively |
| `AUTH_RATE_LIMITED` | 429 | too many attempts | toast/inline cooldown |
| `EMAIL_VERIFICATION_REQUIRED` | 403 | must verify | route verify page |
| `OTP_SENT` | 200 | OTP dispatched | show countdown |
| `OTP_INVALID` | 422 | wrong code | inline error |
| `OTP_EXPIRED` | 410/422 | expired | resend CTA |
| `OTP_RATE_LIMITED` | 429 | resend/verify limit | cooldown |
| `ACTIVE_DEVICE_CONFLICT` | 409 | another session active | open device takeover modal |
| `SESSION_TAKEOVER_SUCCESS` | 200 | old session revoked | redirect dashboard |
| `SESSION_EXPIRED` | 401/419 | login/session expired | safe re-login path |

## 3. Profile / season

| Code | HTTP | UI |
|---|---:|---|
| `PROFILE_INCOMPLETE` | 409/403 | toast + `Lengkapi profil` CTA |
| `PROFILE_UPDATED` | 200 | success toast |
| `SEASON_ACTIVE_UPDATED` | 200 | refresh member context |
| `SEASON_NOT_VISIBLE` | 404/403 | not-found/forbidden safe state |
| `SEASON_ENTITLEMENT_REQUIRED` | 403 | package redirect/upsell |

## 4. Commerce / subscription

| Code | HTTP | UI |
|---|---:|---|
| `PLAN_UNAVAILABLE` | 409 | disable/return package list |
| `ORDER_CREATED` | 201 | continue payment |
| `ORDER_NOT_PAYABLE` | 409 | show status/history |
| `PAYMENT_SESSION_CREATED` | 201 | redirect provider |
| `PAYMENT_PENDING` | 202/200 | pending status |
| `PAYMENT_CONFIRMED` | 200 | refresh entitlement |
| `PAYMENT_WEBHOOK_INVALID` | provider appropriate | internal only; never browser success |
| `SUBSCRIPTION_REQUIRED` | 403 | package CTA |
| `SUBSCRIPTION_EXPIRED` | 403 | renew CTA |
| `ENTITLEMENT_MISSING` | 403 | locked/upsell |
| `ENTITLEMENT_GRANTED` | 200 | unlock/refetch |

## 5. Learning / media

| Code | HTTP | UI |
|---|---:|---|
| `MATERIAL_ACCESS_GRANTED` | 200 | open material |
| `MEDIA_ACCESS_GRANTED` | 200 | use short-lived player/download URL |
| `MEDIA_NOT_FOUND` | 404 | safe media empty/error |
| `MEDIA_PROVIDER_UNAVAILABLE` | 503 | retry/support, page remains usable |
| `FLASHCARD_PREVIEW_LIMIT_REACHED` | 403/409 | upgrade CTA |
| `GROUP_SUBSCRIPTION_REQUIRED` | 403 | purchase CTA |

## 6. Live Class / recording

| Code | HTTP | UI |
|---|---:|---|
| `LIVE_CLASS_JOIN_GRANTED` | 200 | redirect through internal short-lived route |
| `LIVE_CLASS_SUBSCRIPTION_REQUIRED` | 403 | package flow |
| `LIVE_CLASS_NOT_OPEN` | 409 | show upcoming schedule |
| `LIVE_CLASS_ENDED` | 409 | route recording/detail |
| `LIVE_CLASS_CANCELLED` | 409 | cancellation message |
| `LIVE_CLASS_JOIN_RATE_LIMITED` | 429 | short cooldown |
| `RECORDING_NOT_AVAILABLE` | 404/409 | ended but processing/empty state |
| `RECORDING_SUBSCRIPTION_REQUIRED` | 403 | package flow |
| `VIDEO_PROVIDER_UNAVAILABLE` | 503 | retry + request ID |

## 7. Exam start / attempt

| Code | HTTP | UI |
|---|---:|---|
| `EXAM_NOT_AVAILABLE` | 409 | availability message |
| `EXAM_ATTEMPT_STARTED` | 201 | show skeleton -> exam |
| `EXAM_ATTEMPT_IN_PROGRESS` | 200 | resume existing |
| `EXAM_ATTEMPT_LIMIT_REACHED` | 409 | attempts exhausted |
| `EXAM_ATTEMPT_EXPIRED` | 410/409 | finalize/expired state |
| `EXAM_ATTEMPT_FINALIZED` | 409 | completed state |
| `EXAM_CURRENT_QUESTION_ANSWER_REQUIRED` | 409 | toast `Berikan jawaban terlebih dahulu` |
| `EXAM_NAVIGATION_NOT_ALLOWED` | 409 | remain current item |

## 8. Exam answer

| Code | HTTP | UI |
|---|---:|---|
| `EXAM_ANSWER_SAVED` | 200 | mark navigator answered; Next may enable |
| `EXAM_ANSWER_INVALID` | 422 | inline answer validation |
| `EXAM_STALE_ANSWER_REJECTED` | 409 | refetch authoritative answer/state |
| `EXAM_ANSWER_SAVE_CONFLICT` | 409 | retry/reconcile |
| `EXAM_ANSWER_RATE_LIMITED` | 429 | bounded retry; don't lose local unsynced buffer |

## 9. Exam finalization

| Code | HTTP | UI |
|---|---:|---|
| `EXAM_SUBMITTED` | 200 | completion page |
| `EXAM_FINISHED_EARLY` | 200 | completion page, unanswered preserved blank |
| `EXAM_AUTO_SUBMITTED` | 200 | expiry completion |
| `EXAM_FINALIZING` | 202 | temporary finalizing state/poll |
| `EXAM_RESULT_NOT_AVAILABLE` | 409/403 | wait for all subtests/window |
| `EXAM_REVIEW_NOT_AVAILABLE` | 403 | no answer/explanation yet |

## 10. Question report

| Code | HTTP | UI |
|---|---:|---|
| `QUESTION_REPORT_CREATED` | 201 | close modal + success toast |
| `QUESTION_REPORT_ALREADY_OPEN` | 409 | close/keep modal + info toast |
| `QUESTION_REPORT_VALIDATION_FAILED` | 422 | inline textarea error |
| `QUESTION_REPORT_RATE_LIMITED` | 429 | keep text + cooldown |
| `QUESTION_REPORT_NOT_FOUND` | 404 | admin/member safe state |

## 11. Ranking

| Code | HTTP | UI |
|---|---:|---|
| `RANKING_READY` | 200 | display |
| `RANKING_REBUILDING` | 202/200 | show last-updated/rebuilding badge |
| `RANKING_NOT_AVAILABLE` | 404/409 | empty state |
| `RANKING_ACCESS_DENIED` | 403 | lock/forbidden |

## 12. Generic authorization/system

| Code | HTTP | UI |
|---|---:|---|
| `UNAUTHENTICATED` | 401 | login |
| `FORBIDDEN` | 403 | 403 page/toast depending action |
| `RESOURCE_NOT_FOUND` | 404 | 404/safe empty |
| `VALIDATION_FAILED` | 422 | field errors |
| `CONFLICT` | 409 | business conflict message |
| `RATE_LIMITED` | 429 | retry-after/cooldown |
| `SERVICE_UNAVAILABLE` | 503 | maintenance/degraded page |
| `INTERNAL_ERROR` | 500 | safe 500 + request ID |

## 13. Toast vs modal vs page

Use **toast** for:

- saved profile;
- report created;
- answer progression warning;
- small recoverable info.

Use **modal/SweetAlert** for:

- device takeover;
- finish exam;
- destructive admin action;
- high-consequence confirmation.

Use **full error page/state** for:

- 404/403 route;
- 419 session expired;
- 500/503 unavailable app;
- unrecoverable page bootstrap failure.

## 14. Logging

Structured log fields where relevant:

```text
request_id
code
http_status
route_name
user_public_id nullable
role_summary nullable
attempt_public_id nullable
resource_public_id nullable
latency_ms
```

Never put password, OTP, answer key, provider secret, raw Zoom join URL, full payment secret payload, or sensitive token in generic log.
