@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Welcome back, {{ auth()->user()?->name }}</h2>
                <p class="mt-1 text-sm text-slate-500">Create, edit and organise everything published on {{ config('site.name') }}.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach(['hotel' => 'Add hotel', 'restaurant' => 'Add restaurant', 'post' => 'Add guide'] as $quickType => $quickLabel)
                    <a href="{{ route('admin.contents.create', $quickType) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                        <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> {{ $quickLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($types as $type => $label)
                @php
                    $total = (int) ($totalByType[$type] ?? 0);
                    $published = (int) ($publishedByType[$type] ?? 0);
                @endphp
                <a href="{{ route('admin.contents.index', $type) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lift">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600">{{ $label }}</p>
                        <i class="fa-solid fa-arrow-right text-[10px] text-slate-300 transition group-hover:text-accent" aria-hidden="true"></i>
                    </div>
                    <p class="mt-1.5 font-display text-3xl font-bold text-brand-900">{{ $total }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $published }} published &middot; {{ max(0, $total - $published) }} draft</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach($libraryStats as $stat)
                <a href="{{ $stat['url'] }}" class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-card transition hover:border-brand-300">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                        <i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i>
                    </span>
                    <span>
                        <span class="block font-display text-xl font-bold text-brand-900">{{ $stat['value'] }}</span>
                        <span class="block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h3 class="font-display text-lg font-bold text-brand-900">Recently updated</h3>
                    <a href="{{ route('admin.contents.index', 'post') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">Browse guides</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                                        <p class="text-xs text-slate-400">/{{ $item->slug }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ $item->typeLabel() }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $item->status === 'publish' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                            {{ $item->status === 'publish' ? 'Published' : 'Draft' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-xs text-slate-500">{{ $item->updated_at?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">No content yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h3 class="font-display text-lg font-bold text-brand-900">Latest messages</h3>
                    <a href="{{ route('admin.submissions.index') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">View all</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse($recentSubmissions as $submission)
                        <li class="px-5 py-3.5">
                            <a href="{{ route('admin.submissions.show', $submission->id) }}" class="block">
                                <p class="flex items-center justify-between gap-2 text-sm font-medium text-brand-800">
                                    <span class="truncate">{{ $submission->name ?: 'Unknown sender' }}</span>
                                    <span class="shrink-0 text-[11px] font-normal text-slate-400">{{ $submission->created_at->diffForHumans() }}</span>
                                </p>
                                <p class="mt-0.5 truncate text-xs text-slate-500">{{ $submission->email }}</p>
                                <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $submission->message }}</p>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">No messages yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection