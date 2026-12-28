<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'ban_reason')) {
                $table->string('ban_reason')->nullable()->after('is_banned');
            }
            if (!Schema::hasColumn('users', 'ban_ends_at')) {
                $table->timestamp('ban_ends_at')->nullable()->after('ban_reason');
            }
            if (!Schema::hasColumn('users', 'trade_ban_reason')) {
                $table->string('trade_ban_reason')->nullable()->after('trade_disabled');
            }
            if (!Schema::hasColumn('users', 'trade_ban_ends_at')) {
                $table->timestamp('trade_ban_ends_at')->nullable()->after('trade_ban_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'ban_reason',
                'ban_ends_at',
                'trade_ban_reason',
                'trade_ban_ends_at',
            ]);
        });
    }
};
