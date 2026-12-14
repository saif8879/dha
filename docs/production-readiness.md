# DHANODE production readiness review

The review used the Git bundle from the 11 December handover. The local
`fix/production-readiness` branch integrates the five supplied feature and fix
branches. The archived MySQL fixture still needs a restore and migration check
in an isolated MySQL instance.

## Open release gaps

| Area | Verified source gap |
| --- | --- |
| Legacy super admin | 46 registered routes still reference missing Blade templates. These span AI Platform (10), Business Management (3), Credits (5), Operations Support (8), Plans and Revenue (8), Platform Dashboard (5), and User Access (7). Some of these controllers also lack the underlying management actions. |
| Website scan | The legacy business website-scan API creates a database record through the generic API engine. It needs a worker to populate scan results. The Flutter results screen includes a hard-coded job route. A separate website knowledge import flow already has a worker. |
| Billing and generic API | The generic payment callback can acknowledge a signature without applying a payment event. Instamojo has a separate processing route. Some subscription actions and three explicitly unimplemented generic operations still return unavailable responses. |
| Public website | One page (`resources/js/website`). Privacy and terms pages still need approved content, so the footer does not link to them. Run `php artisan migrate --force` during deployment and configure SMS delivery. After SMS verification, demo requests become leads in the business selected by its public ID in `WEBSITE_LEADS_BUSINESS_ID`. If no lead is created, follow up in **Super Admin → Demo Requests**. Set `WEBSITE_ENQUIRY_ADDRESS` and a sending mailer for optional email notifications. |
| WhatsApp | The Evolution deployment script still embeds its callback secret in the URL. Moving it to the supported application header needs a coordinated sender or proxy change and a secret rotation. |
| Deployment | MySQL migration, scheduler, workers, shared private storage, live provider callbacks, and load tests still need verification in the target environment. |

The dependency audit covers the PHP and npm lockfiles. The PHP suite covers
the local SQLite test environment. Public routing was also exercised with
the production Vite manifest.
