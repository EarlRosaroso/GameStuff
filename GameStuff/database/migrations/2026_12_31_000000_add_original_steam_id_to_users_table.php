<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// No down(): a rollback would drop Steam IDs that are saved nowhere else
return new class extends Migration
{
    public function up(): void
    {
        // One statement adds the column with its key, so an interrupted run can be repeated
        if (!Schema::hasColumn('users', 'original_steam_id')) {
            DB::statement('ALTER TABLE `users` ADD COLUMN `original_steam_id` varchar(255) DEFAULT NULL AFTER `steam_id`, ADD KEY `users_original_steam_id_index` (`original_steam_id`)');
        }

        // The email of a Steam sign-up holds its first Steam ID
        DB::table('users')->where('email', 'regexp', '^[0-9]+@steam$')
            ->update(['original_steam_id' => DB::raw("substring_index(email, '@', 1)")]);
    }
};
