<?php

use App\Http\Controllers\ContentBridgeController;
use App\Http\Controllers\ContentPushController;
use App\Http\Middleware\EnsureContentBridgeToken;
use App\Http\Middleware\EnsureContentPushToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Content bridge (Spacestation)
|--------------------------------------------------------------------------
| Read-only endpoints the Spacestation motherboard uses to pull this site's
| content inventory (posts, pages, slugs, SEO fields, headings and internal
| links) and individual content details. Every route requires the bearer token
| configured in CONTENT_BRIDGE_TOKEN.
*/

Route::prefix('bridge')
    ->middleware(EnsureContentBridgeToken::class)
    ->name('bridge.')
    ->group(function () {
        Route::get('inventory', [ContentBridgeController::class, 'inventory'])->name('inventory');
        Route::get('content/{content:id}', [ContentBridgeController::class, 'show'])->name('content.show');
    });

/*
|--------------------------------------------------------------------------
| Content push (dev / staging -> live)
|--------------------------------------------------------------------------
| Endpoints a dev or staging site uses to push content entries and their
| media to this site. Every route requires the bearer token configured in
| CONTENT_PUSH_TOKEN.
*/

Route::prefix('push')
    ->middleware(EnsureContentPushToken::class)
    ->name('push.')
    ->group(function () {
        Route::get('ping', [ContentPushController::class, 'ping'])->name('ping');
        Route::post('status', [ContentPushController::class, 'status'])->name('status');
        Route::get('media/exists', [ContentPushController::class, 'mediaExists'])->name('media.exists');
        Route::post('media', [ContentPushController::class, 'media'])->name('media.store');
        Route::post('content', [ContentPushController::class, 'content'])->name('content.store');
    });
