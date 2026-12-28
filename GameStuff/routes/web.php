<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    Auth\LoginController, Auth\RegisterController, DashboardController,
    AdminController, ProfileController, SteamLoginController, 
    SteamInventoryController, Market\MarketItemController, Market\MarketBuyController, 
    Market\MarketReturnController, AccountController, MessageController, 
    MessageApiController, NotificationController, UserListingController, 
    GuestDashboardController, UserListingHistoryController, TwoFactorController, 
    ReportController, Auction\AuctionItemController, Auction\AuctionBidController, 
    MarketController, SteamSearchController, Auction\AuctionReturnController, 
    Auction\AuctionAcceptController, Admin\AccountManagementController,
    Admin\BotInventoryController, Auth\ForgotPasswordController, Admin\BotItemManagementController,
    Admin\SystemAnnouncementsController, TopUpController, Admin\UserTransactionsController,
    AuctionController, BlockedUserController, UserStatusController,
    UserRatingController, TopUpHistoryController, Admin\AdminTopUpHistoryController,
    CashOutController,
};

// /routes/web.php

// ──────────────────────────────
// Public Routes
// ──────────────────────────────

// Home & Guest Dashboard
Route::get('/', [GuestDashboardController::class, 'index'])->name('home');
Route::get('/guest/dashboard', [GuestDashboardController::class, 'index'])->name('guest.dashboard');

// Auth
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ──────────────────────────────
// Email Verification After Registration
// ──────────────────────────────

// show verification form (2FA during registration)
Route::get('/register/verify', [RegisterController::class, 'showVerificationForm'])
    ->name('register.verify.form');

// submit verification code to finalize registration
Route::post('/register/verify', [RegisterController::class, 'verifyCode'])
    ->name('register.verify.code');

// resend code while registration is pending
Route::post('/register/resend-code', [RegisterController::class, 'resendVerificationCode'])
    ->name('register.resend.code');

// 2FA for Forgot Password function Start
Route::get('/forgot-password', [ForgotPasswordController::class, 'showVerifyPage'])->name('password.verify.form');
Route::post('/forgot-password/send-code', [ForgotPasswordController::class, 'sendCode'])->name('password.send.code');
Route::post('/forgot-password/verify-code', [ForgotPasswordController::class, 'verifyCode'])->name('password.verify.code');
// 2FA for Forgot Password function End

// 2FA Login Routes
Route::get('/2fa/verify', [LoginController::class, 'showVerificationForm'])->name('2fa.verify');
Route::post('/2fa/verify', [LoginController::class, 'verifyTwoFactor'])->name('2fa.verify');
Route::post('/2fa/resend', [LoginController::class, 'resendTwoFactorCode'])->name('2fa.resend');

// Public Profile
Route::get('/profile/{username}', [ProfileController::class, 'showPublic'])->name('profile.public');

// Steam Auth
Route::get('/auth/steam', [SteamLoginController::class, 'redirectToSteam'])->name('steam.login');
Route::get('/auth/steam/callback', [SteamLoginController::class, 'handleSteamCallback'])->name('steam.callback');

// Steam Item / Auction Item Views
Route::get('item/{appid}/{classid}/{instanceid}/{assetid}', [SteamInventoryController::class, 'showItem'])->name('user.view-item');
Route::get('/auction-item/{appid}/{classid}/{instanceid}/{assetid}', [AuctionItemController::class, 'showAuctionItem'])->name('user.view-auction-item');

// Search Listings
Route::get('/search-ai', [SteamSearchController::class, 'searchAI']);
Route::get('/search-db', [SteamSearchController::class, 'searchDB']);

// Place Bid
Route::post('/auction/{id}/bid', [AuctionBidController::class, 'placeBid'])
    ->middleware('auth')
    ->name('auction.place-bid');

// Webhook for PayMongo (no login: verified by its signature)
Route::post('/topup/webhook', [TopUpController::class, 'handleWebhook'])->name('topup.webhook');

// Update user balance
Route::middleware('auth')->get('/user/balance', function () {
    $user = auth()->user();
    return response()->json([
        'success' => true,
        'balance' => $user->gs_coins ?? 0,
    ]);
});

// ──────────────────────────────
// Protected Routes (Requires Login)
// ──────────────────────────────
Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    // Account
    Route::post('/account/change-password', [AccountController::class, 'changePassword'])->name('account.change-password');
    Route::post('/account/change-email', [AccountController::class, 'changeEmail'])->name('account.change-email');

    // Cashout
    Route::get('/cashout/request', [CashOutController::class, 'create'])->name('cashout.create');
    Route::post('/cashout/store', [CashOutController::class, 'store'])->name('cashout.store');
    Route::get('/cashout/history', [CashOutController::class, 'history'])->name('cashout.history');

    // Top-up Routes
    Route::prefix('/topup')->group(function () {
        // Show top-up page
        Route::get('/', function () {
            return view('user.topup-page');
        })->name('topup.page');

        Route::get('/user/topup-history', [TopUpHistoryController::class, 'index'])
            ->name('user.topup.history')
            ->middleware('auth');
        
        // Create payment intent
        Route::post('/create-payment', [TopUpController::class, 'createPayment'])->name('topup.create-payment');
        
        // Payment status pages
        Route::get('/payment-success/{top_up}', [TopUpController::class, 'paymentSuccess'])->name('topup.payment-success');
        Route::get('/payment-failed', [TopUpController::class, 'paymentFailed'])->name('topup.payment-failed');
        
        // Get transaction details (for frontend)
        Route::get('/transaction/{top_up}', [TopUpController::class, 'getTransaction'])->name('topup.transaction');
    });


    // Email/Password update w/ 2FA
    Route::get('/account/verify', [AccountController::class, 'showVerificationForm'])->name('account.verify.form');
    Route::post('/account/verify', [AccountController::class, 'verifyChange'])->name('account.verify.submit');
    Route::post('/account/resend', [AccountController::class, 'resendCode'])->name('account.resend.code');

    // User Dashboard & Profile
    Route::get('/user/dashboard', [DashboardController::class, 'dashboard'])->name('user.dashboard');
    Route::get('/user/profile', [ProfileController::class, 'show'])->name('user.profile');
    Route::post('/user/profile', [ProfileController::class, 'update'])->name('user.profile.update');

    // User Chats
    Route::get('/user/{user}/message', [MessageController::class, 'showChat'])->name('user.message');
    Route::get('/chat/{user}', [MessageController::class, 'showChat']);
    Route::post('/messages/store', [MessageApiController::class, 'store']);
    Route::post('/chat/seen', [MessageApiController::class, 'markAsSeen'])->name('chat.seen');
    Route::post('/messages/mark-seen', [MessageApiController::class, 'markAsSeen']);

    Route::post('/block-user', [BlockedUserController::class, 'createOrToggle'])
        ->name('block.user')
        ->middleware('auth');

    // User Ratings 

    // Submit or update a rating
    Route::post('/user/rate', [UserRatingController::class, 'rate'])
        ->middleware('auth')
        ->name('user.rate');

    // Get average rating for a user
    Route::get('/user/{id}/average-rating', [UserRatingController::class, 'averageRating'])
        ->name('user.average-rating');

    // Optional: Get all ratings given by the logged-in user
    Route::get('/user/my-ratings', [UserRatingController::class, 'myRatings'])
        ->middleware('auth')
        ->name('user.my-ratings');
    
    // Notifications
    Route::get('/api/notifications', [NotificationController::class, 'index'])->name('api.notifications');
    Route::post('/api/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('api.notifications.mark-all-read');
    Route::post('/api/notifications/mark-all-from/{userId}', [NotificationController::class, 'markAllFromUser'])->name('api.notifications.mark-all-from-user');
    Route::get('/notifications', [NotificationController::class, 'allNotifications'])->name('user.notifications');
    Route::post('/notifications/read/{id}', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/save', [NotificationController::class, 'save']);

    // Steam Inventory / Item Actions
    Route::get('/steam/inventory', [SteamInventoryController::class, 'show'])->name('steam.inventory');
    Route::post('/steam/items/store', [MarketItemController::class, 'store'])->name('steam.items.store');
    Route::post('/item/{id}/buy', [MarketBuyController::class, 'buy'])->name('item.buy');
    Route::post('/item/{id}/return', [MarketReturnController::class, 'returnItem'])->name('item.return');
    Route::get('/bot/pending-items', [MarketItemController::class, 'pendingItems']);

    // User Market Listings
    Route::prefix('/market-listings')->group(function () {
        Route::get('/', [UserListingController::class, 'showMarketListings'])->name('user.market-listings');
        Route::put('/{id}/update-price', [UserListingController::class, 'updatePrice'])->name('user.market-listings.update-price');
        Route::get('/market-history', [UserListingHistoryController::class, 'marketHistory'])->name('user.market-history');
    });

    // User Auction Listings
    Route::prefix('user')->group(function() {
        Route::get('auction-listings', [UserListingController::class, 'showAuctionListings'])->name('user.auction-listings');
        Route::get('/auction-history', [AuctionController::class, 'showHistory'])->name('user.auction-history');
        Route::post('/auction/relist/{id}', [UserListingController::class, 'relist'])->name('auction.relist');
    });

    // Auctions (HTML views only)
    Route::prefix('/auction')->group(function () {
        Route::post('/items/store', [AuctionItemController::class, 'store'])->name('auction.items.store');
        Route::post('/{id}/end', [AuctionItemController::class, 'endAuction'])->name('auction.end');
        Route::put('/{id}/update-starting-bid', [UserListingController::class, 'updateStartingBid'])->name('user.auction-listings.update-starting-bid');
        Route::post('/{id}/return', [AuctionReturnController::class, 'returnAuctionItem'])->name('auction.return');
        Route::get('/{id}/receive', [AuctionItemController::class, 'showAuctionReceiveById'])->name('auction.receive');
        Route::post('/{id}/receive', [AuctionAcceptController::class, 'accept'])->name('auction.accept');
        Route::get('/{id}', [AuctionItemController::class, 'showAuctionById'])->name('auction.show');
    });

    // Leaderboard (HTML view)
    Route::get('/auctions/{id}/leaderboard', [AuctionItemController::class, 'getLeaderboard'])->name('auction.leaderboard');

    // Reports
    Route::prefix('/reports')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/create/general', [ReportController::class, 'createGeneralReport'])->name('reports.create.general');
        Route::get('/create/user', [ReportController::class, 'createUserReport'])->name('reports.create.user');
        Route::post('/', [ReportController::class, 'store'])->name('reports.store');
        Route::post('/{id}/resolve', [ReportController::class, 'resolve'])->name('reports.resolve');
    });

    // Admin
    Route::middleware(['is_admin'])->group(function () {
        Route::get('/admin', [AdminController::class, 'index']);
        Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/reports', [ReportController::class, 'adminIndex'])->name('admin.reports');
        Route::get('/bot-inventory', [BotInventoryController::class, 'show'])->name('admin.bot.inventory');
        Route::get('/admin/gamestuff-inventory', [BotItemManagementController::class, 'index'])->name('admin.gamestuff.inventory');
        Route::get('/system-announcements', [SystemAnnouncementsController::class, 'index'])->name('admin.system-announcements');
        Route::get('/admin/user-transactions', [UserTransactionsController::class, 'index'])->name('admin.user-transactions.index');
        Route::get('/view-topup-reports', [AdminTopUpHistoryController::class, 'reports'])->name('admin.view.topup.reports');
        Route::get('/view-topup-stats', [AdminTopUpHistoryController::class, 'stats'])->name('admin.view.topup.stats');
        Route::get('/admin/cashouts', [CashOutController::class, 'adminView'])->name('admin.cashouts');

        // Account Management
        Route::get('/admin/accounts', [AccountManagementController::class, 'index'])->name('admin.accounts.index');

        // Appy Account Ban
        Route::post('/admin/accounts/{user}/apply-ban', [AccountManagementController::class, 'applyBan'])
            ->name('admin.accounts.applyBan');

        // Reverse Account Ban
        Route::post('/admin/accounts/{user}/reverse-ban', [AccountManagementController::class, 'reverseBan'])
            ->name('admin.accounts.reverseBan');

        // System Announcements notifications create
        Route::post('/system-announcements', [SystemAnnouncementsController::class, 'store'])->name('admin.system-announcements.store');
        
        // Respond/Reply to user reports via gmail
        Route::post('/reports/{id}/respond', [ReportController::class, 'respond'])->name('reports.respond');

        // Close/Resolve Reports
        Route::post('/{id}/resolve', [ReportController::class, 'resolve'])->name('reports.resolve');
        
        // User ban status checker
        Route::post('/user/status/check', [UserStatusController::class, 'checkRestrictions'])->name('user.status.check');

        // Approve/Reject gscoins cashout request
        Route::put('/admin/cashout/update/{id}', [CashOutController::class, 'update'])->name('admin.cashout.update');

    });
    
    // Two-Factor Authentication
    Route::get('/user/two-factor/setup', [TwoFactorController::class, 'showSetupForm'])->name('two-factor.setup');
    Route::post('/user/two-factor/send-code', [TwoFactorController::class, 'sendVerificationCode'])->name('two-factor.send-code');
    Route::post('/user/two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::delete('/user/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
    Route::post('/user/two-factor/recovery-codes', [TwoFactorController::class, 'generateNewRecoveryCodes'])->name('two-factor.recovery-codes');
    Route::post('/user/two-factor/resend-code', [TwoFactorController::class, 'resendCode'])->name('two-factor.resend-code');

    // Test Gmail 2FA (dev utility)
    Route::get('/test-gmail-2fa', function () {
        try {
            $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            \Log::info("Testing Gmail 2FA - Code: {$code}");

            \Mail::send('emails.two-factor-code', ['code' => $code], function ($message) {
                $message->to(auth()->user()->email)
                        ->subject('Your Two-Factor Authentication Code - GameStuff');
            });

            return "Gmail test sent! Check your email for code: {$code}";
        } catch (\Exception $e) {
            \Log::error('Gmail test failed: ' . $e->getMessage());
            return "Gmail Error: " . $e->getMessage();
        }
    });

    // Market (HTML views)
    Route::get('/market/history', [MarketController::class, 'showHistory'])->name('user.market-history');
    Route::get('/market/statistics', [MarketController::class, 'showStatistics'])->name('user.market-statistics');

    Route::get('/user/auction-statistics', [AuctionController::class, 'showStatistics'])->name('user.auction-statistics');

    // Fallback for unknown routes inside auth group
    Route::fallback(function () {
        return redirect()->route('user.dashboard');
    });

    // Auction view (HTML)
    Route::get('/auction/{id}', [AuctionItemController::class, 'showAuctionById'])->name('auction.show');

    // Notifications quick action
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
});