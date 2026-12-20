<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Models\ContentMeta;
use App\Services\Reviews\GoogleReviewsImporter;
use Illuminate\Console\Command;
use RuntimeException;

class SyncGoogleReviewsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reviews:sync-google
        {--content= : Sync a single content item by ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import external Google Places reviews for places with a stored Place ID';

    public function handle(GoogleReviewsImporter $importer): int
    {
        if (trim((string) config('members.google_places.key')) === '') {
            $this->error('GOOGLE_PLACES_API_KEY is not configured.');

            return self::FAILURE;
        }

        $contentOption = $this->option('content');

        if (is_string($contentOption) && $contentOption !== '') {
            $content = Content::query()->find((int) $contentOption);

            if (! $content) {
                $this->error('Content item '.$contentOption.' was not found.');

                return self::FAILURE;
            }

            return $this->syncOne($importer, $content) ? self::SUCCESS : self::FAILURE;
        }

        $contentIds = ContentMeta::query()
            ->where('name', 'google_place_id')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->pluck('content_id')
            ->unique()
            ->values();

        if ($contentIds->isEmpty()) {
            $this->info('No places have a Google Place ID yet.');

            return self::SUCCESS;
        }

        $synced = 0;

        foreach (Content::query()->whereIn('id', $contentIds)->get() as $content) {
            if ($this->syncOne($importer, $content)) {
                $synced++;
            }
        }

        $this->newLine();
        $this->info("Synced {$synced} of {$contentIds->count()} places.");

        return self::SUCCESS;
    }

    private function syncOne(GoogleReviewsImporter $importer, Content $content): bool
    {
        try {
            $result = $importer->sync($content);
        } catch (RuntimeException $exception) {
            $this->warn("{$content->title}: {$exception->getMessage()}");

            return false;
        }

        $this->line("{$content->title}: {$result['imported']} new, {$result['updated']} updated.");

        return true;
    }
}
