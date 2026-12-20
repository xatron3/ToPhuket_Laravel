@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    @php
        $typeIcons = [
            'page' => 'fa-file-lines',
            'post' => 'fa-newspaper',
            'beach' => 'fa-umbrella-beach',
            'activity' => 'fa-compass',
            'city' => 'fa-location-dot',
            'club' => 'fa-martini-glass-citrus',
            'hotel' => 'fa-bed',
            'restaurant' => 'fa-utensils',
        ];
        $typeOrder = ['page', 'post', 'hotel', 'restaurant', 'activity', 'beach', 'city', 'club'];
    @endphp

    <x-admin.page-header :title="'Welcome back, '.auth()->user()?->name" :description="'Create, edit and organise everything published on '.config('site.name').'.'">
        <x-admin.button :href="route('admin.contents.create', 'hotel')" variant="secondary" size="sm" icon="fa-plus">Add hotel</x-admin.button>
        <x-admin.button :href="route('admin.contents.create', 'restaurant')" variant="secondary" size="sm" icon="fa-plus">Add restaurant</x-admin.button>
        <x-admin.button :href="route('admin.contents.create', 'post')" variant="primary" size="sm" icon="fa-plus">Add guide</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin.stat label="Published" :value="$publishedTotal" icon="fa-circle-check" tone="emerald" hint="Across all content types" />
        <x-admin.stat label="Drafts" :value="$draftsTotal" icon="fa-pen-ruler" tone="amber" hint="Waiting to be published" />
        <x-admin.stat label="Members" :value="$membersCount" icon="fa-users" tone="sky" :href="route('admin.users.index', ['role' => 'member'])" hint="Registered public accounts" />
        <x-admin.stat label="Pending reviews" :value="$pendingReviews" icon="fa-star" tone="amber" :href="route('admin.reviews.index', ['status' => 'pending'])" hint="Waiting for moderation" />
        <x-admin.stat label="Messages" :value="$messagesCount" icon="fa-inbox" tone="sky" :href="route('admin.submissions.index')" hint="Contact form submissions" />
        <x-admin.stat label="Pending ad orders" :value="$pendingOrders" icon="fa-hourglass-half" tone="brand" :href="route('admin.advertise.orders.index')" hint="Need payment or fulfilment" />
    </div>

    <section class="space-y-3">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-bold text-brand-900">Content library</h2>
                <p class="mt-0.5 text-sm text-slate-500">Jump straight into a content type.</p>
            </div>
            <span class="font-ui text-xs font-medium text-slate-400">{{ $totalContent }} items in total</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($typeOrder as $type)
                @if(isset($types[$type]))
                    @php
                        $total = (int) ($totalByType[$type] ?? 0);
                        $published = (int) ($publishedByType[$type] ?? 0);
                        $percent = $total > 0 ? (int) round($published / $total * 100) : 0;
                    @endphp
                    <a href="{{ route('admin.contents.index', $type) }}" class="group flex flex-col rounded-2xl border border-slate-200/80 bg-white p-4 shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white">
                                <i class="fa-solid {{ $typeIcons[$type] ?? 'fa-file' }} text-sm" aria-hidden="true"></i>
                            </span>
                            <i class="fa-solid fa-arrow-right text-[10px] text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-accent" aria-hidden="true"></i>
                        </div>
                        <p class="mt-3 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $types[$type] }}</p>
                        <p class="mt-0.5 font-display text-2xl font-bold leading-none text-brand-900">{{ $total }}</p>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">{{ $published }} published &middot; {{ max(0, $total - $published) }} draft</p>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Recently updated</h2>
                    <p class="mt-0.5 text-xs text-slate-500">The latest edits across every content type.</p>
                </div>
                <x-admin.button :href="route('admin.contents.index', 'post')" variant="ghost" size="sm">Browse guides</x-admin.button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Title</th>
                            <th class="px-5 py-3 font-semibold">Type</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Updated</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentContent as $item)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.contents.edit', [$item->type, $item->id]) }}" class="font-medium text-brand-800 transition hover:text-accent">{{ $item->title ?: '(untitled)' }}</a>
                                    <p class="truncate text-xs text-slate-400">/{{ $item->slug }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-600">{{ $item->typeLabel() }}</td>
                                <td class="px-5 py-3">
                                    <x-admin.badge :tone="$item->status === 'publish' ? 'emerald' : 'amber'">{{ $item->status === 'publish' ? 'Published' : 'Draft' }}</x-admin.badge>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $item->updated_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">No content yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="font-display text-lg font-bold text-brand-900">Latest messages</h2>
                    <a href="{{ route('admin.submissions.index') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">View all</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse($recentSubmissions as $submission)
                        <li>
                            <a href="{{ route('admin.submissions.show', $submission->id) }}" class="block px-5 py-3.5 transition hover:bg-brand-50/40">
                                <p class="flex items-center justify-between gap-2 text-sm font-medium text-brand-800">
                                    <span class="truncate">{{ $submission->name ?: 'Unknown sender' }}</span>
                                    <span class="shrink-0 text-[11px] font-normal text-slate-400">{{ $submission->created_at->diffForHumans() }}</span>
                                </p>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $submission->email }}</p>
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">{{ $submission->message }}</p>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center text-sm text-slate-500">No messages yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card">
                <h2 class="font-display text-lg font-bold text-brand-900">Library</h2>
                <ul class="mt-1 divide-y divide-slate-100">
                    @foreach($libraryStats as $stat)
                        <li>
                            <a href="{{ $stat['url'] }}" class="group flex items-center justify-between gap-3 py-2.5">
                                <span class="flex items-center gap-2.5 text-sm font-medium text-slate-600 transition group-hover:text-brand-800">
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition group-hover:bg-brand-50 group-hover:text-brand-600">
                                        <i class="fa-solid {{ $stat['icon'] }} text-xs" aria-hidden="true"></i>
                                    </span>
                                    {{ $stat['label'] }}
                                </span>
                                <span class="flex items-center gap-2">
                                    <span class="font-display text-base font-bold text-brand-900">{{ $stat['value'] }}</span>
                                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-300 transition group-hover:text-accent" aria-hidden="true"></i>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection


