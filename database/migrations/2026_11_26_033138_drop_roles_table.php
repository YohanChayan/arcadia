<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The two roles are `App\Enums\Role` now. After `memberships`, the one table that pointed here.
 *
 * The rollback rebuilds the table empty; its two rows come back only from the dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('roles');
    }

    public function down(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('alias_number')->nullable();
            $table->string('description')->nullable();
        });
    }
};
