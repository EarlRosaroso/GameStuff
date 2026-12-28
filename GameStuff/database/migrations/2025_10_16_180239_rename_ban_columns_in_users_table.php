<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('is_banned', 'is_muted');
            $table->renameColumn('ban_reason', 'mute_reason');
            $table->renameColumn('ban_ends_at', 'mute_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('is_muted', 'is_banned');
            $table->renameColumn('mute_reason', 'ban_reason');
            $table->renameColumn('mute_expires_at', 'ban_ends_at');
        });
    }
};
