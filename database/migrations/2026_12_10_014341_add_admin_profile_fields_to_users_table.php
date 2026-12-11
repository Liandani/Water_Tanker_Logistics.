<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('branch_name')->nullable()->after('avatar');
            $table->string('position')->nullable()->after('branch_name');
            $table->string('employee_code')->nullable()->after('position');
            $table->text('address')->nullable()->after('employee_code');
            $table->boolean('is_online')->default(false)->after('address');
            $table->timestamp('last_login_at')->nullable()->after('is_online');
            $table->timestamp('last_seen_at')->nullable()->after('last_login_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'branch_name',
                'position',
                'employee_code',
                'address',
                'is_online',
                'last_login_at',
                'last_seen_at',
            ]);
        });
    }
};
