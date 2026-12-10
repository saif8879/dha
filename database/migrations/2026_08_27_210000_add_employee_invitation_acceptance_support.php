<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('employee_invitations', 'name')) Schema::table('employee_invitations', function (Blueprint $table): void { $table->string('name', 150)->nullable()->after('business_id'); $table->string('designation', 150)->nullable()->after('mobile'); });
        if (! Schema::hasTable('employee_invitation_branch')) Schema::create('employee_invitation_branch', function (Blueprint $table): void { $table->id(); $table->foreignId('employee_invitation_id')->constrained('employee_invitations')->cascadeOnDelete(); $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete(); $table->unique(['employee_invitation_id','branch_id'], 'invite_branch_unique'); });
        $now=now(); $rows=[
            ['module'=>'Employees','code'=>'employees.view','name'=>'View Employees'],['module'=>'Employees','code'=>'employees.manage','name'=>'Manage Employees'],
            ['module'=>'Roles','code'=>'roles.view','name'=>'View Roles'],['module'=>'Roles','code'=>'roles.manage','name'=>'Manage Roles'],
            ['module'=>'Leads','code'=>'leads.view','name'=>'View Leads'],['module'=>'Leads','code'=>'leads.manage','name'=>'Manage Leads'],
            ['module'=>'Customers','code'=>'customers.view','name'=>'View Customers'],['module'=>'Customers','code'=>'customers.manage','name'=>'Manage Customers'],
            ['module'=>'WhatsApp','code'=>'whatsapp.view','name'=>'View WhatsApp'],['module'=>'WhatsApp','code'=>'whatsapp.manage','name'=>'Manage WhatsApp'],
            ['module'=>'Analytics','code'=>'analytics.view','name'=>'View Analytics'],['module'=>'Billing','code'=>'billing.manage','name'=>'Manage Billing'],
        ]; foreach($rows as &$row){$row['description']=$row['name'].' in assigned business and branches.';$row['created_at']=$now;$row['updated_at']=$now;} DB::table('permissions')->upsert($rows,['code'],['module','name','description','updated_at']);
    }
    public function down(): void { Schema::dropIfExists('employee_invitation_branch'); Schema::table('employee_invitations',function(Blueprint $table):void{$table->dropColumn(['name','designation']);}); }
};