<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The role and the device settings become the account's own: a membership was one row per user
 * with nothing of its own. Nothing is copied across: every account starts a reader, and
 * `UserSeeder` makes the owner the admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('reader')->after('password');
            $table->unsignedTinyInteger('device_limit')->nullable()->after('role');
            $table->timestamp('devices_replaced_at')->nullable()->after('device_limit');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'device_limit', 'devices_replaced_at']);
        });
    }
};
