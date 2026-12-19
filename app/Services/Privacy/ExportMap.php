<?php

namespace App\Services\Privacy;

/**
 * THE list of what goes into a self-service data export (one ZIP per request).
 *
 * Owner decisions (10 Dec 2026):
 *  - every user gets their own personal data;
 *  - a business OWNER also gets the data of each business they own: profile, team, leads,
 *    customers, WhatsApp chats and the other business records;
 *  - the download works for 7 days, then the file is deleted.
 *
 * Three lists:
 *  - personal(): files written for every user, linked by the user's id;
 *  - business(): files written once per owned business, linked by the business id;
 *  - excluded(): tables that are deliberately NOT exported, each with the reason.
 *
 * Secrets never leave the server. This is enforced in three layers:
 *  1. tables that only hold secrets or raw provider traffic are in excluded();
 *  2. connection tables use "only" (a short list of harmless columns);
 *  3. isSecretName() is applied to EVERY column of EVERY file and to every key inside JSON
 *     values, so a secret column added to a table later is still left out.
 *
 * tests/Feature/DataExportMapTest.php fails when a table exists in the database but is in
 * none of the lists, and when a listed column could carry a secret.
 *
 * Entry keys (the array key is the file path inside the ZIP):
 *  table    the database table
 *  about    one line for the README inside the ZIP
 *  column   the column that links the row to the user or business
 *  via      [parent table, parent column]: `column` holds ids of the parent's rows and the
 *           parent is the one linked to the user or business
 *  morph    column that must also hold the User model type (polymorphic link)
 *  where    extra fixed conditions, column => value
 *  only     write just these columns
 *  except   leave these columns out
 *  lookup   extra readable columns: new name => [id column, table, column to show]
 *  key      column used to read the table in steps (default "id"); null for link tables
 *           without an id, which are read page by page
 */
final class ExportMap
{
    /**
     * A column (or a key inside a JSON value) whose name matches one of these is never
     * exported. Wide on purpose: losing a harmless column such as "input_tokens" is fine,
     * leaking a secret is not.
     */
    public const SECRET_NAME_PATTERNS = [
        '/passw(or)?d/i', '/passphrase/i', '/secret/i', '/token/i', '/hash/i', '/api_?key/i', '/private_?key/i',
        '/credential/i', '/encrypt/i', '/signature/i', '/recovery/i', '/remember/i', '/verifier/i',
        '/authori[sz]ation/i', '/bearer/i', '/cookie/i', '/idempotency/i', '/upload_session/i', '/session_payload/i',
        '/(^|[^a-z])otp([^a-z]|$)/i', '/(^|[^a-z])pin([^a-z]|$)/i', '/(^|[^a-z])cvv([^a-z]|$)/i',
    ];

    public static function isSecretName(string $name): bool
    {
        foreach (self::SECRET_NAME_PATTERNS as $pattern) {
            if (preg_match($pattern, $name) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, array<string, mixed>> file path => entry, linked by the user's id */
    public static function personal(): array
    {
        $mine = fn (string $table, string $about, array $extra = []): array => $extra + ['table' => $table, 'about' => $about, 'column' => 'user_id'];
        $business = ['business_name' => ['business_id', 'businesses', 'name']];

        return [
            'personal/profile.csv' => $mine('users', 'Your account: name, email, mobile, time zone and when you last signed in.', [
                'column' => 'id',
                'only' => [
                    'public_id', 'name', 'email', 'mobile_country_code', 'mobile', 'email_verified_at', 'mobile_verified_at',
                    'timezone', 'platform_role', 'status', 'last_login_at', 'last_login_ip', 'onboarding_completed_at',
                    'terms_accepted_at', 'terms_version', 'terms_accepted_via', 'two_factor_confirmed_at', 'created_at', 'updated_at',
                ],
            ]),
            'personal/signup_profile.csv' => $mine('registration_profiles', 'Answers you gave when you signed up.'),
            'personal/google_sign_in.csv' => $mine('user_oauth_identities', 'Google accounts linked to sign in to Dhanode.'),
            'personal/login_sessions.csv' => $mine('user_sessions', 'Devices and places you signed in from.'),
            'personal/devices.csv' => $mine('user_devices', 'Phones registered for push messages.', ['except' => ['device_uuid']]),
            'personal/screen_preferences.csv' => $mine('user_ui_preferences', 'Your screen and theme choices.'),
            'personal/notification_preferences.csv' => $mine('notification_preferences', 'Your notification choices.', ['lookup' => $business]),
            'personal/notifications.csv' => $mine('notifications', 'In-app notifications sent to you.', [
                'column' => 'notifiable_id', 'morph' => 'notifiable_type', 'except' => ['notifiable_type', 'notifiable_id'],
            ]),
            'personal/business_memberships.csv' => $mine('business_user', 'Businesses you belong to and your role in each.', [
                'only' => ['business_id', 'role_id', 'employment_status', 'joined_at', 'is_primary', 'created_at'],
                'lookup' => $business + ['role_name' => ['role_id', 'roles', 'name']],
            ]),
            'personal/staff_profiles.csv' => $mine('employee_profiles', 'Your staff profile in each business.', ['lookup' => $business]),
            'personal/staff_schedules.csv' => $mine('employee_schedules', 'Your shifts.', ['lookup' => $business]),
            'personal/staff_availability.csv' => $mine('employee_availability', 'Your availability.', ['except' => ['updated_by'], 'lookup' => $business]),
            'personal/staff_performance.csv' => $mine('employee_performance_daily', 'Your daily performance numbers.', ['lookup' => $business]),
            'personal/staff_ratings.csv' => $mine('employee_ratings', 'Ratings you received.', [
                'column' => 'employee_user_id', 'only' => ['business_id', 'rating', 'comment', 'source', 'created_at'], 'lookup' => $business,
            ]),
            'personal/support_tickets.csv' => $mine('support_tickets', 'Support tickets you opened.', ['except' => ['assigned_to']]),
            'personal/support_ticket_messages.csv' => $mine('support_ticket_messages', 'Messages in your support tickets (internal notes of the support team are not included).', [
                'column' => 'ticket_id', 'via' => ['support_tickets', 'user_id'], 'where' => ['is_internal' => false], 'except' => ['is_internal'],
            ]),
            'personal/training_bookings.csv' => $mine('training_requests', 'Training calls you booked.', ['except' => ['scheduled_job_id']]),
            'personal/orders.csv' => $mine('orders', 'Orders you placed.'),
            'personal/referral_codes.csv' => $mine('referral_codes', 'Referral codes that belong to you.', ['column' => 'owner_user_id']),
            'personal/referrals_used.csv' => $mine('referral_uses', 'Referral codes you used.', ['column' => 'referred_user_id']),
            'personal/youtube_connections.csv' => $mine('youtube_connections', 'YouTube channels you connected (no access keys).', [
                'only' => ['business_id', 'channel_id', 'channel_title', 'status', 'created_at', 'updated_at'], 'lookup' => $business,
            ]),
            'personal/linkedin_connections.csv' => $mine('linkedin_connections', 'LinkedIn accounts you connected (no access keys).', [
                'only' => ['business_id', 'name', 'email', 'status', 'scopes', 'expires_at', 'created_at', 'updated_at'], 'lookup' => $business,
            ]),
            'personal/activity_log.csv' => $mine('audit_logs', 'Security record of what you did and when (without the changed values).', [
                'only' => ['id', 'event', 'auditable_type', 'ip_address', 'user_agent', 'created_at'],
            ]),
            'personal/account_deletion_requests.csv' => $mine('account_deletion_requests', 'Your account deletion requests.', [
                'only' => ['public_id', 'scope', 'reason', 'status', 'requested_at', 'scheduled_deletion_at', 'cancelled_at', 'completed_at'],
            ]),
            'personal/data_exports.csv' => $mine('data_exports', 'Your data export requests.', [
                'column' => 'requested_by', 'only' => ['public_id', 'scope', 'status', 'created_at', 'completed_at', 'expires_at'],
            ]),
        ];
    }

    /**
     * Optional (owner's choice, toggle "include_security_log"): the security log of the whole
     * business, including staff members' IP addresses. Changed values are not included.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function businessSecurityLog(): array
    {
        return [
            'security/audit_log.csv' => [
                'table' => 'audit_logs', 'column' => 'business_id',
                'about' => 'Security log of the business: who did what and when, with IP address (included because you turned this on).',
                'only' => ['id', 'event', 'auditable_type', 'auditable_id', 'url', 'ip_address', 'user_agent', 'created_at'],
                'lookup' => ['user_name' => ['user_id', 'users', 'name']],
            ],
        ];
    }

    /** @return array<string, array<string, mixed>> file path (inside the business folder) => entry, linked by the business id */
    public static function business(): array
    {
        $of = fn (string $table, string $about, array $extra = []): array => $extra + ['table' => $table, 'about' => $about, 'column' => 'business_id'];
        $child = fn (string $table, string $about, string $column, string $parent, array $extra = []): array => ['table' => $table, 'about' => $about, 'column' => $column, 'via' => [$parent, 'business_id']] + $extra;
        $person = fn (string $column): array => ['user_name' => [$column, 'users', 'name']];

        return [
            // ---- Business profile and set-up -----------------------------------------------
            'profile/business.csv' => $of('businesses', 'The business profile.', ['column' => 'id', 'except' => ['owner_user_id', 'created_by']]),
            'profile/addresses.csv' => $of('business_addresses', 'Business addresses.'),
            'profile/social_links.csv' => $of('business_social_links', 'Social links of the business.'),
            'profile/working_hours.csv' => $of('business_working_hours', 'Opening hours.'),
            'profile/settings.csv' => $of('business_settings', 'Business settings.'),
            'profile/branches.csv' => $of('branches', 'Branches.'),
            'profile/branch_addresses.csv' => $child('branch_addresses', 'Branch addresses.', 'branch_id', 'branches'),
            'profile/branch_working_hours.csv' => $child('branch_working_hours', 'Branch opening hours.', 'branch_id', 'branches'),
            'profile/departments.csv' => $of('departments', 'Departments.'),
            'profile/brand_kits.csv' => $of('brand_kits', 'Brand kits (colours, fonts, tone).'),
            'profile/catalog_products.csv' => $of('catalog_products', 'Product catalogue.'),

            // ---- Team ----------------------------------------------------------------------
            'team/members.csv' => $of('business_user', 'Team members and their roles.', [
                'only' => ['id', 'user_id', 'role_id', 'employment_status', 'joined_at', 'is_primary', 'created_at'],
                'lookup' => [
                    'user_name' => ['user_id', 'users', 'name'], 'user_email' => ['user_id', 'users', 'email'],
                    'user_mobile' => ['user_id', 'users', 'mobile'], 'role_name' => ['role_id', 'roles', 'name'],
                ],
            ]),
            'team/staff_profiles.csv' => $of('employee_profiles', 'Staff profiles.', ['lookup' => $person('user_id')]),
            'team/invitations.csv' => $of('employee_invitations', 'Invitations sent to new staff.'),
            'team/schedules.csv' => $of('employee_schedules', 'Staff shifts.', ['lookup' => $person('user_id')]),
            'team/availability.csv' => $of('employee_availability', 'Staff availability.', ['lookup' => $person('user_id')]),
            'team/performance_daily.csv' => $of('employee_performance_daily', 'Daily staff performance numbers.', ['lookup' => $person('user_id')]),
            'team/ratings.csv' => $of('employee_ratings', 'Staff ratings.', ['lookup' => $person('employee_user_id')]),
            'team/roles.csv' => $of('roles', 'Roles the business created.'),

            // ---- Leads ---------------------------------------------------------------------
            'leads/leads.csv' => $of('leads', 'Leads (names, numbers, requirements).'),
            'leads/activities.csv' => $of('lead_activities', 'Lead history.'),
            'leads/assignments.csv' => $of('lead_assignments', 'Lead assignment history.'),
            'leads/remarks.csv' => $of('lead_remarks', 'Notes about leads.'),
            'leads/followups.csv' => $of('lead_followups', 'Follow-ups and auto-reply texts.'),
            'leads/ai_analyses.csv' => $of('ai_lead_analyses', 'AI summaries of leads.'),
            'leads/tags.csv' => $of('lead_tags', 'Lead tags.'),
            'leads/lead_tag_links.csv' => $child('lead_tag', 'Which tag is on which lead.', 'lead_id', 'leads', ['key' => null]),
            'leads/custom_fields.csv' => $of('lead_custom_fields', 'Custom lead fields.'),
            'leads/custom_field_values.csv' => $child('lead_custom_field_values', 'Extra details stored on leads.', 'lead_id', 'leads'),
            'leads/pipelines.csv' => $of('lead_pipelines', 'Pipelines.'),
            'leads/pipeline_stages.csv' => $child('lead_pipeline_stages', 'Pipeline stages.', 'pipeline_id', 'lead_pipelines'),
            'leads/sources.csv' => $of('lead_sources', 'Lead sources the business added.'),
            'leads/statuses.csv' => $of('lead_statuses', 'Lead statuses the business added.'),
            'leads/lost_reasons.csv' => $of('lead_lost_reasons', 'Lost reasons the business added.'),
            'leads/assignment_rules.csv' => $of('lead_assignment_rules', 'Lead assignment rules.'),
            'leads/imports.csv' => $of('lead_imports', 'Lead import runs (the uploaded files themselves are not included).', ['except' => ['file_path', 'error_file_path']]),

            // ---- Customers -----------------------------------------------------------------
            'customers/customers.csv' => $of('customers', 'Customers (names, numbers, addresses).'),
            'customers/services.csv' => $of('customer_services', 'Services sold to customers.'),
            'customers/consents.csv' => $of('customer_consents', 'Customer consent records.'),
            'customers/preferences.csv' => $child('customer_preferences', 'Customer contact preferences.', 'customer_id', 'customers'),
            'customers/special_dates.csv' => $child('customer_special_dates', 'Customer birthdays and anniversaries.', 'customer_id', 'customers'),
            'customers/feedback_forms.csv' => $of('feedback_forms', 'Feedback forms.'),
            'customers/feedback_requests.csv' => $of('feedback_requests', 'Feedback requests sent to customers.'),
            'customers/feedback_responses.csv' => $child('feedback_responses', 'Customer feedback answers.', 'feedback_request_id', 'feedback_requests'),
            'customers/reengagement_campaigns.csv' => $of('reengagement_campaigns', 'Re-engagement campaigns.'),
            'customers/reengagement_campaign_customers.csv' => $child('reengagement_campaign_customers', 'Customers picked for a campaign.', 'customer_id', 'customers'),
            'customers/reengagement_scores.csv' => $of('reengagement_scores', 'Customer scores.'),
            'customers/scheduled_messages.csv' => $of('scheduled_customer_messages', 'Messages scheduled for customers.'),
            'customers/greeting_automations.csv' => $of('greeting_automations', 'Greeting automations.'),

            // ---- WhatsApp chats ------------------------------------------------------------
            'whatsapp/accounts.csv' => $of('whatsapp_accounts', 'Connected WhatsApp numbers (no access keys).', [
                'only' => [
                    'id', 'public_id', 'provider', 'display_phone_number', 'business_account_name', 'quality_rating',
                    'messaging_limit', 'connection_status', 'connected_at', 'disconnected_at', 'created_at', 'updated_at',
                ],
            ]),
            'whatsapp/official-whatsapp-kyc.csv' => $of('whatsapp_kyc_requests', 'Details sent for Official WhatsApp verification (KYC) and the decision. The uploaded files are not part of the ZIP.', ['except' => ['documents', 'submitted_by', 'reviewed_by']]),
            'whatsapp/contacts.csv' => $of('whatsapp_contacts', 'WhatsApp contacts (numbers and profile names).'),
            'whatsapp/opt_outs.csv' => $of('whatsapp_opt_outs', 'Numbers that asked to stop receiving WhatsApp messages from the business.'),
            'moderation/content_takedowns.csv' => $of('content_takedowns', 'Files of the business that were blocked after a copyright notice or court order.', ['except' => ['blocked_by', 'restored_by', 'asset_status_before']]),
            'whatsapp/conversations.csv' => $of('whatsapp_conversations', 'Chats.'),
            'whatsapp/messages.csv' => $of('whatsapp_messages', 'Chat messages (text only; photos, audio and documents are not included).', [
                'except' => ['provider_payload', 'media_id', 'media_url'],
            ]),
            'whatsapp/human_takeovers.csv' => $of('whatsapp_human_takeovers', 'Chat hand-overs to a person.'),
            'whatsapp/templates.csv' => $of('whatsapp_templates', 'Message templates.'),
            'whatsapp/automation_rules.csv' => $of('whatsapp_automation_rules', 'Auto-reply rules.'),
            'whatsapp/bulk_campaigns.csv' => $of('msgking_bulk_campaigns', 'Bulk message campaigns.'),
            'whatsapp/bulk_recipients.csv' => $child('msgking_bulk_recipients', 'Recipients of bulk messages.', 'campaign_id', 'msgking_bulk_campaigns', ['except' => ['provider_response']]),

            // ---- Marketing, ads and connections --------------------------------------------
            'marketing/ad_accounts.csv' => $of('ad_accounts', 'Connected ad accounts.', ['except' => ['metadata']]),
            'marketing/ad_campaigns.csv' => $of('ad_campaigns', 'Ad campaigns.'),
            'marketing/ad_sets.csv' => $child('ad_sets', 'Ad sets.', 'campaign_id', 'ad_campaigns'),
            'marketing/ads.csv' => $of('ads', 'Ads.'),
            'marketing/ad_creatives.csv' => $of('ad_creatives', 'Ad creatives.'),
            'marketing/ad_insights_daily.csv' => $of('ad_insights_daily', 'Daily ad statistics.'),
            'marketing/ad_lead_forms.csv' => $of('ad_lead_forms', 'Meta lead forms.'),
            'marketing/social_accounts.csv' => $of('social_accounts', 'Connected social accounts (no access keys).', [
                'only' => ['id', 'public_id', 'provider', 'provider_account_id', 'account_name', 'account_type', 'status', 'connected_at', 'last_synced_at', 'created_at'],
            ]),
            'marketing/google_imports.csv' => $of('google_sync_sources', 'Google import schedules and last sync times.', [
                'only' => ['public_id', 'enabled', 'synced_at', 'created_at'],
            ]),
            'marketing/connected_apps.csv' => $of('integration_connections', 'Other connected apps (no access keys).', [
                'only' => ['id', 'public_id', 'provider', 'connection_name', 'status', 'connected_at', 'last_synced_at', 'created_at'],
            ]),
            'marketing/webhook_endpoints.csv' => $of('webhook_endpoints', 'Outgoing webhook addresses (no secrets).', [
                'only' => ['id', 'name', 'url', 'events', 'is_active', 'last_success_at', 'last_failure_at', 'failure_count', 'created_at'],
            ]),
            'marketing/youtube_connections.csv' => $of('youtube_connections', 'Connected YouTube channels (no access keys).', [
                'only' => ['id', 'channel_id', 'channel_title', 'status', 'created_at', 'updated_at'],
            ]),
            'marketing/youtube_posts.csv' => $of('youtube_posts', 'YouTube uploads.'),
            'marketing/linkedin_connections.csv' => $of('linkedin_connections', 'Connected LinkedIn accounts (no access keys).', [
                'only' => ['id', 'public_id', 'name', 'status', 'scopes', 'expires_at', 'created_at', 'updated_at'], 'lookup' => $person('user_id'),
            ]),
            'marketing/linkedin_destinations.csv' => $of('linkedin_destinations', 'LinkedIn profiles and company pages the business can post to.', [
                'only' => ['id', 'public_id', 'type', 'urn', 'name', 'role', 'is_active', 'created_at'],
            ]),
            'marketing/linkedin_posts.csv' => $of('linkedin_posts', 'LinkedIn drafts, scheduled and published posts.', [
                'except' => ['approved_hash', 'idempotency_key', 'metadata'], 'lookup' => $person('created_by'),
            ]),
            'marketing/linkedin_media.csv' => $of('linkedin_media', 'Files attached to LinkedIn posts (the files themselves are not included).', [
                'only' => ['id', 'public_id', 'post_id', 'kind', 'original_name', 'mime', 'size_bytes', 'alt_text', 'linkedin_urn', 'upload_status', 'created_at'],
            ]),
            'marketing/linkedin_schedules.csv' => $of('linkedin_schedules', 'Recurring LinkedIn posting schedules.'),
            'marketing/linkedin_publish_attempts.csv' => $child('linkedin_publish_attempts', 'Every LinkedIn publishing attempt and its result.', 'post_id', 'linkedin_posts'),
            'marketing/linkedin_analytics.csv' => $of('linkedin_analytics_snapshots', 'Engagement numbers LinkedIn returned for the posts.'),
            'marketing/linkedin_settings.csv' => $of('linkedin_settings', 'LinkedIn automation settings.'),
            'marketing/instagram_threads_accounts.csv' => $of('social_connections', 'Connected Instagram and Threads accounts (no access keys).', [
                'only' => ['id', 'public_id', 'provider', 'provider_user_id', 'username', 'name', 'account_type', 'followers_count', 'media_count', 'status', 'scopes', 'expires_at', 'last_synced_at', 'created_at'], 'lookup' => $person('user_id'),
            ]),
            'marketing/instagram_threads_posts.csv' => $of('social_posts', 'Instagram and Threads drafts, scheduled and published posts.', [
                'except' => ['approved_hash', 'idempotency_key', 'metadata'], 'lookup' => $person('created_by'),
            ]),
            'marketing/instagram_threads_post_accounts.csv' => $of('social_post_destinations', 'Accounts each post was sent to, with the result and the link.', [
                'except' => ['container_id', 'child_container_ids', 'metadata'],
            ]),
            'marketing/instagram_threads_media.csv' => $of('social_media', 'Files attached to Instagram and Threads posts (the files themselves are not included).', [
                'only' => ['id', 'public_id', 'post_id', 'kind', 'role', 'original_name', 'mime', 'size_bytes', 'width', 'height', 'duration_seconds', 'created_at'],
            ]),
            'marketing/instagram_threads_publish_attempts.csv' => $child('social_publish_attempts', 'Every Instagram and Threads publishing attempt and its result.', 'destination_id', 'social_post_destinations', [
                'except' => ['response'],
            ]),
            'marketing/instagram_chats.csv' => $of('social_conversations', 'Instagram direct message chats.', ['lookup' => $person('assigned_to')]),
            'marketing/instagram_messages.csv' => $of('social_messages', 'Instagram direct messages.'),
            'marketing/instagram_chat_notes.csv' => $child('social_conversation_notes', 'Team notes on Instagram chats.', 'conversation_id', 'social_conversations'),
            'marketing/instagram_threads_comments.csv' => $of('social_comments', 'Instagram comments and Threads replies and mentions.'),
            'marketing/instagram_threads_rules.csv' => $of('social_automation_rules', 'Instagram and Threads keyword rules.'),
            'marketing/instagram_threads_settings.csv' => $of('social_settings', 'Instagram and Threads automation settings.'),
            'marketing/instagram_threads_analytics.csv' => $of('social_analytics_snapshots', 'Numbers Instagram and Threads returned for the accounts and posts.'),
            'marketing/instagram_threads_activity.csv' => $of('social_audit_logs', 'Instagram and Threads activity log (connects, posts, replies).', ['lookup' => $person('user_id')]),
            'marketing/voice_campaigns.csv' => $of('obd_campaigns', 'Voice call campaigns.'),
            'marketing/voice_templates.csv' => $of('obd_templates', 'Voice recordings (the audio files are not included).'),
            'marketing/voice_batches.csv' => $child('obd_batches', 'Voice call batches.', 'campaign_id', 'obd_campaigns'),
            'marketing/voice_recipients.csv' => $child('obd_recipients', 'Numbers called in voice campaigns.', 'campaign_id', 'obd_campaigns'),
            'marketing/voice_do_not_call.csv' => $of('obd_do_not_call', 'Numbers that asked not to be called by voice campaigns.'),

            // ---- AI, training and content --------------------------------------------------
            'ai/settings.csv' => $of('business_ai_settings', 'AI settings and instructions.'),
            'ai/usage.csv' => $of('ai_generations', 'AI usage records.', ['except' => ['request_metadata', 'response_metadata']]),
            'ai/content_projects.csv' => $of('content_projects', 'Content projects.'),
            'ai/content_prompts.csv' => $child('content_prompts', 'Prompts written for content.', 'content_project_id', 'content_projects'),
            'ai/generated_assets.csv' => $of('generated_assets', 'Generated images and videos (the list; the media files are not included).'),
            'ai/knowledge_sources.csv' => $of('knowledge_sources', 'Uploaded knowledge files (the list; the files are not included).', ['except' => ['file_path', 'checksum']]),
            'ai/knowledge_documents.csv' => $of('knowledge_documents', 'Text of the knowledge documents.', ['except' => ['normalized_content']]),
            'ai/training_sessions.csv' => $of('business_training_sessions', 'AI training sessions.'),
            'ai/training_answers.csv' => $child('business_training_answers', 'AI training answers.', 'training_session_id', 'business_training_sessions'),
            'ai/training_answer_history.csv' => $of('business_training_answer_audits', 'History of edited training answers.'),
            'ai/training_questions.csv' => $of('training_questions', 'Training questions made for this business.'),
            'ai/questions_and_answers.csv' => $of('business_qa_entries', 'Business questions and answers.'),
            'ai/website_scans.csv' => $of('website_scrape_jobs', 'Website scans.', ['except' => ['raw_response']]),
            'ai/website_scan_results.csv' => $of('website_scrape_results', 'What was read from the business website.'),

            // ---- Billing -------------------------------------------------------------------
            'billing/orders.csv' => $of('orders', 'Orders.'),
            'billing/payments.csv' => $of('payments', 'Payments (without the raw payment gateway data).', ['except' => ['provider_payload']]),
            'billing/invoices.csv' => $of('invoices', 'Invoices (the list; download the PDFs from the app).', ['except' => ['file_path']]),
            'billing/subscriptions.csv' => $of('subscriptions', 'Subscriptions.'),
            'billing/subscription_changes.csv' => $child('subscription_changes', 'Plan changes.', 'subscription_id', 'subscriptions'),
            'billing/credit_wallet.csv' => $of('credit_wallets', 'Credit balance.'),
            'billing/account_limit_reviews.csv' => $of('account_limit_reviews', 'Package limit reviews (Monthly Bundle).'),
            'billing/credit_transactions.csv' => $of('credit_transactions', 'Credit history.'),
            'billing/credit_reservations.csv' => $of('credit_reservations', 'Credits held for running work.'),
            'billing/coupon_uses.csv' => $of('coupon_uses', 'Coupons used.'),
            'billing/brand_ambassador_subscriptions.csv' => $of('brand_ambassador_subscriptions', 'Brand ambassador subscriptions.'),

            // ---- Support -------------------------------------------------------------------
            'support/tickets.csv' => $of('support_tickets', 'Support tickets of the business.', ['except' => ['assigned_to']]),
            'support/ticket_messages.csv' => $child('support_ticket_messages', 'Support ticket messages (internal notes of the support team are not included).', 'ticket_id', 'support_tickets', [
                'where' => ['is_internal' => false], 'except' => ['is_internal'],
            ]),
            'support/training_bookings.csv' => $of('training_requests', 'Training calls booked for the business.', ['except' => ['scheduled_job_id']]),
        ];
    }

    /**
     * Tables that hold account data but are NOT exported, with the reason.
     * (Master lists and framework tables are in ErasureMap::platform().)
     *
     * @return array<string, string>
     */
    public static function excluded(): array
    {
        $secret = 'Holds only login secrets or access keys.';
        $raw = 'Raw provider traffic: very large, repeats what is already exported in readable form, and can carry provider keys.';
        $internal = 'Internal working data of the app with nothing a person can use.';

        return [
            'personal_access_tokens' => $secret,
            'api_refresh_tokens' => $secret,
            'otp_requests' => $secret,
            'social_oauth_states' => $secret,
            'google_calendar_connections' => $secret,
            'ai_provider_credentials' => $secret,
            'msgking_integrations' => $secret,
            'api_idempotency_keys' => 'Saved copies of API answers; internal and may hold keys.',

            'whatsapp_webhook_events' => $raw.' The chats themselves are in whatsapp/messages.csv.',
            'msgking_webhook_events' => $raw,
            'ad_lead_events' => $raw.' The leads made from them are in leads/leads.csv.',
            'social_webhook_events' => $raw.' The messages and comments are in marketing/instagram_messages.csv and marketing/instagram_threads_comments.csv.',
            'webhook_deliveries' => $raw,
            'meta_operations' => $raw,
            'obd_dlr_events' => $raw.' The call results are in marketing/voice_recipients.csv.',
            'ai_generation_audits' => 'Full AI requests and answers: very large; the usage record is in ai/usage.csv.',
            'ai_generation_contents' => 'Stored AI prompts and answers: very large; the usage record is in ai/usage.csv.',
            'knowledge_chunks' => 'Search pieces cut from the knowledge documents, which are exported in full.',
            'lead_import_rows' => 'Raw copies of imported rows; the leads made from them are exported.',

            'scheduled_jobs' => $internal,
            'whatsapp_conversation_reads' => $internal,
            'employee_invitation_branch' => $internal,
            'registration_customer_sources' => $internal,
            'registration_tool_usages' => $internal,
            'branch_user' => 'Access set-up (which staff member may see which branch).',
            'permission_role' => 'Access set-up of roles.',
            'user_permission_overrides' => 'Access set-up of single staff members.',
            'business_role_permission_overrides' => 'Access set-up of roles.',
            'support_ticket_attachments' => 'Uploaded files are not part of the ZIP; the ticket text is.',
            'brand_ambassadors' => 'Platform catalogue; the subscription of the business is in billing.',
        ];
    }
}
