<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'email', 'password', 'bio', 'job_title', 'about', 'location',
    'years_experience', 'expertise', 'languages', 'social_links', 'avatar_media_id', 'is_author',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Public profile links accepted from the admin forms.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    public const SOCIAL_PLATFORMS = [
        'website' => ['label' => 'Website', 'icon' => 'fa-solid fa-globe'],
        'instagram' => ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram'],
        'x' => ['label' => 'X (Twitter)', 'icon' => 'fa-brands fa-x-twitter'],
        'facebook' => ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f'],
        'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fa-brands fa-linkedin-in'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'fa-brands fa-youtube'],
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if ($user->is_author && trim((string) $user->slug) === '') {
                $user->slug = $user->uniqueProfileSlug((string) $user->name, $user->id);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_author' => 'boolean',
            'years_experience' => 'integer',
            'expertise' => 'array',
            'languages' => 'array',
            'social_links' => 'array',
        ];
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function avatar(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class, 'author_id');
    }

    public function publishedContents(): HasMany
    {
        return $this->contents()->published();
    }

    /**
     * Users with a public author profile.
     */
    public function scopeAuthors(Builder $query): Builder
    {
        return $query->where('is_author', true);
    }

    public function hasPublicProfile(): bool
    {
        return (bool) $this->is_author && trim((string) $this->slug) !== '';
    }

    public function profilePath(): ?string
    {
        return $this->hasPublicProfile() ? '/author/'.$this->slug.'/' : null;
    }

    public function profileUrl(): ?string
    {
        $path = $this->profilePath();

        return $path ? rtrim((string) config('app.url'), '/').$path : null;
    }

    public function avatarUrl(?string $size = null): ?string
    {
        return $this->avatar?->url($size);
    }

    public function avatarAbsoluteUrl(?string $size = null): ?string
    {
        return $this->avatar?->absoluteUrl($size);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $first = (string) ($parts[0] ?? '');
        $last = count($parts) > 1 ? (string) end($parts) : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1));
    }

    public function firstName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return (string) ($parts[0] ?? $this->name);
    }

    public function jobTitle(): string
    {
        return trim((string) $this->job_title);
    }

    public function roleLabel(): string
    {
        $jobTitle = $this->jobTitle();

        if ($jobTitle !== '') {
            return $jobTitle;
        }

        return $this->is_author ? 'Phuket Travel Writer' : 'ToPhuket Editorial Team';
    }

    /**
     * @return array<int, string>
     */
    public function expertiseList(): array
    {
        return $this->cleanList($this->expertise);
    }

    /**
     * @return array<int, string>
     */
    public function languagesList(): array
    {
        return $this->cleanList($this->languages);
    }

    /**
     * @return array<int, array{key: string, label: string, icon: string, url: string}>
     */
    public function socialProfiles(): array
    {
        $links = is_array($this->social_links) ? $this->social_links : [];
        $profiles = [];

        foreach (self::SOCIAL_PLATFORMS as $key => $meta) {
            $url = trim((string) ($links[$key] ?? ''));

            if ($url !== '') {
                $profiles[] = [
                    'key' => $key,
                    'label' => $meta['label'],
                    'icon' => $meta['icon'],
                    'url' => $url,
                ];
            }
        }

        return $profiles;
    }

    /**
     * External profile URLs used for schema.org `sameAs`.
     *
     * @return array<int, string>
     */
    public function sameAs(): array
    {
        return array_map(static fn (array $profile): string => $profile['url'], $this->socialProfiles());
    }

    public function uniqueProfileSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'author';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return array<int, string>
     */
    private function cleanList(mixed $values): array
    {
        if (is_string($values)) {
            $values = preg_split('/[,\r\n]+/', $values) ?: [];
        }

        if (! is_array($values)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn ($value): string => trim((string) $value), $values),
            static fn (string $value): bool => $value !== ''
        )));
    }
}
