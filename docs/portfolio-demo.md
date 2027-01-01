# Public portfolio demo deployment

This is a **read-only engineering portfolio**, not a live retailer. All catalogue data is synthetic. The application rejects non-read requests, account/admin/API access, checkout, payments and AI endpoints when `PORTFOLIO_DEMO_MODE=true`; full transaction behavior remains available in the normal local test environment. No real brand or customer contact information is presented in the demo shell.

## Render Free (recommended for the read-only demo)

1. Create a separate Render Web Service using the reviewed Git branch, `render.yaml` / `Dockerfile.demo` (Docker runtime, Free plan). Set a unique Laravel key generated locally by `php artisan key:generate --show` in the dashboard. Never commit or publish this value.
2. The blueprint defaults to a **local ephemeral SQLite file** in the container. This is deliberate: no real accounts/orders exist, no persistent state is promised, and the synthetic catalogue is recreated idempotently after a cold deployment. This avoids an external database cost and does not require a payment method. Render's external HTTPS URL is used for `APP_URL`/`ASSET_URL`; the web server listens on the supplied `PORT` (default 10000).
3. Leave gateway, shipping, OAuth, SMTP and LLM credentials unset. Do not run `DatabaseSeeder`, `AdminUserSeeder`, `migrate:fresh`, or live provider jobs. The startup script requires production/demo mode and migrates only the dedicated demo database, then runs the synthetic demo seeder.
4. Before publishing, verify a clean Docker build, startup, TLS, health and the dependency security audit. Confirm `/up`, `/`, `/product/demo-usb-c-hub`, `/search?query=USB-C`, `/blog` and `/blog/demo-engineering/demo-checkout-integrity` return 200; confirm `/admin/login`, `/checkout`, gateway callback and `/ai/chat` return 403. Verify direct `/web/uploadServer.php`, `/.env`, and other non-index PHP paths return 403/404 without executing any upload handler. Do not enter real customer information. Use isolated local tests for full checkout and admin behavior.

## Optional persistent demo MySQL / TiDB Cloud Starter

A separate cloud MySQL-compatible database is optional, **not needed** for read-only public browse. Compatibility has not been established with TiDB. The checkout locking and MySQL-specific concurrency tests are tested on real MySQL 8, not TiDB. Before switching, use a brand-new dedicated demo schema (never reuse customer or production data); run migrations and check foreign keys, transactions, SQL semantics, connection limits and TLS on that provider. The container requires the following runtime variables:

| Variable | Value |
|---|---|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Dedicated demo provider credentials |
| `MYSQL_ATTR_SSL_CA` | Trusted CA file inside container, e.g. `/etc/ssl/certs/ca-certificates.crt` if provider documents a publicly trusted CA |

Laravel's PDO MySQL connection already reads `MYSQL_ATTR_SSL_CA`; do not disable certificate verification. Keep `AI_ENABLED=false`, `MAIL_MAILER=array`, `SCOUT_DRIVER=database`, and `QUEUE_CONNECTION=sync`.

## Security acceptance gate

Do not publish the domain until `composer audit --locked --no-dev` is clean (or security issues have been explicitly reviewed and resolved). The original January 1 Laravel 11 baseline had critical advisories. The approved Laravel 12 lock update was audited separately; re-run the advisory check prior to any public deployment. The new production audit returned zero known advisories on 1 January 2027. Previously exposed credentials must be rotated if not yet done. Never reuse those keys for deployment. Docker image and hosted runtime remain unverified until a successful build and live smoke test.

The demo image excludes legacy `public/web`, back-office static assets and the old retailer screenshot. It removes any direct PHP-like files other than the Laravel front controller and applies Apache deny rules for hidden files, back-office and legacy web paths. The normal source checkout is preserved. These webserver defenses complement (not replace) the Laravel middleware.
