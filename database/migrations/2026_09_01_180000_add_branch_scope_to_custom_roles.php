<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('roles', 'branch_id')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->foreignId('branch_id')->nullable()->after('business_id')->constrained('branches')->nullOnDelete();
                $table->index(['business_id', 'branch_id', 'is_active'], 'roles_business_branch_active_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'branch_id')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropIndex('roles_business_branch_active_index');
                $table->dropConstrainedForeignId('branch_id');
            });
        }
    }
};
