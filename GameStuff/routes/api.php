<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Market\MarketBotController;
use App\Http\Controllers\Auction\AuctionItemController;
use App\Http\Controllers\Auction\AuctionBidController;
use App\Http\Controllers\Auction\AuctionBotController;
use App\Http\Controllers\ItemViewController;

// /routes/api.php

/*
|--------------------------------------------------------------------------
| API Routes (JSON only)
|--------------------------------------------------------------------------
| These routes are stateless and return JSON responses only.
| They are automatically prefixed with /api.
|--------------------------------------------------------------------------
*/

// Authenticated user info
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Market Bot Helpers
|--------------------------------------------------------------------------
*/
// Polled by the pages: returns only the trade status
Route::get('/steam/trade-status/db/{id}', [MarketBotController::class, 'tradeStatusByDbId']);

Route::middleware('internal')->group(function () {
    Route::post('/bot/update-status', [MarketBotController::class, 'updateStatus']);
    Route::get('/bot/item/{id}', [MarketBotController::class, 'getItemByDbId']);
    Route::get('/bot/item-by-assetid/{assetid}', [MarketBotController::class, 'getItemByAssetId']);
    Route::get('/bot/item-by-class/{classid}/{instanceid}', [MarketBotController::class, 'getItemByClassInstance']);
});

/*
|--------------------------------------------------------------------------
| Auction Bot Helpers
|--------------------------------------------------------------------------
*/
// Polled by the pages: returns only the trade status
Route::get('/auction-bot/trade-status/db/{id}', [AuctionBotController::class, 'auctionTradeStatusByDbId']);

Route::middleware('internal')->group(function () {
    Route::post('/auction-bot/update-status-auction', [AuctionBotController::class, 'updateStatusAuction']);
    Route::get('/auction-bot/item/{id}', [AuctionBotController::class, 'getAuctionItemByDbId']);
    Route::get('/auction-bot/item-by-assetid/{assetid}', [AuctionBotController::class, 'getAuctionItemByAssetId']);
    Route::get('/auction-bot/item-by-class/{classid}/{instanceid}', [AuctionBotController::class, 'getAuctionItemByClassInstance']);
});

/*
|--------------------------------------------------------------------------
| Auction Bidding & Items
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Leaderboard & bid history
    Route::get('/auction/{id}/leaderboard', [AuctionBidController::class, 'leaderboard']);
    Route::get('/auction/{id}/bid-history', [AuctionBidController::class, 'bidHistory']);

    // End auction
    Route::post('/auction/{id}/end', [AuctionBidController::class, 'endAuction'])->middleware('is_admin');

    // Auction items
    Route::post('/auction-items', [AuctionItemController::class, 'store']);
    Route::get('/auction-items/{id}/leaderboard', [AuctionItemController::class, 'getLeaderboard']);
});

/*
|--------------------------------------------------------------------------
| Item View Tracking
|--------------------------------------------------------------------------
*/
Route::post('/item-view/join', [ItemViewController::class, 'join']);
Route::post('/item-view/leave', [ItemViewController::class, 'leave']);
Route::post('/item-view/notify-trading', [ItemViewController::class, 'notifyTradingStarted']);
Route::get('/item-view/viewer-count/{itemId}', [ItemViewController::class, 'getViewerCount']);
Route::get('/item-view/active-viewers/{itemId}', [ItemViewController::class, 'getActiveViewers']);