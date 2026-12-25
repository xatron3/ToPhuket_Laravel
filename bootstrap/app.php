<?php

use App\Http\Controllers\NotFoundController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\NormalizeTrailingSlash;
use App\Http\Middleware\RedirectLegacy;
use App\Http\Middleware\TrackMemberActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Legacy 301 redirects must run before routing so that old URL shapes
        // (e.g. /cities/patong/ or /activity/snorkeling/) that no longer match
        // any route are still redirected instead of returning 404.
        $middleware->prepend(RedirectLegacy::class);

        $middleware->web(append: [
            NormalizeTrailingSlash::class,
            TrackMemberActivity::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);

        // Stripe signs webhook requests instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: [
            'advertise/stripe/webhook',
        ]);

        // Admin routes send guests to the admin login; the member area sends
        // guests to the public sign-in page. Signed-in staff land on the admin
        // dashboard and members on their account overview.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('account.login')
        );
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('account.index')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every missing page is logged for the admin 404 report and gets the
        // helpful 404 page that searches and links visitors onward.
        $exceptions->render(
            fn (NotFoundHttpException $exception, Request $request) => app(NotFoundController::class)($request, $exception)
        );
    })->create();

// Split-hosting layout (Spacestation Laravel deploy template): the application
// lives in its own folder next to the web root (public_html). Point Laravel's
// public path there so @vite, asset() and the storage link resolve correctly.
// A published public_html/index.php is the reliable marker: locally there is
// no sibling public_html, so public/ stays the default — even if a stale
// public/ folder was left next to the app on a split host.
$splitPublicPath = dirname(dirname(__DIR__)).'/public_html';
if (is_file($splitPublicPath.'/index.php')) {
    $app->usePublicPath($splitPublicPath);
}

return $app;
