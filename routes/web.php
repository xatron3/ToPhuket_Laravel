<?php

use App\Http\Controllers\AdsenseController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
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
