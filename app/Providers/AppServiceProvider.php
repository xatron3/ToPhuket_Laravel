<?php

namespace App\Providers;

use App\Models\Content;
use App\Models\FormSubmission;
use App\Models\NotFoundLog;
use App\Models\Review;
use App\Support\Settings;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin-managed overrides for site identity and footer copy.
        Settings::apply();

        // Small counters shown in the admin sidebar navigation.
        View::composer('admin.layout', function ($view): void {
            $view->with('adminNavCounts', [
                'content' => Content::query()
                    ->selectRaw('type, count(*) as total')
                    ->groupBy('type')
                    ->pluck('total', 'type')
                    ->map(static fn ($total): int => (int) $total)
                    ->all(),
                'messages' => FormSubmission::query()->count(),
                'pending_reviews' => Review::query()->pending()->count(),
                'not_found' => NotFoundLog::query()->count(),
            ]);
        });
    }
}
