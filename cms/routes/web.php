<?php

use App\Actions\Fortify\Controllers\TwoFactorAuthenticatedSessionController;
use App\Http\Controllers\Articles\ArticleController;
use App\Http\Controllers\Auth\WalletAuthController;
use App\Http\Controllers\Auth\GuestController;
use App\Http\Controllers\Economy\WheelController;
use App\Http\Controllers\Economy\SlotsController;
use App\Http\Controllers\Economy\QuestController;
use App\Http\Controllers\Economy\MarketplaceController;
use App\Http\Controllers\Economy\AdminFurniController;
use App\Http\Controllers\Economy\AuctionController;
use App\Http\Controllers\Economy\FaucetController;
use App\Http\Controllers\Economy\ClubController;
use App\Http\Controllers\Articles\WebsiteArticleCommentsController;
use App\Http\Controllers\Badge\BadgeController;
use App\Http\Controllers\Client\FlashController;
use App\Http\Controllers\Client\NitroController;
use App\Http\Controllers\Community\LeaderboardController;
use App\Http\Controllers\Community\Staff\StaffController;
use App\Http\Controllers\Help\TicketController;
use App\Http\Controllers\Help\TicketReplyController;
use App\Http\Controllers\Miscellaneous\HomeController;
use App\Http\Controllers\Miscellaneous\InstallationController;
use App\Http\Controllers\Miscellaneous\LocaleController;
use App\Http\Controllers\Miscellaneous\LogoGeneratorController;
use App\Http\Controllers\Miscellaneous\MaintenanceController;
use App\Http\Controllers\Shop\ShopController;
use App\Http\Controllers\User\AccountSettingsController;
use App\Http\Controllers\User\BannedController;
use App\Http\Controllers\User\ForgotPasswordController;
use App\Http\Controllers\User\MeController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\ReferralController;
use App\Http\Controllers\User\UserReferralController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

// Language route
Route::get('/language/{locale}', LocaleController::class)->name('language.select');

// Installation routes
Route::prefix('installation')->controller(InstallationController::class)->group(function () {
    Route::get('/', 'index')->name('installation.index');
    Route::get('/step/{step}', 'showStep')->name('installation.show-step');

    Route::post('/start-installation', 'storeInstallationKey')->name('installation.start-installation');
    Route::post('/restart-installation', 'restartInstallation')->name('installation.restart');
    Route::post('/previous-step', 'previousStep')->name('installation.previous-step');
    Route::post('/save-step', 'saveStepSettings')->name('installation.save-step');
    Route::post('/complete', 'completeInstallation')->name('installation.complete');
});

// In-client (iframe) panels — authenticated by web_token, no CMS session required.
// BlockGuestActions: guests may VIEW (GET) every panel but cannot POST any action.
Route::middleware(['throttle:60,1', \App\Http\Middleware\BlockGuestActions::class])->group(function () {
    // Help & Support — Guide embed + Support Center (live-chat tickets)
    Route::get('/embed/help', [\App\Http\Controllers\Help\HelpEmbedController::class, 'embed'])->name('embed.help');
    Route::get('/embed/support/tickets', [\App\Http\Controllers\Help\SupportEmbedController::class, 'tickets'])->name('embed.support.tickets');
    // In-client privacy settings (not part of the Nitro me-menu protocol)
    Route::get('/embed/settings/friend-requests', [\App\Http\Controllers\Settings\UserSettingsEmbedController::class, 'getFriendRequests'])->name('embed.settings.friendrequests.get');
    Route::post('/embed/settings/friend-requests', [\App\Http\Controllers\Settings\UserSettingsEmbedController::class, 'setFriendRequests'])->name('embed.settings.friendrequests.set');
    Route::get('/embed/settings/rank-prefix', [\App\Http\Controllers\Settings\UserSettingsEmbedController::class, 'getRankPrefix'])->name('embed.settings.rankprefix.get');
    Route::post('/embed/settings/rank-prefix', [\App\Http\Controllers\Settings\UserSettingsEmbedController::class, 'setRankPrefix'])->name('embed.settings.rankprefix.set');

    Route::get('/embed/support/categories', [\App\Http\Controllers\Help\SupportEmbedController::class, 'categories'])->name('embed.support.categories');
    Route::get('/embed/support/unread', [\App\Http\Controllers\Help\SupportEmbedController::class, 'unread'])->name('embed.support.unread');
    Route::post('/embed/support/tickets', [\App\Http\Controllers\Help\SupportEmbedController::class, 'create'])->name('embed.support.create');
    Route::get('/embed/support/ticket', [\App\Http\Controllers\Help\SupportEmbedController::class, 'ticket'])->name('embed.support.ticket');
    Route::post('/embed/support/ticket/message', [\App\Http\Controllers\Help\SupportEmbedController::class, 'message'])->name('embed.support.message');
    Route::post('/embed/support/ticket/close', [\App\Http\Controllers\Help\SupportEmbedController::class, 'close'])->name('embed.support.close');
    // staff side (in-client Mod Tools) — guarded by isSupportStaff()
    Route::get('/embed/support/staff/tickets', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffTickets'])->name('embed.support.staff.tickets');
    Route::get('/embed/support/staff/ticket', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffTicket'])->name('embed.support.staff.ticket');
    Route::post('/embed/support/staff/message', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffMessage'])->name('embed.support.staff.message');
    Route::post('/embed/support/staff/close', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffClose'])->name('embed.support.staff.close');
    Route::post('/embed/support/staff/ban', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffBan'])->name('embed.support.staff.ban');
    Route::post('/embed/support/staff/unban', [\App\Http\Controllers\Help\SupportEmbedController::class, 'staffUnban'])->name('embed.support.staff.unban');

    Route::get('/embed/wheel', [WheelController::class, 'embed'])->name('embed.wheel');
    Route::post('/embed/wheel/spin', [WheelController::class, 'embedSpin'])->name('embed.wheel.spin');
    // Slot machine (room_gh15_cab1 arcade cabinet) — server-authoritative spins.
    Route::get('/embed/slots', [SlotsController::class, 'embed'])->name('embed.slots');
    Route::post('/embed/slots/spin', [SlotsController::class, 'spin'])->name('embed.slots.spin');

    // Per-model room mint stock for the in-client "Create room" popup.
    Route::get('/embed/room-stock', [\App\Http\Controllers\Economy\RoomStockController::class, 'stock'])->name('embed.room-stock');
    Route::get('/embed/quests', [QuestController::class, 'embed'])->name('embed.quests');
    Route::post('/embed/quests/claim', [QuestController::class, 'embedClaim'])->name('embed.quests.claim');

    // Custom marketplace — token-authed CMS backend for in-client iframe
    Route::get('/embed/market', [MarketplaceController::class, 'embed'])->name('embed.market');
    Route::get('/embed/market/inventory', [MarketplaceController::class, 'inventory'])->name('embed.market.inventory');
    Route::get('/embed/market/listings', [MarketplaceController::class, 'listings'])->name('embed.market.listings');
    Route::post('/embed/market/list', [MarketplaceController::class, 'list'])->name('embed.market.list');
    Route::post('/embed/market/buy', [MarketplaceController::class, 'buy'])->name('embed.market.buy');
    Route::post('/embed/market/hotel/intent', [MarketplaceController::class, 'hotelIntent'])->name('embed.market.hotel.intent');
    Route::post('/embed/market/hotel/confirm', [MarketplaceController::class, 'hotelConfirm'])->name('embed.market.hotel.confirm');
    Route::post('/embed/market/cancel', [MarketplaceController::class, 'cancel'])->name('embed.market.cancel');
    Route::post('/embed/market/admin-cancel', [MarketplaceController::class, 'adminCancel'])->name('embed.market.admin-cancel');
    Route::get('/embed/market/my-listings', [MarketplaceController::class, 'myListings'])->name('embed.market.my-listings');

    // In-game faucets — fired by Nitro client
    Route::post('/embed/faucet/heartbeat',  [FaucetController::class, 'heartbeat'])->name('embed.faucet.heartbeat');
    Route::post('/embed/faucet/room-visit', [FaucetController::class, 'roomVisit'])->name('embed.faucet.room-visit');
    Route::get('/embed/faucet/wallet',      [FaucetController::class, 'walletBalance'])->name('embed.faucet.wallet');

    // Stream TVs (self-hosted HLS via MediaMTX) — owner sets a TV's stream, anyone in the room watches
    Route::get('/embed/stream/config',  [\App\Http\Controllers\Economy\StreamController::class, 'config'])->name('embed.stream.config');
    Route::get('/embed/stream/my-key',  [\App\Http\Controllers\Economy\StreamController::class, 'myKey'])->name('embed.stream.my-key');
    // MediaMTX external auth hook (server-to-server) — gates OBS publishing to SC members
    Route::post('/embed/stream/auth',   [\App\Http\Controllers\Economy\StreamController::class, 'auth'])->middleware('throttle:600,1')->name('embed.stream.auth');

    // Admin tools — rank >= 6 enforced inside the controller
    Route::post('/embed/admin/delete-furni', [AdminFurniController::class, 'deleteFurni'])->name('embed.admin.delete-furni');

    // Solana Hotel Club (SC) — pay with real SOL. page() is the top-level popup (Phantom works there).
    Route::get('/club', [ClubController::class, 'page'])->name('club.page');
    Route::post('/club/intent', [ClubController::class, 'intent'])->name('club.intent');
    Route::get('/club/blockhash', [ClubController::class, 'blockhash'])->name('club.blockhash');
    Route::post('/club/verify', [ClubController::class, 'verify'])->name('club.verify');

    // Auction House — token-authed
    Route::get('/embed/auction', [AuctionController::class, 'embed'])->name('embed.auction');
    Route::get('/embed/auction/inventory', [AuctionController::class, 'inventory'])->name('embed.auction.inventory');
    Route::get('/embed/auction/listings', [AuctionController::class, 'listings'])->name('embed.auction.listings');
    Route::post('/embed/auction/list', [AuctionController::class, 'list'])->name('embed.auction.list');
    Route::post('/embed/auction/bid', [AuctionController::class, 'bid'])->name('embed.auction.bid');
    Route::post('/embed/auction/cancel', [AuctionController::class, 'cancel'])->name('embed.auction.cancel');
    Route::post('/embed/auction/admin-cancel', [AuctionController::class, 'adminCancel'])->name('embed.auction.admin-cancel');
    Route::get('/embed/auction/mine', [AuctionController::class, 'mine'])->name('embed.auction.mine');
});

// All routes within this group is protected by maintenance, ban and 2FA middleware
Route::middleware(['maintenance', 'check.ban', 'force.staff.2fa'])->group(function () {
    // Maintenance route
    Route::get('/maintenance', MaintenanceController::class)->name('maintenance.show');

    // Banned route
    Route::get('/banned', BannedController::class)->name('banned.show');

    // Exceptions to the 2FA check and must only be visited if not logged in
    Route::middleware(['guest', 'throttle:15,1'])->withoutMiddleware('force.staff.2fa')->group(function () {
        Route::get('/login', static fn () => to_route('welcome'))->name('login');
        Route::get('/', HomeController::class)->name('welcome');

        Route::get('/register', [RegisteredUserController::class, 'create']);

        Route::post('/register', [RegisteredUserController::class, 'store'])
            ->name('register');

        Route::get('/register/{referral_code}', UserReferralController::class)->name('register.referral');

        // Phantom (Solana) wallet authentication
        Route::post('/wallet/challenge', [WalletAuthController::class, 'challenge'])->name('wallet.challenge');
        Route::post('/wallet/authenticate', [WalletAuthController::class, 'authenticate'])->name('wallet.authenticate');
        Route::post('/wallet/register', [WalletAuthController::class, 'register'])->name('wallet.register');

        // Discreet password login for staff/admin (wallet login is the default)
        Route::get('/staff-login', fn () => view('auth.staff-login'))->name('staff.login');

        // "Log in as guest" — throwaway spectator account (emulator locks it down).
        // POST + CSRF stops prefetch/crawler drive-by creation; the hourly guests:cleanup
        // cron handles accumulation. A roomy per-IP cap just bounds scripted flooding.
        Route::post('/guest', [GuestController::class, 'login'])
            ->middleware('throttle:5,1') // limit throwaway guest-account creation per IP
            ->name('guest.login');

        // Password
        Route::get('forgot-password', ForgotPasswordController::class)->name('forgot.password.get');
        Route::post('forgot-password', [ForgotPasswordController::class, 'submitForgetPassword'])->name('forgot.password.post');
        Route::get('reset-password/{token}', [ForgotPasswordController::class, 'showResetPassword'])->name('reset.password.get');
        Route::post('reset-password/{token}', [ForgotPasswordController::class, 'submitResetPassword'])->name('reset.password.post');
    });

    // Can only be accessed if logged in
    Route::middleware('auth')->group(function () {
        // Daily Wheel
        Route::get('/wheel', [WheelController::class, 'index'])->name('wheel.index');
        Route::post('/wheel/spin', [WheelController::class, 'spin'])->name('wheel.spin')->middleware(['throttle:10,1', \App\Http\Middleware\BlockGuestActions::class]);

        // Daily Tasks ("quests")
        Route::get('/quests', [QuestController::class, 'index'])->name('quests.index');
        Route::post('/quests/claim', [QuestController::class, 'claim'])->name('quests.claim')->middleware(['throttle:30,1', \App\Http\Middleware\BlockGuestActions::class]);

        // Player Guide — same content as the in-client Guide popup (App\Support\GuideContent).
        Route::get('/guide', [\App\Http\Controllers\GuideController::class, 'index'])->name('guide.index');

        // Events — daily/weekly in-game events with a Solana prize pool.
        Route::get('/events', [\App\Http\Controllers\EventsController::class, 'index'])->name('events.index');

        // Wired guide — every in-game Wired item, grouped by what it does.
        Route::get('/wired', [\App\Http\Controllers\WiredController::class, 'index'])->name('wired.index');

        Route::prefix('user')->group(function () {
            Route::get('/me', MeController::class)->name('me.show');
            Route::get('/claim/referral-reward', ReferralController::class)->name('claim.referral-reward');

            // User settings routes
            Route::prefix('settings')->group(function () {
                Route::get('/account', [AccountSettingsController::class, 'edit'])->name('settings.account.show');
                Route::put('/account', [AccountSettingsController::class, 'update'])->name('settings.account.update');
                // Password settings, Session logs and Two factor routes removed (features disabled).
            });
        });

        // Drawbadge — paid in SOL (intent + on-chain verify, same flow as Solana Club); admins create for free
        Route::get('/draw-badge', [BadgeController::class, 'show'])->name('draw-badge');
        Route::post('/badge/intent', [BadgeController::class, 'intent'])->name('badge.intent');
        Route::post('/badge/verify', [BadgeController::class, 'verify'])->name('badge.verify');
        Route::post('/badge/free', [BadgeController::class, 'free'])->name('badge.free');

        // Profiles
        Route::get('/profile/{user:username}', ProfileController::class)->name('profile.show');
        // Guestbook removed (feature disabled) — routes intentionally deleted so it can't be posted to.

        // Community routes
        Route::prefix('community')->group(function () {

            // Allowed to be visited without being logged in
            Route::withoutMiddleware('auth')->group(function () {
                Route::get('/articles', [ArticleController::class, 'index'])->name('article.index');
                Route::get('/article/{article:slug}', [ArticleController::class, 'show'])->name('article.show');
            });

            Route::get('/staff', StaffController::class)->name('staff.index');



            Route::post('/article/{article:slug}/comment', [WebsiteArticleCommentsController::class, 'store'])->name('article.comment.store');
            Route::delete('/article/{comment}/comment', [WebsiteArticleCommentsController::class, 'destroy'])->name('article.comment.destroy');
            Route::post('/article/{article:slug}/toggle-reaction', [ArticleController::class, 'toggleReaction'])
                ->name('article.toggle-reaction')
                ->middleware('throttle:30,1');
        });

        // Leaderboard routes
        Route::get('/leaderboard', LeaderboardController::class)->name('leaderboard.index');

        // Shop routes
        Route::prefix('shop')->group(function () {
            Route::get('/{category:slug?}', ShopController::class)->name('shop.index');

            Route::post('/purchase/{package}', [ShopController::class, 'purchase'])->name('shop.buy');
        });

        // Help center
        Route::prefix('help-center')->as('help-center.')->withoutMiddleware('check.ban')->group(function () {

            Route::prefix('tickets')->as('ticket.')->group(function () {
                Route::get('/create', [TicketController::class, 'create'])->name('create');
                Route::post('/store', [TicketController::class, 'store'])->name('store');

                Route::get('/show/{ticket}', [TicketController::class, 'show'])->name('show');
                Route::get('/edit/{ticket}', [TicketController::class, 'edit'])->name('edit');
                Route::put('/edit/{ticket}', [TicketController::class, 'update'])->name('update');
                Route::delete('/delete/{ticket}', [TicketController::class, 'destroy'])->name('destroy');

                Route::put('/toggle-status/{ticket}', [TicketController::class, 'toggleTicketStatus'])->name('toggle-status');

                Route::post('/reply/{ticket}/store', [TicketReplyController::class, 'store'])->name('reply.store');
                Route::delete('/reply/{reply}/delete', [TicketController::class, 'destroy'])->name('reply.destroy');

                // All open tickets
                Route::get('/all', [TicketController::class, 'index'])->name('index');
            });

        });


        // Client route
        Route::prefix('game')->middleware(['findretros.redirect', 'vpn.checker'])->group(function () {
            Route::get('/nitro', NitroController::class)->name('nitro-client');
            Route::get('/flash', FlashController::class)->name('flash-client');
        });

        // Logo generator
        Route::get('/logo-generator', [LogoGeneratorController::class, 'index'])->name('logo-generator.index');
        Route::post('/logo-generator', [LogoGeneratorController::class, 'store'])->name('store.generated-logo');
    });
});

if (Features::enabled(Features::twoFactorAuthentication())) {
    $twoFactorLimiter = config('fortify.limiters.two-factor');

    Route::post('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])
        ->middleware(
            array_filter([
                'guest:' . config('fortify.guard'),
                $twoFactorLimiter ? 'throttle:' . $twoFactorLimiter : null,
            ]),
        );
}

