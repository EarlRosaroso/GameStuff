<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // Add a nullable column to reference the reported user
            $table->unsignedBigInteger('reported_user_id')->nullable()->after('user_id');
            $table->foreign('reported_user_id')
                  ->references('id')->on('users')
                  ->onDelete('set null'); // if user deleted, keep report
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['reported_user_id']);
            $table->dropColumn('reported_user_id');
        });
    }
};

