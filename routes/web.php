<?php

use App\Http\Controllers\Admin\CommissionController as AdminCommissionController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ModerationController as AdminModerationController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\VerificationController as AdminVerificationController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Dev\DashboardController;
use App\Http\Controllers\Dev\GameController;
use App\Http\Controllers\Dev\IapController;
use App\Http\Controllers\Dev\PayoutController;
use App\Http\Controllers\Dev\PromotionController;
use App\Http\Controllers\Dev\SalesController;
use App\Http\Controllers\Dev\SettingController;
use App\Http\Controllers\Dev\TagController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/store', [StoreController::class, 'index'])->name('store.index');
Route::get('/store/{game:slug}', [StoreController::class, 'show'])->name('store.show');

Route::get('/community', [CommunityController::class, 'index'])->name('community.index');

Route::post('/webhooks/payment', [PaymentWebhookController::class, 'handle'])->name('webhooks.payment');
Route::post('/cron/transactions-expire', [CronController::class, 'expireTransactions'])->name('cron.transactions-expire');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/showcase/{library}', [ProfileController::class, 'showcase'])
        ->where('library', '[0-9]{1,18}')
        ->name('profile.showcase');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaksi:order_id}', [TransactionController::class, 'show'])->name('transactions.show');

    Route::post('/checkout/{type}/{id}', [CheckoutController::class, 'store'])
        ->whereIn('type', ['game', 'iap'])
        ->where('id', '[0-9]{1,18}')
        ->name('checkout.store');
    Route::get('/checkout/{transaksi:order_id}', [CheckoutController::class, 'summary'])->name('checkout.summary');
    Route::post('/checkout/{transaksi:order_id}/pay', [CheckoutController::class, 'pay'])->name('checkout.pay');
    Route::post('/checkout/{transaksi:order_id}/cancel', [CheckoutController::class, 'cancel'])->name('checkout.cancel');
    Route::get('/checkout/{transaksi:order_id}/result', [CheckoutController::class, 'result'])->name('checkout.result');
    Route::get('/gateway/{transaksi:order_id}', [GatewayController::class, 'show'])->name('gateway.show');
    Route::post('/gateway/{transaksi:order_id}/complete', [GatewayController::class, 'complete'])->name('gateway.complete');
});

Route::middleware(['auth', 'role:developer'])->prefix('dev')->name('dev.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
    Route::get('/games/create', [GameController::class, 'create'])->name('games.create');
    Route::post('/games', [GameController::class, 'store'])->name('games.store');
    Route::get('/games/{game}/edit', [GameController::class, 'edit'])->where('game', '[0-9]{1,18}')->name('games.edit');
    Route::put('/games/{game}', [GameController::class, 'update'])->where('game', '[0-9]{1,18}')->name('games.update');
    Route::post('/games/{game}/archive', [GameController::class, 'archive'])->where('game', '[0-9]{1,18}')->name('games.archive');
    Route::post('/games/{game}/iaps', [IapController::class, 'store'])->where('game', '[0-9]{1,18}')->name('iaps.store');
    Route::put('/iaps/{iap}', [IapController::class, 'update'])->where('iap', '[0-9]{1,18}')->name('iaps.update');
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts.index');
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
    Route::get('/sales/export', [SalesController::class, 'export'])->name('sales.export');
    Route::get('/promotion', [PromotionController::class, 'index'])->name('promotion.index');
    Route::post('/promotion', [PromotionController::class, 'store'])->name('promotion.store');
    Route::delete('/promotion/{promotion}', [PromotionController::class, 'destroy'])->where('promotion', '[0-9]{1,18}')->name('promotion.destroy');
    Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
    Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
    Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->where('tag', '[0-9]{1,18}')->name('tags.destroy');
    Route::post('/tags/{tag}/attach', [TagController::class, 'attach'])->where('tag', '[0-9]{1,18}')->name('tags.attach');
    Route::post('/tags/{tag}/detach', [TagController::class, 'detach'])->where('tag', '[0-9]{1,18}')->name('tags.detach');
});
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/verification', [AdminVerificationController::class, 'index'])->name('verification.index');
    Route::post('/verification/{user}', [AdminVerificationController::class, 'update'])->where('user', '[0-9]{1,18}')->name('verification.update');
    Route::get('/moderation', [AdminModerationController::class, 'index'])->name('moderation.index');
    Route::get('/moderation/export', [AdminModerationController::class, 'export'])->name('moderation.export');
    Route::get('/moderation/{game}', [AdminModerationController::class, 'show'])->where('game', '[0-9]{1,18}')->name('moderation.show');
    Route::post('/moderation/{game}', [AdminModerationController::class, 'update'])->where('game', '[0-9]{1,18}')->name('moderation.update');
    Route::get('/commission', [AdminCommissionController::class, 'index'])->name('commission.index');
    Route::post('/commission', [AdminCommissionController::class, 'store'])->name('commission.store');
    Route::delete('/commission/{komisi}', [AdminCommissionController::class, 'destroy'])->where('komisi', '[0-9]{1,18}')->name('commission.destroy');
    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{developer}', [AdminPayoutController::class, 'store'])->where('developer', '[0-9]{1,18}')->name('payouts.store');
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');
});

Route::middleware('auth')->group(function () {
    Route::post('/community/posts', [CommunityController::class, 'store'])->name('community.posts.store');
    Route::post('/posts/{post}/vote', [VoteController::class, 'store'])->where('post', '[0-9]{1,18}')->name('posts.vote');
    Route::post('/wishlist/{game}', [WishlistController::class, 'toggle'])->where('game', '[0-9]{1,18}')->name('wishlist.toggle');
    Route::get('/games/{game:slug}/download', [DownloadController::class, 'show'])->name('games.download');
});
