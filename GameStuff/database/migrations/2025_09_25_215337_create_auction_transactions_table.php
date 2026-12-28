<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::create('auction_transactions', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('auction_item_id');
        $table->unsignedBigInteger('buyer_id');
        $table->unsignedBigInteger('seller_id');
        $table->bigInteger('price');
        $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
        $table->timestamps();

        $table->foreign('auction_item_id')->references('id')->on('auction_items')->onDelete('cascade');
        $table->foreign('buyer_id')->references('id')->on('users')->onDelete('cascade');
        $table->foreign('seller_id')->references('id')->on('users')->onDelete('cascade');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auction_transactions');
    }
};
