# 18 — Research Sources & Architecture Rationale

This file records references used while preparing v2 so future agents can distinguish documented framework capability from project-specific decisions.

## Reference product

- Homepage: `https://berkarirbi.id/`
- Package detail: `https://berkarirbi.id/paket-belajar/`
- Terms: `https://berkarirbi.id/terms-condition/`
- Other public/auth/blog/about/consumer/privacy visuals are represented by owner-provided screenshots in `docs/references/`.

Observed concepts relevant to project scope include timed tryouts, booster practice, master notes, flashcards, ranking, live class/recordings, packages, FAQ, blog, public legal/support pages, and auth.

The new project intentionally changes implementation and UX rather than cloning the reference.

## Laravel 13

- Deployment/server requirements: `https://laravel.com/docs/13.x/deployment`
- Horizon: `https://laravel.com/docs/13.x/horizon`
- Redis: `https://laravel.com/docs/13.x/redis`
- Rate limiting: `https://laravel.com/docs/13.x/rate-limiting`
- Fortify/email verification: `https://laravel.com/docs/13.x/fortify`
- Mail: `https://laravel.com/docs/13.x/mail`
- Reverb: `https://laravel.com/docs/13.x/reverb`

Key documented points used in architecture:

- Laravel 13 requires PHP 8.3+ according to deployment docs.
- Horizon is designed for Redis queues and provides queue metrics/monitoring.
- Horizon documentation states it is not compatible with Redis Cluster at the time this spec was written; queue architecture must account for that.
- Laravel Redis docs recommend/support PhpRedis and document clustering/retry configuration.
- Laravel rate limiter can use Redis-backed atomic counters.
- Fortify provides authentication flows including email verification; this project customizes first-registration verification to an OTP challenge while keeping Laravel auth primitives.
- Reverb is Laravel's first-party WebSocket server and supports horizontal scaling using Redis Pub/Sub.

## Livewire

- Quickstart: `https://livewire.laravel.com/docs/4.x/quickstart`
- Installation: `https://livewire.laravel.com/docs/4.x/installation`
- Pages: `https://livewire.laravel.com/docs/4.x/pages`
- Testing: `https://livewire.laravel.com/docs/4.x/testing`

Used rationale:

- Livewire 4 supports full-page components while preserving Laravel/Blade workflow.
- Livewire bundles Alpine.js, reducing need for a separate SPA framework for this project.

## Tailwind CSS

- Compatibility: `https://tailwindcss.com/docs/compatibility`
- Upgrade v4: `https://tailwindcss.com/docs/upgrade-guide`

This project targets modern browsers consistent with Tailwind v4 requirements. If business later requires significantly older browsers, the frontend dependency decision must be revisited explicitly.

## Spatie Permission

- `https://spatie.be/docs/laravel-permission/v8/introduction`

Used for database-backed roles/permissions integrated with Laravel Gate/`can()`.

## Cloudinary

- PHP SDK: `https://cloudinary.com/documentation/php_integration`
- Upload parameters/access modes: `https://cloudinary.com/documentation/upload_parameters`
- Upload API: `https://cloudinary.com/documentation/upload_images`

Key points used:

- API secret must never be exposed client-side.
- Cloudinary supports public, private and authenticated delivery patterns.
- Protected learning assets can use signed/time-limited access instead of permanent public URLs.

## Mailtrap

- Laravel mail guide: `https://mailtrap.io/blog/send-email-in-laravel/`
- Email Sandbox testing: `https://mailtrap.io/blog/laravel-email-testing/`

Architecture uses Sandbox for development/staging and transactional SMTP with a verified domain for production.

## Nginx

- Request limiting module: `https://nginx.org/en/docs/http/ngx_http_limit_req_module.html`
- Connection limiting: `https://nginx.org/en/docs/http/ngx_http_limit_conn_module.html`

Used as edge/reverse proxy controls. Project does not apply aggressive global request limiting to exam autosave.

## Important distinction

External documentation proves a capability, not the exact project setting. Values such as:

- OTP TTL;
- max attempts;
- queue worker counts;
- PHP-FPM children;
- Nginx rate;
- Redis memory;
- VPS size;
- load test concurrency target;

are project policy/capacity values and must be validated against actual production requirements and measurements.
