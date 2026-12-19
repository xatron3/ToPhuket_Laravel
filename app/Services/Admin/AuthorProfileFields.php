<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Validation and normalisation for the public author profile fields shared by
 * the admin account form and the "My profile" page.
 */
class AuthorProfileFields
{
    /**
     * Profile fields that can be filled in from the admin forms.
     *
     * @var array<int, string>
     */
    private const TEXT_FIELDS = ['slug', 'job_title', 'bio', 'about', 'location'];

    /**
     * @var array<int, string>
     */
    private const LIST_FIELDS = ['expertise', 'languages'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(?User $user = null): array
    {
        $slugRule = Rule::unique('users', 'slug');

        if ($user?->id) {
            $slugRule->ignore($user->id);
        }

        $rules = [
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
            'job_title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'about' => ['nullable', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:120'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'expertise' => ['nullable', 'string', 'max:1000'],
            'languages' => ['nullable', 'string', 'max:500'],
            'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ];

        foreach (array_keys(User::SOCIAL_PLATFORMS) as $platform) {
            $rules['social_'.$platform] = ['nullable', 'url', 'max:255'];
        }

        return $rules;
    }

    /**
     * Profile attributes present in the request, ready to fill on the user.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function attributes(Request $request, array $validated): array
    {
        $attributes = [];

        foreach (self::TEXT_FIELDS as $field) {
            if ($request->exists($field)) {
                $attributes[$field] = $this->nullableString($validated[$field] ?? null);
            }
        }

        if ($request->exists('years_experience')) {
            $years = $validated['years_experience'] ?? null;
            $attributes['years_experience'] = ($years === null || $years === '') ? null : (int) $years;
        }

        foreach (self::LIST_FIELDS as $field) {
            if ($request->exists($field)) {
                $attributes[$field] = $this->listValue($validated[$field] ?? null);
            }
        }

        if ($request->exists('avatar_media_id')) {
            $mediaId = (int) ($validated['avatar_media_id'] ?? 0);
            $attributes['avatar_media_id'] = $mediaId > 0 ? $mediaId : null;
        }

        if ($this->hasSocialInput($request)) {
            $attributes['social_links'] = $this->socialLinks($request);
        }

        return $attributes;
    }

    public function hasSocialInput(Request $request): bool
    {
        foreach (array_keys(User::SOCIAL_PLATFORMS) as $platform) {
            if ($request->exists('social_'.$platform)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>|null
     */
    private function socialLinks(Request $request): ?array
    {
        $links = [];

        foreach (array_keys(User::SOCIAL_PLATFORMS) as $platform) {
            $url = trim((string) $request->input('social_'.$platform, ''));

            if ($url !== '') {
                $links[$platform] = $url;
            }
        }

        return $links === [] ? null : $links;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    /**
     * @return array<int, string>|null
     */
    private function listValue(mixed $value): ?array
    {
        $items = is_array($value) ? $value : preg_split('/[,\r\n]+/', (string) $value);
        $items = array_map(static fn ($item): string => trim((string) $item), $items ?: []);
        $items = array_values(array_unique(array_filter($items, static fn (string $item): bool => $item !== '')));

        return $items === [] ? null : array_slice($items, 0, 20);
    }
}
