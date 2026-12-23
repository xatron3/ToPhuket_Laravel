<?php

namespace App\Http\Controllers;

use App\Models\Term;
use App\Services\SeoBuilder;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function showCategory(string $term): View
    {
        return $this->show('category', $term);
    }

    public function showTag(string $term): View
    {
        return $this->show('post_tag', $term);
    }

    public function showLocationType(string $term): View
    {
        return $this->show('location-type', $term);
    }

    public function showBarType(string $term): View
    {
        return $this->show('bar_type', $term);
    }

    protected function show(string $taxonomy, string $term): View
    {
        $termModel = Term::query()
            ->where('taxonomy', $taxonomy)
            ->where('slug', $term)
            ->firstOrFail();

        $types = match ($taxonomy) {
            'category', 'post_tag' => ['post'],
            'location-type' => ['activity', 'club', 'restaurant'],
            'bar_type' => ['club'],
            default => ['post'],
        };

        $posts = $termModel->contents()
            ->whereIn('contents.type', $types)
            ->published()
            ->with(['featuredImage', 'categories', 'meta', 'author'])
            ->orderByDesc('published_at')
            ->get();

        $seo = SeoBuilder::term($termModel);

        return view('archives.term', [
            'term' => $termModel,
            'posts' => $posts,
            'seo' => $seo,
        ]);
    }
}
