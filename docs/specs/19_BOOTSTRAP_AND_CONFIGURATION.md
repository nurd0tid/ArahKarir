# 19 — Bootstrap, Local Run & Configuration Guide

## 1. Purpose

Dokumen ini memberi starting procedure untuk AI/developer. Ini bukan pengganti README project yang akan dihasilkan setelah codebase Laravel benar-benar dibuat.

## 2. Bootstrap Laravel

Recommended flow pada repository baru:

```bash
# Option 1: Laravel installer (preferred if installed)
laravel new app

# Option 2: Composer create-project with Laravel 13 constraint
composer create-project laravel/laravel app "^13.0"
```

Masuk folder app lalu install approved packages sesuai kebutuhan milestone:

```bash
composer require livewire/livewire:^4.0
composer require laravel/sanctum
composer require laravel/horizon
composer require laravel/reverb
composer require spatie/laravel-permission
composer require spatie/laravel-activitylog
composer require cloudinary/cloudinary_php

composer require pestphp/pest --dev --with-all-dependencies
composer require larastan/larastan --dev
```

Use official package installation commands afterward, e.g. Horizon install / Reverb broadcasting install, and commit generated config/migrations intentionally.

If Laravel official Livewire starter kit is selected during bootstrap, inspect generated dependencies first and do not reinstall duplicates blindly.

## 3. Frontend dependencies

Project baseline:

- Tailwind CSS 4;
- Vite;
- Livewire 4;
- Alpine bundled by Livewire;
- SweetAlert2.

Install SweetAlert2 when UI milestone begins:

```bash
npm install sweetalert2
```

Do not add a second toast/UI framework solely for a few components. Build a small consistent Tailwind/Livewire toast component.

## 4. Local `.env` baseline

See `examples/env/.env.example.spec`.

Required semantics:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://career-platform.test

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432

REDIS_CLIENT=phpredis
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
```

Credentials are developer-specific and never committed.

## 5. Local start — Laragon style

Example:

1. create virtual host `career-platform.test` pointing to Laravel `public/`;
2. set PHP 8.3+;
3. ensure Composer/Node installed;
4. start PostgreSQL service separately/local;
5. start Redis service;
6. configure `.env`;
7. run:

```bash
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run dev
```

Additional terminal processes while developing relevant features:

```bash
php artisan horizon
php artisan reverb:start
php artisan schedule:work
```

Do not need every daemon for static public page work, but integration tests should cover the real dependency.

## 6. Local start — Docker/Sail-style

Project may add Docker Compose with services:

```text
app
postgres
redis
node optional
```

Then run app, migrations, Horizon/Reverb inside appropriate process/container.

The exact Compose file should be created during Milestone 0 and tested by CI/team.

## 7. Mailtrap local

Use Email Sandbox credentials. Verify:

- registration OTP email arrives in sandbox;
- password reset email arrives;
- template mobile width;
- links point to local/staging domain correctly.

Production switches to Transactional SMTP variables, not code changes.

## 8. Cloudinary local

Use dedicated development cloud/folder/prefix if possible:

```text
career-platform/dev/...
```

Production:

```text
career-platform/prod/...
```

Never expose API secret in Vite `VITE_*` environment variables. `VITE_*` values are client-visible.

For signed client upload, browser receives temporary signature parameters from Laravel, never master API secret.

## 9. Redis connection names

Recommended Laravel config logical connections:

```text
default   -> application locks/general Redis
cache     -> cache/rate limiter/session if shared initial
queue     -> Horizon queues
reverb    -> pub/sub if separated later
```

Initial server may map them to one Redis instance with different DB/prefix. Production scaling can map connections to separate servers through env without rewriting domain code.

## 10. Queue process

Local:

```bash
php artisan horizon
```

Production Horizon under Supervisor/systemd, never depend on developer terminal.

Deploy restarts workers gracefully.

## 11. Reverb process

Local:

```bash
php artisan reverb:start
```

Production:

- internal bind;
- Nginx reverse proxy;
- process monitor;
- allowed origins exact;
- TLS at Nginx;
- Redis scaling only when multiple Reverb nodes.

## 12. Scheduler

Local testing:

```bash
php artisan schedule:work
```

Production:

```text
* * * * * cd /var/www/app/current && php artisan schedule:run >> /dev/null 2>&1
```

or equivalent systemd timer.

Ensure only one logical scheduler in multi-app topology for jobs not protected by distributed locks.

## 13. Build for production

Conceptual:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan optimize
```

Run migrations using deployment migration policy. Do not blindly `migrate:fresh` outside disposable environment.

## 14. Production config cache

When using `config:cache`, application code must read environment through config files rather than scattered `env()` calls at runtime.

## 15. Required initial seed

`DatabaseSeeder` production-safe:

- role Superadmin/Admin/Staff/Customer Service/Mentor/Member;
- permission registry;
- feature entitlement registry;
- minimal safe site settings.

Create first Superadmin via secure deploy command/interactive setup or protected environment seed; never hardcode password in repository.

## 16. First-run checklist

```text
[ ] PHP >= 8.3
[ ] PostgreSQL reachable
[ ] Redis reachable
[ ] APP_KEY exists
[ ] migrate works
[ ] roles seeded
[ ] /up healthy
[ ] Mailtrap sandbox works
[ ] Cloudinary dev upload works when media milestone enabled
[ ] Horizon works when queues enabled
[ ] Reverb works when realtime enabled
[ ] npm run build succeeds
[ ] php artisan test succeeds
```

## 17. Important prohibition

Never make “local works” dependent on production credentials. Never put real secret values in `README`, fixtures, screenshot, or issue/task prompt.

## V4 — Demo/local bootstrap profile

### Windows / Laragon hybrid

Laravel may run through Laragon, while PostgreSQL + Redis run in Docker/WSL for parity.

Checklist:

```text
PHP 8.3+
Composer
Node/npm
PostgreSQL
Redis + PhpRedis
Mailtrap Sandbox credentials
Cloudinary development credentials/folder
```

Never switch local DB to MySQL/SQLite just because Laragon includes them.

### Demo seed env

```env
DEMO_SEED_ENABLED=true
DEMO_PASSWORD=Demo123!ChangeMe
```

Production:

```env
DEMO_SEED_ENABLED=false
```

Seeder/command must additionally check `APP_ENV` and refuse production even if variable is accidentally true.

### Demo bootstrap command target

```bash
php artisan migrate:fresh --seed
php artisan demo:seed
```

See spec 26 for accounts, subscription states, question bank, live classes, rankings, and reports.
