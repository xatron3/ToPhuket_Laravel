<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\User;
use App\Services\SeoBuilder;
use Carbon\Carbon;
use Illuminate\View\View;

/**
 * Public author profiles: the writers and local experts behind the site.
 */
class AuthorController extends Controller
{
    public function index(): View
    {
        $authors = User::query()
            ->authors()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->with('avatar')
            ->withCount(['publishedContents as published_count' => fn ($query) => $query->where('type', '!=', 'page')])
            ->orderByDesc('published_count')
            ->orderBy('name')
            ->get();

        $authorIds = $authors->pluck('id');

        $stats = [
            'writers' => $authors->count(),
            'published' => (int) $authors->sum('published_count'),
            'places' => Content::query()
                ->published()
                ->whereIn('author_id', $authorIds)
                ->whereNotIn('type', ['post', 'page'])
                ->count(),
            'experience' => (int) $authors->sum(static fn (User $author): int => (int) $author->years_experience),
        ];

        return view('authors.index', [
            'authors' => $authors,
            'stats' => $stats,
            'seo' => SeoBuilder::authors($authors),
        ]);
    }

    public function show(string $slug): View
    {
        $author = User::query()
            ->authors()
            ->with('avatar')
            ->where('slug', $slug)
            ->firstOrFail();

        $typeCounts = $author->publishedContents()
            ->selectRaw('type, count(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $posts = $author->publishedContents()
            ->where('type', 'post')
            ->with(['featuredImage', 'categories', 'terms'])
            ->orderByDesc('published_at')
            ->paginate(9)
            ->withQueryString();

        $places = $author->publishedContents()
            ->whereNotIn('type', ['post', 'page'])
            ->with(['featuredImage', 'meta'])
            ->orderByDesc('published_at')
            ->limit(8)
            ->get();

        $postCount = (int) ($typeCounts['post'] ?? 0);
        $placeCount = (int) $typeCounts->except(['post', 'page'])->sum();
        $totalPublished = $postCount + $placeCount;
        $latestModified = $author->publishedContents()->max('modified_at');
        $latestPublished = $author->publishedContents()->max('published_at');
        $lastUpdated = $latestModified
            ? Carbon::parse($latestModified)
            : ($latestPublished ? Carbon::parse($latestPublished) : $author->updated_at);

        return view('authors.show', [
            'author' => $author,
            'posts' => $posts,
            'places' => $places,
            'typeCounts' => $typeCounts,
            'totalPublished' => $totalPublished,
            'postCount' => $postCount,
            'placeCount' => $placeCount,
            'lastUpdated' => $lastUpdated,
            'seo' => SeoBuilder::author($author, $lastUpdated),
        ]);
    }
}
