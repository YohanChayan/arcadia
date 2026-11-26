<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A membership's role and device settings now live on `users`. Dropped whole, never key by key:
 * its keys still carry their `site_memberships_` names from before the rename.
 *
 * The rollback rebuilds the table empty; its rows come back only from the dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('memberships');
    }

    public function down(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles');
            $table->unsignedTinyInteger('device_limit')->nullable();
            $table->timestamp('devices_replaced_at')->nullable();
            $table->timestamps();
        });
    }
};
