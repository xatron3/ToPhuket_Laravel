@extends('admin.layout')

@section('title', 'Push to live')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $cardClass = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6';
        $hintClass = 'mt-1.5 text-xs leading-relaxed text-slate-500';
        $primaryButton = 'inline-flex items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-semibold text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50';
        $outlineButton = 'inline-flex items-center justify-center gap-1.5 rounded-full border border-brand-200 px-4 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
        $results = session('push_results', []);
    @endphp

    <div class="space-y-6">
        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl">
                    <h2 class="font-display text-lg font-bold text-brand-900">Push content to the live site</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        Create and edit content here on the dev site, then push it live. Each push sends the content body,
                        SEO fields, custom fields, FAQs, categories/tags and the images it uses. Pushing again updates the
                        same entry on the live site (matched by type and slug).
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-ui text-[11px] font-semibold {{ $configured ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    <i class="fa-solid {{ $configured ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
                    {{ $configured ? 'Connected to '.$targetUrl : 'Not configured' }}
                </span>
            </div>
        </section>

        <section class="{{ $cardClass }}">
            <h2 class="font-display text-lg font-bold text-brand-900">Live site connection</h2>
            <p class="mt-1 text-sm text-slate-500">
                The live site accepts pushes when it has the same
                <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px]">CONTENT_PUSH_TOKEN</code>
                in its environment as the token saved here.
            </p>

            <form method="POST" action="{{ route('admin.push.settings.update') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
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
        </section>

        @if($results !== [])
            <section class="{{ $cardClass }}" id="push-results">
                <h2 class="font-display text-lg font-bold text-brand-900">Last push results</h2>
                <ul class="mt-4 space-y-2">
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
            </section>
        @endif

        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Choose content to push</h2>
                    <p class="mt-1 text-sm text-slate-500">Select one or more entries and push them to {{ $configured ? $targetUrl : 'the live site' }}. Areas (cities) are pushed before the content that references them.</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('admin.push.index', array_filter(['status' => $status, 'q' => $search])) }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $type === 'all' ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                    All
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $type === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) $counts->sum() }}</span>
                </a>
                @foreach(\App\Models\Content::TYPE_LABELS as $tabType => $tabLabel)
                    @php $active = $tabType === $type; @endphp
                    <a href="{{ route('admin.push.index', array_filter(['type' => $tabType, 'status' => $status, 'q' => $search])) }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                        {{ $tabLabel }}
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$tabType] ?? 0) }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.push.index') }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-4">
                @if($type !== 'all')
                    <input type="hidden" name="type" value="{{ $type }}">
                @endif
                <div class="min-w-[200px] flex-1">
                    <label for="push-search" class="{{ $labelClass }}">Search</label>
                    <input id="push-search" type="search" name="q" value="{{ $search }}" placeholder="Title or slug..." class="{{ $inputClass }}">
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

            <form id="push-batch-form" method="POST" action="{{ route('admin.push.store') }}" class="mt-4">
                @csrf
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="w-10 px-4 py-3">
                                    <input type="checkbox" data-push-toggle-all aria-label="Select all on this page" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                </th>
                                <th class="px-4 py-3 font-semibold">Title</th>
                                <th class="hidden px-4 py-3 font-semibold sm:table-cell">Type</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold">Live status</th>
                                <th class="hidden px-4 py-3 font-semibold md:table-cell">Updated</th>
                                <th class="px-4 py-3 text-right font-semibold">Push</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($items as $item)
                                @php
                                    $liveStatus = $statuses[$item->type.':'.$item->id]['status'] ?? null;
                                    $pushable = in_array($liveStatus, ['missing', 'outdated'], true);
                                @endphp
                                <tr class="transition hover:bg-brand-50/40">
                                    <td class="px-4 py-3 align-top">
                                        <input type="checkbox" name="items[]" value="{{ $item->type }}:{{ $item->id }}" data-push-item @disabled(! $pushable) aria-label="Select {{ $item->title }}" class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 disabled:cursor-not-allowed disabled:opacity-40">
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="h-10 w-14 shrink-0 overflow-hidden rounded-lg bg-brand-50">
                                                @if($item->featuredImage)
                                                    <img src="{{ $item->featuredImage->url('thumbnail') }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="line-clamp-1 font-medium text-brand-800">{{ $item->title ?: '(untitled)' }}</p>
                                                <p class="truncate text-xs text-slate-400">/{{ $item->slug }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-slate-600 sm:table-cell">{{ $item->typeLabel() }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $item->status === 'publish' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $item->status === 'publish' ? 'Published' : 'Draft' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if($liveStatus === 'missing')
                                            <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-sky-700">
                                                <i class="fa-solid fa-plus text-[9px]" aria-hidden="true"></i> New
                                            </span>
                                        @elseif($liveStatus === 'outdated')
                                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-amber-700">
                                                <i class="fa-solid fa-arrows-rotate text-[9px]" aria-hidden="true"></i> Changed
                                            </span>
                                        @elseif($liveStatus === 'current')
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700">
                                                <i class="fa-solid fa-check text-[9px]" aria-hidden="true"></i> Up to date
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-500" title="Connect the live site to check what changed">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-slate-500 md:table-cell">{{ $item->updated_at?->format('M j, Y H:i') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <button type="submit" name="single" value="{{ $item->type }}:{{ $item->id }}" @disabled(! $configured || ! $pushable) class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-50">
                                            <i class="fa-solid fa-cloud-arrow-up text-[10px]" aria-hidden="true"></i> Push
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">No content matches those filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <button type="submit" class="{{ $primaryButton }}" @disabled(! $configured)>
                        <i class="fa-solid fa-cloud-arrow-up text-xs" aria-hidden="true"></i> Push selected
                    </button>
                    <p class="{{ $hintClass }} m-0">Only new or changed entries can be pushed. Entries already up to date on the live site are skipped, and images are uploaded only once.</p>
                </div>
            </form>

            @include('admin.partials.pagination', ['paginator' => $items])
        </section>
    </div>
@endsection
