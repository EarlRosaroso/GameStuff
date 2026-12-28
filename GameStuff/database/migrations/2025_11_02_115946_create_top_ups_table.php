<?php
// database/migrations/xxxx_xx_xx_xxxxxx_create_top_ups_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('top_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->integer('gs_coins');
            $table->string('payment_method')->default('gcash');
            $table->string('status')->default('pending'); // pending, completed, failed, cancelled
            $table->string('payment_reference')->nullable();
            $table->string('payment_id')->nullable();
            $table->json('payment_response')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index(['payment_id']);
            $table->index(['created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('top_ups');
    }
};