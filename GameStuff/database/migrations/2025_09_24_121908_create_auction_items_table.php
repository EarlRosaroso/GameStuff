<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auction_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // reference to a listing if needed (similar to your schema style)
            $table->unsignedBigInteger('listing_id')->nullable();

            // Steam item–like fields (kept consistent with steam_items)
            $table->string('steam_asset_id');
            $table->string('classid');
            $table->string('instanceid');
            $table->string('name');
            $table->longText('embedding')->nullable();
            $table->string('icon_url');
            $table->integer('appid');
            $table->string('contextid');
            $table->string('rarity')->nullable();
            $table->text('tags')->nullable();
            $table->text('lore')->nullable();
            $table->enum('bot_status', [
                'holding', 'pending', 'trading', 'cancelled', 'delivered', 'returned'
            ])->default('holding');
            $table->string('listing_status')->nullable();
            $table->dateTime('trade_locked_until')->nullable();
            $table->boolean('is_sold')->default(false);

            // Auction-specific fields
            $table->unsignedBigInteger('starting_bid'); // same style as `price` in steam_items
            $table->unsignedBigInteger('current_bid')->nullable();
            $table->unsignedBigInteger('buyout_price')->nullable();
            $table->unsignedBigInteger('reserve_price')->nullable();
            $table->foreignId('highest_bidder_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('end_time');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auction_items');
    }
};
