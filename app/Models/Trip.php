<?php

namespace App\Models;

use App\Support\Html;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A saved trip-planner plan for a member.
 */
class Trip extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'days' => 'integer',
        'interests' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Trip $trip): void {
            if (trim((string) $trip->share_token) === '') {
                $trip->share_token = Str::random(40);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TripItem::class)
            ->orderBy('day_number')
            ->orderBy('position')
            ->orderBy('id');
    }

    public function dayCount(): int
    {
        return max(1, min((int) config('trips.days.max', 14), (int) $this->days));
    }

    public function dateForDay(int $day): ?Carbon
    {
        return $this->start_date?->copy()->addDays(max(0, $day - 1));
    }

    public function sharePath(): string
    {
        return '/trips/'.$this->share_token.'/';
    }

    /**
     * Whether the traveller already has a hotel for this trip, either picked
     * when planning or added as a hotel stop.
     */
    public function hasHotel(): bool
    {
        if (trim((string) $this->hotel_slug) !== '') {
            return true;
        }

        if ($this->relationLoaded('items')) {
            return $this->items->contains(static fn (TripItem $item): bool => $item->type === 'hotel');
        }

        return $this->items()->where('type', 'hotel')->exists();
    }

    public function shareUrl(): string
    {
        return rtrim((string) config('app.url'), '/').$this->sharePath();
    }

    public function partyLabel(): string
    {
        return (string) config('trips.party.'.$this->party.'.label', ucfirst((string) $this->party));
    }

    public function partyIcon(): string
    {
        return (string) config('trips.party.'.$this->party.'.icon', 'fa-user');
    }

    public function paceLabel(): string
    {
        return (string) config('trips.pace.'.$this->pace.'.label', ucfirst((string) $this->pace));
    }

    public function budgetLabel(): string
    {
        return (string) config('trips.budget.'.$this->budget.'.label', ucfirst((string) $this->budget));
    }

    /**
     * Slots the planner fills for this trip's pace.
     *
     * @return array<int, string>
     */
    public function plannedSlots(): array
    {
        return (array) config('trips.pace.'.$this->pace.'.slots', ['morning', 'afternoon', 'evening']);
    }

    /**
     * @return array<int, string>
     */
    public function interestKeys(): array
    {
        return array_values(array_filter(
            array_map('strval', is_array($this->interests) ? $this->interests : []),
            static fn (string $key): bool => array_key_exists($key, (array) config('trips.interests', []))
        ));
    }

    /**
     * @return array<int, string>
     */
    public function interestLabels(): array
    {
        return array_map(
            static fn (string $key): string => (string) config('trips.interests.'.$key.'.label', ucfirst($key)),
            $this->interestKeys()
        );
    }

    /**
     * Planner preferences used to build fresh recommendations for this trip.
     *
     * @return array<string, mixed>
     */
    public function preferences(): array
    {
        return [
            'days' => $this->dayCount(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'party' => $this->party,
            'pace' => $this->pace,
            'budget' => $this->budget,
            'interests' => $this->interestKeys(),
            'base_city' => $this->base_city_slug,
            'hotel' => $this->hotel_slug,
        ];
    }

    /**
     * The saved trip plan shaped for the planner days partial. Snapshots keep
     * stops readable even if the linked content is removed later.
     *
     * @return array<int, array{number: int, date: Carbon|null, slots: array<string, array<int, array<string, mixed>>>}>
     */
    public function planDays(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with(['content.featuredImage', 'content.meta'])->get();

        $slotOrder = array_keys((array) config('trips.slots', []));
        $days = [];

        for ($day = 1; $day <= $this->dayCount(); $day++) {
            $dayItems = $items->where('day_number', $day);
            $slots = [];

            foreach ($slotOrder as $slot) {
                $slotItems = $dayItems->where('slot', $slot)->sortBy([['position', 'asc'], ['id', 'asc']])->values();

                if ($slotItems->isEmpty()) {
                    continue;
                }

                $slots[$slot] = $slotItems->map(function (TripItem $item): array {
                    $content = $item->content;

                    return [
                        'item_id' => $item->id,
                        'title' => $content?->title ?: $item->title,
                        'url' => $content?->urlPath() ?: ($item->url_path ?: null),
                        'type' => $content?->type ?: $item->type,
                        'type_label' => $content?->typeLabel() ?: ucfirst((string) $item->type),
                        'excerpt' => $content ? Html::plainText((string) $content->excerpt, 125) : '',
                        'image' => $content?->featuredImage?->url('medium_large'),
                        'rating' => null,
                        'review_count' => null,
                        'reason' => $item->reason,
                        'city' => null,
                    ];
                })->all();
            }

            $days[] = [
                'number' => $day,
                'date' => $this->dateForDay($day),
                'slots' => $slots,
            ];
        }

        return $days;
    }
}
