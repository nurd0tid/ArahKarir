# 17 — Database Schema Catalog

This is a logical schema baseline. Migration names/field types may evolve, but business invariants must remain.

---

# 1. Identity

## `users`

```text
id bigint PK
public_id ulid/uuid UNIQUE
name varchar(150)
username varchar nullable UNIQUE if enabled
email varchar UNIQUE
email_verified_at timestamptz nullable
phone varchar nullable
password varchar
status varchar/check
remember_token nullable if framework uses
last_login_at timestamptz nullable
created_at
updated_at
deleted_at nullable if soft-delete policy
```

Indexes:

- email unique;
- username unique optional;
- `(status, created_at)`.

## `user_profiles`

```text
user_id FK UNIQUE
avatar_media_id nullable
bio nullable
education metadata fields as required
timezone nullable
preferences jsonb limited
created_at
updated_at
```

## Permission tables

From Spatie:

- roles;
- permissions;
- model_has_roles;
- model_has_permissions;
- role_has_permissions.

Use one guard unless a strong reason exists.

## `legal_documents`

```text
id
public_id
kind terms|privacy|other
version varchar
content/body or CMS reference
effective_at
published_at
status
checksum
created_by
```

## `user_legal_consents`

```text
user_id
legal_document_id
accepted_at
request_id nullable
metadata minimized
UNIQUE(user_id, legal_document_id)
```

## `verification_events`

No plaintext OTP.

```text
public_id
user_id
purpose
challenge_id
status sent|verified|expired|locked
sent_at
verified_at nullable
created_at
```

## `user_sessions` optional durable summary

```text
public_id
user_id
fingerprint_hash
device_label nullable
user_agent_summary nullable
first_seen_at
last_seen_at
revoked_at nullable
```

---

# 2. CMS / public

## `site_settings`

Key/value typed settings. Secret settings should not be generic plaintext DB unless encrypted/write-only policy.

```text
key UNIQUE
type
value jsonb/text
group
is_public
updated_by
```

## `cms_sections`

```text
public_id
page_key
section_key
section_type
status
display_order
payload jsonb
starts_at nullable
ends_at nullable
published_at nullable
updated_by
```

Unique `(page_key, section_key)` where only one current config.

## `faqs`

```text
public_id
question
answer_html sanitized
category nullable
display_order
status
published_at
```

## `mentors`

```text
public_id
user_id nullable
name
title
short_bio
credential_text
photo_media_id
status
display_order
social_links jsonb limited
```

---

# 3. Blog

## `blog_categories`

```text
public_id
name
slug UNIQUE
description nullable
status
seo jsonb limited
```

## `blog_posts`

```text
public_id
author_user_id
category_id nullable
title
slug UNIQUE
excerpt
body_html sanitized
body_text optional search materialization
cover_media_id nullable
status
published_at nullable
scheduled_at nullable
meta_title nullable
meta_description nullable
canonical_url nullable
og fields nullable
robots varchar default index,follow
featured bool
read_time_minutes int
created_at
updated_at
deleted_at nullable
```

Indexes:

- `(status, published_at desc)`;
- `(category_id, status, published_at desc)`;
- search index according Postgres strategy.

## `url_redirects` optional

```text
old_path UNIQUE
new_path
status_code
active
```

---

# 4. Media

## `media_assets`

As spec 11:

```text
id
public_id UNIQUE
cloudinary_public_id UNIQUE or provider-scoped unique
provider default cloudinary
resource_type
delivery_type
format
mime_type
bytes
width nullable
height nullable
duration_seconds nullable
original_filename
folder nullable
visibility
status
metadata jsonb limited
created_by
created_at
updated_at
deleted_at nullable
```

---

# 5. Plans / subscriptions

## `features`

```text
id
key UNIQUE
name
description
value_type boolean|integer|string|json
status
```

## `plans`

```text
id
public_id UNIQUE
name
slug UNIQUE
description
status
duration_type days|months|fixed_end
duration_value nullable
fixed_end_at nullable
display_order
featured bool
seo fields
created_at
updated_at
```

## `plan_prices`

```text
id
plan_id
currency
amount_minor
original_amount_minor nullable
starts_at nullable
ends_at nullable
status
created_by
```

Constraint amount nonnegative.

## `plan_features`

```text
plan_id
feature_id
value jsonb/scalar representation
public_label nullable
display_order
UNIQUE(plan_id, feature_id)
```

## `subscriptions`

```text
id
public_id UNIQUE
user_id
plan_id
source_order_id nullable
status
starts_at
ends_at
activated_at nullable
cancelled_at nullable
revoked_at nullable
revocation_reason nullable
created_at
updated_at
```

Indexes `(user_id,status,ends_at)`.

## `subscription_entitlements`

```text
id
subscription_id
feature_key
value jsonb/scalar
source_plan_feature_id nullable
snapshot_version
created_at
UNIQUE(subscription_id, feature_key)
```

---

# 6. Commerce

## `orders`

```text
id
public_id UNIQUE
user_id
status
currency
subtotal_minor
discount_minor
total_minor
plan_snapshot jsonb limited
idempotency_key nullable
expires_at nullable
paid_at nullable
created_at
updated_at
```

Unique scoped idempotency key where used.

## `order_items`

```text
id
order_id
item_type
item_id nullable
name_snapshot
quantity
unit_amount_minor
total_amount_minor
metadata jsonb
```

## `payments`

```text
id
public_id
order_id
provider
provider_payment_id nullable
status
amount_minor
currency
checkout_reference/url token metadata safe
authorized_at nullable
paid_at nullable
failed_at nullable
refunded_minor default 0
provider_metadata jsonb safe subset
created_at
updated_at
```

Unique `(provider, provider_payment_id)` when not null.

## `payment_webhook_events`

```text
id
provider
provider_event_id
status received|processed|ignored|failed
payload_hash
safe_metadata jsonb
received_at
processed_at nullable
error_code nullable
UNIQUE(provider, provider_event_id)
```

Raw body storage only if explicitly needed and secured.

## `refunds`

```text
id
public_id
payment_id
amount_minor
status
provider_refund_id nullable
reason
requested_by
processed_at nullable
created_at
```

---

# 7. Learning

## `learning_categories`

```text
public_id
name
slug
stage nullable
display_order
status
```

## `materials`

```text
public_id
category_id
kind master_note|ebook|worksheet|other
title
description
media_asset_id
entitlement_key
status
published_at
display_order
created_by
```

## `video_lessons`

```text
public_id
category_id
title
description
provider
provider_asset_id/embed_id
media_asset_id nullable
entitlement_key
status
duration_seconds nullable
published_at
display_order
```

## `video_progress`

```text
user_id
video_lesson_id
last_position_seconds
watched_seconds
completed_at nullable
updated_at
UNIQUE(user_id, video_lesson_id)
```

## `flashcard_decks`

```text
public_id
title
category_id
entitlement_key
status
```

## `flashcards`

```text
public_id
deck_id
front_html
back_html
media_asset_id nullable
display_order
status
```

## `flashcard_progress` optional

```text
user_id
flashcard_id
state
seen_count
last_seen_at
next_review_at nullable
UNIQUE(user_id, flashcard_id)
```

## `live_classes`

```text
public_id
title
description
mentor_id nullable
starts_at
ends_at
platform zoom|meet|other
join_url_encrypted/protected nullable
entitlement_key
status
max_participants nullable
recording_video_id nullable
created_by
```

Never expose join URL publicly.

## `live_class_attendees` optional

```text
live_class_id
user_id
registered_at
attended_at nullable
UNIQUE(live_class_id,user_id)
```

---

# 8. Question bank

## `question_categories`

```text
public_id
parent_id nullable
name
slug
stage nullable
status
```

## `questions`

```text
id
public_id
category_id
current_version_id nullable
status
difficulty nullable
created_by
reviewed_by nullable
created_at
updated_at
deleted_at nullable
```

## `question_versions`

```text
id
public_id
question_id
version_no
stem_html sanitized
explanation_html sanitized nullable
media_asset_id nullable
scoring_metadata jsonb nullable
content_hash
created_by
created_at
UNIQUE(question_id, version_no)
```

Immutable once referenced by published attempt policy.

## `question_options`

```text
id
public_id
question_version_id
label/text_html
base_order
created_at
```

Correctness is stored in the protected `question_answer_keys` boundary defined in the V4 section. Member serializers must never infer correctness from option rows.

## `question_import_batches`

```text
public_id
created_by
status uploaded|validated|committed|failed
source_media_id/file ref
row_count
valid_count
invalid_count
created_at
committed_at nullable
```

## `question_import_rows`

Staging/errors as needed, with retention cleanup.

---

# 9. Booster

## `booster_sets`

```text
public_id
title
category_id
entitlement_key
status
shuffle_questions
review_mode
max_attempts nullable
```

## `booster_set_items`

```text
booster_set_id
question_version_id
position/weight
UNIQUE(...)
```

Practice attempts can reuse generalized attempt tables with `attempt_type`, or separate tables if behavior diverges. Decide early and test complexity; do not mix semantics accidentally.

---

# 10. Exams

## `exams`

```text
id
public_id UNIQUE
title
slug UNIQUE
category_id nullable
status
duration_seconds
available_from nullable
available_until nullable
max_attempts
entitlement_key
shuffle_questions
shuffle_options
ranking_eligible
scoring_version
review_policy
result_policy
instructions_html
published_revision
created_by
published_by nullable
published_at nullable
created_at
updated_at
```

## `exam_sections`

```text
id
exam_id
title
display_order
time_limit_seconds nullable
navigation_mode
```

## `exam_items`

Published definition pool/order source:

```text
id
exam_id
section_id nullable
question_version_id
base_order
points_correct
points_wrong
points_unanswered
```

If exams generate random subsets from pools, model pool/rules explicitly and snapshot selected versions at attempt start.

## `exam_attempts`

```text
id
public_id UNIQUE
exam_id
user_id
attempt_no
status
started_at
expires_at
submitted_at nullable
last_heartbeat_at nullable
final_score nullable
max_score nullable
normalized_score nullable
correct_count nullable
wrong_count nullable
unanswered_count nullable
duration_ms nullable
scoring_version
review_policy_snapshot
ranking_eligible_snapshot
invalidated_at nullable
invalidated_by nullable
invalidation_reason nullable
created_at
updated_at
```

Indexes:

- `(user_id, exam_id, attempt_no)` unique;
- `(exam_id, status, submitted_at)`;
- `(user_id,status)`.

## `exam_attempt_items`

```text
id
public_id
attempt_id
question_version_id
section_id nullable
position
option_order jsonb or child table
points_correct
points_wrong
points_unanswered
created_at
UNIQUE(attempt_id, position)
```

## `exam_answers`

```text
id
attempt_id
attempt_item_id
selected_option_id nullable
client_seq bigint default 0
answered_at nullable
created_at
updated_at
UNIQUE(attempt_id, attempt_item_id)
```

Hot upsert index is unique key above.

## `exam_attempt_events` optional summarized anti-cheat

```text
id
attempt_id
event_type
occurred_at
metadata jsonb safe
```

Retention limited.

---

# 11. Ranking

## `ranking_seasons`

```text
id
public_id
name
status
starts_at
ends_at
formula_version
published_at nullable
```

## `ranking_season_exams`

```text
season_id
exam_id
weight numeric/integer
UNIQUE(season_id,exam_id)
```

## `leaderboard_entries`

```text
id
scope_type exam|season
scope_id
user_id
best_attempt_id nullable
display_score numeric/integer
normalized_score nullable
duration_ms nullable
rank_sort_key numeric/bigint depending design
formula_version
metadata jsonb limited
updated_at
UNIQUE(scope_type,scope_id,user_id)
```

## `leaderboard_snapshots` optional

For archived published ranking snapshot:

```text
scope_type
scope_id
snapshot_version
generated_at
storage/json rows or normalized child table
```

Use only if product needs immutable published historical final ranking.

---

# 12. Notifications

## `notifications`

Laravel database notification schema or custom:

```text
id/public_id
user_id
type
title
message
data jsonb safe
read_at nullable
created_at
```

## `notification_preferences`

```text
user_id
channel/event preferences
```

---

# 13. Support

## `support_tickets`

```text
id
public_id
user_id
category
subject
status
priority
assigned_to nullable
created_at
updated_at
resolved_at nullable
```

## `support_messages`

```text
id
public_id
ticket_id
sender_user_id
visibility member|internal
body
media_asset_id nullable
created_at
```

CS internal note uses `visibility=internal` and must never be returned to member endpoint.

---

# 14. Audit / operations

## `audit_logs`

Depending Activitylog package schema, ensure equivalent fields:

```text
public_id
actor_user_id nullable
action
event/entity type
entity_id/public reference
old_values jsonb safe
new_values jsonb safe
reason nullable
request_id
created_at
```

Indexes actor/date, entity/date, action/date.

## `feature_flags`

```text
key UNIQUE
enabled
configuration jsonb
updated_by
updated_at
```

## `scheduler_heartbeats` optional durable

Can be Redis plus ops check; DB record optional.

---

# 15. Constraints and database safeguards

Use DB constraints for invariants where possible:

- unique email;
- unique provider event IDs;
- nonnegative money;
- unique attempt number per user/exam;
- one answer per attempt item;
- one leaderboard row per user/scope;
- foreign keys;
- check starts/ends logic where practical.

Business logic validation does not replace DB uniqueness under concurrency.

# 16. Seed data

Seed only safe foundational data:

- roles;
- permissions;
- default feature keys;
- system settings placeholders;
- development demo data only behind non-production seeder.

Never seed copied proprietary reference-site content into production by default.

## V3 — Member season, XP, and question-report schema additions

### `seasons`

```text
id bigint PK
public_id ulid UNIQUE
code varchar UNIQUE
name varchar
starts_at timestamptz nullable
ends_at timestamptz nullable
status varchar/check
is_default boolean
display_order int
metadata jsonb limited
created_at
updated_at
```

### `user_season_preferences`

```text
user_id FK
season_id FK
selected_at timestamptz
UNIQUE(user_id)
```

This is preference, not entitlement.

### `stages`

```text
id
public_id
season_id FK
code
name
display_order
status
metadata jsonb limited
UNIQUE(season_id, code)
```

### `trial_grants`

```text
id
public_id
user_id
season_id nullable
entitlement_key
resource_type nullable
resource_id nullable
starts_at
expires_at nullable
usage_limit nullable
usage_count default 0
status
source
created_at
updated_at
```

Usage increments with guarded transaction/lock where limit matters.

### `xp_ledger`

```text
id
public_id
user_id
season_id nullable
event_type
source_type
source_id
points int
idempotency_key varchar UNIQUE
metadata jsonb limited
created_at
```

### `question_reports`

> V4 member UX only submits a reason. Classification is an Admin/Staff triage concern.

```text
id bigint PK
public_id ulid UNIQUE
user_id FK
season_id FK nullable
stage_id FK nullable
exam_attempt_id FK
exam_attempt_item_id FK
question_version_id FK
reason_text text
triage_issue_type nullable
status varchar/check
assigned_to_user_id FK nullable
reviewer_notes text nullable
resolved_by_question_version_id FK nullable
resolved_at timestamptz nullable
closed_at timestamptz nullable
request_id varchar nullable
reported_remaining_seconds int nullable
presentation_snapshot jsonb limited nullable
created_at
updated_at
```

Indexes:

- `(status, created_at)`;
- `(question_version_id, status)`;
- `(assigned_to_user_id, status)`;
- `(exam_attempt_id, exam_attempt_item_id)`.

Duplicate open report prevention defaults to one open report per user/attempt/item. Cross-user duplicate reports can be merged during triage.

### `question_report_events`

For audit-friendly lifecycle:

```text
id
question_report_id
actor_user_id nullable
event_type
from_status nullable
to_status nullable
notes nullable
request_id nullable
created_at
```

Do not store answer key in event notes.

# 17. V4 schema additions / refinements

## `question_answer_keys`

Recommended separate protected relation from `question_versions`.

Columns:

```text
id ULID PK
question_version_id unique FK
answer_type
correct_answer_json JSONB
scoring_rule_json JSONB nullable
created_at
updated_at
```

Rules:

- no soft generic serialization;
- model/resource not included in member graph;
- permission-gated admin access;
- historical key immutable with its question version.

## `live_classes` V4 fields

Ensure fields include:

```text
id/public_id
season_id
stage_id
mentor_id nullable
title
provider                # zoom etc
provider_event_id nullable
join_url_ciphertext nullable
passcode_ciphertext nullable
required_feature_id nullable
starts_at
ends_at
join_window_open_at
join_window_close_at
status                  # draft/scheduled/cancelled; derived upcoming/live/ended view allowed
cancelled_at nullable
recording_available_at nullable
created_by
updated_by
created_at/updated_at
```

Indexes:

```text
(season_id, stage_id, starts_at)
(status, starts_at)
(mentor_id, starts_at)
```

Provider secret URL fields must be excluded from generic serialization/audit diff.

## `live_class_attendees`

```text
id
live_class_id
user_id
first_join_at nullable
last_join_at nullable
join_count default 0
attendance_status nullable
provider_attendance_ref nullable
created_at/updated_at
unique(live_class_id,user_id)
```

## Recording relationship

Prefer `video_lessons.live_class_id nullable` or pivot if one class can have multiple recordings.

Fields should support:

```text
provider
provider_asset_id
required_feature_id nullable
published_at nullable
visibility
```

## `question_reports` V4 refinement

Member UX only requires reason, but schema retains triage fields:

```text
id/public_id
user_id
exam_attempt_id
exam_attempt_item_id
question_version_id
reason_text
triage_issue_type nullable
status
assigned_to nullable
resolution_code nullable
resolution_note nullable
replacement_question_version_id nullable
reported_remaining_seconds nullable
created_at
resolved_at nullable
```

Constraints/indexes:

```text
index(status, created_at)
index(question_version_id, status)
index(assigned_to, status)
index(exam_attempt_id, exam_attempt_item_id)
```

Application duplicate guard default: one open report per `(user_id, exam_attempt_id, exam_attempt_item_id)`.

## Demo-only seeding metadata

Do not add `is_demo` columns to business tables merely for local fixtures. Demo seed is environment-specific data. If deterministic lookup is needed, use stable `code` fields on plans/seasons/exams/questions where domain-appropriate.
