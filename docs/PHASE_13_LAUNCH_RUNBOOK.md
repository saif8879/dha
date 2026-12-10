# Phase 13 launch runbook

## Release gates

1. Freeze API v1 contract and regenerate its snapshot only after explicit review.
2. Restore an anonymized production backup into staging; verify tenant IDs and encrypted values remain masked.
3. Run `composer test`, Phase 12/13 security tests, `php artisan route:cache`, `php artisan view:cache`, and the k6 smoke/load profile.
4. UAT as super-admin, owner, branch manager, employee, and unauthenticated user in current Chrome, Edge, Firefox, Safari, Android Chrome, and iOS Safari.
5. Record WCAG keyboard/focus, contrast, empty/loading/error states and 320/768/1024/1440px responsive evidence.

## Backup and migration drill

- Take database and uploaded-media backups and record checksums, start/end time, retention and restore owner.
- Restore into an isolated staging database, run integrity counts, then `php artisan migrate --force`.
- Confirm the prior application release can operate during the compatibility window. Destructive column drops require a later release.
- Do not enable `RETENTION_ENABLED` until restore evidence is accepted. First run `php artisan platform:retention` without `--execute`.

## Canary and rollback

Deploy an immutable release directory, link shared `.env` and storage, run migrations, warm caches, then move the `current` symlink. Start with internal/super-admin traffic, then 5%, 25%, 50%, and 100%. Stop promotion for elevated 5xx, queue age, provider latency, generation failure, WebSocket reconnect failure, or credit mismatch.

Rollback application by moving `current` to the previous release. Database rollback is permitted only for explicitly reversible migrations; otherwise keep backward-compatible schema and roll forward. Restart queue workers after every switch.

## Security/UAT checklist

- Tenant A cannot read or mutate Tenant B resources by URL, form IDs, API IDs, media links, exports, broadcasts, or WebSocket channels.
- CSRF rejects missing/invalid tokens; stored/reflected content is escaped; uploads verify MIME, extension, size, malware policy and tenant ownership.
- OAuth validates state/PKCE and exact redirect URI; login/OTP/upload/generation endpoints are rate-limited.
- Concurrent credit requests remain idempotent with non-negative wallet and explainable ledger.

## Incident response

Declare severity and incident lead; disable the affected high-risk feature flag; preserve request IDs, immutable audits, provider callbacks and queue failure evidence. Reconcile credits before retrying generation jobs. Notify affected tenants only from approved incident communications. Record timeline, scope, containment, recovery and corrective actions.

## Launch KPIs

Monitor web 5xx/error rate, p50/p95/p99 latency, database saturation, cache hit rate, oldest queue age, failed jobs, scheduler lag, WebSocket reconnects, AI/WhatsApp/Meta latency and success rate, generation completion rate, and credit reservation/settlement/refund reconciliation through the launch window.