<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable();
            $table->string('code', 80);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(0);
            $table->string('scope_type', 20);
            $table->boolean('is_active')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_roles_business_id_code');
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module', 80);
            $table->string('code', 120)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['code'], 'uq_permissions_code');
            $table->index(['module'], 'idx_permissions_module');
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('user_permission_overrides', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
            $table->string('effect', 10);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'user_id', 'permission_id', 'branch_id'], 'uq_user_permission_overrides_business_id_user_id_d5c0ceed68');
        });

        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('user_id');
            $table->string('employee_code', 50);
            $table->string('designation', 120)->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('reporting_manager_id')->nullable();
            $table->date('joining_date')->nullable();
            $table->string('employment_type', 30)->nullable();
            $table->unsignedInteger('max_active_leads')->default(20);
            $table->string('availability_status', 20);
            $table->json('skills')->nullable();
            $table->decimal('performance_score', 8, 4)->default(0);
            $table->decimal('average_rating', 4, 2)->default(0);
            $table->unsignedInteger('total_assigned_leads')->default(0);
            $table->unsignedInteger('total_converted_leads')->default(0);
            $table->boolean('is_auto_assignable')->default(1);
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['business_id', 'user_id'], 'uq_employee_profiles_business_id_user_id');
            $table->unique(['business_id', 'employee_code'], 'uq_employee_profiles_business_id_employee_code');
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 120);
            $table->string('code', 50);
            $table->unsignedBigInteger('manager_user_id')->nullable();
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'code'], 'uq_departments_business_id_code');
        });

        Schema::create('employee_availability', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20);
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_until')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'branch_id', 'status'], 'idx_employee_availability_business_id_branch_id_status');
        });

        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('shift_start')->nullable();
            $table->time('shift_end')->nullable();
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->boolean('is_working_day')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['user_id', 'branch_id', 'day_of_week'], 'uq_employee_schedules_user_id_branch_id_day_of_week');
        });

        Schema::create('employee_performance_daily', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->date('performance_date');
            $table->integer('leads_assigned')->default(0);
            $table->integer('leads_contacted')->default(0);
            $table->integer('leads_converted')->default(0);
            $table->integer('leads_lost')->default(0);
            $table->integer('response_time_seconds')->default(0);
            $table->integer('followups_completed')->default(0);
            $table->decimal('customer_rating', 4, 2)->default(0);
            $table->decimal('performance_score', 8, 4)->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['business_id', 'branch_id', 'user_id', 'performance_date'], 'uq_employee_performance_daily_business_id_branch_5543f4cbfd');
        });

        Schema::create('employee_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('employee_user_id');
            $table->unsignedBigInteger('rated_by_user_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('source', 30);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['employee_user_id', 'created_at'], 'idx_employee_ratings_employee_user_id_created_at');
        });

        Schema::create('employee_invitations', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->unsignedBigInteger('business_id');
            $table->string('email', 190)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->unsignedBigInteger('role_id');
            $table->string('invitation_token_hash', 255);
            $table->unsignedBigInteger('invited_by');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['business_id', 'status'], 'idx_employee_invitations_business_id_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_invitations');
        Schema::dropIfExists('employee_ratings');
        Schema::dropIfExists('employee_performance_daily');
        Schema::dropIfExists('employee_schedules');
        Schema::dropIfExists('employee_availability');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('employee_profiles');
        Schema::dropIfExists('user_permission_overrides');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
