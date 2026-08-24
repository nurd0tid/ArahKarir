# Static upstream error pages

Copy `502.html`, `503.html`, and `504.html` to the shared error directory configured by Nginx (the example server block uses `/var/www/app/shared/errors/`). These files are intentionally self-contained and must remain independent from PHP, PostgreSQL, Redis, and Vite.
