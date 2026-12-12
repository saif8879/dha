<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Account deletion and data export were never built: nothing ever wrote to these tables.
 * This makes them usable: real date columns (they were text), a public id for deletion
 * requests, a scope column, and personal exports without a business.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL requires an explicit cast from varchar to timestamp.
            DB::statement(<<<'SQL'
                ALTER TABLE account_deletion_requests
                    ALTER COLUMN requested_at TYPE timestamp(0) USING requested_at::timestamp(0),
                    ALTER COLUMN scheduled_deletion_at TYPE timestamp(0) USING scheduled_deletion_at::timestamp(0),
                    ALTER COLUMN cancelled_at TYPE timestamp(0) USING cancelled_at::timestamp(0),
                    ALTER COLUMN completed_at TYPE timestamp(0) USING completed_at::timestamp(0)
                SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE data_exports
                    ALTER COLUMN expires_at TYPE timestamp(0) USING expires_at::timestamp(0),
                    ALTER COLUMN started_at TYPE timestamp(0) USING started_at::timestamp(0),
                    ALTER COLUMN completed_at TYPE timestamp(0) USING completed_at::timestamp(0)
                SQL);
        }

        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->char('public_id', 26)->nullable()->after('id');
            $table->string('scope', 30)->default('account')->after('business_id');
            $table->string('failure_reason', 255)->nullable()->after('completed_at');
            $table->timestamp('requested_at')->nullable()->change();
            $table->timestamp('scheduled_deletion_at')->nullable()->change();
            $table->timestamp('cancelled_at')->nullable()->change();
            $table->timestamp('completed_at')->nullable()->change();
            $table->unique('public_id', 'uq_account_deletion_requests_public_id');
            $table->index(['status', 'scheduled_deletion_at'], 'idx_account_deletion_requests_due');
        });

        Schema::table('data_exports', function (Blueprint $table) {
            $table->unsignedBigInteger('business_id')->nullable()->change();
            $table->string('scope', 30)->default('personal')->after('export_type');
            $table->string('failure_reason', 255)->nullable()->after('file_path');
            $table->timestamp('expires_at')->nullable()->change();
            $table->timestamp('started_at')->nullable()->change();
            $table->timestamp('completed_at')->nullable()->change();
            $table->index(['status', 'created_at'], 'idx_data_exports_status_created');
        });
    }

    public function down(): void
    {
        Schema::table('data_exports', function (Blueprint $table) {
            $table->dropIndex('idx_data_exports_status_created');
            $table->dropColumn(['scope', 'failure_reason']);
            $table->string('expires_at', 255)->nullable()->change();
            $table->string('started_at', 255)->nullable()->change();
            $table->string('completed_at', 255)->nullable()->change();
        });

        Schema::table('account_deletion_requests', function (Blueprint $table) {
            $table->dropIndex('idx_account_deletion_requests_due');
            $table->dropUnique('uq_account_deletion_requests_public_id');
            $table->dropColumn(['public_id', 'scope', 'failure_reason']);
            $table->string('requested_at', 255)->nullable()->change();
            $table->string('scheduled_deletion_at', 255)->nullable()->change();
            $table->string('cancelled_at', 255)->nullable()->change();
            $table->string('completed_at', 255)->nullable()->change();
        });
    }
};
