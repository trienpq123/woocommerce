# Commerce Lab: full Laravel learning deployment draft

This is **not** the read-only demo. Login/register, admin, checkout and orders use the normal Laravel application and persistent databases. Sandbox/learning only; not a commercial shop, no real payments or fulfillment. Vercel Hobby terms do not cover commercial operation. No external services have been created or verified.

## Architecture and limitations
- Vercel Container Runtime (beta): `Dockerfile.vercel` builds frontend and installs production dependencies, serves Laravel through Apache from public/ on PORT (default 80); preserves admin assets, blocks direct PHP outside index.php and legacy web/; no customer secrets in image.
- Persistent MySQL-compatible DB: candidate TiDB Cloud Starter (5 GiB row storage and 50M RUs/month free allowance). MySQL migrations, transactions/row locks and TLS on provider **must be verified**, not assumed. Use a separate new schema only. No SQLite fallback on hosted app.
- Public catalogue media: dedicated **private** B2 S3-compatible bucket, 10 GB free storage, scoped bucket key, short-lived signed redirects from /storage/path. DO NOT use this bucket for confidential files. Public B2 bucket creation can require a card; private bucket avoids this. External upload/read/update/delete and provider ACL compatibility must be verified. Vercel limits request/response bodies to 4.5 MB; large uploads need a separate direct-upload architecture.
- Session/cache use durable DB tables; synchronous queue is a constrained learning choice. No always-on worker and no Redis dependency. Large exports, heavy jobs and recurring tasks aren't validated under serverless limits. Real production requires a worker/scheduler and resource plan.
- Only COD test is enabled. MoMo/VNPay/bank endpoints and new method creation are disabled. Test transactions only; no shipping, bank transfers or real payment credentials. AI provider integration not enabled.
- Mail: use authenticated SMTP from a verified sender domain (e.g. Resend SMTP). Without real sender/domain, array transport is only a consciously selected private QA sink; verification/reset emails are not delivered. Public signup/reset must be tested with actual delivered mail before making the site available.

## Secure provisioning (manual release step, never on cold start)

1. Create a *new isolated* learning database and dedicated public-media-only private bucket using official provider UI. Restrict credentials to that schema/bucket. Verify TLS (CA file from provider, usually system bundle /etc/ssl/certs/ca-certificates.crt) and avoid IP/network assumptions. Review any card or quota requirements; no purchases.
2. Configure stable APP_KEY (generate once using `php artisan key:generate --show`; keep secret); APP_ENV=production, APP_DEBUG=false, APP_URL=https://<your-project>.vercel.app, DB_CONNECTION=mysql, DB_HOST, DB_PORT (TiDB commonly 4000), DB_DATABASE, DB_USERNAME, DB_PASSWORD, MYSQL_ATTR_SSL_CA, PUBLIC_STORAGE_DRIVER=s3, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_DEFAULT_REGION, AWS_BUCKET, AWS_ENDPOINT, AWS_USE_PATH_STYLE_ENDPOINT=true. Configure MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, MAIL_FROM_NAME. Set MAIL_SCHEME as needed for provider. Store sensitive values only in secure deployment settings, not repo or logs. Set PRIVATE credentials for release runner separately; never copy current development .env.
3. From trusted interactive release shell with the same env (including SESSION_DRIVER=database, CACHE_STORE=database, PORTFOLIO_LEARNING_MODE=true and PORTFOLIO_DEMO_MODE=false), verify the target database host/schema and run `php artisan migrate --force`. Create exactly one owner via `php artisan commerce:bootstrap-owner owner@example.test` (replace with controlled email); password prompted privately, no defaults, super-admin role, 2FA required at first login. Never use DatabaseSeeder/AdminUserSeeder on the public app. For optional synthetic catalogue only, explicitly run `php artisan db:seed --class=PortfolioDemoSeeder --force`; no automatic seeding or destructive reset. Use actual admin UI for normal catalogue changes.
4. Build image locally first; test full application and safe denied direct-file routes. Configure Vercel project with Dockerfile.vercel; disabled auto deploy until reviewed. Startup refuses SQLite, missing stable keys/DB/TLS/media/mail config and pending migrations. No cold-start migrations/seed. Verify HTTPS, session continuity after cold start, logs and health.
5. Deploy only after approval and provider checks. New DB should have only synthetic test data. Verify login/verification/reset, admin 2FA and role boundaries, product media upload/read/replace/delete, cart persistence, transactional COD checkout and stock concurrency, order history/admin status, invalid authorization, disabled gateways, forbidden direct PHP/.env, restart/cold start persistence, quota limits and no outbound fulfillment.

## References (review at deployment time)
- Vercel: https://vercel.com/docs/functions/runtimes/container
- Limits: https://vercel.com/docs/functions/limitations
- Terms: https://vercel.com/legal/terms
- TiDB quotas: https://docs.pingcap.com/tidbcloud/manage-serverless-spend-limit/
- TiDB TLS: https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/
- B2: https://www.backblaze.com/sign-up/s3 and https://www.backblaze.com/docs/en/cloud-storage-get-started-with-a-backblaze-integration
- Mail examples: https://resend.com/docs/knowledge-base/account-quotas-and-limits
