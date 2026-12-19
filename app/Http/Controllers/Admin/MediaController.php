<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Media::query()
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('alt', 'like', "%{$search}%")
                    ->orWhere('file_path', 'like', "%{$search}%")
            ))
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.media.index', [
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
        ]);

        $file = $request->file('file');
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $title = trim((string) ($data['title'] ?? '')) ?: Str::headline($originalName ?: 'Image');
        $directory = now()->format('Y/m');
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $baseName = Str::slug($originalName ?: $title) ?: 'image';
        $filename = $baseName.'.'.$extension;
        $disk = Storage::disk('public');
        $counter = 2;

        while ($disk->exists('uploads/'.$directory.'/'.$filename)) {
            $filename = $baseName.'-'.$counter++.'.'.$extension;
        }

        $file->storeAs('uploads/'.$directory, $filename, 'public');
        $dimensions = @getimagesize($file->getRealPath()) ?: [null, null];

        $media = Media::query()->create([
            'title' => $title,
            'slug' => Str::slug($title) ?: $baseName,
            'alt' => $data['alt'] ?? null,
            'caption' => $data['caption'] ?? null,
            'file_path' => $directory.'/'.$filename,
            'mime_type' => $file->getMimeType(),
            'width' => $dimensions[0] ? (int) $dimensions[0] : null,
            'height' => $dimensions[1] ? (int) $dimensions[1] : null,
            'filesize' => $file->getSize(),
            'sizes' => null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'item' => $this->pickerPayload($media),
                'message' => 'Uploaded "'.$title.'".',
            ], 201);
        }

        return redirect()->route('admin.media.index')->with('status', 'Uploaded "'.$title.'".');
    }

    public function picker(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $items = Media::query()
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('alt', 'like', "%{$search}%")
                    ->orWhere('file_path', 'like', "%{$search}%")
            ))
            ->orderByDesc('id')
            ->limit(48)
            ->get()
            ->map(fn (Media $media) => $this->pickerPayload($media))
            ->values();

        return response()->json(['items' => $items]);
    }

    /**
     * Media item shape shared by the picker listing and inline uploads.
     *
     * @return array<string, mixed>
     */
    private function pickerPayload(Media $media): array
    {
        return [
            'id' => $media->id,
            'url' => $media->url(),
            'thumb' => $media->url('thumbnail'),
            'title' => $media->title ?: $media->filename(),
            'alt' => $media->altText(),
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    public function edit(int $id): View
    {
        return view('admin.media.edit', [
            'media' => Media::query()->findOrFail($id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $media = Media::query()->findOrFail($id);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $media->fill($data);

        if (blank($media->slug)) {
            $media->slug = Str::slug($media->title) ?: null;
        }

        $media->save();

        return redirect()->route('admin.media.edit', $media->id)->with('status', 'Media updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $media = Media::query()->findOrFail($id);

        Storage::disk('public')->delete('uploads/'.$media->file_path);
        Content::query()->where('featured_image_id', $media->id)->update(['featured_image_id' => null]);
        $media->delete();

        return redirect()->route('admin.media.index')->with('status', 'Image deleted.');
    }
}
