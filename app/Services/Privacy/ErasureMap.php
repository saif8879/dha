<?php

namespace App\Services\Privacy;

/**
 * THE list of what happens to every table when an account is erased.
 *
 * Owner decisions (10 Dec 2026):
 *  - the personal details of the user are removed and the account is locked for good;
 *  - a business owned by that user is deleted completely (leads, customers, chats,
 *    connections, files, AI and content data); its staff lose access but keep their accounts;
 *  - orders, payments, invoices and credit transactions are KEPT for tax law, with no
 *    name, email or phone left on them;
 *  - audit logs are kept as the security record, without copies of personal details.
 *
 * Three lists:
 *  - business(): every table that belongs to a business, in the ORDER it is processed
 *    (child tables first, so foreign keys never block a delete);
 *  - user(): every column that points at a user, for rows outside the user's own business;
 *  - platform(): tables that hold no account data and are never touched.
 *
 * tests/Feature/AccountErasureMapTest.php fails when a table or a user column exists in the
 * database but is missing here, and when the order would break a foreign key. A new table
 * therefore cannot be forgotten: add it here and say what must happen to it.
 *
 * Entry keys:
 *  action       DELETE (rows removed) | ANONYMIZE (row stays, personal columns blanked) |
 *               KEEP (row stays as it is) | NULLIFY (user list only: the column is emptied)
 *  reason       why, in one line
 *  column       the column that links the row (default: business_id)
 *  via          parent table (or "table.column" in the user list): `column` holds ids of the
 *               parent's rows; used for child tables without a business_id of their own
 *  morph        user list only: the column that must also hold the User model type
 *  files        [disk, column] pairs: stored files that are removed with the row
 *  directories  [disk, path] pairs: storage folders removed with the row; {id} and
 *               {public_id} are filled in from the row
 *  set / fill   ANONYMIZE: fixed new values ({id}, {public_id}, {now} are filled in);
 *               "fill" only writes a column that is still empty
 *  json / text  ANONYMIZE: JSON or text columns cleaned by PersonalDataScrubber
 *  paths        ANONYMIZE: URL columns cut down to the path (the query string is dropped)
 *  before       name of a step in AccountErasureService that runs first for this table
 *  handler      name of a step in AccountErasureService that selects the rows itself
 *               (used where the link to the business is not a plain column)
 */
final class ErasureMap
{
    public const DELETE = 'delete';

    public const ANONYMIZE = 'anonymize';

    public const KEEP = 'keep';

    public const NULLIFY = 'nullify';

    /** Shared storage folders that belong to the platform, never to one business. */
    public const SHARED_STORAGE_PREFIXES = ['creative-collections/', 'marketplace/', 'brand-ambassadors/'];

    /** @return array<string, array<string, mixed>> ordered: children before parents */
    public static function business(): array
    {
        $delete = fn (string $reason, array $extra = []): array => ['action' => self::DELETE, 'reason' => $reason] + $extra;
        $anonymize = fn (string $reason, array $extra = []): array => ['action' => self::ANONYMIZE, 'reason' => $reason] + $extra;
        $keep = fn (string $reason, array $extra = []): array => ['action' => self::KEEP, 'reason' => $reason] + $extra;

        return [
            // ---- WhatsApp chats and connections --------------------------------------------
            'whatsapp_conversation_reads' => $delete('Chat read markers.'),
            'whatsapp_human_takeovers' => $delete('Chat hand-over notes.'),
            'ai_lead_analyses' => $delete('AI summaries of customer chats.'),
            'lead_followups' => $delete('Follow-up notes and auto-reply texts about leads.'),
            'whatsapp_messages' => $delete('Chat messages.', ['before' => 'queueOutboundMediaFolders']),
            'whatsapp_conversations' => $delete('Chats.'),
            'whatsapp_contacts' => $delete('Customer WhatsApp numbers and profile names.'),
            'whatsapp_opt_outs' => $delete('Numbers that asked this business to stop WhatsApp messages. Once the business is gone, nothing is sent to them.'),
            'whatsapp_templates' => $delete('Message templates of the business.'),
            'whatsapp_automation_rules' => $delete('Auto-reply rules of the business.'),
            'whatsapp_webhook_events' => $delete('Raw incoming WhatsApp events (full chat history). Linked to the business by the instance name inside the payload, or by phone_number_id.', ['handler' => 'whatsappWebhookEvents']),
            'whatsapp_kyc_requests' => $delete('Documents and details sent for Official WhatsApp verification (KYC), with the uploaded files.', ['directories' => [['local', 'whatsapp-kyc/{public_id}']]]),
            'whatsapp_accounts' => $anonymize('Connected WhatsApp number: logged out at the provider, tokens cleared, number removed, soft-deleted.', [
                'before' => 'queueWhatsappLogout',
                'set' => [
                    'waba_id' => 'deleted-{id}', 'phone_number_id' => 'deleted-{id}', 'display_phone_number' => 'deleted',
                    'business_account_name' => null, 'access_token_encrypted' => '', 'token_expires_at' => null,
                    'webhook_secret_encrypted' => null, 'quality_rating' => null, 'messaging_limit' => null,
                    'connection_status' => 'disconnected', 'settings' => null, 'updated_at' => '{now}',
                ],
                'fill' => ['disconnected_at' => '{now}', 'deleted_at' => '{now}'],
                'directories' => [['local', 'whatsapp-media/{public_id}']],
            ]),
            'msgking_webhook_events' => $delete('Raw incoming MsgKing events (chat content).'),
            'msgking_bulk_recipients' => $delete('Phone numbers of bulk message recipients.', ['column' => 'campaign_id', 'via' => 'msgking_bulk_campaigns']),
            'msgking_bulk_campaigns' => $delete('Bulk message campaigns.'),
            'msgking_integrations' => $delete('MsgKing API keys of the business.'),

            // ---- Leads and customers -------------------------------------------------------
            'lead_tag' => $delete('Tags on leads.', ['column' => 'lead_id', 'via' => 'leads']),
            'lead_custom_field_values' => $delete('Extra details stored on leads.', ['column' => 'lead_id', 'via' => 'leads']),
            'lead_activities' => $delete('Lead history.'),
            'lead_assignments' => $delete('Lead assignment history.'),
            'lead_remarks' => $delete('Notes about leads.'),
            'lead_import_rows' => $delete('Imported lead rows (names, numbers).', ['column' => 'lead_import_id', 'via' => 'lead_imports']),
            'lead_imports' => $delete('Uploaded lead files.', ['files' => [['local', 'file_path'], ['local', 'error_file_path']]]),
            'employee_ratings' => $delete('Staff ratings given inside this business.'),
            'feedback_responses' => $delete('Customer feedback answers.', ['column' => 'feedback_request_id', 'via' => 'feedback_requests']),
            'feedback_requests' => $delete('Feedback requests sent to customers.'),
            'scheduled_customer_messages' => $delete('Messages waiting to be sent to customers.'),
            'reengagement_campaign_customers' => $delete('Customers picked for a campaign.', ['column' => 'customer_id', 'via' => 'customers']),
            'reengagement_scores' => $delete('Customer scores.'),
            'reengagement_campaigns' => $delete('Re-engagement campaigns.'),
            'customer_services' => $delete('Services sold to customers.'),
            'customer_consents' => $delete('Customer consent records (hold IP addresses).'),
            'customer_preferences' => $delete('Customer contact preferences.', ['column' => 'customer_id', 'via' => 'customers']),
            'customer_special_dates' => $delete('Customer birthdays and anniversaries.', ['column' => 'customer_id', 'via' => 'customers']),
            'ad_lead_events' => $delete('Raw lead forms received from Meta (names, numbers).'),
            'greeting_automations' => $delete('Greeting automations of the business.'),
            'feedback_forms' => $delete('Feedback forms of the business.'),
            'leads' => $delete('Leads (names, numbers, requirements).'),
            'customers' => $delete('Customers (names, numbers, addresses).'),
            'lead_tags' => $delete('Lead tags of the business.'),
            'lead_custom_fields' => $delete('Custom lead fields of the business.'),
            'lead_assignment_rules' => $delete('Lead assignment rules of the business.'),
            'lead_pipeline_stages' => $delete('Pipeline stages of the business.', ['column' => 'pipeline_id', 'via' => 'lead_pipelines']),
            'lead_pipelines' => $delete('Pipelines of the business.'),
            'lead_sources' => $delete('Lead sources the business added itself (built-in ones have no business and stay).'),
            'lead_statuses' => $delete('Lead statuses the business added itself (built-in ones stay).'),
            'lead_lost_reasons' => $delete('Lost reasons the business added itself (built-in ones stay).'),

            // ---- Social, ads and other connections -----------------------------------------
            'linkedin_analytics_snapshots' => $delete('LinkedIn numbers of the business posts.'),
            'linkedin_publish_attempts' => $delete('LinkedIn publishing attempts.', ['column' => 'post_id', 'via' => 'linkedin_posts']),
            'linkedin_media' => $delete('Attachment records of LinkedIn posts (uploaded files are removed with the post folder).'),
            'linkedin_posts' => $delete('LinkedIn drafts, schedules and post records (posts already on LinkedIn stay there).', ['directories' => [['local', 'linkedin/{public_id}']]]),
            'linkedin_schedules' => $delete('Recurring LinkedIn posting schedules.'),
            'linkedin_settings' => $delete('LinkedIn automation settings.'),
            'linkedin_destinations' => $delete('LinkedIn profiles and company pages the business could post to.'),
            'linkedin_connections' => $delete('LinkedIn access tokens of the business (deleted here; the member can also remove the app on LinkedIn).'),
            'social_webhook_events' => $delete('Raw Instagram and Threads events (messages, comments). Linked to the business by its connected account ids; older ones are removed after 30 days anyway.', ['handler' => 'socialWebhookEvents']),
            'social_analytics_snapshots' => $delete('Instagram and Threads numbers of the business.'),
            'social_publish_attempts' => $delete('Instagram and Threads publishing attempts.', ['column' => 'destination_id', 'via' => 'social_post_destinations']),
            'social_post_destinations' => $delete('Accounts each Instagram or Threads post was sent to, with the result.'),
            'social_media' => $delete('Attachment records of Instagram and Threads posts (uploaded files are removed with the post folder).'),
            'social_posts' => $delete('Instagram and Threads drafts, schedules and post records (posts already on Instagram or Threads stay there; uploaded files go with the business folder).'),
            'social_messages' => $delete('Instagram direct messages with customers.'),
            'social_conversation_notes' => $delete('Team notes on Instagram chats.', ['column' => 'conversation_id', 'via' => 'social_conversations']),
            'social_conversations' => $delete('Instagram chats (customer names, usernames, pictures).'),
            'social_comments' => $delete('Instagram comments and Threads replies with the authors\' usernames.'),
            'social_automation_rules' => $delete('Instagram and Threads keyword rules.'),
            'social_settings' => $delete('Instagram and Threads automation settings.'),
            'social_audit_logs' => $delete('Instagram and Threads activity log of the business (connects, posts, replies).'),
            'social_connections' => $delete('Instagram and Threads access tokens of the business (deleted here; the account owner can also remove the app in Instagram or Threads).'),
            'youtube_posts' => $delete('YouTube uploads made from this business.'),
            'youtube_connections' => $delete('Google/YouTube tokens. The token is also revoked at Google.', ['before' => 'queueGoogleRevoke']),
            'ad_insights_daily' => $delete('Ad statistics of the business.'),
            'ads' => $delete('Ads of the business.'),
            'ad_sets' => $delete('Ad sets of the business.', ['column' => 'campaign_id', 'via' => 'ad_campaigns']),
            'ad_creatives' => $delete('Ad creatives of the business.'),
            'meta_operations' => $delete('Queued Meta ad operations and their payloads.'),
            'ad_campaigns' => $delete('Ad campaigns of the business.'),
            'ad_lead_forms' => $delete('Meta lead forms of the business.'),
            'ad_accounts' => $delete('Connected Meta ad accounts.'),
            'social_accounts' => $delete('Connected social accounts and their access tokens.'),
            'social_oauth_states' => $delete('Half-finished social sign-ins.'),
            'google_sync_sources' => $delete('Saved Google import mappings and campaign reports.'),
            'integration_connections' => $delete('Other connected apps and their credentials.'),
            'webhook_deliveries' => $delete('Outgoing webhook payloads.', ['column' => 'webhook_endpoint_id', 'via' => 'webhook_endpoints']),
            'webhook_endpoints' => $delete('Outgoing webhook addresses and secrets.'),

            // ---- AI, training and content --------------------------------------------------
            'generated_assets' => $delete('Generated images and videos.', ['files' => [['public', 'file_path'], ['public', 'thumbnail_path']]]),
            'content_prompts' => $delete('Prompts written by the business.', ['column' => 'content_project_id', 'via' => 'content_projects']),
            'content_projects' => $delete('Content projects.'),
            'ai_generation_audits' => $delete('Full AI requests and answers (may quote customer chats).'),
            'ai_generation_contents' => $delete('Stored AI prompts and answers.', ['column' => 'ai_generation_id', 'via' => 'ai_generations']),
            'ai_generations' => $delete('AI usage records of the business. The credits spent stay in credit_transactions.'),
            'knowledge_chunks' => $delete('Pieces of uploaded knowledge documents.'),
            'knowledge_documents' => $delete('Text of uploaded knowledge documents.'),
            'knowledge_sources' => $delete('Uploaded knowledge files.', ['files' => [['local', 'file_path']]]),
            'business_training_answer_audits' => $delete('History of AI training answers.'),
            'business_training_answers' => $delete('AI training answers.', ['column' => 'training_session_id', 'via' => 'business_training_sessions']),
            'business_training_sessions' => $delete('AI training sessions.'),
            'training_questions' => $delete('Training questions made for this business (shared ones have no business and stay).'),
            'business_qa_entries' => $delete('Business questions and answers.'),
            'business_ai_settings' => $delete('AI settings and instructions of the business.'),
            'ai_provider_credentials' => $delete('AI provider keys the business added itself (platform keys have no business and stay).'),
            'website_scrape_results' => $delete('Text, emails and phones read from the business website.'),
            'website_scrape_jobs' => $delete('Website scan jobs.'),
            'catalog_products' => $delete('Product catalogue.', ['files' => [['public', 'image_path']]]),
            'brand_kits' => $delete('Brand kits and logos.', ['files' => [['public', 'logo_path']]]),
            'training_requests' => $delete('Training call bookings (name, email, mobile).'),
            'scheduled_jobs' => $delete('Scheduled jobs of the business and their payloads.'),
            'obd_dlr_events' => $delete('Voice call delivery reports.', ['column' => 'campaign_id', 'via' => 'obd_campaigns']),
            'obd_recipients' => $delete('Phone numbers called in voice campaigns.', ['column' => 'campaign_id', 'via' => 'obd_campaigns']),
            'obd_batches' => $delete('Voice call batches.', ['column' => 'campaign_id', 'via' => 'obd_campaigns']),
            'obd_campaigns' => $delete('Voice campaigns.'),
            'obd_templates' => $delete('Voice recordings.', ['files' => [['public', 'audio_path']]]),
            'obd_do_not_call' => $delete('Numbers that must not be called by voice campaigns.'),

            // ---- Team and business set-up --------------------------------------------------
            'employee_availability' => $delete('Staff availability in this business.'),
            'employee_schedules' => $delete('Staff shifts in this business.'),
            'employee_performance_daily' => $delete('Staff performance numbers in this business.'),
            'employee_profiles' => $delete('Staff profiles in this business. The staff member\'s own account stays.'),
            'employee_invitation_branch' => $delete('Branches chosen on an invitation.', ['column' => 'employee_invitation_id', 'via' => 'employee_invitations']),
            'employee_invitations' => $delete('Invitations (name, email, mobile of invited people). A removed invitation can no longer be accepted.'),
            'user_permission_overrides' => $delete('Extra permissions given inside this business.'),
            'business_role_permission_overrides' => $delete('Role changes made by this business.'),
            'branch_user' => $delete('Staff branch assignments.', ['column' => 'business_user_id', 'via' => 'business_user']),
            'business_user' => $delete('Memberships: this is what ends every staff member\'s access to the business.'),
            'permission_role' => $delete('Permissions of roles the business created.', ['column' => 'role_id', 'via' => 'roles']),
            'roles' => $delete('Roles the business created itself (built-in roles have no business and stay).'),
            'departments' => $delete('Departments of the business.'),
            'branch_addresses' => $delete('Branch addresses.', ['column' => 'branch_id', 'via' => 'branches']),
            'branch_working_hours' => $delete('Branch opening hours.', ['column' => 'branch_id', 'via' => 'branches']),
            'branches' => $delete('Branches (name, email, phone).'),
            'business_addresses' => $delete('Business addresses.'),
            'business_social_links' => $delete('Social links of the business.'),
            'business_working_hours' => $delete('Opening hours of the business.'),
            'business_settings' => $delete('Settings of the business.'),
            'notification_preferences' => $delete('Notification choices made for this business.'),
            'api_idempotency_keys' => $delete('Saved copies of API answers (may hold personal details).'),
            'data_exports' => $delete('Data export files of the business.', ['files' => [['local', 'file_path']]]),
            'support_ticket_attachments' => $delete('Files attached to support tickets.', ['column' => 'ticket_message_id', 'via' => 'support_ticket_messages', 'files' => [['local', 'file_path']]]),
            'support_ticket_messages' => $delete('Support ticket messages.', ['column' => 'ticket_id', 'via' => 'support_tickets']),
            'support_tickets' => $delete('Support tickets of the business.'),
            'notifications' => $delete('In-app notifications about this business (they quote lead names). Linked by the business id inside the data column.', ['handler' => 'businessNotifications']),

            // ---- Kept for tax law: amounts stay, personal details go ------------------------
            'orders' => $keep('Tax record. Holds amounts and ids only; the buyer link now points at the anonymized user.'),
            'payments' => $anonymize('Tax record. Amounts stay; buyer name, email and phone are removed from the gateway payload.', ['json' => ['provider_payload'], 'text' => ['failure_reason']]),
            'invoices' => $anonymize('Tax record. Amounts, invoice number and GST number stay; names, emails, phones and address are removed; the PDF (it prints the name) is deleted.', [
                'json' => ['billing_details'], 'files' => [['local', 'file_path']], 'set' => ['file_path' => null],
            ]),
            'credit_transactions' => $anonymize('Credit ledger. Amounts and balances stay; personal details are removed from the notes.', ['json' => ['metadata'], 'text' => ['description']]),
            'credit_wallets' => $keep('Credit balance that the kept ledger refers to. No personal data.'),
            'account_limit_reviews' => $delete('Monthly Bundle limit reviews of the account (counts and a sales note).'),
            'credit_reservations' => $keep('Part of the credit ledger. No personal data.'),
            'coupon_uses' => $keep('Discount given on a kept order. No personal data.'),
            'subscription_changes' => $anonymize('Plan change history that belongs to the kept billing record.', ['column' => 'subscription_id', 'via' => 'subscriptions', 'json' => ['metadata']]),
            'subscriptions' => $anonymize('Billing record, stopped so it can never renew.', [
                'set' => ['status' => 'cancelled', 'auto_renew' => false, 'updated_at' => '{now}'],
                'fill' => ['cancelled_at' => '{now}', 'ends_at' => '{now}'], 'json' => ['metadata'],
            ]),
            'brand_ambassador_subscriptions' => $anonymize('Credit billing record, stopped.', ['set' => ['status' => 'cancelled', 'updated_at' => '{now}']]),
            'brand_ambassadors' => $anonymize('Platform catalogue item: an exclusive ambassador bought by this business is released again.', [
                'column' => 'purchased_by_business_id',
                'set' => ['status' => 'available', 'purchased_by_business_id' => null, 'purchased_at' => null, 'updated_at' => '{now}'],
            ]),
            'audit_logs' => $anonymize('Security record: who did what and when stays (with IP address); copied names, emails, phones and addresses are removed from the stored values.', [
                'json' => ['old_values', 'new_values'], 'paths' => ['url'],
            ]),
            'account_deletion_requests' => $keep('The deletion request itself: proof of what was asked and when it was done.'),
            'content_takedowns' => $keep('Legal record of content blocked after a copyright notice or court order: what was blocked, when and why. The blocked file stays in private storage as proof.'),

            // ---- The business row comes last ------------------------------------------------
            'businesses' => $anonymize('Row stays so kept tax records still have a business to point at; every detail is blanked and it is marked deleted.', [
                'column' => 'id',
                'set' => [
                    'name' => 'Deleted business', 'legal_name' => null, 'slug' => 'deleted-{public_id}', 'logo_path' => null,
                    'description' => null, 'website_url' => null, 'email' => null, 'phone_country_code' => null, 'phone' => null,
                    'gst_number' => null, 'pan_number_encrypted' => null, 'registration_number' => null,
                    'ai_enabled' => false, 'whatsapp_enabled' => false, 'status' => 'deleted', 'updated_at' => '{now}',
                ],
                'fill' => ['deleted_at' => '{now}'],
                'files' => [['public', 'logo_path']],
                'directories' => [
                    ['public', 'businesses/{public_id}'], ['public', 'generated-assets/{public_id}'],
                    ['public', 'catalog-products/{id}'], ['public', 'obd-audio/{id}'],
                    ['local', 'knowledge/{public_id}'], ['local', 'original-videos/{public_id}'], ['local', 'support/{id}'],
                    ['local', 'social/{id}'],
                ],
            ]),
        ];
    }

    /**
     * Every column that points at a user, keyed "table.column", in processing order.
     * Rows of the user's own business are already gone when this runs; these rules are for
     * what is left: the user's own records and their traces in other businesses.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function user(): array
    {
        $delete = fn (string $reason, array $extra = []): array => ['action' => self::DELETE, 'reason' => $reason] + $extra;
        $nullify = fn (string $reason): array => ['action' => self::NULLIFY, 'reason' => $reason];

        $rules = [
            // ---- Everything that lets the user in ------------------------------------------
            'personal_access_tokens.tokenable_id' => $delete('API login tokens.', ['morph' => 'tokenable_type']),
            'api_refresh_tokens.user_id' => $delete('API refresh tokens (hold IP addresses).'),
            'user_sessions.user_id' => $delete('Login sessions (hold IP addresses and devices).'),
            'user_devices.user_id' => $delete('Phones registered for push messages.'),
            'otp_requests.user_id' => $delete('One-time codes. Codes sent to the same email or mobile are removed too.'),
            'social_oauth_states.user_id' => $delete('Half-finished social sign-ins.'),
            'user_oauth_identities.user_id' => $delete('Google accounts linked for signing in.'),
            'google_calendar_connections.user_id' => $delete('Google Calendar credentials for the demo inbox.'),
            'api_idempotency_keys.user_id' => $delete('Saved copies of API answers.'),

            // ---- Purely personal records ---------------------------------------------------
            'user_ui_preferences.user_id' => $delete('Screen preferences.'),
            'notification_preferences.user_id' => $delete('Notification choices.'),
            'notifications.notifiable_id' => $delete('In-app notifications.', ['morph' => 'notifiable_type']),
            'registration_customer_sources.registration_profile_id' => $delete('Sign-up answers.', ['via' => 'registration_profiles.user_id']),
            'registration_tool_usages.registration_profile_id' => $delete('Sign-up answers.', ['via' => 'registration_profiles.user_id']),
            'registration_profiles.user_id' => $delete('Sign-up profile (organisation name, team size).'),
            'training_requests.user_id' => $delete('Training call bookings (name, email, mobile).'),
            'data_exports.requested_by' => $delete('Personal data export files.', ['files' => [['local', 'file_path']]]),
            'support_ticket_attachments.ticket_message_id' => $delete('Files attached to the user\'s support tickets.', ['via' => 'support_ticket_messages.ticket_id', 'files' => [['local', 'file_path']]]),
            'support_ticket_messages.ticket_id' => $delete('Messages in the user\'s support tickets.', ['via' => 'support_tickets.user_id']),
            'support_tickets.user_id' => $delete('Support tickets opened by the user.'),
            'linkedin_connections.user_id' => $delete('The user\'s own LinkedIn sign-ins and tokens, in any business. Their profile destinations and schedules go with them.'),
            'youtube_posts.connection_id' => $delete('Uploads to the user\'s own YouTube channel.', ['via' => 'youtube_connections.user_id']),
            'youtube_posts.user_id' => $delete('YouTube uploads started by the user.'),
            'youtube_connections.user_id' => $delete('The user\'s own Google/YouTube tokens, in any business. The token is also revoked at Google.', ['before' => 'queueGoogleRevoke']),

            // ---- The user as a staff member of other people's businesses --------------------
            'user_permission_overrides.user_id' => $delete('Extra permissions the user had.'),
            'employee_availability.user_id' => $delete('The user\'s availability.'),
            'employee_schedules.user_id' => $delete('The user\'s shifts.'),
            'employee_performance_daily.user_id' => $delete('The user\'s performance numbers.'),
            'employee_ratings.employee_user_id' => $delete('Ratings given to the user.'),
            'employee_profiles.user_id' => $delete('The user\'s staff profile.'),
            'whatsapp_conversation_reads.user_id' => $delete('The user\'s chat read markers.'),
            'branch_user.user_id' => $delete('The user\'s branch assignments.'),
            'business_user.user_id' => $delete('The user\'s memberships in other businesses.'),
            'leads.assigned_to' => $nullify('Leads of another business go back to "unassigned" so someone else can take them.'),
            'whatsapp_conversations.assigned_to' => $nullify('Chats of another business go back to "unassigned".'),
            'social_conversations.assigned_to' => $nullify('Instagram chats of another business go back to "unassigned".'),
            'social_comments.assigned_to' => $nullify('Comments of another business go back to "unassigned".'),
            'whatsapp_human_takeovers.assigned_to' => $nullify('Open hand-overs go back to "unassigned".'),
            'customer_services.assigned_employee_id' => $nullify('Services of another business go back to "unassigned".'),
            'support_tickets.assigned_to' => $nullify('Tickets go back to "unassigned".'),
            'branches.manager_user_id' => $nullify('The branch no longer shows a deleted manager.'),
            'departments.manager_user_id' => $nullify('The department no longer shows a deleted manager.'),
            'employee_profiles.reporting_manager_id' => $nullify('Staff no longer report to a deleted manager.'),
            'referral_codes.owner_user_id' => $nullify('The referral code is no longer tied to a person.'),

            // ---- Security record -----------------------------------------------------------
            'audit_logs.user_id' => [
                'action' => self::ANONYMIZE,
                'reason' => 'Security record of what the user did: kept (with IP address), minus copied names, emails, phones and addresses.',
                'json' => ['old_values', 'new_values'], 'paths' => ['url'],
            ],
        ];

        // Work history inside other businesses and platform records. The rows belong to
        // someone else, so they stay; the link now leads to a user called "Deleted user"
        // with no email, phone or picture.
        $reason = 'Record of another business or of the platform; the link now shows "Deleted user".';
        foreach (self::KEPT_USER_REFERENCES as $column) {
            $rules[$column] = ['action' => self::KEEP, 'reason' => $reason];
        }

        return $rules;
    }

    private const KEPT_USER_REFERENCES = [
        'account_deletion_requests.user_id', 'account_deletion_requests.processed_by',
        'businesses.owner_user_id', 'businesses.created_by',
        'account_limit_reviews.owner_user_id', 'account_limit_reviews.resolved_by',
        'orders.user_id', 'credit_transactions.created_by', 'subscription_changes.requested_by', 'referral_uses.referred_user_id',
        'support_ticket_messages.sender_user_id', 'content_takedowns.blocked_by', 'content_takedowns.restored_by',
        'ad_campaigns.created_by', 'ai_generation_audits.user_id', 'ai_generations.user_id', 'ai_provider_credentials.created_by',
        'branch_user.created_by', 'branches.created_by', 'business_qa_entries.created_by', 'business_qa_entries.updated_by',
        'business_role_permission_overrides.updated_by', 'business_training_answer_audits.edited_by',
        'business_training_answers.answered_by', 'business_training_answers.approved_by', 'business_training_sessions.started_by',
        'business_training_sessions.tested_by', 'business_training_sessions.approved_by',
        'business_user.created_by', 'catalog_products.created_by', 'catalog_products.updated_by',
        'content_projects.created_by', 'content_prompts.created_by', 'creative_collections.uploaded_by',
        'employee_availability.updated_by', 'employee_invitations.invited_by', 'employee_ratings.rated_by_user_id',
        'integration_connections.connected_by', 'knowledge_documents.approved_by', 'knowledge_sources.uploaded_by',
        'lead_activities.actor_user_id', 'lead_assignments.assigned_by', 'lead_assignments.assigned_from', 'lead_assignments.assigned_to',
        'lead_followups.assigned_to', 'lead_followups.created_by', 'lead_imports.uploaded_by', 'lead_remarks.user_id', 'leads.created_by',
        'meta_operations.requested_by', 'msgking_bulk_campaigns.created_by', 'msgking_integrations.updated_by',
        'linkedin_posts.created_by', 'linkedin_posts.approved_by', 'linkedin_media.uploaded_by', 'linkedin_schedules.created_by', 'linkedin_settings.paused_by',
        'obd_batches.created_by', 'obd_campaigns.created_by', 'obd_templates.created_by', 'obd_templates.reviewed_by', 'obd_do_not_call.created_by',
        'platform_feature_flags.updated_by', 'reengagement_campaigns.created_by', 'social_accounts.connected_by',
        'user_permission_overrides.created_by', 'website_scrape_jobs.requested_by', 'website_scrape_results.approved_by',
        'whatsapp_accounts.connected_by', 'whatsapp_automation_rules.created_by', 'whatsapp_human_takeovers.requested_by_user_id',
        'whatsapp_kyc_requests.submitted_by', 'whatsapp_kyc_requests.reviewed_by',
        'whatsapp_messages.sender_user_id',
        'social_connections.user_id', 'social_posts.created_by', 'social_posts.approved_by', 'social_media.uploaded_by',
        'social_messages.sent_by', 'social_conversation_notes.user_id', 'social_automation_rules.created_by', 'social_audit_logs.user_id',
    ];

    /**
     * Tables with no account data: master lists, plans, platform settings, framework tables.
     * "users" and the cleanup list are handled directly by AccountErasureService.
     *
     * @return list<string>
     */
    public static function platform(): array
    {
        return [
            'acquisition_sources', 'ai_models', 'ai_providers', 'business_categories', 'cities', 'company_roles',
            'countries', 'coupons', 'creative_collections', 'credit_packs', 'credit_rate_cards', 'customer_sources',
            'dhanode_tools', 'features', 'languages', 'mobile_navigation_items', 'permissions', 'plan_features', 'plans',
            'platform_feature_flags', 'states', 'training_categories', 'training_demo_timings',
            // Public enquiries belong to the platform. Visitors have no linked account or tenant.
            'website_demo_requests', 'website_contact_messages',
            'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'migrations',
            'users', 'account_deletion_cleanup_tasks',
        ];
    }
}
