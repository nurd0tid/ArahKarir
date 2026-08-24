# Load/security acceptance harness

This harness is intentionally local/staging-only. It creates isolated synthetic members, drives the stateful browser login flow with CSRF, and exercises PostgreSQL-backed exam invariants through the public HTTP API.

1. Run `php artisan app:bootstrap-demo` once.
2. Run `php artisan load-test:prepare --users=60` before every measurement.
3. Clear the application rate-limit cache and start at least four application workers behind Nginx. On Laragon/Windows, launch eight independent PHP servers on ports 8101–8108 with `php -d variables_order=EGPCS -S <host:port> <Laravel server.php>` and use `nginx.windows.conf.example` as the reverse-proxy template. Explicit `EGPCS` keeps process-level local driver overrides ahead of test variables exported by the Codex runner. The production capacity run must use the PHP-FPM topology from the operations runbook.
4. Pass `BASE_URL` and `K6_PASSWORD` as process environment values. `K6_PASSWORD` must equal the ignored local `DEMO_PASSWORD`; never put it in this file or a command transcript.
5. Run `k6 run --summary-export storage/app/private/load-testing/summary.json tests/load/platform-acceptance.js`.
6. Drain the ranking queue, then run `php artisan load-test:verify`.

The provisional local thresholds are p95 under 500 ms for a normally distributed autosave, under 3 s for the deliberate same-item lock-contention probe, under 1.5 s end-to-end for the 160-request ranking spike, and under 2 s for login, attempt start, and finalization. Ranking structured-log server duration must additionally remain under the 200 ms hot-read target. Correctness remains the first gate; production capacity must be validated again on the chosen VPS.
