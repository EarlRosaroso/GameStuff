<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Already there after an interrupted run or an import of schema.sql
        if (!Schema::hasColumn('users', 'needs_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('needs_password')->default(false)->after('password');
            });
        }

        // Steam accounts that already have a real email stay 0: they look the same as normal accounts with linked Steam
        DB::table('users')->whereNotNull('steam_id')->where('email', 'like', '%@steam')->update(['needs_password' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('needs_password');
        });
    }
};
