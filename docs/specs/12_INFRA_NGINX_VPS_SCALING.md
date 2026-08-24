# 12 — Local/Production Infrastructure, Nginx, VPS & Traffic Spike Strategy

## 1. Environments

Required:

```text
local
staging
production
```

Optional `testing` ephemeral CI.

Never reuse production database/Redis/Cloudinary folder/Mailtrap credentials in local.

## 2. Local baseline

Recommended reproducible services:

```text
PHP app
PostgreSQL
Redis
Vite/Node
Horizon worker (when testing jobs)
Reverb (when testing realtime)
```

Mail: Mailtrap Sandbox.

Cloudinary: development folder/cloud or dedicated environment prefix.

## 3. Laragon guidance

Laragon is acceptable on Windows as developer convenience.

Rules:

- use supported PHP version;
- Nginx/Apache local choice does not change production assumptions;
- install/configure PostgreSQL;
- install/configure Redis;
- run queue/reverb processes separately;
- `.env.example` documents required variables;
- CI remains source for consistent tests.

Do not use SQLite/MySQL locally if feature behavior depends on PostgreSQL-specific schema/query unless explicitly allowed for a test subset.

## 4. Initial production VPS services

Recommended processes:

- Nginx;
- PHP-FPM;
- PostgreSQL initially same host only if budget/scope allows and backup/risk accepted;
- Redis;
- Horizon;
- Reverb;
- cron/systemd timer for scheduler;
- log/metric agent optional.

External:

- Cloudinary;
- Mailtrap;
- payment gateway;
- DNS/CDN/WAF optional.

## 5. Directory/release model

Prefer release-based deploy:

```text
/var/www/app/current -> releases/20260823xxxx
/var/www/app/releases/...
/var/www/app/shared/.env
/var/www/app/shared/storage
```

Or equivalent deployment tool. Goal: atomic symlink switch/rollback and no editing production source manually.

## 6. Nginx high-level config responsibilities

Example conceptual server:

```nginx
server {
    listen 443 ssl http2;
    server_name example.com;
    root /var/www/app/current/public;

    index index.php;
    client_max_body_size 20m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }

    # websocket proxy to Reverb handled in dedicated location/hostname
}
```

Exact config must follow installed PHP/Nginx paths and Laravel deployment docs.

## 7. Static asset caching

Hashed Vite assets:

```text
Cache-Control: public, max-age=31536000, immutable
```

Do not give same immutable policy to HTML/API.

## 8. Reverb reverse proxy

Use dedicated `ws.example.com` or location.

Nginx must forward WebSocket upgrade headers and adequate timeout. Reverb listens on internal port, not directly exposed when Nginx fronts it.

Allowed origins only production domains, not `*`.

## 9. PHP-FPM tuning

Tune based on measured memory per worker and VPS RAM.

Do not blindly set huge `pm.max_children`.

Calculate roughly:

```text
available RAM for PHP / measured peak worker RSS = safe worker count
```

Leave memory for PostgreSQL/Redis/Nginx/system if same VPS.

Monitor:

- active/idle workers;
- max children reached;
- request duration;
- memory.

## 10. PostgreSQL on same VPS caveat

Acceptable early if cost-constrained, but spikes can cause resource contention between PHP, DB, Redis, Reverb.

Scaling priority when exam traffic grows often:

1. optimize queries/index;
2. add connection pooler;
3. move PostgreSQL to dedicated VPS/managed DB;
4. separate Redis/worker;
5. add app replicas/load balancer.

## 11. Redis on production

- bind/private network only;
- authentication/ACL where applicable;
- not exposed public internet;
- memory policy consciously configured;
- monitor used memory, evictions, latency, connected clients;
- persistence strategy based on its roles, remembering DB is truth for critical data.

If same Redis handles sessions + queue + leaderboard, queue spikes can become noisy neighbor. Separate instances as scale grows.

## 12. Horizon

Horizon runs under process monitor.

Separate supervisors/queues:

```text
critical-mail: higher priority, small predictable jobs
ranking: medium/high during exam
notifications: medium
media: medium/low
exports: low
maintenance: low
```

Set timeouts/retries per job category, not one huge global value.

Deploy:

- gracefully terminate/restart Horizon so workers load new code.

## 13. Scheduler

One scheduler execution authority only in multi-node setup.

Tasks:

- expire subscriptions;
- scheduled blog/CMS publish;
- live-class reminders;
- reconcile pending payment if provider supports;
- leaderboard reconciliation;
- finalize orphan expired attempts;
- cleanup old OTP/security cache handled mostly TTL;
- backups triggered externally or application-coordinated;
- health aggregation.

Use `onOneServer`/locks when applicable.

## 14. Traffic spike model

Exam spike characteristics:

- many simultaneous logins;
- many attempt starts in narrow window;
- answer autosaves every selection;
- heartbeat;
- synchronized submits at end;
- ranking reads immediately after submit.

Protect each stage differently.

## 15. Spike mitigations

### Before exam

- warm public/config caches;
- precompute exam availability metadata;
- validate indexes;
- clear failed queues;
- capacity test;
- confirm DB backup;
- monitor open connections;
- ensure worker pool ready.

### Login spike

- Redis rate limiter;
- efficient auth query index;
- no expensive synchronous email/logging;
- session Redis.

### Attempt start spike

- minimal transaction;
- avoid loading every media byte;
- snapshot question IDs/order efficiently;
- lock only per user+exam;
- avoid global lock.

### Answer spike

- one small indexed upsert;
- no queue for durability;
- no synchronous heavy analytics;
- no leaderboard update per answer;
- response small;
- PgBouncer when needed.

### Submit spike

- idempotent;
- server scoring optimized;
- finalize transaction short;
- ranking cache/broadcast after commit;
- heavy reports queued.

### Ranking spike

- read Redis ZSET;
- paginate;
- broadcast invalidation/update, not entire huge leaderboard;
- fallback DB if Redis unhealthy.

## 16. Nginx rate limiting

Nginx `limit_req` may protect generic abuse routes like login/search at edge. Laravel rate limiter remains better for member/attempt-aware quotas.

Do not configure an edge rate such as 1r/s globally because exam autosave may legitimately exceed it.

## 17. CDN/WAF

Optional but recommended production:

- TLS/DDoS/basic bot protection;
- static asset caching;
- public page edge caching selectively;
- origin hidden/restricted if architecture supports.

Do not cache authenticated API/private dashboard responses at shared edge.

## 18. Horizontal app scaling

Prerequisites:

- sessions in Redis;
- no local-only mutable file state;
- Cloudinary for media;
- shared DB;
- shared Redis;
- scheduler singleton;
- worker queues shared;
- deployment same release.

Then Nginx/LB can spread requests across app nodes.

## 19. Reverb scaling

Laravel Reverb supports horizontal scaling via Redis Pub/Sub. If >~1000 concurrent socket connections per server, review event loop/open file limits and official Reverb production guidance.

Realtime is optional for correctness: leaderboard page must still refetch state if socket fails.

## 20. PostgreSQL scaling

Before read replicas:

- proper index;
- reduce N+1;
- select only needed columns;
- connection pool;
- tune Postgres memory carefully;
- autovacuum health;
- slow query observability.

Partitioning high-volume tables only after measured need; do not add premature partition complexity.

## 21. Backup and disaster recovery

Define:

- RPO target;
- RTO target;
- DB backup schedule;
- off-host retention;
- Cloudinary asset retention/provider backup strategy;
- `.env`/secret recovery;
- restore runbook;
- quarterly/periodic restore drill.

## 22. Deployment procedure

Typical:

1. maintenance decision if migration breaking;
2. fetch/build release;
3. composer install `--no-dev --classmap-authoritative` appropriate flags;
4. frontend production build;
5. config validation;
6. migrations;
7. cache config/routes/views as appropriate;
8. atomically switch release;
9. reload PHP-FPM;
10. restart Horizon gracefully;
11. restart Reverb gracefully;
12. smoke health endpoints;
13. smoke login/public/API;
14. monitor errors.

Zero-downtime migration rules required for large tables.

## 23. Environment variables groups

```text
APP_*
DB_*
REDIS_*
CACHE_*
SESSION_*
QUEUE_*
MAIL_*
CLOUDINARY_*
REVERB_*
PAYMENT_*
LOG_*
SENTRY_* optional
FEATURE_* optional
```

`APP_KEY`, DB password, Redis password, SMTP password, Cloudinary API secret, payment secrets never committed.

## 24. Production hardening

- firewall only needed ports;
- SSH key only;
- root login disabled where feasible;
- unattended/security patch process;
- fail2ban optional;
- DB/Redis private/local network;
- Nginx request limits;
- TLS renew automation;
- filesystem permissions;
- no writable application source except intended storage;
- secret rotation process;
- logs not world-readable.

## 25. Sources

- Laravel deployment: `https://laravel.com/docs/13.x/deployment`
- Reverb: `https://laravel.com/docs/13.x/reverb`
- Horizon: `https://laravel.com/docs/13.x/horizon`
- Nginx limit request: `https://nginx.org/en/docs/http/ngx_http_limit_req_module.html`

## V4 — Runtime priorities during exam spikes

Capacity priority order:

1. login/session validation;
2. exam bootstrap/start;
3. answer save;
4. heartbeat/finalize;
5. normal member page reads;
6. ranking realtime/analytics;
7. email/export/low-priority background work.

Horizon queues should be separated so low-priority exports/media cannot starve critical mail/ranking reconciliation. Answer persistence remains synchronous PostgreSQL and never waits for leaderboard broadcast.

Nginx must deny direct access to dotfiles, `.env`, storage internals, source/config files, and serve only `public/` as web root. Production has `APP_DEBUG=false` and PHP errors are not rendered to users.
