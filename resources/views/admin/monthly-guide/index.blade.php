@extends('admin.layout')

@section('title', 'Monthly guide')

@section('content')
    @php
        $highlightRows = old('highlights', $rows);
    @endphp

    <form method="POST" action="{{ route('admin.monthly-guide.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" data-repeater>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Custom highlights</h2>
                    <p class="mt-1 text-sm text-slate-500">Adds an extra card under &ldquo;Also this month&rdquo; for the chosen month in the homepage Phuket by Month section. Pick a guide from the Guides section — only published guides appear on the site. A highlight for a guide that is already listed for that month replaces its hint and icon instead of duplicating it.</p>
                </div>
                <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add highlight</button>
            </div>
            <div class="mt-4 space-y-3" data-repeater-rows>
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
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">Highlights by month</h2>
            <p class="mt-1 text-sm text-slate-500">What each month shows on the homepage right now. Seasonal picks are defined in code (App\Support\MonthlyGuide) and always show when the linked guide is published; custom rows above are merged in.</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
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
        </section>

        @include('admin.partials.save-bar', [
            'saveLabel' => 'Save highlights',
            'viewUrl' => url('/'),
            'viewLabel' => 'View homepage',
        ])
    </form>
@endsection
