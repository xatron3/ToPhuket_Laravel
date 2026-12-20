@extends('admin.layout')

@section('title', 'Monthly guide')
@section('breadcrumb', 'Publishing / Monthly guide')

@section('content')
    @php
        $highlightRows = old('highlights', $rows);
    @endphp

    <x-admin.page-header title="Monthly guide" eyebrow="Homepage" description="Choose which guides appear in the homepage Phuket by Month section and add extra seasonal highlights.">
        <x-admin.button :href="url('/')" target="_blank" rel="noopener" variant="secondary" size="sm" icon="fa-arrow-up-right-from-square">View homepage</x-admin.button>
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.monthly-guide.update') }}" class="space-y-6" data-dirty-guard>
        @csrf
        @method('PUT')

        <x-admin.card id="custom-highlights" title="Custom highlights" description="Adds an extra card under “Also this month” for the chosen month. Pick a guide from the Guides section — only published guides appear on the site. A highlight for a guide already listed for that month replaces its hint and icon instead of duplicating it." icon="fa-star" class="scroll-mt-32" data-repeater>
            <x-slot name="actions">
                <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                    <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add highlight
                </button>
            </x-slot>
            <div class="space-y-3" data-repeater-rows>
                @foreach($highlightRows as $index => $row)
                    @include('admin.monthly-guide._highlight-row', [
                        'index' => $index,
                        'month' => $row['month'] ?? '',
                        'slugSelected' => $row['slug'] ?? '',
                        'hint' => $row['hint'] ?? '',
                        'icon' => $row['icon'] ?? 'fa-star',
                    ])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('admin.monthly-guide._highlight-row', [
                    'index' => '__INDEX__',
                    'month' => '',
                    'slugSelected' => '',
                    'hint' => '',
                    'icon' => 'fa-star',
                ])
            </template>
        </x-admin.card>

        <x-admin.card title="Highlights by month" description="What each month shows on the homepage right now. Seasonal picks are defined in code (App\Support\MonthlyGuide) and always show when the linked guide is published; custom rows above are merged in." icon="fa-calendar-days">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach($months as $month)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">{{ $month['name'] }} <span class="font-normal normal-case tracking-normal text-slate-400">&middot; {{ $month['season_label'] }}</span></p>
                        <ul class="mt-2 space-y-1.5">
                            @forelse($month['highlights'] as $highlight)
                                <li class="flex items-start gap-2 text-[13px] leading-snug text-slate-600">
                                    <i class="fa-solid {{ $highlight['icon'] }} mt-0.5 w-3.5 text-center text-[11px] text-brand-500" aria-hidden="true"></i>
                                    <span>{{ $highlight['article']->title }}</span>
                                </li>
                            @empty
                                <li class="text-[13px] text-slate-400">No highlights yet.</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </div>
        </x-admin.card>

        @include('admin.partials.save-bar', [
            'saveLabel' => 'Save highlights',
            'viewUrl' => url('/'),
            'viewLabel' => 'View homepage',
        ])
    </form>
@endsection
