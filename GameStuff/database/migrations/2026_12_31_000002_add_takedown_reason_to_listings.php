<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// No down(): a rollback would put listings that an admin took down on sale again
return new class extends Migration
{
    public function up(): void
    {
        foreach (['market_items', 'auction_items'] as $table) {
            // An interrupted run can be repeated
            if (!Schema::hasColumn($table, 'takedown_reason')) {
                DB::statement("ALTER TABLE `{$table}` ADD COLUMN `takedown_reason` varchar(500) DEFAULT NULL AFTER `is_sold`");
            }
        }
    }
};
