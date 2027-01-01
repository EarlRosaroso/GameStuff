<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// No down(): a rollback would drop watchlists that are saved nowhere else
return new class extends Migration
{
    public function up(): void
    {
        // Each row has one of the two item ids
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `watchlist_items` (
              `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
              `user_id` bigint(20) unsigned NOT NULL,
              `market_item_id` bigint(20) unsigned DEFAULT NULL,
              `auction_item_id` bigint(20) unsigned DEFAULT NULL,
              `notified_end_time` datetime DEFAULT NULL,
              `created_at` timestamp NULL DEFAULT NULL,
              `updated_at` timestamp NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `watchlist_items_user_id_market_item_id_unique` (`user_id`,`market_item_id`),
              UNIQUE KEY `watchlist_items_user_id_auction_item_id_unique` (`user_id`,`auction_item_id`),
              KEY `watchlist_items_market_item_id_foreign` (`market_item_id`),
              KEY `watchlist_items_auction_item_id_foreign` (`auction_item_id`),
              CONSTRAINT `watchlist_items_auction_item_id_foreign` FOREIGN KEY (`auction_item_id`) REFERENCES `auction_items` (`id`) ON DELETE CASCADE,
              CONSTRAINT `watchlist_items_market_item_id_foreign` FOREIGN KEY (`market_item_id`) REFERENCES `market_items` (`id`) ON DELETE CASCADE,
              CONSTRAINT `watchlist_items_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }
};
