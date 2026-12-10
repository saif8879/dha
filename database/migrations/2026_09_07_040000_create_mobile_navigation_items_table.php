<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_navigation_items', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('surface', 20);
            $table->string('section', 80)->nullable();
            $table->string('title', 100);
            $table->string('employee_title', 100)->nullable();
            $table->string('subtitle', 190)->nullable();
            $table->string('employee_subtitle', 190)->nullable();
            $table->string('route', 190);
            $table->string('icon', 60)->default('widgets');
            $table->json('permission_codes')->nullable();
            $table->boolean('match_all_permissions')->default(false);
            $table->unsignedInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['surface', 'is_active', 'sort_order']);
        });

        $items = [
            ['bottom_home', 'bottom', null, 'Home', 'Home', 'Your work dashboard', 'Your assigned work', '/dashboard', 'home', ['dashboard.view'], false, 10],
            ['bottom_leads', 'bottom', null, 'Leads', 'My Leads', 'Lead workspace', 'Assigned leads', '/leads', 'people', ['leads.view'], false, 20],
            ['bottom_ai', 'bottom', null, 'AI', 'AI', 'AI workspace', 'Available AI tools', '/ai-studio', 'auto_awesome', ['ai_training.view', 'images.view', 'videos.view', 'catalog.view', 'business_qa.view', 'content.view', 'brand_ambassadors.view'], false, 30],
            ['bottom_inbox', 'bottom', null, 'Inbox', 'Inbox', 'WhatsApp conversations', 'Assigned conversations', '/whatsapp', 'chat', ['whatsapp.view'], false, 40],
            ['bottom_more', 'bottom', null, 'More', 'More', 'Account and tools', 'Account and tools', '/more', 'grid', null, false, 50],

            ['more_my_leads', 'more', 'My Work', 'Lead Management', 'My Leads', 'View and manage business leads', 'Work on your assigned leads', '/leads', 'people', ['leads.view'], false, 10],
            ['more_customers', 'more', 'My Work', 'Customers', 'Customers', 'Customer profiles and history', 'Customer profiles for your work', '/customers', 'contacts', ['customers.view'], false, 20],
            ['more_inbox', 'more', 'My Work', 'WhatsApp Inbox', 'My Inbox', 'Business conversations', 'Assigned customer conversations', '/whatsapp', 'chat', ['whatsapp.view'], false, 30],
            ['more_ai_studio', 'more', 'My Work', 'AI Studio', 'AI Tools', 'Create and train with AI', 'AI tools allowed for your role', '/ai-studio', 'auto_awesome', ['ai_training.view', 'images.view', 'videos.view', 'catalog.view', 'business_qa.view', 'content.view', 'brand_ambassadors.view'], false, 40],

            ['more_businesses', 'more', 'Organization & Team', 'My Businesses', 'Business', 'Manage companies and profile info', 'View assigned business', '/business/list', 'storefront', ['business.view'], false, 100],
            ['more_branches', 'more', 'Organization & Team', 'Branches & Locations', 'Assigned Branches', 'Multi-location management', 'Branches assigned to you', '/branches', 'location_city', ['branches.view'], false, 110],
            ['more_employees', 'more', 'Organization & Team', 'Employees & Team Members', 'Team Members', 'Invite agents and view availability', 'View team members', '/employees', 'badge', ['employees.view'], false, 120],
            ['more_roles', 'more', 'Organization & Team', 'Roles & Permissions', 'Roles & Permissions', 'Manage access control', 'View access rules', '/roles', 'security', ['roles.view'], false, 130],

            ['more_wallet', 'more', 'Billing & Growth', 'AI Credits & Wallet', 'AI Credits', 'Credit balance and usage', 'Credits available for your work', '/billing/credits', 'stars', ['billing.view'], false, 200],
            ['more_plans', 'more', 'Billing & Growth', 'Subscription & Plans', 'Subscription', 'Manage the active plan', 'View subscription', '/billing/plans', 'credit_card', ['billing.view'], false, 210],
            ['more_meta', 'more', 'Billing & Growth', 'Meta Ads & Campaigns', 'Meta Campaigns', 'Social campaigns and lead capture', 'Campaigns available to your role', '/marketing/campaigns', 'campaign', ['meta.view'], false, 220],

            ['more_notifications', 'more', 'Account & Support', 'Notifications & Alerts', 'Notifications', 'Push, WhatsApp and email alerts', 'Your work alerts', '/notifications', 'notifications', null, false, 300],
            ['more_security', 'more', 'Account & Support', 'Account Security & 2FA', 'Account Security', 'Password, sessions and two-factor auth', 'Protect your employee account', '/more/account-security', 'lock', null, false, 310],
            ['more_settings', 'more', 'Account & Support', 'App Settings & Theme', 'App Settings', 'Language, appearance and preferences', 'Your app preferences', '/more/settings', 'settings', null, false, 320],
            ['more_ai_reply', 'more', 'Account & Support', 'AI Auto Reply', 'AI Auto Reply', 'Control trained WhatsApp responses', 'Manage responses allowed for your role', '/whatsapp/ai-reply-settings', 'smart_toy', ['ai_training.view', 'whatsapp.view'], true, 330],
            ['more_help', 'more', 'Account & Support', 'Help & Support', 'Help & Support', 'Book product training or open a ticket', 'Get help with your work', '/support', 'help', null, false, 340],
            ['more_updates', 'more', 'Account & Support', 'App Updates', 'App Updates', 'Check Play Store for the latest version', 'Check for the latest employee app', 'action:check_update', 'system_update', null, false, 350],
        ];

        foreach ($items as $item) {
            DB::table('mobile_navigation_items')->insert([
                'code' => $item[0], 'surface' => $item[1], 'section' => $item[2],
                'title' => $item[3], 'employee_title' => $item[4],
                'subtitle' => $item[5], 'employee_subtitle' => $item[6],
                'route' => $item[7], 'icon' => $item[8],
                'permission_codes' => $item[9] === null ? null : json_encode($item[9]),
                'match_all_permissions' => $item[10], 'sort_order' => $item[11],
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_navigation_items');
    }
};
