<?php

namespace App\Http\Controllers;

use App\Support\Ads;
use Illuminate\Http\Response;

class AdsenseController extends Controller
{
    /**
     * Authorised digital sellers file for AdSense (/ads.txt). Generated from
     * the configured publisher ID so it can never drift out of sync.
     */
    public function adsTxt(): Response
    {
        $content = Ads::adsTxt();

        abort_if($content === '', 404);

        return response($content, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
