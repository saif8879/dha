# Internal lead follow-ups — app + web
Implemented locally on 2026-09-13. Not deployed, no release/AAB produced in this change.

## Entry points
- App: Leads header → Follow-ups; lead overview → Schedule Follow-up / History.
- Web: Leads → Follow-ups; lead details → Follow-ups → Schedule Follow-up / History.
- Existing API routes GET/POST /businesses/{business}/leads/{lead}/followups now use the real service.
- GET /businesses/{business}/followups lists task ownership scope; PUT /businesses/{business}/followups/{id} completes or reschedules.

## Behaviour
Call / WhatsApp / Meeting; future date/time; lead owner selected by default; reassignment to an active eligible employee in the lead branch; optional short note. Dates are displayed/interpreted in Asia/Kolkata, explicit API offsets are converted correctly.

Today means unfinished work still due today; Upcoming starts after today's IST midnight; Overdue means any unfinished work whose time passed. History includes completed/rescheduled records. Lists paginate 20 records; counts use the same visibility scope. Next pending action and time appear on lead cards.

Done requires a short result. Reschedule requires a reason and future date, closes the previous record as rescheduled, then inserts a linked new row. The previous scheduled time, assignee and note are not overwritten. Row locks and submission keys guard retry/double-submit; terminal actions are retry-safe. Earliest remaining pending record updates leads.next_followup_at.

## Access
New database permission: leads.followups. It does not grant full lead-edit access. Added to predefined operational employee/manager roles (not Viewer); existing leads.manage also authorizes the action. Existing role/user overrides remain applicable.

Employees see their assigned tasks; managers/owners see their permitted team/branch tasks. A delegated employee can operate that follow-up without receiving full access to another employee's lead details. Lead-specific history still requires lead visibility.

## Reminders
Default 15 minutes before; UI offers 5/15/30/60. A minute-by-minute command creates the responsible employee's in-app notification and queues an email when they have an email address. In-app creation is transactionally deduplicated with reminder_sent_at; inactive/ineligible assignees and completed/rescheduled records are skipped. If the scheduler was unavailable, overdue reminders catch up when it resumes.

No FCM/native OS push delivery has been introduced by this feature. Email delivery needs working SMTP and an active queue. Actual production email delivery has not been exercised locally.

New/rescheduled tasks always have auto_reply_enabled=false regardless of legacy payload. Existing legacy customer-message jobs and previously scheduled opt-in messages are not deleted by this migration.

## Release prerequisites
1. Review and deploy the scoped changes.
2. Run php artisan migrate --force (adds reminder/history columns, indexes, and role permissions; backfills reminders for old pending records).
3. Keep Laravel scheduler running every minute (existing schedule:run cron or schedule:work).
4. Restart the queue worker after deployment; verify SMTP and failed jobs monitoring.
5. Build and install the updated app; server changes alone cannot replace app UI.
6. Smoke-test a future reminder with a test employee, including app notifications and email, and tenant/branch visibility. Do not send customer messages.

## Verification
Backend tests cover default assignment, validation, retry protection, reschedule chains, completion, next action recalculation, internal-only behaviour, delegate isolation, permission denial, manager branch limits, inactive employees, pagination, reminder timing/deduplication and web parity.
Flutter widget tests cover lists/pagination, completion, scheduling/default owner/reassignment, date validation, reschedule requests and no layout exceptions on a 390px viewport.

