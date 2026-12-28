<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateTransactionsTableForTopups extends Migration
{
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Make existing fields nullable for top-up transactions
            $table->string('type')->default('steam_trade')->after('id');
            $table->foreignId('user_id')->nullable()->after('seller_id'); // For top-up user
            $table->string('payment_intent_id')->nullable()->unique(); // PayMongo payment intent ID
            $table->decimal('amount', 10, 2)->nullable(); // Top-up amount in PHP
            $table->integer('coins')->nullable(); // GSCoins amount
            $table->string('payment_method')->nullable(); // gcash, etc.
            $table->json('metadata')->nullable(); // Additional data
            
            // Modify existing columns to be nullable for top-ups
            $table->foreignId('buyer_id')->nullable()->change();
            $table->foreignId('seller_id')->nullable()->change();
            $table->foreignId('item_id')->nullable()->change();
            $table->decimal('price', 10, 2)->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'type', 
                'user_id', 
                'payment_intent_id', 
                'amount', 
                'coins', 
                'payment_method', 
                'metadata'
            ]);
            
            // Revert nullable changes (you might need to handle data loss here)
            $table->foreignId('buyer_id')->nullable(false)->change();
            $table->foreignId('seller_id')->nullable(false)->change();
            $table->foreignId('item_id')->nullable(false)->change();
            $table->decimal('price', 10, 2)->nullable(false)->change();
        });
    }
}