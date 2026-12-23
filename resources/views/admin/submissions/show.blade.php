@extends('admin.layout')

@section('title', 'Message from '.($submission->name ?: 'unknown sender'))
@section('breadcrumb', 'Audience / Messages / Message')

@section('content')
    @php
        $labelClass = 'font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header :title="$submission->name ?: 'Unknown sender'" eyebrow="Message" :description="'Received '.$submission->created_at?->format('F j, Y \a\t H:i')">
        <x-admin.button :href="route('admin.submissions.index')" variant="secondary" size="sm" icon="fa-arrow-left">Back to messages</x-admin.button>
    </x-admin.page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <x-admin.card title="Message" icon="fa-envelope-open-text">
            <p class="whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $submission->message }}</p>
            <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5">
                @if($replyUrl = $submission->replyMailtoUrl())
                    <a href="{{ $replyUrl }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white shadow-sm transition hover:bg-accent-dark" title="Opens your email app with the original message quoted for reference">
                        <i class="fa-solid fa-reply text-xs" aria-hidden="true"></i> Reply by email
                    </a>
                @endif
                <form method="POST" action="{{ route('admin.submissions.destroy', $submission->id) }}" data-confirm="Delete this message?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-rose-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                        <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i> Delete message
                    </button>
                </form>
            </div>
        </x-admin.card>

        <aside class="space-y-6">
            <x-admin.card title="Sender details" icon="fa-user">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="{{ $labelClass }}">Name</dt>
                        <dd class="mt-1 font-medium text-brand-900">{{ $submission->name ?: 'Unknown' }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $labelClass }}">Email</dt>
                        <dd class="mt-1 font-medium text-brand-900">
                            @if($submission->email)
                                <a href="mailto:{{ $submission->email }}" class="text-brand-600 hover:text-accent">{{ $submission->email }}</a>
                            @else
                                Unknown
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="{{ $labelClass }}">Source</dt>
                        <dd class="mt-1 text-slate-700">{{ $submission->source ?: 'contact-form' }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $labelClass }}">IP address</dt>
                        <dd class="mt-1 font-mono text-xs text-slate-600">{{ $submission->ip_address ?: 'Unknown' }}</dd>
                    </div>
                </dl>
            </x-admin.card>
        </aside>
    </div>
@endsection
