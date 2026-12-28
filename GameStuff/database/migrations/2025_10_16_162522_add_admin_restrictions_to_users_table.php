<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_banned')->default(false)->after('remember_token');
            $table->boolean('trade_disabled')->default(false)->after('is_banned');
            $table->string('ban_reason')->nullable()->after('trade_disabled');
            $table->timestamp('ban_expires_at')->nullable()->after('ban_reason');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_banned', 'trade_disabled', 'ban_reason', 'ban_expires_at']);
        });
    }
};
