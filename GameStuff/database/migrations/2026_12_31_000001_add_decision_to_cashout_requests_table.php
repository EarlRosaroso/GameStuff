<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// No down(): a rollback would drop reasons and GCash references that are saved nowhere else
return new class extends Migration
{
    public function up(): void
    {
        // One statement adds both columns, so an interrupted run can be repeated
        if (!Schema::hasColumn('cashout_requests', 'reject_reason')) {
            DB::statement('ALTER TABLE `cashout_requests` ADD COLUMN `reject_reason` varchar(500) DEFAULT NULL AFTER `status`, ADD COLUMN `gcash_reference` varchar(50) DEFAULT NULL AFTER `reject_reason`');
        }
    }
};
