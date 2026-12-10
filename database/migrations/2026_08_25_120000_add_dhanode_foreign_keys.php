<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('preferred_language_id', 'fk_users_preferred_language_id')->references('id')->on('languages')->nullOnDelete();
        });

        Schema::table('otp_requests', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_otp_requests_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('user_sessions', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_user_sessions_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('user_devices', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_user_devices_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_registration_profiles_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->foreign('current_role_id', 'fk_registration_profiles_current_role_id')->references('id')->on('company_roles')->nullOnDelete();
        });

        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->foreign('heard_from_id', 'fk_registration_profiles_heard_from_id')->references('id')->on('acquisition_sources')->nullOnDelete();
        });

        Schema::table('registration_customer_sources', function (Blueprint $table) {
            $table->foreign('registration_profile_id', 'fk_registration_customer_sources_registration_profile_id')->references('id')->on('registration_profiles')->cascadeOnDelete();
        });

        Schema::table('registration_customer_sources', function (Blueprint $table) {
            $table->foreign('customer_source_id', 'fk_registration_customer_sources_customer_source_id')->references('id')->on('customer_sources')->cascadeOnDelete();
        });

        Schema::table('registration_tool_usages', function (Blueprint $table) {
            $table->foreign('registration_profile_id', 'fk_registration_tool_usages_registration_profile_id')->references('id')->on('registration_profiles')->cascadeOnDelete();
        });

        Schema::table('registration_tool_usages', function (Blueprint $table) {
            $table->foreign('tool_id', 'fk_registration_tool_usages_tool_id')->references('id')->on('dhanode_tools')->cascadeOnDelete();
        });

        Schema::table('referral_codes', function (Blueprint $table) {
            $table->foreign('owner_user_id', 'fk_referral_codes_owner_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('referral_uses', function (Blueprint $table) {
            $table->foreign('referral_code_id', 'fk_referral_uses_referral_code_id')->references('id')->on('referral_codes')->restrictOnDelete();
        });

        Schema::table('referral_uses', function (Blueprint $table) {
            $table->foreign('referred_user_id', 'fk_referral_uses_referred_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('referral_uses', function (Blueprint $table) {
            $table->foreign('reward_credit_transaction_id', 'fk_referral_uses_reward_credit_transaction_id')->references('id')->on('credit_transactions')->nullOnDelete();
        });

        Schema::table('states', function (Blueprint $table) {
            $table->foreign('country_id', 'fk_states_country_id')->references('id')->on('countries')->restrictOnDelete();
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->foreign('state_id', 'fk_cities_state_id')->references('id')->on('states')->restrictOnDelete();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreign('owner_user_id', 'fk_businesses_owner_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreign('category_id', 'fk_businesses_category_id')->references('id')->on('business_categories')->restrictOnDelete();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreign('default_language_id', 'fk_businesses_default_language_id')->references('id')->on('languages')->restrictOnDelete();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_businesses_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('business_user', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_user_business_id')->references('id')->on('businesses')->cascadeOnDelete();
        });

        Schema::table('business_user', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_business_user_user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('business_user', function (Blueprint $table) {
            $table->foreign('role_id', 'fk_business_user_role_id')->references('id')->on('roles')->cascadeOnDelete();
        });

        Schema::table('business_user', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_business_user_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('business_addresses', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_addresses_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('business_addresses', function (Blueprint $table) {
            $table->foreign('city_id', 'fk_business_addresses_city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('business_addresses', function (Blueprint $table) {
            $table->foreign('state_id', 'fk_business_addresses_state_id')->references('id')->on('states')->nullOnDelete();
        });

        Schema::table('business_addresses', function (Blueprint $table) {
            $table->foreign('country_id', 'fk_business_addresses_country_id')->references('id')->on('countries')->restrictOnDelete();
        });

        Schema::table('business_social_links', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_social_links_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('business_working_hours', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_working_hours_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('business_settings', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_settings_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_branches_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->foreign('manager_user_id', 'fk_branches_manager_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_branches_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_branch_addresses_branch_id')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->foreign('city_id', 'fk_branch_addresses_city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->foreign('state_id', 'fk_branch_addresses_state_id')->references('id')->on('states')->nullOnDelete();
        });

        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->foreign('country_id', 'fk_branch_addresses_country_id')->references('id')->on('countries')->restrictOnDelete();
        });

        Schema::table('branch_working_hours', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_branch_working_hours_branch_id')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('branch_user', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_branch_user_branch_id')->references('id')->on('branches')->cascadeOnDelete();
        });

        Schema::table('branch_user', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_branch_user_user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('branch_user', function (Blueprint $table) {
            $table->foreign('business_user_id', 'fk_branch_user_business_user_id')->references('id')->on('business_user')->cascadeOnDelete();
        });

        Schema::table('branch_user', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_branch_user_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('website_scrape_jobs', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_website_scrape_jobs_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('website_scrape_jobs', function (Blueprint $table) {
            $table->foreign('requested_by', 'fk_website_scrape_jobs_requested_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->foreign('scrape_job_id', 'fk_website_scrape_results_scrape_job_id')->references('id')->on('website_scrape_jobs')->restrictOnDelete();
        });

        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_website_scrape_results_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->foreign('approved_by', 'fk_website_scrape_results_approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_roles_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('permission_role', function (Blueprint $table) {
            $table->foreign('role_id', 'fk_permission_role_role_id')->references('id')->on('roles')->cascadeOnDelete();
        });

        Schema::table('permission_role', function (Blueprint $table) {
            $table->foreign('permission_id', 'fk_permission_role_permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_user_permission_overrides_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_user_permission_overrides_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->foreign('permission_id', 'fk_user_permission_overrides_permission_id')->references('id')->on('permissions')->restrictOnDelete();
        });

        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_user_permission_overrides_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_user_permission_overrides_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_profiles_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_employee_profiles_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->foreign('department_id', 'fk_employee_profiles_department_id')->references('id')->on('departments')->nullOnDelete();
        });

        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->foreign('reporting_manager_id', 'fk_employee_profiles_reporting_manager_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_departments_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_departments_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('manager_user_id', 'fk_departments_manager_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('employee_availability', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_availability_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_availability', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_employee_availability_branch_id')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('employee_availability', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_employee_availability_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_availability', function (Blueprint $table) {
            $table->foreign('updated_by', 'fk_employee_availability_updated_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_schedules_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_employee_schedules_branch_id')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_employee_schedules_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_performance_daily_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_employee_performance_daily_branch_id')->references('id')->on('branches')->restrictOnDelete();
        });

        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_employee_performance_daily_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_ratings_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->foreign('employee_user_id', 'fk_employee_ratings_employee_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->foreign('rated_by_user_id', 'fk_employee_ratings_rated_by_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_employee_ratings_customer_id')->references('id')->on('customers')->nullOnDelete();
        });

        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_employee_ratings_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_employee_invitations_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->foreign('role_id', 'fk_employee_invitations_role_id')->references('id')->on('roles')->restrictOnDelete();
        });

        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->foreign('invited_by', 'fk_employee_invitations_invited_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_sources', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_sources_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('lead_statuses', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_statuses_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_pipelines_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_pipelines_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_pipeline_stages', function (Blueprint $table) {
            $table->foreign('pipeline_id', 'fk_lead_pipeline_stages_pipeline_id')->references('id')->on('lead_pipelines')->restrictOnDelete();
        });

        Schema::table('lead_pipeline_stages', function (Blueprint $table) {
            $table->foreign('lead_status_id', 'fk_lead_pipeline_stages_lead_status_id')->references('id')->on('lead_statuses')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_leads_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_leads_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('pipeline_id', 'fk_leads_pipeline_id')->references('id')->on('lead_pipelines')->restrictOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('stage_id', 'fk_leads_stage_id')->references('id')->on('lead_pipeline_stages')->restrictOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('status_id', 'fk_leads_status_id')->references('id')->on('lead_statuses')->restrictOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('source_id', 'fk_leads_source_id')->references('id')->on('lead_sources')->restrictOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_leads_customer_id')->references('id')->on('customers')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('assigned_to', 'fk_leads_assigned_to')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_leads_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('campaign_id', 'fk_leads_campaign_id')->references('id')->on('ad_campaigns')->nullOnDelete();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->foreign('lost_reason_id', 'fk_leads_lost_reason_id')->references('id')->on('lead_lost_reasons')->nullOnDelete();
        });

        Schema::table('lead_custom_fields', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_custom_fields_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_custom_field_values', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_custom_field_values_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('lead_custom_field_values', function (Blueprint $table) {
            $table->foreign('custom_field_id', 'fk_lead_custom_field_values_custom_field_id')->references('id')->on('lead_custom_fields')->restrictOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_assignments_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_assignments_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_assignments_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('assigned_from', 'fk_lead_assignments_assigned_from')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('assigned_to', 'fk_lead_assignments_assigned_to')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->foreign('assigned_by', 'fk_lead_assignments_assigned_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('lead_assignment_rules', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_assignment_rules_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_assignment_rules', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_assignment_rules_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_activities', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_activities_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_activities', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_activities_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_activities', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_activities_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('lead_activities', function (Blueprint $table) {
            $table->foreign('actor_user_id', 'fk_lead_activities_actor_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_remarks_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_remarks_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_lead_remarks_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_followups', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_followups_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_followups', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_followups_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_followups', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_followups_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('lead_followups', function (Blueprint $table) {
            $table->foreign('assigned_to', 'fk_lead_followups_assigned_to')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_followups', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_lead_followups_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_tags', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_tags_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_tag', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_tag_lead_id')->references('id')->on('leads')->cascadeOnDelete();
        });

        Schema::table('lead_tag', function (Blueprint $table) {
            $table->foreign('tag_id', 'fk_lead_tag_tag_id')->references('id')->on('lead_tags')->cascadeOnDelete();
        });

        Schema::table('lead_lost_reasons', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_lost_reasons_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('lead_imports', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_lead_imports_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('lead_imports', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_lead_imports_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('lead_imports', function (Blueprint $table) {
            $table->foreign('uploaded_by', 'fk_lead_imports_uploaded_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->foreign('lead_import_id', 'fk_lead_import_rows_lead_import_id')->references('id')->on('lead_imports')->restrictOnDelete();
        });

        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_lead_import_rows_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_customers_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('primary_branch_id', 'fk_customers_primary_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('preferred_language_id', 'fk_customers_preferred_language_id')->references('id')->on('languages')->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('city_id', 'fk_customers_city_id')->references('id')->on('cities')->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreign('source_id', 'fk_customers_source_id')->references('id')->on('lead_sources')->nullOnDelete();
        });

        Schema::table('customer_special_dates', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_customer_special_dates_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('customer_preferences', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_customer_preferences_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('customer_consents', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_customer_consents_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('customer_consents', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_customer_consents_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('customer_services', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_customer_services_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('customer_services', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_customer_services_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('customer_services', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_customer_services_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('customer_services', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_customer_services_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('customer_services', function (Blueprint $table) {
            $table->foreign('assigned_employee_id', 'fk_customer_services_assigned_employee_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_accounts_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_whatsapp_accounts_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->foreign('connected_by', 'fk_whatsapp_accounts_connected_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_contacts_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->foreign('whatsapp_account_id', 'fk_whatsapp_contacts_whatsapp_account_id')->references('id')->on('whatsapp_accounts')->restrictOnDelete();
        });

        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_whatsapp_contacts_customer_id')->references('id')->on('customers')->nullOnDelete();
        });

        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_whatsapp_contacts_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_conversations_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_whatsapp_conversations_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('whatsapp_account_id', 'fk_whatsapp_conversations_whatsapp_account_id')->references('id')->on('whatsapp_accounts')->restrictOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('whatsapp_contact_id', 'fk_whatsapp_conversations_whatsapp_contact_id')->references('id')->on('whatsapp_contacts')->restrictOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_whatsapp_conversations_customer_id')->references('id')->on('customers')->nullOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_whatsapp_conversations_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->foreign('assigned_to', 'fk_whatsapp_conversations_assigned_to')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_messages_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('conversation_id', 'fk_whatsapp_messages_conversation_id')->references('id')->on('whatsapp_conversations')->restrictOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('whatsapp_account_id', 'fk_whatsapp_messages_whatsapp_account_id')->references('id')->on('whatsapp_accounts')->restrictOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('sender_user_id', 'fk_whatsapp_messages_sender_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('ai_generation_id', 'fk_whatsapp_messages_ai_generation_id')->references('id')->on('ai_generations')->nullOnDelete();
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreign('credit_transaction_id', 'fk_whatsapp_messages_credit_transaction_id')->references('id')->on('credit_transactions')->nullOnDelete();
        });

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_templates_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->foreign('whatsapp_account_id', 'fk_whatsapp_templates_whatsapp_account_id')->references('id')->on('whatsapp_accounts')->restrictOnDelete();
        });

        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_automation_rules_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_whatsapp_automation_rules_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_whatsapp_automation_rules_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_whatsapp_human_takeovers_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->foreign('conversation_id', 'fk_whatsapp_human_takeovers_conversation_id')->references('id')->on('whatsapp_conversations')->restrictOnDelete();
        });

        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->foreign('requested_by_user_id', 'fk_whatsapp_human_takeovers_requested_by_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->foreign('assigned_to', 'fk_whatsapp_human_takeovers_assigned_to')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('ai_models', function (Blueprint $table) {
            $table->foreign('provider_id', 'fk_ai_models_provider_id')->references('id')->on('ai_providers')->restrictOnDelete();
        });

        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ai_provider_credentials_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->foreign('provider_id', 'fk_ai_provider_credentials_provider_id')->references('id')->on('ai_providers')->restrictOnDelete();
        });

        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_ai_provider_credentials_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_ai_settings_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_business_ai_settings_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('chat_model_id', 'fk_business_ai_settings_chat_model_id')->references('id')->on('ai_models')->restrictOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('embedding_model_id', 'fk_business_ai_settings_embedding_model_id')->references('id')->on('ai_models')->restrictOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('image_model_id', 'fk_business_ai_settings_image_model_id')->references('id')->on('ai_models')->nullOnDelete();
        });

        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->foreign('video_model_id', 'fk_business_ai_settings_video_model_id')->references('id')->on('ai_models')->nullOnDelete();
        });

        Schema::table('training_categories', function (Blueprint $table) {
            $table->foreign('business_category_id', 'fk_training_categories_business_category_id')->references('id')->on('business_categories')->nullOnDelete();
        });

        Schema::table('training_questions', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_training_questions_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('training_questions', function (Blueprint $table) {
            $table->foreign('business_category_id', 'fk_training_questions_business_category_id')->references('id')->on('business_categories')->nullOnDelete();
        });

        Schema::table('training_questions', function (Blueprint $table) {
            $table->foreign('training_category_id', 'fk_training_questions_training_category_id')->references('id')->on('training_categories')->restrictOnDelete();
        });

        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_business_training_sessions_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_business_training_sessions_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->foreign('selected_model_id', 'fk_business_training_sessions_selected_model_id')->references('id')->on('ai_models')->nullOnDelete();
        });

        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->foreign('started_by', 'fk_business_training_sessions_started_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->foreign('training_session_id', 'fk_business_training_answers_training_session_id')->references('id')->on('business_training_sessions')->restrictOnDelete();
        });

        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->foreign('question_id', 'fk_business_training_answers_question_id')->references('id')->on('training_questions')->restrictOnDelete();
        });

        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->foreign('answered_by', 'fk_business_training_answers_answered_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->foreign('approved_by', 'fk_business_training_answers_approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_knowledge_sources_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_knowledge_sources_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->foreign('uploaded_by', 'fk_knowledge_sources_uploaded_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->foreign('knowledge_source_id', 'fk_knowledge_documents_knowledge_source_id')->references('id')->on('knowledge_sources')->restrictOnDelete();
        });

        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_knowledge_documents_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_knowledge_documents_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->foreign('approved_by', 'fk_knowledge_documents_approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->foreign('knowledge_document_id', 'fk_knowledge_chunks_knowledge_document_id')->references('id')->on('knowledge_documents')->restrictOnDelete();
        });

        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_knowledge_chunks_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_knowledge_chunks_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->foreign('embedding_model_id', 'fk_knowledge_chunks_embedding_model_id')->references('id')->on('ai_models')->restrictOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ai_generations_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_ai_generations_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_ai_generations_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('conversation_id', 'fk_ai_generations_conversation_id')->references('id')->on('whatsapp_conversations')->nullOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_ai_generations_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('provider_id', 'fk_ai_generations_provider_id')->references('id')->on('ai_providers')->restrictOnDelete();
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            $table->foreign('model_id', 'fk_ai_generations_model_id')->references('id')->on('ai_models')->restrictOnDelete();
        });

        Schema::table('ai_generation_contents', function (Blueprint $table) {
            $table->foreign('ai_generation_id', 'fk_ai_generation_contents_ai_generation_id')->references('id')->on('ai_generations')->restrictOnDelete();
        });

        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ai_lead_analyses_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_ai_lead_analyses_lead_id')->references('id')->on('leads')->restrictOnDelete();
        });

        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->foreign('conversation_id', 'fk_ai_lead_analyses_conversation_id')->references('id')->on('whatsapp_conversations')->nullOnDelete();
        });

        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->foreign('ai_generation_id', 'fk_ai_lead_analyses_ai_generation_id')->references('id')->on('ai_generations')->restrictOnDelete();
        });

        Schema::table('feedback_forms', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_feedback_forms_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('feedback_forms', function (Blueprint $table) {
            $table->foreign('whatsapp_template_id', 'fk_feedback_forms_whatsapp_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_feedback_requests_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_feedback_requests_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_feedback_requests_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_feedback_requests_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('customer_service_id', 'fk_feedback_requests_customer_service_id')->references('id')->on('customer_services')->nullOnDelete();
        });

        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->foreign('feedback_form_id', 'fk_feedback_requests_feedback_form_id')->references('id')->on('feedback_forms')->restrictOnDelete();
        });

        Schema::table('feedback_responses', function (Blueprint $table) {
            $table->foreign('feedback_request_id', 'fk_feedback_responses_feedback_request_id')->references('id')->on('feedback_requests')->restrictOnDelete();
        });

        Schema::table('reengagement_scores', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_reengagement_scores_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('reengagement_scores', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_reengagement_scores_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_reengagement_campaigns_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_reengagement_campaigns_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->foreign('whatsapp_template_id', 'fk_reengagement_campaigns_whatsapp_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
        });

        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_reengagement_campaigns_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('reengagement_campaign_customers', function (Blueprint $table) {
            $table->foreign('campaign_id', 'fk_reengagement_campaign_customers_campaign_id')->references('id')->on('ad_campaigns')->cascadeOnDelete();
        });

        Schema::table('reengagement_campaign_customers', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_reengagement_campaign_customers_customer_id')->references('id')->on('customers')->cascadeOnDelete();
        });

        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_greeting_automations_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_greeting_automations_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->foreign('whatsapp_template_id', 'fk_greeting_automations_whatsapp_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
        });

        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_scheduled_customer_messages_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_scheduled_customer_messages_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->foreign('customer_id', 'fk_scheduled_customer_messages_customer_id')->references('id')->on('customers')->restrictOnDelete();
        });

        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->foreign('template_id', 'fk_scheduled_customer_messages_template_id')->references('id')->on('whatsapp_templates')->nullOnDelete();
        });

        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->foreign('credit_transaction_id', 'fk_scheduled_customer_messages_credit_transaction_id')->references('id')->on('credit_transactions')->nullOnDelete();
        });

        Schema::table('content_projects', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_content_projects_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('content_projects', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_content_projects_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('content_projects', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_content_projects_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('content_prompts', function (Blueprint $table) {
            $table->foreign('content_project_id', 'fk_content_prompts_content_project_id')->references('id')->on('content_projects')->restrictOnDelete();
        });

        Schema::table('content_prompts', function (Blueprint $table) {
            $table->foreign('ai_generation_id', 'fk_content_prompts_ai_generation_id')->references('id')->on('ai_generations')->nullOnDelete();
        });

        Schema::table('content_prompts', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_content_prompts_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_generated_assets_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('content_project_id', 'fk_generated_assets_content_project_id')->references('id')->on('content_projects')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('content_prompt_id', 'fk_generated_assets_content_prompt_id')->references('id')->on('content_prompts')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('provider_id', 'fk_generated_assets_provider_id')->references('id')->on('ai_providers')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('model_id', 'fk_generated_assets_model_id')->references('id')->on('ai_models')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('ai_generation_id', 'fk_generated_assets_ai_generation_id')->references('id')->on('ai_generations')->restrictOnDelete();
        });

        Schema::table('generated_assets', function (Blueprint $table) {
            $table->foreign('credit_transaction_id', 'fk_generated_assets_credit_transaction_id')->references('id')->on('credit_transactions')->nullOnDelete();
        });

        Schema::table('brand_kits', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_brand_kits_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('social_accounts', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_social_accounts_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('social_accounts', function (Blueprint $table) {
            $table->foreign('connected_by', 'fk_social_accounts_connected_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('ad_accounts', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_accounts_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ad_accounts', function (Blueprint $table) {
            $table->foreign('social_account_id', 'fk_ad_accounts_social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });

        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_campaigns_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_ad_campaigns_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->foreign('ad_account_id', 'fk_ad_campaigns_ad_account_id')->references('id')->on('ad_accounts')->restrictOnDelete();
        });

        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_ad_campaigns_created_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('ad_sets', function (Blueprint $table) {
            $table->foreign('campaign_id', 'fk_ad_sets_campaign_id')->references('id')->on('ad_campaigns')->restrictOnDelete();
        });

        Schema::table('ads', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ads_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ads', function (Blueprint $table) {
            $table->foreign('campaign_id', 'fk_ads_campaign_id')->references('id')->on('ad_campaigns')->restrictOnDelete();
        });

        Schema::table('ads', function (Blueprint $table) {
            $table->foreign('ad_set_id', 'fk_ads_ad_set_id')->references('id')->on('ad_sets')->restrictOnDelete();
        });

        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_creatives_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->foreign('generated_asset_id', 'fk_ad_creatives_generated_asset_id')->references('id')->on('generated_assets')->nullOnDelete();
        });

        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->foreign('brand_kit_id', 'fk_ad_creatives_brand_kit_id')->references('id')->on('brand_kits')->nullOnDelete();
        });

        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_lead_forms_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->foreign('social_account_id', 'fk_ad_lead_forms_social_account_id')->references('id')->on('social_accounts')->restrictOnDelete();
        });

        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_ad_lead_forms_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->foreign('pipeline_id', 'fk_ad_lead_forms_pipeline_id')->references('id')->on('lead_pipelines')->nullOnDelete();
        });

        Schema::table('ad_lead_events', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_lead_events_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('ad_lead_events', function (Blueprint $table) {
            $table->foreign('lead_id', 'fk_ad_lead_events_lead_id')->references('id')->on('leads')->nullOnDelete();
        });

        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_ad_insights_daily_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->foreign('campaign_id', 'fk_ad_insights_daily_campaign_id')->references('id')->on('ad_campaigns')->nullOnDelete();
        });

        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->foreign('ad_set_id', 'fk_ad_insights_daily_ad_set_id')->references('id')->on('ad_sets')->nullOnDelete();
        });

        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->foreign('ad_id', 'fk_ad_insights_daily_ad_id')->references('id')->on('ads')->nullOnDelete();
        });

        Schema::table('plan_features', function (Blueprint $table) {
            $table->foreign('plan_id', 'fk_plan_features_plan_id')->references('id')->on('plans')->cascadeOnDelete();
        });

        Schema::table('plan_features', function (Blueprint $table) {
            $table->foreign('feature_id', 'fk_plan_features_feature_id')->references('id')->on('features')->cascadeOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_subscriptions_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreign('plan_id', 'fk_subscriptions_plan_id')->references('id')->on('plans')->restrictOnDelete();
        });

        Schema::table('subscription_changes', function (Blueprint $table) {
            $table->foreign('subscription_id', 'fk_subscription_changes_subscription_id')->references('id')->on('subscriptions')->restrictOnDelete();
        });

        Schema::table('subscription_changes', function (Blueprint $table) {
            $table->foreign('requested_by', 'fk_subscription_changes_requested_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('credit_wallets', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_credit_wallets_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_credit_transactions_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->foreign('created_by', 'fk_credit_transactions_created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('credit_reservations', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_credit_reservations_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('credit_rate_cards', function (Blueprint $table) {
            $table->foreign('provider_id', 'fk_credit_rate_cards_provider_id')->references('id')->on('ai_providers')->nullOnDelete();
        });

        Schema::table('credit_rate_cards', function (Blueprint $table) {
            $table->foreign('model_id', 'fk_credit_rate_cards_model_id')->references('id')->on('ai_models')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_orders_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_orders_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('plan_id', 'fk_orders_plan_id')->references('id')->on('plans')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('coupon_id', 'fk_orders_coupon_id')->references('id')->on('coupons')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_payments_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('order_id', 'fk_payments_order_id')->references('id')->on('orders')->restrictOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_invoices_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreign('order_id', 'fk_invoices_order_id')->references('id')->on('orders')->restrictOnDelete();
        });

        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->foreign('coupon_id', 'fk_coupon_uses_coupon_id')->references('id')->on('coupons')->cascadeOnDelete();
        });

        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_coupon_uses_business_id')->references('id')->on('businesses')->cascadeOnDelete();
        });

        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->foreign('order_id', 'fk_coupon_uses_order_id')->references('id')->on('orders')->cascadeOnDelete();
        });

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_notification_preferences_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_notification_preferences_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_support_tickets_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_support_tickets_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_audit_logs_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_audit_logs_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_audit_logs_user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('webhook_endpoints', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_webhook_endpoints_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('webhook_deliveries', function (Blueprint $table) {
            $table->foreign('webhook_endpoint_id', 'fk_webhook_deliveries_webhook_endpoint_id')->references('id')->on('webhook_endpoints')->restrictOnDelete();
        });

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_integration_connections_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->foreign('branch_id', 'fk_integration_connections_branch_id')->references('id')->on('branches')->nullOnDelete();
        });

        Schema::table('integration_connections', function (Blueprint $table) {
            $table->foreign('connected_by', 'fk_integration_connections_connected_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('scheduled_jobs', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_scheduled_jobs_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('data_exports', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_data_exports_business_id')->references('id')->on('businesses')->restrictOnDelete();
        });

        Schema::table('data_exports', function (Blueprint $table) {
            $table->foreign('requested_by', 'fk_data_exports_requested_by')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_account_deletion_requests_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->foreign('business_id', 'fk_account_deletion_requests_business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->foreign('processed_by', 'fk_account_deletion_requests_processed_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->dropForeign('fk_account_deletion_requests_processed_by');
        });
        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->dropForeign('fk_account_deletion_requests_business_id');
        });
        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->dropForeign('fk_account_deletion_requests_user_id');
        });
        Schema::table('data_exports', function (Blueprint $table) {
            $table->dropForeign('fk_data_exports_requested_by');
        });
        Schema::table('data_exports', function (Blueprint $table) {
            $table->dropForeign('fk_data_exports_business_id');
        });
        Schema::table('scheduled_jobs', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_jobs_business_id');
        });
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropForeign('fk_integration_connections_connected_by');
        });
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropForeign('fk_integration_connections_branch_id');
        });
        Schema::table('integration_connections', function (Blueprint $table) {
            $table->dropForeign('fk_integration_connections_business_id');
        });
        Schema::table('webhook_deliveries', function (Blueprint $table) {
            $table->dropForeign('fk_webhook_deliveries_webhook_endpoint_id');
        });
        Schema::table('webhook_endpoints', function (Blueprint $table) {
            $table->dropForeign('fk_webhook_endpoints_business_id');
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign('fk_audit_logs_user_id');
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign('fk_audit_logs_branch_id');
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign('fk_audit_logs_business_id');
        });
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign('fk_support_tickets_user_id');
        });
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign('fk_support_tickets_business_id');
        });
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropForeign('fk_notification_preferences_business_id');
        });
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropForeign('fk_notification_preferences_user_id');
        });
        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->dropForeign('fk_coupon_uses_order_id');
        });
        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->dropForeign('fk_coupon_uses_business_id');
        });
        Schema::table('coupon_uses', function (Blueprint $table) {
            $table->dropForeign('fk_coupon_uses_coupon_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign('fk_invoices_order_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign('fk_invoices_business_id');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign('fk_payments_order_id');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign('fk_payments_business_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign('fk_orders_coupon_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign('fk_orders_plan_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign('fk_orders_user_id');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign('fk_orders_business_id');
        });
        Schema::table('credit_rate_cards', function (Blueprint $table) {
            $table->dropForeign('fk_credit_rate_cards_model_id');
        });
        Schema::table('credit_rate_cards', function (Blueprint $table) {
            $table->dropForeign('fk_credit_rate_cards_provider_id');
        });
        Schema::table('credit_reservations', function (Blueprint $table) {
            $table->dropForeign('fk_credit_reservations_business_id');
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->dropForeign('fk_credit_transactions_created_by');
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->dropForeign('fk_credit_transactions_business_id');
        });
        Schema::table('credit_wallets', function (Blueprint $table) {
            $table->dropForeign('fk_credit_wallets_business_id');
        });
        Schema::table('subscription_changes', function (Blueprint $table) {
            $table->dropForeign('fk_subscription_changes_requested_by');
        });
        Schema::table('subscription_changes', function (Blueprint $table) {
            $table->dropForeign('fk_subscription_changes_subscription_id');
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign('fk_subscriptions_plan_id');
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign('fk_subscriptions_business_id');
        });
        Schema::table('plan_features', function (Blueprint $table) {
            $table->dropForeign('fk_plan_features_feature_id');
        });
        Schema::table('plan_features', function (Blueprint $table) {
            $table->dropForeign('fk_plan_features_plan_id');
        });
        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->dropForeign('fk_ad_insights_daily_ad_id');
        });
        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->dropForeign('fk_ad_insights_daily_ad_set_id');
        });
        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->dropForeign('fk_ad_insights_daily_campaign_id');
        });
        Schema::table('ad_insights_daily', function (Blueprint $table) {
            $table->dropForeign('fk_ad_insights_daily_business_id');
        });
        Schema::table('ad_lead_events', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_events_lead_id');
        });
        Schema::table('ad_lead_events', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_events_business_id');
        });
        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_forms_pipeline_id');
        });
        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_forms_branch_id');
        });
        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_forms_social_account_id');
        });
        Schema::table('ad_lead_forms', function (Blueprint $table) {
            $table->dropForeign('fk_ad_lead_forms_business_id');
        });
        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->dropForeign('fk_ad_creatives_brand_kit_id');
        });
        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->dropForeign('fk_ad_creatives_generated_asset_id');
        });
        Schema::table('ad_creatives', function (Blueprint $table) {
            $table->dropForeign('fk_ad_creatives_business_id');
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropForeign('fk_ads_ad_set_id');
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropForeign('fk_ads_campaign_id');
        });
        Schema::table('ads', function (Blueprint $table) {
            $table->dropForeign('fk_ads_business_id');
        });
        Schema::table('ad_sets', function (Blueprint $table) {
            $table->dropForeign('fk_ad_sets_campaign_id');
        });
        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_ad_campaigns_created_by');
        });
        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_ad_campaigns_ad_account_id');
        });
        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_ad_campaigns_branch_id');
        });
        Schema::table('ad_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_ad_campaigns_business_id');
        });
        Schema::table('ad_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_ad_accounts_social_account_id');
        });
        Schema::table('ad_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_ad_accounts_business_id');
        });
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_social_accounts_connected_by');
        });
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_social_accounts_business_id');
        });
        Schema::table('brand_kits', function (Blueprint $table) {
            $table->dropForeign('fk_brand_kits_business_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_credit_transaction_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_ai_generation_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_model_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_provider_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_content_prompt_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_content_project_id');
        });
        Schema::table('generated_assets', function (Blueprint $table) {
            $table->dropForeign('fk_generated_assets_business_id');
        });
        Schema::table('content_prompts', function (Blueprint $table) {
            $table->dropForeign('fk_content_prompts_created_by');
        });
        Schema::table('content_prompts', function (Blueprint $table) {
            $table->dropForeign('fk_content_prompts_ai_generation_id');
        });
        Schema::table('content_prompts', function (Blueprint $table) {
            $table->dropForeign('fk_content_prompts_content_project_id');
        });
        Schema::table('content_projects', function (Blueprint $table) {
            $table->dropForeign('fk_content_projects_created_by');
        });
        Schema::table('content_projects', function (Blueprint $table) {
            $table->dropForeign('fk_content_projects_branch_id');
        });
        Schema::table('content_projects', function (Blueprint $table) {
            $table->dropForeign('fk_content_projects_business_id');
        });
        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_customer_messages_credit_transaction_id');
        });
        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_customer_messages_template_id');
        });
        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_customer_messages_customer_id');
        });
        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_customer_messages_branch_id');
        });
        Schema::table('scheduled_customer_messages', function (Blueprint $table) {
            $table->dropForeign('fk_scheduled_customer_messages_business_id');
        });
        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->dropForeign('fk_greeting_automations_whatsapp_template_id');
        });
        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->dropForeign('fk_greeting_automations_branch_id');
        });
        Schema::table('greeting_automations', function (Blueprint $table) {
            $table->dropForeign('fk_greeting_automations_business_id');
        });
        Schema::table('reengagement_campaign_customers', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaign_customers_customer_id');
        });
        Schema::table('reengagement_campaign_customers', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaign_customers_campaign_id');
        });
        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaigns_created_by');
        });
        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaigns_whatsapp_template_id');
        });
        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaigns_branch_id');
        });
        Schema::table('reengagement_campaigns', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_campaigns_business_id');
        });
        Schema::table('reengagement_scores', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_scores_customer_id');
        });
        Schema::table('reengagement_scores', function (Blueprint $table) {
            $table->dropForeign('fk_reengagement_scores_business_id');
        });
        Schema::table('feedback_responses', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_responses_feedback_request_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_feedback_form_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_customer_service_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_lead_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_customer_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_branch_id');
        });
        Schema::table('feedback_requests', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_requests_business_id');
        });
        Schema::table('feedback_forms', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_forms_whatsapp_template_id');
        });
        Schema::table('feedback_forms', function (Blueprint $table) {
            $table->dropForeign('fk_feedback_forms_business_id');
        });
        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->dropForeign('fk_ai_lead_analyses_ai_generation_id');
        });
        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->dropForeign('fk_ai_lead_analyses_conversation_id');
        });
        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->dropForeign('fk_ai_lead_analyses_lead_id');
        });
        Schema::table('ai_lead_analyses', function (Blueprint $table) {
            $table->dropForeign('fk_ai_lead_analyses_business_id');
        });
        Schema::table('ai_generation_contents', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generation_contents_ai_generation_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_model_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_provider_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_lead_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_conversation_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_user_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_branch_id');
        });
        Schema::table('ai_generations', function (Blueprint $table) {
            $table->dropForeign('fk_ai_generations_business_id');
        });
        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_chunks_embedding_model_id');
        });
        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_chunks_branch_id');
        });
        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_chunks_business_id');
        });
        Schema::table('knowledge_chunks', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_chunks_knowledge_document_id');
        });
        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_documents_approved_by');
        });
        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_documents_branch_id');
        });
        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_documents_business_id');
        });
        Schema::table('knowledge_documents', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_documents_knowledge_source_id');
        });
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_sources_uploaded_by');
        });
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_sources_branch_id');
        });
        Schema::table('knowledge_sources', function (Blueprint $table) {
            $table->dropForeign('fk_knowledge_sources_business_id');
        });
        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_answers_approved_by');
        });
        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_answers_answered_by');
        });
        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_answers_question_id');
        });
        Schema::table('business_training_answers', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_answers_training_session_id');
        });
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_sessions_started_by');
        });
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_sessions_selected_model_id');
        });
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_sessions_branch_id');
        });
        Schema::table('business_training_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_business_training_sessions_business_id');
        });
        Schema::table('training_questions', function (Blueprint $table) {
            $table->dropForeign('fk_training_questions_training_category_id');
        });
        Schema::table('training_questions', function (Blueprint $table) {
            $table->dropForeign('fk_training_questions_business_category_id');
        });
        Schema::table('training_questions', function (Blueprint $table) {
            $table->dropForeign('fk_training_questions_business_id');
        });
        Schema::table('training_categories', function (Blueprint $table) {
            $table->dropForeign('fk_training_categories_business_category_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_video_model_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_image_model_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_embedding_model_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_chat_model_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_branch_id');
        });
        Schema::table('business_ai_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_ai_settings_business_id');
        });
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->dropForeign('fk_ai_provider_credentials_created_by');
        });
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->dropForeign('fk_ai_provider_credentials_provider_id');
        });
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->dropForeign('fk_ai_provider_credentials_business_id');
        });
        Schema::table('ai_models', function (Blueprint $table) {
            $table->dropForeign('fk_ai_models_provider_id');
        });
        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_human_takeovers_assigned_to');
        });
        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_human_takeovers_requested_by_user_id');
        });
        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_human_takeovers_conversation_id');
        });
        Schema::table('whatsapp_human_takeovers', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_human_takeovers_business_id');
        });
        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_automation_rules_created_by');
        });
        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_automation_rules_branch_id');
        });
        Schema::table('whatsapp_automation_rules', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_automation_rules_business_id');
        });
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_templates_whatsapp_account_id');
        });
        Schema::table('whatsapp_templates', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_templates_business_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_credit_transaction_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_ai_generation_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_sender_user_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_whatsapp_account_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_conversation_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_messages_business_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_assigned_to');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_lead_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_customer_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_whatsapp_contact_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_whatsapp_account_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_branch_id');
        });
        Schema::table('whatsapp_conversations', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_conversations_business_id');
        });
        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_contacts_lead_id');
        });
        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_contacts_customer_id');
        });
        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_contacts_whatsapp_account_id');
        });
        Schema::table('whatsapp_contacts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_contacts_business_id');
        });
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_accounts_connected_by');
        });
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_accounts_branch_id');
        });
        Schema::table('whatsapp_accounts', function (Blueprint $table) {
            $table->dropForeign('fk_whatsapp_accounts_business_id');
        });
        Schema::table('customer_services', function (Blueprint $table) {
            $table->dropForeign('fk_customer_services_assigned_employee_id');
        });
        Schema::table('customer_services', function (Blueprint $table) {
            $table->dropForeign('fk_customer_services_lead_id');
        });
        Schema::table('customer_services', function (Blueprint $table) {
            $table->dropForeign('fk_customer_services_customer_id');
        });
        Schema::table('customer_services', function (Blueprint $table) {
            $table->dropForeign('fk_customer_services_branch_id');
        });
        Schema::table('customer_services', function (Blueprint $table) {
            $table->dropForeign('fk_customer_services_business_id');
        });
        Schema::table('customer_consents', function (Blueprint $table) {
            $table->dropForeign('fk_customer_consents_customer_id');
        });
        Schema::table('customer_consents', function (Blueprint $table) {
            $table->dropForeign('fk_customer_consents_business_id');
        });
        Schema::table('customer_preferences', function (Blueprint $table) {
            $table->dropForeign('fk_customer_preferences_customer_id');
        });
        Schema::table('customer_special_dates', function (Blueprint $table) {
            $table->dropForeign('fk_customer_special_dates_customer_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('fk_customers_source_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('fk_customers_city_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('fk_customers_preferred_language_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('fk_customers_primary_branch_id');
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign('fk_customers_business_id');
        });
        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->dropForeign('fk_lead_import_rows_lead_id');
        });
        Schema::table('lead_import_rows', function (Blueprint $table) {
            $table->dropForeign('fk_lead_import_rows_lead_import_id');
        });
        Schema::table('lead_imports', function (Blueprint $table) {
            $table->dropForeign('fk_lead_imports_uploaded_by');
        });
        Schema::table('lead_imports', function (Blueprint $table) {
            $table->dropForeign('fk_lead_imports_branch_id');
        });
        Schema::table('lead_imports', function (Blueprint $table) {
            $table->dropForeign('fk_lead_imports_business_id');
        });
        Schema::table('lead_lost_reasons', function (Blueprint $table) {
            $table->dropForeign('fk_lead_lost_reasons_business_id');
        });
        Schema::table('lead_tag', function (Blueprint $table) {
            $table->dropForeign('fk_lead_tag_tag_id');
        });
        Schema::table('lead_tag', function (Blueprint $table) {
            $table->dropForeign('fk_lead_tag_lead_id');
        });
        Schema::table('lead_tags', function (Blueprint $table) {
            $table->dropForeign('fk_lead_tags_business_id');
        });
        Schema::table('lead_followups', function (Blueprint $table) {
            $table->dropForeign('fk_lead_followups_created_by');
        });
        Schema::table('lead_followups', function (Blueprint $table) {
            $table->dropForeign('fk_lead_followups_assigned_to');
        });
        Schema::table('lead_followups', function (Blueprint $table) {
            $table->dropForeign('fk_lead_followups_lead_id');
        });
        Schema::table('lead_followups', function (Blueprint $table) {
            $table->dropForeign('fk_lead_followups_branch_id');
        });
        Schema::table('lead_followups', function (Blueprint $table) {
            $table->dropForeign('fk_lead_followups_business_id');
        });
        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->dropForeign('fk_lead_remarks_user_id');
        });
        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->dropForeign('fk_lead_remarks_lead_id');
        });
        Schema::table('lead_remarks', function (Blueprint $table) {
            $table->dropForeign('fk_lead_remarks_business_id');
        });
        Schema::table('lead_activities', function (Blueprint $table) {
            $table->dropForeign('fk_lead_activities_actor_user_id');
        });
        Schema::table('lead_activities', function (Blueprint $table) {
            $table->dropForeign('fk_lead_activities_lead_id');
        });
        Schema::table('lead_activities', function (Blueprint $table) {
            $table->dropForeign('fk_lead_activities_branch_id');
        });
        Schema::table('lead_activities', function (Blueprint $table) {
            $table->dropForeign('fk_lead_activities_business_id');
        });
        Schema::table('lead_assignment_rules', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignment_rules_branch_id');
        });
        Schema::table('lead_assignment_rules', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignment_rules_business_id');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_assigned_by');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_assigned_to');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_assigned_from');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_lead_id');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_branch_id');
        });
        Schema::table('lead_assignments', function (Blueprint $table) {
            $table->dropForeign('fk_lead_assignments_business_id');
        });
        Schema::table('lead_custom_field_values', function (Blueprint $table) {
            $table->dropForeign('fk_lead_custom_field_values_custom_field_id');
        });
        Schema::table('lead_custom_field_values', function (Blueprint $table) {
            $table->dropForeign('fk_lead_custom_field_values_lead_id');
        });
        Schema::table('lead_custom_fields', function (Blueprint $table) {
            $table->dropForeign('fk_lead_custom_fields_business_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_lost_reason_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_campaign_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_created_by');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_assigned_to');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_customer_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_source_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_status_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_stage_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_pipeline_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_branch_id');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->dropForeign('fk_leads_business_id');
        });
        Schema::table('lead_pipeline_stages', function (Blueprint $table) {
            $table->dropForeign('fk_lead_pipeline_stages_lead_status_id');
        });
        Schema::table('lead_pipeline_stages', function (Blueprint $table) {
            $table->dropForeign('fk_lead_pipeline_stages_pipeline_id');
        });
        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->dropForeign('fk_lead_pipelines_branch_id');
        });
        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->dropForeign('fk_lead_pipelines_business_id');
        });
        Schema::table('lead_statuses', function (Blueprint $table) {
            $table->dropForeign('fk_lead_statuses_business_id');
        });
        Schema::table('lead_sources', function (Blueprint $table) {
            $table->dropForeign('fk_lead_sources_business_id');
        });
        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->dropForeign('fk_employee_invitations_invited_by');
        });
        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->dropForeign('fk_employee_invitations_role_id');
        });
        Schema::table('employee_invitations', function (Blueprint $table) {
            $table->dropForeign('fk_employee_invitations_business_id');
        });
        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->dropForeign('fk_employee_ratings_lead_id');
        });
        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->dropForeign('fk_employee_ratings_customer_id');
        });
        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->dropForeign('fk_employee_ratings_rated_by_user_id');
        });
        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->dropForeign('fk_employee_ratings_employee_user_id');
        });
        Schema::table('employee_ratings', function (Blueprint $table) {
            $table->dropForeign('fk_employee_ratings_business_id');
        });
        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->dropForeign('fk_employee_performance_daily_user_id');
        });
        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->dropForeign('fk_employee_performance_daily_branch_id');
        });
        Schema::table('employee_performance_daily', function (Blueprint $table) {
            $table->dropForeign('fk_employee_performance_daily_business_id');
        });
        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->dropForeign('fk_employee_schedules_user_id');
        });
        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->dropForeign('fk_employee_schedules_branch_id');
        });
        Schema::table('employee_schedules', function (Blueprint $table) {
            $table->dropForeign('fk_employee_schedules_business_id');
        });
        Schema::table('employee_availability', function (Blueprint $table) {
            $table->dropForeign('fk_employee_availability_updated_by');
        });
        Schema::table('employee_availability', function (Blueprint $table) {
            $table->dropForeign('fk_employee_availability_user_id');
        });
        Schema::table('employee_availability', function (Blueprint $table) {
            $table->dropForeign('fk_employee_availability_branch_id');
        });
        Schema::table('employee_availability', function (Blueprint $table) {
            $table->dropForeign('fk_employee_availability_business_id');
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign('fk_departments_manager_user_id');
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign('fk_departments_branch_id');
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign('fk_departments_business_id');
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_employee_profiles_reporting_manager_id');
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_employee_profiles_department_id');
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_employee_profiles_user_id');
        });
        Schema::table('employee_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_employee_profiles_business_id');
        });
        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->dropForeign('fk_user_permission_overrides_created_by');
        });
        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->dropForeign('fk_user_permission_overrides_branch_id');
        });
        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->dropForeign('fk_user_permission_overrides_permission_id');
        });
        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->dropForeign('fk_user_permission_overrides_user_id');
        });
        Schema::table('user_permission_overrides', function (Blueprint $table) {
            $table->dropForeign('fk_user_permission_overrides_business_id');
        });
        Schema::table('permission_role', function (Blueprint $table) {
            $table->dropForeign('fk_permission_role_permission_id');
        });
        Schema::table('permission_role', function (Blueprint $table) {
            $table->dropForeign('fk_permission_role_role_id');
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign('fk_roles_business_id');
        });
        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->dropForeign('fk_website_scrape_results_approved_by');
        });
        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->dropForeign('fk_website_scrape_results_business_id');
        });
        Schema::table('website_scrape_results', function (Blueprint $table) {
            $table->dropForeign('fk_website_scrape_results_scrape_job_id');
        });
        Schema::table('website_scrape_jobs', function (Blueprint $table) {
            $table->dropForeign('fk_website_scrape_jobs_requested_by');
        });
        Schema::table('website_scrape_jobs', function (Blueprint $table) {
            $table->dropForeign('fk_website_scrape_jobs_business_id');
        });
        Schema::table('branch_user', function (Blueprint $table) {
            $table->dropForeign('fk_branch_user_created_by');
        });
        Schema::table('branch_user', function (Blueprint $table) {
            $table->dropForeign('fk_branch_user_business_user_id');
        });
        Schema::table('branch_user', function (Blueprint $table) {
            $table->dropForeign('fk_branch_user_user_id');
        });
        Schema::table('branch_user', function (Blueprint $table) {
            $table->dropForeign('fk_branch_user_branch_id');
        });
        Schema::table('branch_working_hours', function (Blueprint $table) {
            $table->dropForeign('fk_branch_working_hours_branch_id');
        });
        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_branch_addresses_country_id');
        });
        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_branch_addresses_state_id');
        });
        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_branch_addresses_city_id');
        });
        Schema::table('branch_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_branch_addresses_branch_id');
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign('fk_branches_created_by');
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign('fk_branches_manager_user_id');
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropForeign('fk_branches_business_id');
        });
        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropForeign('fk_business_settings_business_id');
        });
        Schema::table('business_working_hours', function (Blueprint $table) {
            $table->dropForeign('fk_business_working_hours_business_id');
        });
        Schema::table('business_social_links', function (Blueprint $table) {
            $table->dropForeign('fk_business_social_links_business_id');
        });
        Schema::table('business_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_business_addresses_country_id');
        });
        Schema::table('business_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_business_addresses_state_id');
        });
        Schema::table('business_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_business_addresses_city_id');
        });
        Schema::table('business_addresses', function (Blueprint $table) {
            $table->dropForeign('fk_business_addresses_business_id');
        });
        Schema::table('business_user', function (Blueprint $table) {
            $table->dropForeign('fk_business_user_created_by');
        });
        Schema::table('business_user', function (Blueprint $table) {
            $table->dropForeign('fk_business_user_role_id');
        });
        Schema::table('business_user', function (Blueprint $table) {
            $table->dropForeign('fk_business_user_user_id');
        });
        Schema::table('business_user', function (Blueprint $table) {
            $table->dropForeign('fk_business_user_business_id');
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign('fk_businesses_created_by');
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign('fk_businesses_default_language_id');
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign('fk_businesses_category_id');
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropForeign('fk_businesses_owner_user_id');
        });
        Schema::table('cities', function (Blueprint $table) {
            $table->dropForeign('fk_cities_state_id');
        });
        Schema::table('states', function (Blueprint $table) {
            $table->dropForeign('fk_states_country_id');
        });
        Schema::table('referral_uses', function (Blueprint $table) {
            $table->dropForeign('fk_referral_uses_reward_credit_transaction_id');
        });
        Schema::table('referral_uses', function (Blueprint $table) {
            $table->dropForeign('fk_referral_uses_referred_user_id');
        });
        Schema::table('referral_uses', function (Blueprint $table) {
            $table->dropForeign('fk_referral_uses_referral_code_id');
        });
        Schema::table('referral_codes', function (Blueprint $table) {
            $table->dropForeign('fk_referral_codes_owner_user_id');
        });
        Schema::table('registration_tool_usages', function (Blueprint $table) {
            $table->dropForeign('fk_registration_tool_usages_tool_id');
        });
        Schema::table('registration_tool_usages', function (Blueprint $table) {
            $table->dropForeign('fk_registration_tool_usages_registration_profile_id');
        });
        Schema::table('registration_customer_sources', function (Blueprint $table) {
            $table->dropForeign('fk_registration_customer_sources_customer_source_id');
        });
        Schema::table('registration_customer_sources', function (Blueprint $table) {
            $table->dropForeign('fk_registration_customer_sources_registration_profile_id');
        });
        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_registration_profiles_heard_from_id');
        });
        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_registration_profiles_current_role_id');
        });
        Schema::table('registration_profiles', function (Blueprint $table) {
            $table->dropForeign('fk_registration_profiles_user_id');
        });
        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropForeign('fk_user_devices_user_id');
        });
        Schema::table('user_sessions', function (Blueprint $table) {
            $table->dropForeign('fk_user_sessions_user_id');
        });
        Schema::table('otp_requests', function (Blueprint $table) {
            $table->dropForeign('fk_otp_requests_user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_users_preferred_language_id');
        });
    }
};
