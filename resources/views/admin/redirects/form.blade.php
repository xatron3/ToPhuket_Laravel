@extends('admin.layout')

@section('title', $redirect->exists ? 'Edit redirect' : 'New redirect')
@section('breadcrumb', 'Library / Redirects / '.($redirect->exists ? 'Edit' : 'New'))

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header :title="$redirect->exists ? 'Edit redirect' : 'New redirect'" eyebrow="Redirects" description="Requests to the old path are sent to the new path with the selected status code.">
        <x-admin.button :href="route('admin.redirects.index')" variant="secondary" size="sm" icon="fa-arrow-left">All redirects</x-admin.button>
    </x-admin.page-header>

    <form method="POST" action="{{ $action }}" class="mx-auto max-w-2xl space-y-6" data-dirty-guard>
        @csrf
        @if($redirect->exists)
            @method('PUT')
        @endif

        <x-admin.card title="Redirect details" icon="fa-arrows-turn-right">
            <div class="grid gap-5">
                <div>
                    <label for="from_path" class="{{ $labelClass }}">From path</label>
                    <input id="from_path" name="from_path" type="text" required value="{{ old('from_path', $redirect->from_path) }}" placeholder="/old-page/" class="{{ $inputClass }} font-mono text-[13px]">
                    <p class="mt-1.5 text-xs text-slate-500">The old URL path. A leading and trailing slash is added automatically.</p>
                    @error('from_path')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center justify-center text-slate-300" aria-hidden="true">
                    <i class="fa-solid fa-arrow-down text-sm"></i>
                </div>
                <div>
                    <label for="to_path" class="{{ $labelClass }}">To path</label>
                    <input id="to_path" name="to_path" type="text" required value="{{ old('to_path', $redirect->to_path) }}" placeholder="/new-page/" class="{{ $inputClass }} font-mono text-[13px]">
                    <p class="mt-1.5 text-xs text-slate-500">The destination path, starting with a slash.</p>
                    @error('to_path')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="status_code" class="{{ $labelClass }}">Status code</label>
                    <select id="status_code" name="status_code" class="{{ $inputClass }}">
                        @foreach([301 => '301 - Moved permanently', 302 => '302 - Found (temporary)', 307 => '307 - Temporary redirect', 308 => '308 - Permanent redirect'] as $code => $codeLabel)
                            <option value="{{ $code }}" @selected((int) old('status_code', $redirect->status_code ?? 301) === $code)>{{ $codeLabel }}</option>
                        @endforeach
                    </select>
                    @error('status_code')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                @if($redirect->exists)
                    <p class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs text-slate-500">Recorded hits: <strong class="font-semibold text-brand-900">{{ (int) $redirect->hits }}</strong></p>
                @endif
            </div>
        </x-admin.card>

        @include('admin.partials.save-bar', [
            'saveLabel' => $redirect->exists ? 'Save changes' : 'Create redirect',
            'cancelUrl' => route('admin.redirects.index'),
        ])
    </form>
@endsection
