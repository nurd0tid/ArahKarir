# Production deployment and runtime runbook

This runbook is the executable baseline for the initial Linux VPS. Replace example domains, paths, users, certificates, and capacity values with measured production values. Never copy local secrets into a release directory.

## Topology and release layout

```text
Internet -> Nginx TLS -> PHP-FPM -> Laravel -> PostgreSQL
                    \-> Reverb 127.0.0.1:8080
Laravel -> Redis cache/session/queue/ranking/Reverb
Horizon + scheduler -> same release, PostgreSQL, Redis
```

Use `/var/www/career-learning/current` as an atomic symlink to a timestamped release. Keep `.env`, `storage`, backups, and static upstream-error pages under `/var/www/career-learning/shared`. Only `public/` is the Nginx document root.

## Installation artifacts

- `examples/nginx/app.conf.example`: Laravel TLS virtual host, Vite cache policy, auth edge limiter, protected readiness route, dotfile/source denial, and static 502/503/504 fallback.
- `examples/nginx/reverb.conf.example`: dedicated WebSocket virtual host proxying only to internal Reverb.
- `examples/php-fpm/career-learning.conf.example`: bounded dynamic pool baseline.
- `examples/systemd/`: Horizon, Reverb, and singleton scheduler timer units.
- `examples/env/.env.production.example`: secret-free environment contract.

Copy static error files to `/var/www/career-learning/shared/errors/`. They intentionally do not depend on PHP, Vite, PostgreSQL, or Redis.

## PHP-FPM sizing

The checked-in `pm.max_children=20` is a starting ceiling, not a capacity claim. On staging, measure peak RSS per PHP worker during login, exam start, answer save, finalize, and admin requests. Compute:

```text
safe children = floor(RAM reserved for PHP / measured peak worker RSS)
```

Reserve memory for Linux, Nginx, PostgreSQL, Redis, Horizon, Reverb, and filesystem cache when co-located. Lower the checked-in value when the formula yields less than 20. Alert on `max children reached`, slowlog entries, swap, and sustained worker saturation.

## Redis isolation decision

Initial single-VPS mode uses separate logical databases/connections:

```text
default=0, cache=1, session=2, queue=3, reverb=4, ranking=5
```

This separates key namespaces but not CPU, memory, eviction, or network contention. The config accepts per-purpose `REDIS_*_URL` or host credentials, so each workload can move to a separate Redis instance without domain-code changes.

Split queue first when queue latency affects sessions/rate limits, split Reverb/ranking when Pub/Sub or leaderboard traffic causes latency, and keep cache/session eviction policy compatible with authentication requirements. Redis is never the durable source for answers, payment, subscription, or finalized ranking.

Horizon uses the `queue` Redis connection and separate supervisors for `critical-mail`, `ranking`, `notifications`, `media`, and low-priority/export/maintenance queues. Recalculate process counts from worker RSS and measured throughput before production.

## Reverb

Reverb binds to `127.0.0.1:8080`; only Nginx exposes the TLS WebSocket host. `REVERB_ALLOWED_ORIGINS` must contain exact HTTPS application origins and never `*`. HTTP/PostgreSQL refetch remains the correctness fallback when sockets are unavailable. Enable Redis scaling only when running multiple Reverb nodes.

## PgBouncer decision gate

Initial decision: keep direct PostgreSQL connections for one measured VPS; do not add a pooler before evidence. Re-evaluate during TASK083 and after every app/worker scale change.

Enable/evaluate PgBouncer when any of these is true:

- peak PostgreSQL connection utilization reaches 70%;
- fewer than 20% server connections remain for administration/background work;
- PHP-FPM + Horizon + deploy overlap can exceed the PostgreSQL connection budget;
- connection churn or connection wait materially affects p95 latency;
- a second application node is added.

Capacity budget must include FPM children, all Horizon processes, scheduler/deploy overlap, monitoring, and at least 20% headroom. Test transaction pooling against migrations, transactions, advisory locks, prepared statements, session settings, exam concurrency, and payment webhooks before switching `DB_PORT` to the pooler (commonly 6432). Never run migrations through a pool mode that has not been explicitly verified.

## Deployment

1. Build a new release with pinned `composer.lock` and `package-lock.json`.
2. Run `composer install --no-dev --prefer-dist --classmap-authoritative --no-interaction` and `npm ci && npm run build`.
3. Link shared `.env` and `storage`; run `php artisan ops:preflight` and stop on any failure.
4. Run backward-compatible `php artisan migrate --force` against PostgreSQL.
5. Run `php artisan optimize`; atomically switch `current`.
6. Reload PHP-FPM; run `php artisan horizon:terminate`; restart Reverb.
7. Verify `/up`, restricted `/health/ready`, public SSR, login, API request ID, queue lag, and WebSocket connection.
8. Watch 5xx, answer-save latency/error rate, DB connections, Redis latency/evictions, Horizon wait, and Reverb disconnects.

Rollback by switching `current` to the prior compatible release, reloading PHP-FPM, and terminating Horizon. Database rollback requires the migration-specific backward plan; never use `migrate:fresh` outside a disposable environment.

## Demo account credential handoff

Install `examples/operations/arahkarier-demo-accounts` as `/usr/local/sbin/arahkarier-demo-accounts` with owner `root:root` and mode `0700`. The helper reads `DEMO_PASSWORD` from the shared environment at runtime, distinguishes `/login` for Member/Mentor from `/admin/login` for privileged backoffice accounts, and lists non-ranking persona emails from PostgreSQL. Never paste its password output into logs, screenshots, commits, or ordinary application responses.

## Backup and recovery

Take encrypted PostgreSQL backups off-host, monitor job success, define owner-approved RPO/RTO, and exercise a restore to an isolated environment. Retain the shared `.env` through a secret manager/secure backup and document credential rotation. A backup is not accepted until restore verification passes.

## Laragon development parity

Laragon may serve `public/` with PHP 8.3, while PostgreSQL and Redis stay the same required technologies. Windows cannot run Horizon because `pcntl`/`posix` are unavailable; use `php artisan queue:work redis --queue=critical-mail,ranking,notifications,media,maintenance,default` locally. Run Reverb and scheduler in separate terminals when testing those features.
