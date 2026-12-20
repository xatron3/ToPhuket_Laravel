<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\FavoriteController;
use App\Http\Controllers\Account\GoogleController;
use App\Http\Controllers\Account\LoginController;
use App\Http\Controllers\Account\PasswordResetController;
use App\Http\Controllers\Account\RegisterController;
use App\Http\Controllers\Account\ReviewController;
use App\Http\Controllers\Account\TripController as AccountTripController;
use App\Http\Controllers\AdsenseController;
use App\Http\Controllers\AdvertiseController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TripPlannerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin area (registered before the root-level content catch-all)
|--------------------------------------------------------------------------
*/

require __DIR__.'/admin.php';

/*
|--------------------------------------------------------------------------
| SEO endpoints
|--------------------------------------------------------------------------
*/

Route::get('/sitemap_index.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
Route::get('/ads.txt', [AdsenseController::class, 'adsTxt'])->name('adsense.ads-txt');
Route::get('/{name}-sitemap.xml', [SitemapController::class, 'sitemap'])
    ->where('name', '[a-z_]+');

/*
|--------------------------------------------------------------------------
| Home & search
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions');

/*
|--------------------------------------------------------------------------
| Member accounts: sign in, registration, password reset & Google OAuth
|--------------------------------------------------------------------------
| Registered before the root-level content catch-all so /login, /register,
| /account and /auth/google are never resolved as content slugs.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('account.login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('account.login.store');

    Route::get('/register', [RegisterController::class, 'show'])->name('account.register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1')->name('account.register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');
});

Route::prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('redirect', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('redirect');
    Route::get('callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('callback');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('account.logout');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites');
        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews');
        Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('password', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
        Route::delete('google', [AccountController::class, 'disconnectGoogle'])->name('google.disconnect');
    });

    Route::post('/favorites/{content:id}', [FavoriteController::class, 'toggle'])->middleware('throttle:60,1')->name('favorites.toggle');
    Route::post('/reviews/{content:id}', [ReviewController::class, 'store'])->middleware('throttle:10,1')->name('reviews.store');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->middleware('throttle:10,1')->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->middleware('throttle:10,1')->name('reviews.destroy');

    /* Trip planner: saving a plan and editing saved trips */
    Route::post('/trip-planner/save', [TripPlannerController::class, 'save'])->middleware('throttle:15,1')->name('planner.save');

    Route::prefix('account/trips')->name('account.trips.')->group(function () {
        Route::get('/', [AccountTripController::class, 'index'])->name('index');
        Route::get('{trip}', [AccountTripController::class, 'show'])->whereNumber('trip')->name('show');
        Route::put('{trip}', [AccountTripController::class, 'update'])->whereNumber('trip')->name('update');
        Route::delete('{trip}', [AccountTripController::class, 'destroy'])->whereNumber('trip')->name('destroy');
        Route::post('{trip}/items', [AccountTripController::class, 'storeItem'])->whereNumber('trip')->middleware('throttle:60,1')->name('items.store');
        Route::delete('{trip}/items/{item}', [AccountTripController::class, 'destroyItem'])->whereNumber('trip')->whereNumber('item')->name('items.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Trip planner (public)
|--------------------------------------------------------------------------
| Registered before the root-level content catch-all. The planner is a
| side-effect-free GET form: the query string fully describes a plan, so
| results can be bookmarked, shared and re-saved deterministically.
*/

Route::get('/trip-planner', [TripPlannerController::class, 'index'])->name('planner.index');
Route::get('/trips/{token}', [TripPlannerController::class, 'showShared'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('planner.share');

/*
|--------------------------------------------------------------------------
| Contact form
|--------------------------------------------------------------------------
*/

Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

/*
|--------------------------------------------------------------------------
| Archives (category, tag and location taxonomies)
|--------------------------------------------------------------------------
*/

Route::get('/category/{term}', [ArchiveController::class, 'showCategory'])->where('term', '[^/]+');
Route::get('/tag/{term}', [ArchiveController::class, 'showTag'])->where('term', '[^/]+');
Route::get('/location-type/{term}', [ArchiveController::class, 'showLocationType'])->where('term', '[^/]+');
Route::get('/bar_type/{term}', [ArchiveController::class, 'showBarType'])->where('term', '[^/]+');

/*
|--------------------------------------------------------------------------
| Author profiles
|--------------------------------------------------------------------------
*/

Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');
Route::get('/author/{slug}', [AuthorController::class, 'show'])->where('slug', '[^/]+')->name('authors.show');

/*
|--------------------------------------------------------------------------
| Advertise: catalogue, product pages, checkout, webhook & banner tracking
|--------------------------------------------------------------------------
| Registered before the root-level content catch-all so /advertise/ and its
| sub-pages are never resolved as content slugs.
*/

Route::prefix('advertise')->name('advertise.')->group(function () {
    Route::get('/', [AdvertiseController::class, 'index'])->name('index');
    Route::get('order/{reference}', [AdvertiseController::class, 'showOrder'])->name('orders.show');
    Route::post('order/{reference}/pay', [AdvertiseController::class, 'pay'])->name('orders.pay');
    Route::get('banner/{banner}/click', [AdvertiseController::class, 'bannerClick'])->whereNumber('banner')->name('banner.click');
    Route::get('banner/{banner}/impression', [AdvertiseController::class, 'bannerImpression'])->whereNumber('banner')->name('banner.impression');
    Route::post('stripe/webhook', [AdvertiseController::class, 'webhook'])->name('webhook');
    Route::get('{slug}', [AdvertiseController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
    Route::post('{slug}/order', [AdvertiseController::class, 'store'])->where('slug', '[a-z0-9-]+')->name('orders.store');
});

/*
|--------------------------------------------------------------------------
| Custom post types that live below a base segment
|--------------------------------------------------------------------------
*/

Route::get('/beaches/{slug}', [ContentController::class, 'showBeach'])->where('slug', '[^/]+');
Route::get('/hotels-phuket/{slug}', [ContentController::class, 'showHotel'])->where('slug', '[^/]+');

/*
|--------------------------------------------------------------------------
| Root-level content: pages, posts, cities, activities, clubs, restaurants
|--------------------------------------------------------------------------
*/

Route::get('/{slug}', [ContentController::class, 'showRoot'])->where('slug', '[^/]+');
