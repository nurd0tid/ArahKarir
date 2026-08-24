# 27 — Live Class, Zoom Join, Recording, Event Status, dan Protected Delivery

## 1. Product behavior

Live class merupakan learning event yang dimiliki season/stage dan dapat dibatasi entitlement.

State canonical:

```text
draft
scheduled
upcoming
live
ended
cancelled
```

`upcoming` dan `live` dapat dihitung dari timestamp, tetapi state manual `cancelled` tetap authoritative.

## 2. Time fields

`live_classes` minimal:

```text
starts_at
ends_at
join_window_open_at
join_window_close_at
recording_available_at nullable
cancelled_at nullable
```

Semua disimpan UTC dan ditampilkan timezone user/app.

## 3. CTA state matrix

| Event state | Entitled | CTA |
|---|---:|---|
| upcoming, join window belum buka | yes | Lihat Jadwal / Belum Dimulai |
| upcoming, join window sudah buka | yes | Join Now |
| live | yes | Join Now |
| ended | yes | Tonton Rekaman jika published |
| cancelled | yes/no | Dibatalkan |
| any premium | no | Beli Paket |

## 4. Join Now — Zoom security

Jangan menaruh raw Zoom meeting URL pada katalog/HTML untuk user yang belum lolos authorization.

Flow web:

```mermaid
sequenceDiagram
    participant M as Member
    participant W as Laravel Web
    participant DB as PostgreSQL
    M->>W: GET /member/live-classes/{id}/join
    W->>DB: auth + profile + season + entitlement + time-window check
    alt no entitlement
      W-->>M: redirect package page + toast code LIVE_CLASS_SUBSCRIPTION_REQUIRED
    else not started
      W-->>M: back + info LIVE_CLASS_NOT_OPEN
    else ended
      W-->>M: redirect class detail/recording
    else allowed
      W->>W: audit LIVE_CLASS_JOIN_GRANTED
      W-->>M: 302 to Zoom join URL
    end
```

Untuk API/mobile future, endpoint boleh mengembalikan short-lived internal join token, bukan permanent Zoom URL di list response.

## 5. Join URL storage

Database menyimpan encrypted-at-rest application value bila memungkinkan atau secret-managed provider config. Minimal:

- `provider=zoom`;
- `provider_event_id`;
- `join_url_ciphertext` / secret field not serialized;
- optional `passcode_ciphertext`;
- member resources tidak pernah eager-load field ini.

Audit log tidak menyimpan full URL/passcode.

## 6. Authorization

Join decision wajib mengecek:

1. authenticated;
2. account active;
3. email verified;
4. profile completion jika program mewajibkan;
5. season access;
6. event entitlement;
7. join window;
8. not cancelled;
9. rate limit / abuse guard.

## 7. Attendance

`live_class_attendees` dapat menyimpan:

```text
live_class_id
user_id
first_join_at
last_join_at
join_count
source=web
```

Jangan menganggap klik Join Now = attendance final jika provider attendance webhook/API tersedia. Untuk MVP, tandai `join_redirected`; actual attendance bisa diimport kemudian.

## 8. Recording lifecycle

Setelah class selesai:

```text
ended -> recording_processing -> recording_published
```

Recording bukan field URL mentah saja. Gunakan `video_lessons` / `media_assets` relationship agar provider bisa berubah.

## 9. YouTube embed

YouTube cocok untuk:

- demo;
- materi yang memang boleh berada di YouTube;
- unlisted content dengan risiko sharing link yang diterima bisnis.

Rules:

- gunakan privacy-enhanced embed bila memungkinkan;
- hanya simpan video ID/provider metadata;
- render iframe dari allowlisted provider;
- jangan inject arbitrary iframe HTML dari CMS;
- Content-Security-Policy `frame-src` allowlist.

**Unlisted YouTube bukan DRM.** Untuk konten premium yang harus lebih terlindungi, gunakan protected Cloudinary/Vimeo-like provider dengan signed/private delivery sesuai spec media.

## 10. Recording member UI

Stage overview card:

- icon;
- `Rekaman Live Class`;
- total published recordings;
- badge access;
- CTA `Buka Rekaman`.

Recording list:

- title;
- mentor;
- original class date;
- duration;
- stage/category;
- watched progress jika tersedia;
- lock/purchase CTA jika tidak entitled.

Detail:

- responsive 16:9 player;
- title/metadata;
- related material;
- progress indicator;
- previous/next recording;
- protected content notice.

## 11. Status badge

```text
Upcoming  -> neutral/info badge
Live      -> pulsing subtle status dot, not distracting
Ended     -> muted badge
Cancelled -> danger badge
```

Animation harus menghormati `prefers-reduced-motion`.

## 12. Reminder

Queue/scheduler:

- H-24 email optional per product policy;
- H-1 email/in-app;
- H-15m in-app/notification;
- class started notification;
- recording published notification.

Jobs idempotent via event+user+reminder type unique key.

## 13. Admin / Staff UI

Live Classes table:

- season;
- stage;
- mentor;
- title;
- status;
- start/end;
- entitlement feature;
- join window;
- recording state;
- actions.

Create/edit:

- schedule;
- provider;
- Zoom URL/provider ID;
- mentor;
- access feature;
- reminder config;
- recording mapping.

Sensitive provider URL hidden after save except privileged reveal/action.

## 14. Mentor UI

Mentor sees only assigned class:

- upcoming schedule;
- safe join/host link depending permission;
- materials;
- attendance summary;
- recording draft/publish workflow if granted.

## 15. Error codes

```text
LIVE_CLASS_NOT_FOUND
LIVE_CLASS_SUBSCRIPTION_REQUIRED
LIVE_CLASS_NOT_OPEN
LIVE_CLASS_ENDED
LIVE_CLASS_CANCELLED
LIVE_CLASS_JOIN_RATE_LIMITED
RECORDING_NOT_AVAILABLE
RECORDING_SUBSCRIPTION_REQUIRED
VIDEO_PROVIDER_UNAVAILABLE
```

Frontend shows message; `code` masuk structured log/testing.

## 16. Responsive

Mobile:

- event cards stack;
- CTA full-width;
- metadata wraps;
- video 16:9 full content width;
- schedule detail becomes rows;
- no horizontal overflow.

Desktop:

- list/content + optional performance sidebar;
- join CTA always visible without relying on hover.

## 17. Acceptance

- non-entitled user cannot obtain Zoom URL from list API/HTML;
- entitled user outside join window cannot join;
- live event join redirects correctly;
- ended event no longer joins;
- published recording checks entitlement;
- YouTube iframe provider allowlist tested;
- mobile player responsive;
- event reminders idempotent;
- audit event generated for privileged join/reveal.
