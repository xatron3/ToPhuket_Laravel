<?php

namespace App\Http\Controllers;

use App\Services\NotFoundLogger;
use App\Services\NotFoundPage;
use App\Services\SeoBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Renders the public 404 page for every missing URL (unknown routes, unknown
 * content slugs and aborted requests). Each page view is logged so the admin
 * can add a redirect, and the page itself links visitors onward.
 */
class NotFoundController extends Controller
{
    public function __invoke(Request $request, NotFoundHttpException $exception): ?Response
    {
        // API and AJAX callers keep Laravel's default JSON 404 response.
        if ($request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        app(NotFoundLogger::class)->record($request);

        return response()->view('errors.404', [
            'seo' => SeoBuilder::notFound(),
            'errors' => new ViewErrorBag,
            'exception' => $exception,
            'notFound' => NotFoundPage::data(),
        ], $exception->getStatusCode(), $exception->getHeaders());
    }
}
