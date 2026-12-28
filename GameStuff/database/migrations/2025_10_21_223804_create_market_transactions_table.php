<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->unsignedBigInteger('auction_item_id');
            $table->unsignedBigInteger('buyer_id');
            $table->unsignedBigInteger('seller_id');

            $table->bigInteger('price');
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');

            $table->timestamps();

            // Optional foreign key constraints (uncomment if needed)
            // $table->foreign('auction_item_id')->references('id')->on('auction_items')->onDelete('cascade');
            // $table->foreign('buyer_id')->references('id')->on('users')->onDelete('cascade');
            // $table->foreign('seller_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_transactions');
    }
};
