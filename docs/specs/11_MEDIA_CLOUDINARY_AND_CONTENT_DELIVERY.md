# 11 — Cloudinary Media, Files & Protected Content Delivery

## 1. Storage decision

Cloudinary digunakan sebagai media/file provider untuk mengurangi disk/bandwidth VPS dan mendapatkan CDN/transformation capabilities.

PostgreSQL stores metadata/reference, Cloudinary stores bytes.

## 2. Asset categories

### Public

Examples:

- homepage images;
- blog covers;
- public mentor images;
- social/SEO assets.

May use normal public `upload` delivery type.

### Protected member content

Examples:

- paid PDFs/master notes;
- downloadable worksheets;
- private video/media;
- protected images.

Use Cloudinary `private` or `authenticated` access depending required behavior.

Cloudinary documentation notes `authenticated` protects original and derived assets unless authenticated/signed access is supplied. Choose based on content needs and test actual delivery.

## 3. Database media model

Suggested `media_assets`:

```text
id
public_id (our ULID)
cloudinary_public_id
resource_type
asset_type/delivery_type
format
mime_type
bytes
width nullable
height nullable
duration_seconds nullable
original_filename
folder/context
checksum/fingerprint optional
visibility: public|protected
status: uploading|ready|failed|deleted
created_by
created_at
updated_at
```

Do not use temporary delivery URL as stable identifier.

## 4. Upload flow — admin/public assets

Preferred server-signed direct upload or backend upload.

### Server-signed direct upload

1. authenticated admin requests upload signature;
2. Laravel checks permission + intended asset type/folder/size policy;
3. server returns short-lived signed upload parameters, never API secret;
4. browser uploads direct to Cloudinary;
5. callback/finalize endpoint validates returned asset metadata;
6. create/update `media_assets` record.

Benefit: large bytes bypass PHP/VPS.

### Backend upload

Acceptable for small files/simple v1, but large video/file increases PHP worker/bandwidth pressure.

## 5. Member uploads

If future profile/avatar only:

- strict MIME/type;
- size limit;
- crop/transform;
- randomized provider public id;
- no user-controlled executable path;
- moderation/security if necessary.

## 6. File validation

Client `accept` is not security.

Server validates:

- declared MIME;
- uploaded MIME/file signature where possible;
- size;
- allowed extensions;
- resource type;
- permission;
- entitlement where member upload/access involved.

## 7. Signed protected delivery

Flow:

```mermaid
sequenceDiagram
    participant M as Member
    participant A as Laravel
    participant P as PostgreSQL
    participant C as Cloudinary

    M->>A: GET /materials/{id}/access
    A->>P: entitlement + asset lookup
    A->>A: authorize
    A->>C: create signed/time-limited delivery URL
    C-->>A: URL
    A-->>M: short-lived access URL
```

TTL should be short enough to reduce link sharing but long enough for UX.

## 8. Protected material endpoints

Never render permanent public URL for paid content if the product expects access control.

Member clicks through authenticated Laravel endpoint which checks:

- user active/verified;
- subscription entitlement;
- material availability;
- optional device/session policy.

Then provide signed URL.

## 9. Video strategy

Support provider abstraction:

```text
provider: youtube | vimeo | cloudinary | external_embed
provider_asset_id
embed_url_config
visibility
```

### YouTube/Vimeo embed

- allowlisted provider only;
- store ID, not arbitrary iframe HTML;
- privacy-enhanced embed where available;
- CSP `frame-src` allowlist.

### Cloudinary owned video

For premium video, authenticated/signed delivery is preferred if chosen. Consider adaptive streaming and transformations based on Cloudinary plan/capability.

## 10. Video progress

Store progress in PostgreSQL:

```text
user_id
video_id
last_position_seconds
watched_seconds
completed_at
updated_at
```

Throttle client progress writes, e.g. every 15–30 seconds and on pause/end, not every animation frame.

## 11. PDFs/master notes

- metadata + entitlement in DB;
- protected URL on access;
- inline viewer optional;
- download toggle per asset;
- watermarking may be applied if provider/workflow supports, but do not claim it prevents redistribution.

## 12. Deletion lifecycle

Do not delete provider asset immediately if referenced by published/historical content.

Flow:

- soft mark asset unused/deleting;
- check references;
- queue deletion;
- provider deletion idempotent;
- mark deleted;
- log failure/retry.

## 13. Security

- API secret server-only;
- signed upload params short-lived;
- restrict folder/public ID transformations where possible;
- do not accept arbitrary remote fetch URL unless allowlisted;
- protect callbacks/finalization;
- audit admin upload/delete of premium materials.

## 14. CDN caching

Public transformed media may cache long with versioned URLs.

Private/authenticated delivery follows provider access controls; test cache behavior so revoked content is not accidentally publicly cacheable.

## 15. Failure UX

If asset unavailable:

- public image -> graceful placeholder + logged provider error;
- premium file -> safe `MEDIA_NOT_FOUND`/`MEDIA_ACCESS_DENIED`;
- video -> retry/support message;
- never expose provider secret/error dump.

## 16. Source references

- Cloudinary PHP SDK: `https://cloudinary.com/documentation/php_integration`
- Upload/authenticated delivery parameters: `https://cloudinary.com/documentation/upload_parameters`

## V4 — Recording/video provider policy

`video_lessons` must be provider-neutral:

```text
provider = youtube | cloudinary | future_provider
provider_asset_id
visibility
required_feature_code nullable
```

### YouTube

Allowed for demo, public/free material, or business-approved unlisted recordings. Render only from allowlisted video ID/provider; never store/render arbitrary iframe HTML.

YouTube unlisted is **not** strong access control. If premium recording confidentiality is important, use protected Cloudinary/authenticated provider delivery instead.

### Premium video

Authorization occurs before player config is created. Signed/private URL must be short-lived. Do not persist signed delivery URL in DB.

### Responsive player

Use aspect-ratio 16:9 container, full width on mobile, and clear unavailable/error states.
