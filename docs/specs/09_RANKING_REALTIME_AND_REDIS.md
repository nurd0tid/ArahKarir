# 09 — Ranking, Real-Time Leaderboards, Redis & Reverb

## 1. Ranking types

### A. Per-tryout ranking

Ranks members for a single exam/tryout.

### B. Global/season ranking

Aggregates performance across selected ranked exams in an active ranking season.

Both must have formula version so historical rankings can be reproduced.

## 2. Eligibility

An attempt contributes only when:

- exam `ranking_eligible=true`;
- attempt finalized;
- attempt not invalidated;
- member not excluded by staff/test account rule;
- score valid under current publication scoring version.

If multiple attempts are allowed, the counted attempt is defined by the exam's `ranking_attempt_policy`:

```text
first_valid
best_valid
latest_valid
none
```

For the initial ranked tryout behavior shown by the owner, default is **`first_valid`** with up to 3 attempts. Later attempts remain available for personal analytics but do not replace ranked score unless the exam configuration explicitly uses another policy.

## 3. Per-tryout ordering

Primary:

1. higher `final_score`;
2. lower `duration_ms`;
3. earlier `submitted_at`;
4. stable user public ID as deterministic last tie-break.

Display may show:

- rank;
- display name/alias according privacy;
- score;
- duration;
- attempt date;
- own row even outside current page.

## 4. Composite sort key

For Redis ZSET, use bounded deterministic integer represented safely within Redis double precision if encoding score + time.

One safe strategy:

```text
score_scaled = normalized score integer 0..1,000,000
speed_component = MAX_DURATION_MS - min(duration_ms, MAX_DURATION_MS)
rank_sort_key = score_scaled * 100,000,000 + speed_component
```

Before implementation, confirm maximum values stay below exact integer range of IEEE-754 (`2^53`) used by Redis sorted set scores.

Alternative preferred if bounds become unsafe: use ZSET by score only and resolve ties from PostgreSQL for displayed slice. Document chosen implementation in ADR/tests.

## 5. Durable leaderboard table

`leaderboard_entries` stores:

- scope_type (`exam`, `season`);
- scope_id;
- user_id;
- counted_attempt_id optional;
- display_score;
- normalized_score;
- duration_ms / tie metrics;
- rank_sort_key;
- formula_version;
- updated_at.

Unique `(scope_type, scope_id, user_id)`.

This table makes Redis rebuild possible.

## 6. Redis keys

Examples:

```text
leaderboard:exam:{exam_public_id}:v{formula}
leaderboard:season:{season_public_id}:v{formula}
leaderboard:meta:exam:{exam_public_id}:{user_public_id}
```

ZSET:

- member = user public ID;
- score = rank_sort_key/global points.

Metadata hash/cache contains display-safe ranking summary.

## 7. Finalization flow

After PostgreSQL exam finalization transaction:

1. compute/update durable exam leaderboard entry;
2. commit;
3. update Redis ZSET;
4. dispatch/queue global contribution recalculation if needed;
5. broadcast `LeaderboardUpdated` via Reverb;
6. frontend updates top/current member row.

If Redis update fails:

- exam submission still succeeds because durable result committed;
- reconciliation job retries/rebuilds Redis;
- UI can query PostgreSQL fallback, potentially slower.

## 8. Real-time definition

“Real-time” for product means typically update within a few seconds, not that Redis is authoritative.

Recommended:

- broadcast event after leaderboard cache update;
- browser receives event and refetches small leaderboard endpoint;
- do not broadcast entire leaderboard to every client;
- private/authenticated channel if leaderboard is member-only.

## 9. Reverb channels

Example:

```text
private-leaderboard.exam.{examPublicId}
private-leaderboard.season.{seasonPublicId}
private-user.{userPublicId}
```

Channel authorization verifies user access to leaderboard/feature.

Allowed origins are explicit in production.

## 10. Global season model

`ranking_seasons`:

- name;
- starts_at;
- ends_at;
- status;
- formula_version;
- published flag.

`ranking_season_exams`:

- season_id;
- exam_id;
- weight;
- included_at.

## 11. Global scoring formula — v1

Use stable normalized score, not live percentile, so adding new participants does not rewrite everybody's contribution.

For each included exam:

```text
normalized = clamp((final_score - configured_min_score)
                   / (configured_max_score - configured_min_score), 0, 1)
exam_contribution = normalized * 1000 * exam_weight
```

Global points:

```text
global_points = sum(counted_exam_contribution according to each exam ranking_attempt_policy)
```

Recommended tie-break:

1. higher global points;
2. more included exams completed;
3. higher average normalized score;
4. lower total duration across counted best attempts;
5. earlier time reaching current points;
6. stable user public ID.

All parameters and formula version stored.

## 12. Why not percentile in v1

Percentile is attractive but every new attempt can shift many existing users, making real-time global recalculation expensive and unstable. If future business wants percentile-based ranking, implement as new version/offline materialization rather than silently changing v1.

## 13. Ranking privacy

Member public leaderboard should not expose:

- email;
- phone;
- internal user ID;
- exact device/IP.

Use display name/alias + optional avatar with privacy setting.

Member can always see own detailed ranking privately.

## 14. Pagination

Leaderboard endpoint uses cursor/keyset pagination where ranking size becomes large, because offset pagination on rapidly changing ranking can drift.

For simple initial lists, page pagination acceptable if tested. Own rank endpoint remains separate:

```text
GET /rankings/exams/{exam}/me
```

## 15. Reconciliation

Scheduled job:

- sample/compare Redis vs PostgreSQL;
- rebuild full ZSET if inconsistency detected or after deploy/Redis flush;
- log rebuild duration/count;
- lock one rebuild per scope.

Manual admin `rankings.rebuild` action needs permission + audit.

## 16. Hot keys and TTL

Leaderboard active scopes stay hot. Archived/old scopes can expire from Redis while PostgreSQL remains queryable.

Use namespaced versioned keys to avoid stale formula collisions.

## 17. Dashboard use

Member:

- personal global rank;
- current tryout rank;
- score trend;
- top 10/20;
- previous/next neighbors if privacy allows.

Admin:

- participant count;
- valid/invalid attempts;
- ranking distribution;
- rebuild status;
- suspicious anomalies.

## 18. Failure modes

### Redis unavailable

- submission/result remains correct;
- leaderboard endpoint can return stale/fallback with safe message;
- Reverb may not scale/broadcast;
- alert ops;
- reconciliation after recovery.

### Reverb unavailable

- endpoint remains usable;
- fallback refresh/poll;
- no data loss.

### Ranking job backlog

- display `last_updated_at` if delay visible;
- alert if latency exceeds SLO;
- queue separated from low-priority export/media work.
