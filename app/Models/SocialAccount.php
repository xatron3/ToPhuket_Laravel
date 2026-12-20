<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A third-party sign-in identity linked to a member account.
 */
class SocialAccount extends Model
{
    use HasFactory;

    public const PROVIDER_GOOGLE = 'google';

    /**
     * @var array<string, array{label: string, icon: string}>
     */
    public const PROVIDERS = [
        self::PROVIDER_GOOGLE => ['label' => 'Google', 'icon' => 'fa-brands fa-google'],
    ];

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function providerLabel(): string
    {
        return self::PROVIDERS[$this->provider]['label'] ?? ucfirst((string) $this->provider);
    }

    public function providerIcon(): string
    {
        return self::PROVIDERS[$this->provider]['icon'] ?? 'fa-solid fa-link';
    }
}
