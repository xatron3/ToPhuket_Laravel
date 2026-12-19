@extends('admin.layout')

@section('title', 'Message from '.($submission->name ?: 'unknown sender'))

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Message details</h2>
                <p class="mt-1 text-sm text-slate-500">Received {{ $submission->created_at?->format('F j, Y \a\t H:i') }}</p>
            </div>
            <a href="{{ route('admin.submissions.index') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">Back to messages</a>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Name</dt>
                    <dd class="mt-1 text-sm font-medium text-brand-900">{{ $submission->name ?: 'Unknown' }}</dd>
                </div>
                <div>
                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Email</dt>
                    <dd class="mt-1 text-sm font-medium text-brand-900">
                        @if($submission->email)
                            <a href="mailto:{{ $submission->email }}" class="text-brand-600 hover:text-accent">{{ $submission->email }}</a>
                        @else
                            Unknown
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Source</dt>
                    <dd class="mt-1 text-sm text-slate-700">{{ $submission->source ?: 'contact-form' }}</dd>
                </div>
                <div>
                    <dt class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">IP address</dt>
                    <dd class="mt-1 font-mono text-xs text-slate-600">{{ $submission->ip_address ?: 'Unknown' }}</dd>
                </div>
            </dl>

            <div class="mt-6 border-t border-slate-100 pt-5">
                <h3 class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Message</h3>
                <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-slate-700">{{ $submission->message }}</p>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5">
                @if($submission->email)
                    <a href="mailto:{{ $submission->email }}?subject={{ rawurlencode('Re: your message to '.config('site.name')) }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-reply text-xs" aria-hidden="true"></i> Reply by email
                    </a>
                @endif
                <form method="POST" action="{{ route('admin.submissions.destroy', $submission->id) }}" data-confirm="Delete this message?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-rose-200 px-5 py-2.5 font-card text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                        <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i> Delete message
                    </button>
                </form>
            </div>
        </section>
    </div>
@endsection
