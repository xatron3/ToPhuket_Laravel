<?php

use App\Http\Controllers\Admin\AdBannerController;
use App\Http\Controllers\Admin\AdOrderController;
use App\Http\Controllers\Admin\AdProductController;
use App\Http\Controllers\Admin\AffiliateController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FormSubmissionController;
use App\Http\Controllers\Admin\GoogleReviewController;
use App\Http\Controllers\Admin\HotelImportController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MonthlyGuideController;
use App\Http\Controllers\Admin\NotFoundLogController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PushController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TermController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContentController as PublicContentController;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin area (/admin)
|--------------------------------------------------------------------------
| Loaded before the public catch-all `/{slug}` route. There is no public
| registration: sign-in uses the standard session guard and only accounts
| flagged as admins may enter.
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        /* Content entries */
        $typePattern = implode('|', array_keys(Content::TYPE_MODELS));

        Route::prefix('contents/{type}')->name('contents.')->group(function () use ($typePattern) {
            Route::get('/', [ContentController::class, 'index'])->where('type', $typePattern)->name('index');
            Route::get('create', [ContentController::class, 'create'])->where('type', $typePattern)->name('create');
            Route::post('/', [ContentController::class, 'store'])->where('type', $typePattern)->name('store');
            Route::get('{id}/edit', [ContentController::class, 'edit'])->where('type', $typePattern)->whereNumber('id')->name('edit');
            Route::get('{id}/preview', [PublicContentController::class, 'preview'])->where('type', $typePattern)->whereNumber('id')->name('preview');
            Route::put('{id}', [ContentController::class, 'update'])->where('type', $typePattern)->whereNumber('id')->name('update');
            Route::delete('{id}', [ContentController::class, 'destroy'])->where('type', $typePattern)->whereNumber('id')->name('destroy');
        });

        /* Homepage "Phuket by Month" custom highlights */
        Route::get('monthly-guide', [MonthlyGuideController::class, 'edit'])->name('monthly-guide.edit');
        Route::put('monthly-guide', [MonthlyGuideController::class, 'update'])->name('monthly-guide.update');

        /* Hotel prompt export / JSON import (ChatGPT) */
        Route::get('hotels/import', [HotelImportController::class, 'index'])->name('hotels.import');
        Route::post('hotels/import', [HotelImportController::class, 'import'])->name('hotels.import.store');

        /* Push to live (dev / staging -> live content sync) */
        Route::get('push', [PushController::class, 'index'])->name('push.index');
        Route::put('push/settings', [PushController::class, 'updateSettings'])->name('push.settings.update');
        Route::post('push/test', [PushController::class, 'testConnection'])->name('push.test');
        Route::post('push', [PushController::class, 'store'])->name('push.store');

        /* Media library */
        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::get('media/picker', [MediaController::class, 'picker'])->name('media.picker');
        Route::get('media/{id}/edit', [MediaController::class, 'edit'])->whereNumber('id')->name('media.edit');
        Route::put('media/{id}', [MediaController::class, 'update'])->whereNumber('id')->name('media.update');
        Route::delete('media/{id}', [MediaController::class, 'destroy'])->whereNumber('id')->name('media.destroy');

        /* Taxonomies */
        Route::get('terms', [TermController::class, 'index'])->name('terms.index');
        Route::get('terms/create', [TermController::class, 'create'])->name('terms.create');
        Route::post('terms', [TermController::class, 'store'])->name('terms.store');
        Route::get('terms/{id}/edit', [TermController::class, 'edit'])->whereNumber('id')->name('terms.edit');
        Route::put('terms/{id}', [TermController::class, 'update'])->whereNumber('id')->name('terms.update');
        Route::delete('terms/{id}', [TermController::class, 'destroy'])->whereNumber('id')->name('terms.destroy');

        /* Legacy 301 redirects */
        Route::get('redirects', [RedirectController::class, 'index'])->name('redirects.index');
        Route::get('redirects/create', [RedirectController::class, 'create'])->name('redirects.create');
        Route::post('redirects', [RedirectController::class, 'store'])->name('redirects.store');
        Route::get('redirects/{id}/edit', [RedirectController::class, 'edit'])->whereNumber('id')->name('redirects.edit');
        Route::put('redirects/{id}', [RedirectController::class, 'update'])->whereNumber('id')->name('redirects.update');
        Route::delete('redirects/{id}', [RedirectController::class, 'destroy'])->whereNumber('id')->name('redirects.destroy');

        /* 404 log: missing URLs visitors requested */
        Route::get('not-found', [NotFoundLogController::class, 'index'])->name('not-found.index');
        Route::delete('not-found', [NotFoundLogController::class, 'clear'])->name('not-found.clear');
        Route::delete('not-found/{id}', [NotFoundLogController::class, 'destroy'])->whereNumber('id')->name('not-found.destroy');

        /* Contact form submissions */
        Route::get('submissions', [FormSubmissionController::class, 'index'])->name('submissions.index');
        Route::get('submissions/{id}', [FormSubmissionController::class, 'show'])->whereNumber('id')->name('submissions.show');
        Route::delete('submissions/{id}', [FormSubmissionController::class, 'destroy'])->whereNumber('id')->name('submissions.destroy');

        /* Reviews: moderation and external Google Places imports */
        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::get('reviews/google', [GoogleReviewController::class, 'index'])->name('reviews.google.index');
        Route::post('reviews/google/{content:id}', [GoogleReviewController::class, 'sync'])->whereNumber('content')->name('reviews.google.sync');
        Route::put('reviews/{id}/status', [ReviewController::class, 'updateStatus'])->whereNumber('id')->name('reviews.status');
        Route::delete('reviews/{id}', [ReviewController::class, 'destroy'])->whereNumber('id')->name('reviews.destroy');

        /* Advertising orders, banners and pricing */
        Route::prefix('advertise')->name('advertise.')->group(function () {
            Route::get('orders', [AdOrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{id}', [AdOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
            Route::put('orders/{id}', [AdOrderController::class, 'update'])->whereNumber('id')->name('orders.update');

            Route::get('banners', [AdBannerController::class, 'index'])->name('banners.index');
            Route::get('banners/{id}/edit', [AdBannerController::class, 'edit'])->whereNumber('id')->name('banners.edit');
            Route::put('banners/{id}', [AdBannerController::class, 'update'])->whereNumber('id')->name('banners.update');
            Route::delete('banners/{id}', [AdBannerController::class, 'destroy'])->whereNumber('id')->name('banners.destroy');

            Route::get('products', [AdProductController::class, 'index'])->name('products.index');
            Route::put('products', [AdProductController::class, 'update'])->name('products.update');
        });

        /* Affiliate links (CJ / Booking.com) */
        Route::get('affiliate', [AffiliateController::class, 'index'])->name('affiliate.index');
        Route::put('affiliate/settings', [AffiliateController::class, 'updateSettings'])->name('affiliate.settings.update');
        Route::post('affiliate/import', [AffiliateController::class, 'importTrackingLink'])->name('affiliate.import');
        Route::post('affiliate/test', [AffiliateController::class, 'testConnection'])->name('affiliate.test');

        /* Admin accounts, own profile and site settings */
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{id}/edit', [UserController::class, 'edit'])->whereNumber('id')->name('users.edit');
        Route::put('users/{id}', [UserController::class, 'update'])->whereNumber('id')->name('users.update');
        Route::delete('users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
