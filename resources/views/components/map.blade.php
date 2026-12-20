@props([
    'markers' => [],
    'lat' => null,
    'lng' => null,
    'title' => null,
    'type' => null,
    'typeLabel' => null,
    'url' => null,
    'center' => null,
    'zoom' => null,
    'fit' => false,
    'fitOnFilter' => null,
    'height' => 'h-[400px]',
    'label' => 'Map',
    'filterable' => false,
    'categories' => [],
    'openPopup' => null,
])

@php
    $mapMarkers = array_values(array_filter((array) $markers));

    if ($mapMarkers === [] && is_numeric($lat) && is_numeric($lng)) {
        $mapMarkers[] = array_filter([
            'type' => $type ?: 'place',
            'typeLabel' => $typeLabel ?: (\App\Services\MapService::TYPES[$type]['singular'] ?? null),
            'icon' => \App\Services\MapService::iconFor($type),
            'title' => $title,
            'url' => $url,
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'primary' => true,
        ], static fn ($value) => $value !== null && $value !== '');
    }

    $primaryMarker = null;

    foreach ($mapMarkers as $marker) {
        if (! empty($marker['primary']) && is_numeric($marker['lat'] ?? null) && is_numeric($marker['lng'] ?? null)) {
            $primaryMarker = $marker;
            break;
        }
    }

    $mapCenter = is_array($center) && count($center) === 2 && is_numeric($center[0] ?? null) && is_numeric($center[1] ?? null)
        ? [(float) $center[0], (float) $center[1]]
        : ($primaryMarker !== null
            ? [(float) $primaryMarker['lat'], (float) $primaryMarker['lng']]
            : (is_numeric($lat) && is_numeric($lng)
                ? [(float) $lat, (float) $lng]
                : \App\Services\MapService::DEFAULT_CENTER));

    $config = [
        'center' => $mapCenter,
        'zoom' => $zoom !== null ? (int) $zoom : \App\Services\MapService::DEFAULT_ZOOM,
        'fit' => (bool) $fit,
        'fitOnFilter' => (bool) ($fitOnFilter ?? $fit),
        'filter' => (bool) $filterable && $categories !== [],
        'openPopup' => $openPopup ?? ($primaryMarker !== null),
        'markers' => $mapMarkers,
    ];

    $hasFilters = (bool) $filterable && $categories !== [];
    $mapId = 'map-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    $typeColors = [
        'beach' => 'text-brand-500',
        'hotel' => 'text-brand-900',
        'restaurant' => 'text-accent',
        'activity' => 'text-emerald-600',
        'club' => 'text-purple-600',
        'city' => 'text-sky-600',
    ];
@endphp

@pushOnce('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endPushOnce

@pushOnce('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endPushOnce

<div {{ $attributes }} data-map-scope>
    @if($hasFilters)
        <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="Filter places on the map">
            <button type="button" data-map-filter="all" data-map-label="places" aria-pressed="true" class="inline-flex items-center gap-2 rounded-full border border-accent bg-accent px-3.5 py-1.5 font-ui text-xs font-semibold text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-layer-group text-[11px]" aria-hidden="true"></i>
                All places <span class="font-medium opacity-75">{{ count($mapMarkers) }}</span>
            </button>
            @foreach($categories as $category)
                <button type="button" data-map-filter="{{ $category['key'] }}" data-map-label="{{ \Illuminate\Support\Str::lower($category['label']) }}" aria-pressed="false" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 font-ui text-xs font-semibold text-brand-800 transition hover:border-brand-300 hover:bg-brand-50">
                    <i class="fa-solid {{ $category['icon'] }} text-[11px] {{ $typeColors[$category['key']] ?? 'text-brand-600' }}" aria-hidden="true"></i>
                    {{ $category['label'] }} <span class="font-medium opacity-75">{{ $category['count'] }}</span>
                </button>
            @endforeach
            <p class="ml-auto font-ui text-xs text-slate-500" data-map-count aria-live="polite">Showing {{ count($mapMarkers) }} places</p>
        </div>
    @endif

    <div class="relative isolate {{ $height }} overflow-hidden rounded-2xl border border-slate-200 bg-brand-50">
        <div id="{{ $mapId }}" class="tophuket-map h-full w-full" data-map data-map-config="{{ json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}" role="region" aria-label="{{ $label }}">
            <p class="flex h-full items-center justify-center px-4 text-center font-ui text-xs text-slate-500">Loading map…</p>
        </div>
    </div>
</div>
