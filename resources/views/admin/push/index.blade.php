@extends('admin.layout')

@section('title', 'Push to live')
@section('breadcrumb', 'Publishing / Push to live')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $hintClass = 'mt-1.5 text-xs leading-relaxed text-slate-500';
        $primaryButton = 'inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-semibold text-white shadow-sm transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50';
        $outlineButton = 'inline-flex items-center justify-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
        $results = session('push_results', []);
    @endphp

    <x-admin.page-header title="Push to live" eyebrow="Publishing" description="Create and edit content here on the dev site, then push it live. Each push sends the content body, SEO fields, custom fields, FAQs, categories/tags and the images it uses. Pushing again updates the same entry on the live site (matched by type and slug).">
        <x-admin.badge :tone="$configured ? 'emerald' : 'amber'" :icon="$configured ? 'fa-circle-check' : 'fa-circle-exclamation'">
            {{ $configured ? 'Connected to '.$targetUrl : 'Not configured' }}
        </x-admin.badge>
    </x-admin.page-header>

    <x-admin.card title="Live site connection" description="The live site accepts pushes when it has the same CONTENT_PUSH_TOKEN in its environment as the token saved here." icon="fa-plug">
        <form method="POST" action="{{ route('admin.push.settings.update') }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <div>
                <label for="push-target-url" class="{{ $labelClass }}">Live site URL</label>
                <input id="push-target-url" name="target_url" type="url" value="{{ old('target_url', $targetUrl) }}" placeholder="https://tophuket.com" class="{{ $inputClass }}">
                @error('target_url')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="push-token" class="{{ $labelClass }}">Push token</label>
                <input id="push-token" name="token" type="password" value="" autocomplete="off" placeholder="{{ $hasToken ? 'Stored - leave blank to keep the current token' : 'Shared token from CONTENT_PUSH_TOKEN' }}" class="{{ $inputClass }}">
                <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="clear_token" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Remove the stored token
                </label>
                @error('token')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap items-center gap-2 sm:col-span-2">
                <button type="submit" class="{{ $primaryButton }}">
                    <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i> Save connection
                </button>
                <button type="submit" form="push-test-form" class="{{ $outlineButton }}">
                    <i class="fa-solid fa-plug-circle-check text-xs" aria-hidden="true"></i> Test connection
                </button>
            </div>
        </form>
        <form id="push-test-form" method="POST" action="{{ route('admin.push.test') }}" class="hidden">@csrf</form>
    </x-admin.card>

    @if($results !== [])
        <x-admin.card id="push-results" title="Last push results" icon="fa-clipboard-check">
            <ul class="space-y-2">
                @foreach($results as $result)
                    <li class="rounded-xl border px-3.5 py-2.5 text-sm {{ $result['ok'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                        <div class="flex items-start gap-2.5">
                            <i class="fa-solid {{ $result['ok'] ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-rose-500' }} mt-0.5" aria-hidden="true"></i>
                            <div class="min-w-0">
                                <p class="font-medium">{{ $result['title'] }} <span class="font-normal opacity-70">({{ $result['type'] }})</span></p>
                                <p class="text-xs opacity-80">{{ $result['message'] }}</p>
                                @if(! empty($result['warnings']))
                                    <ul class="mt-1 list-disc space-y-0.5 pl-4 text-xs opacity-80">
                                        @foreach($result['warnings'] as $warning)
                                            <li>{{ $warning }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif

    @php
        $chooseDescription = $statusesChecked
            ? 'Only entries that are new on '.($configured ? $targetUrl : 'the live site').' or have changed since the last push are listed. Expand a changed entry to see what changed in each section. Select one or more and push them live; areas (cities) are pushed before the content that references them.'
            : 'Select one or more entries and push them to '.($configured ? $targetUrl : 'the live site').'. Areas (cities) are pushed before the content that references them.';
    @endphp

    <x-admin.card title="Choose content to push" :description="$chooseDescription" icon="fa-cloud-arrow-up">
        <nav class="flex flex-wrap gap-1.5" aria-label="Content types">
            <a href="{{ route('admin.push.index', array_filter(['status' => $status, 'q' => $search])) }}" @if($type === 'all') aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold transition {{ $type === 'all' ? 'border-brand-900 bg-brand-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                All
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $type === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) $counts->sum() }}</span>
            </a>
            @foreach(\App\Models\Content::TYPE_LABELS as $tabType => $tabLabel)
                @php $active = $tabType === $type; @endphp
                <a href="{{ route('admin.push.index', array_filter(['type' => $tabType, 'status' => $status, 'q' => $search])) }}" @if($active) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold transition {{ $active ? 'border-brand-900 bg-brand-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                    {{ $tabLabel }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$tabType] ?? 0) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.push.index') }}" class="mt-4 flex flex-wrap items-end gap-2.5 border-t border-slate-100 pt-4" data-auto-submit>
            @if($type !== 'all')
                <input type="hidden" name="type" value="{{ $type }}">
            @endif
            <div class="min-w-[200px] flex-1">
                <label for="push-search" class="{{ $labelClass }}">Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                    <input id="push-search" type="search" name="q" value="{{ $search }}" placeholder="Title or slug&hellip;" class="{{ $inputClass }} pl-9">
                </div>
            </div>
            <div>
                <label for="push-status" class="{{ $labelClass }}">Status</label>
                <select id="push-status" name="status" class="{{ $inputClass }}">
                    <option value="">All</option>
                    <option value="publish" @selected($status === 'publish')>Published</option>
                    <option value="draft" @selected($status === 'draft')>Draft</option>
                </select>
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i> Filter
            </button>
            @if($search !== '' || $status !== '')
                <a href="{{ route('admin.push.index', array_filter(['type' => $type !== 'all' ? $type : null])) }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        @if($statusError)
            <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500" aria-hidden="true"></i>
                <p class="font-medium">{{ $statusError }} Pushing is disabled until the live site can be reached.</p>
            </div>
        @endif

        @if($detailsUnavailable)
            <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-500" aria-hidden="true"></i>
                <div class="min-w-0 space-y-1">
                    <p class="font-semibold">The live site is running an older version of the push receiver.</p>
                    <p class="text-xs leading-relaxed text-amber-800/90">Field-level change details are unavailable, and some entries can stay listed after pushing (relation order is not preserved and missing authors are not created there). Deploy the latest app code to {{ $targetUrl ?: 'the live site' }} and push again.</p>
                </div>
            </div>
        @endif

        <form id="push-batch-form" method="POST" action="{{ route('admin.push.store') }}" class="mt-4">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-2.5">
                <label class="flex items-center gap-2 font-ui text-xs font-semibold text-slate-600">
                    <input type="checkbox" data-push-toggle-all aria-label="Select all on this page" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Select all on this page
                </label>
                <span class="text-xs text-slate-500">{{ $items->count() }} of {{ $items->total() }} shown</span>
            </div>

            <div class="mt-2.5 space-y-2.5">
                @forelse($items as $item)
                    @php
                        $live = $statuses[$item->type.':'.$item->id] ?? [];
                        $liveStatus = $live['status'] ?? null;
                        $changes = $live['changes'] ?? [];
                        $groups = $live['groups'] ?? [];
                        $pushable = in_array($liveStatus, ['missing', 'outdated'], true);
                    @endphp
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-brand-200">
                        <div class="flex flex-wrap items-start gap-3 px-4 py-3.5">
                            <input type="checkbox" name="items[]" value="{{ $item->type }}:{{ $item->id }}" data-push-item @disabled(! $pushable) aria-label="Select {{ $item->title }}" class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-40">
                            <div class="h-12 w-16 shrink-0 overflow-hidden rounded-lg bg-brand-50">
                                @if($item->featuredImage)
                                    <img src="{{ $item->featuredImage->url('thumbnail') }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-medium text-brand-800">{{ $item->title ?: '(untitled)' }}</p>
                                    <x-admin.badge tone="slate">{{ $item->typeLabel() }}</x-admin.badge>
                                    <x-admin.badge :tone="$item->status === 'publish' ? 'emerald' : 'amber'">{{ $item->status === 'publish' ? 'Published' : 'Draft' }}</x-admin.badge>
                                </div>
                                <p class="mt-0.5 truncate text-xs text-slate-400">/{{ $item->slug }} &middot; Updated {{ $item->updated_at?->format('M j, Y H:i') }}</p>
                                <div class="mt-2 flex flex-wrap items-start gap-2">
                                    @if($liveStatus === 'missing')
                                        <x-admin.badge tone="sky" icon="fa-plus">New</x-admin.badge>
                                        <p class="text-xs leading-relaxed text-slate-500">Not on the live site yet.</p>
                                    @elseif($liveStatus === 'outdated')
                                        <x-admin.badge tone="amber" icon="fa-arrows-rotate">Changed</x-admin.badge>
                                        @if($changes !== [])
                                            <p class="max-w-[460px] text-xs leading-relaxed text-slate-500">{{ implode(', ', $changes) }}</p>
                                        @else
                                            <p class="text-xs leading-relaxed text-slate-500">The live site did not report which fields differ.</p>
                                        @endif
                                    @elseif($liveStatus === 'current')
                                        <x-admin.badge tone="emerald" icon="fa-check">Up to date</x-admin.badge>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-500" title="Connect the live site to check what changed">&mdash;</span>
                                    @endif
                                </div>
                            </div>
                            <button type="submit" name="single" value="{{ $item->type }}:{{ $item->id }}" @disabled(! $configured || ! $pushable) class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-50">
                                <i class="fa-solid fa-cloud-arrow-up text-[10px]" aria-hidden="true"></i> Push
                            </button>
                        </div>

                        @if($liveStatus === 'outdated')
                            <details class="group border-t border-slate-100">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-2.5 font-ui text-xs font-semibold text-brand-700 transition hover:bg-brand-50/60 [&::-webkit-details-marker]:hidden">
                                    <span class="flex items-center gap-2">
                                        <i class="fa-solid fa-chevron-right text-[10px] transition group-open:rotate-90" aria-hidden="true"></i>
                                        View what changed
                                    </span>
                                    <span class="font-medium text-slate-400">
                                        @if($groups !== [])
                                            {{ count($groups) }} {{ \Illuminate\Support\Str::plural('section', count($groups)) }} &middot; {{ count($changes) }} {{ \Illuminate\Support\Str::plural('field', count($changes)) }}
                                        @else
                                            Details unavailable
                                        @endif
                                    </span>
                                </summary>
                                <div class="space-y-2.5 border-t border-slate-100 bg-slate-50/50 px-4 py-4">
                                    @if($groups === [])
                                        <p class="text-sm leading-relaxed text-slate-500">The live site did not report which fields differ. It may be running an older version of the push receiver &mdash; deploy the latest app code there and push again.</p>
                                    @else
                                        @php
                                            $hasDiff = collect($groups)->contains(
                                                fn (array $group): bool => collect($group['items'])->contains(
                                                    fn (array $change): bool => ! empty($change['diff'])
                                                )
                                            );
                                        @endphp
                                        @if($hasDiff)
                                            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] leading-relaxed text-slate-500">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="rounded-sm bg-rose-100 px-1 font-medium text-rose-800 line-through decoration-rose-400">Removed</span>
                                                    from the live copy
                                                </span>
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="rounded-sm bg-emerald-100 px-1 font-medium text-emerald-900">Added</span>
                                                    on this site
                                                </span>
                                            </p>
                                        @endif
                                        @foreach($groups as $group)
                                            <details open class="group/section overflow-hidden rounded-xl border border-slate-200 bg-white">
                                                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-slate-50/80 px-3.5 py-2 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-600 [&::-webkit-details-marker]:hidden">
                                                    <span class="flex items-center gap-2">
                                                        <i class="fa-solid fa-chevron-down text-[9px] text-slate-400 transition group-open/section:rotate-180" aria-hidden="true"></i>
                                                        {{ $group['title'] }}
                                                    </span>
                                                    <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200">{{ count($group['items']) }}</span>
                                                </summary>
                                                <dl class="divide-y divide-slate-100 border-t border-slate-100">
                                                    @foreach($group['items'] as $change)
                                                        <div class="grid gap-1 px-3.5 py-2.5 sm:grid-cols-[minmax(0,190px)_minmax(0,1fr)] sm:gap-3">
                                                            <dt class="font-ui text-xs font-semibold text-slate-600">{{ $change['label'] }}</dt>
                                                            <dd class="min-w-0 whitespace-pre-wrap break-words text-sm leading-relaxed text-slate-700">@if(! empty($change['diff']))@foreach($change['diff'] as $segment)@if($segment['type'] === 'added')<ins class="rounded-sm bg-emerald-100 px-0.5 text-emerald-900 no-underline">{{ $segment['text'] }}</ins>@elseif($segment['type'] === 'removed')<del class="rounded-sm bg-rose-100 px-0.5 text-rose-800 decoration-rose-400">{{ $segment['text'] }}</del>@else{{ $segment['text'] }}@endif{{ '' }}@endforeach{{ '' }}@else{{ $change['value'] }}@endif</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </details>
                                        @endforeach
                                    @endif
                                </div>
                            </details>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 bg-white px-4 py-10 text-center text-sm text-slate-500">
                        @if($statusesChecked && (int) $counts->sum() === 0)
                            Everything is up to date on the live site - there is nothing to push.
                        @elseif($statusesChecked)
                            No new or changed content matches those filters.
                        @else
                            No content matches those filters.
                        @endif
                    </div>
                @endforelse
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="{{ $primaryButton }}" @disabled(! $configured || $items->isEmpty())>
                    <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i> Push selected
                </button>
                <p class="{{ $hintClass }} m-0">Only new or changed entries are listed. Entries already up to date on the live site are skipped, and images are uploaded only once.</p>
            </div>
        </form>

        @include('admin.partials.pagination', ['paginator' => $items])
    </x-admin.card>
@endsection
