<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $table = 'media';

    protected $guarded = [];

    protected $casts = [
        'sizes' => 'array',
        'width' => 'integer',
        'height' => 'integer',
        'filesize' => 'integer',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    /**
     * Relative public URL on the `public` disk.
     */
    public function url(?string $size = null): string
    {
        if ($size && $size !== 'full') {
            $file = $this->sizeFile($size);

            if ($file) {
                return '/storage/uploads/'.$this->directory().$file;
            }
        }

        return '/storage/uploads/'.$this->file_path;
    }

    public function absoluteUrl(?string $size = null): string
    {
        return rtrim((string) config('app.url'), '/').$this->url($size);
    }

    public function directory(): string
    {
        $dir = dirname($this->file_path);

        return $dir === '.' ? '' : $dir.'/';
    }

    public function filename(): string
    {
        return basename($this->file_path);
    }

    /**
     * File name of a generated image size (thumbnail, medium, medium_large, ...).
     */
    public function sizeFile(string $size): ?string
    {
        return $this->sizes[$size]['file'] ?? null;
    }

    /**
     * Width/height attributes for a given size (falls back to full size).
     *
     * @return array{0: int|null, 1: int|null}
     */
    public function dimensions(?string $size = null): array
    {
        if ($size && isset($this->sizes[$size]) && is_array($this->sizes[$size])) {
            return [
                isset($this->sizes[$size]['width']) ? (int) $this->sizes[$size]['width'] : null,
                isset($this->sizes[$size]['height']) ? (int) $this->sizes[$size]['height'] : null,
            ];
        }

        return [$this->width, $this->height];
    }

    public function altText(): string
    {
        $alt = trim((string) $this->alt);

        return $alt !== '' ? $alt : trim((string) $this->title);
    }
}
