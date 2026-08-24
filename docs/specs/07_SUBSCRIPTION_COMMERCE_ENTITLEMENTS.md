# 07 — Plans, Commerce, Subscription & Entitlements

## 1. Why entitlement-based access

Do not write:

```php
if ($user->plan->name === 'Pejuang BI') { ... }
```

Plan names are marketing. Access should check feature/entitlement keys.

Examples:

```text
tryout.stage_1
tryout.stage_2
booster.stage_1
booster.stage_2
master_notes
flashcards
video_class
live_class.stage_1
live_class.stage_2
masterclass.rgd
masterclass.interview
ranking
private_community
```

## 2. Plan model

A plan contains:

- name;
- slug;
- status;
- short description;
- price/current price configuration;
- duration strategy;
- public feature list;
- entitlement mappings;
- sale schedule optional;
- max attempts override optional;
- display order;
- SEO data.

## 3. Pricing model

Recommended tables separate plan from price:

```text
plans
plan_prices
```

`plan_prices` supports historical prices and scheduled promotion without rewriting previous order amount.

Order item snapshots:

- plan name at purchase;
- price;
- duration;
- relevant commercial terms.

## 4. Subscription model

Subscription fields include:

- user_id;
- source_order_id;
- plan_id;
- status;
- starts_at;
- ends_at;
- activated_at;
- cancelled_at;
- revoked_at;
- entitlement_snapshot_version.

## 5. Entitlement snapshot

At activation copy plan feature rules into subscription entitlement rows.

Why:

- future plan edits do not silently change already sold access unless explicitly intended;
- support can explain what member purchased;
- historical audit remains clear.

## 6. Access resolution

Pseudo:

```text
is user active?
is email verified?
find active subscriptions where starts_at <= now < ends_at
resolve entitlement key from snapshot
check additional resource rule if any
allow/deny
```

Cache resolved entitlement set in Redis for short TTL. Invalidate on subscription change.

PostgreSQL remains truth.

## 7. Order lifecycle

```text
pending
  -> paid
  -> failed
  -> expired
  -> cancelled
  -> refunded / partially_refunded
```

Create order:

- server reads plan/price;
- browser cannot submit authoritative price;
- coupon validated server-side;
- order amount calculated server-side;
- unique public order ID;
- idempotency supported.

## 8. Payment lifecycle

Provider adapter interface:

```text
createPayment(order)
verifyWebhook(request)
parseEvent(request)
getStatus(providerPaymentId) optional
refund(payment, amount) optional
```

No provider-specific code scattered in controllers.

## 9. Webhook authority

Payment success comes from verified provider webhook/status confirmation, not `return_url` query parameter.

Webhook requirements:

- signature verified;
- exact provider event ID unique;
- raw required fields validated;
- processing idempotent;
- state transition lock;
- transaction;
- audit;
- return 2xx only when event accepted/handled according to provider contract.

## 10. Activation transaction

When payment becomes paid:

```text
lock order/payment
if already activated -> idempotent success
mark payment paid
mark order paid
create/extend subscription according to business rule
snapshot entitlements
record audit
commit
queue receipt/notification
invalidate entitlement cache
```

## 11. Renewal/extension strategy

Define per plan:

- fixed duration from activation;
- fixed cohort/end date;
- extension adds from current expiry if active;
- extension from now if expired.

Do not mix rules implicitly.

## 12. Expiry

Scheduler marks/derives expired state. Authorization should still compare `ends_at` so delayed scheduler cannot accidentally grant access.

Send expiry reminders at configurable offsets, e.g. 7/3/1 days.

## 13. Manual admin adjustment

Requires:

- permission `subscriptions.adjust`;
- reason mandatory;
- previous/new values audit;
- optional second approval for high-risk business;
- notification to member when appropriate.

## 14. Refund/revocation

Refund does not automatically define access semantics. Business rule must state:

- full refund -> subscription revoke? usually yes;
- partial refund -> keep/adjust? explicit;
- chargeback -> revoke + security flag? explicit.

All transitions audited.

## 15. Member pages

### Paket & Subscription

- active package;
- status;
- period;
- included feature groups;
- expiry;
- renew/upgrade CTA;
- locked feature explanation.

### Transactions

- order number;
- date;
- plan;
- amount;
- payment status;
- receipt/invoice if available;
- retry payment if allowed.

## 16. Admin commerce pages

- Plans & pricing;
- Orders;
- Payments;
- Subscriptions;
- coupon/promo optional;
- payment event detail;
- failed webhook/reconciliation view;
- refund/adjustment workflow based on permissions.

## 17. Caching

Cache:

- public plan list;
- resolved member entitlement set short TTL.

Invalidate:

- plan publish/edit;
- price change;
- subscription activation/expiry/revoke/adjust.

Never cache a stale entitlement longer than acceptable access revocation window.

## V4 — Baseline product-access states

The following are canonical **demo/product archetypes**, not RBAC roles:

| Code | Purpose | Typical grants |
|---|---|---|
| `FREE` | registered member | catalog + configured free resources |
| `FOCUS_STAGE_1` | paid focused access | Stage 1 feature set |
| `FOCUS_STAGE_2` | paid focused access | Stage 2 feature set |
| `COMPLETE` | full program | Stage 1/2/3 + premium learning features |

Plans remain data-driven; names/prices can change without changing policy code.
Soal dan rekaman contoh untuk Member Free ditandai sebagai resource free; tidak dibuat sebagai subscription trial berbatas hari.

### Discoverability versus execution

```text
catalog_visible=true
```

does not imply:

```text
can_execute=true
```

Free Member can open stage/list pages and see locked rows, but backend does not send protected content/question body/private link.

### Entitlement examples

```text
stage.1.catalog.read
stage.1.tryout.execute
stage.1.booster.execute
stage.2.tryout.execute
stage.3.booster.execute
live_class.premium.join
recording.premium.read
flashcard.full.read
group.premium.read
performance.full.read
```

A plan resolves to feature grants; resources reference required feature code.
