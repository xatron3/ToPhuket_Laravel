@extends('admin.layout')

@section('title', 'My profile')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <form method="POST" action="{{ route('admin.profile.update') }}" class="mx-auto max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">Account details</h2>
            <p class="mt-1 text-sm text-slate-500">Signed in as <span class="font-medium text-brand-900">{{ $user->email }}</span></p>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="{{ $labelClass }}">Name</label>
                    <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="{{ $inputClass }}">
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="{{ $labelClass }}">Email address</label>
                    <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}" class="{{ $inputClass }}">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">Public profile visibility</h2>
            <div class="mt-4">
                <input type="hidden" name="is_author" value="0">
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" name="is_author" value="1" @checked((string) old('is_author', (int) $user->is_author) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block font-semibold text-brand-900">Publish my author profile</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Show this profile on <span class="font-mono">/authors/</span> and link your bylines to it.</span>
                    </span>
                </label>
            </div>
        </section>

        @include('admin.partials.author-profile-fields', ['user' => $user])

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">Change password</h2>
            <p class="mt-1 text-sm text-slate-500">Leave these fields blank to keep your current password.</p>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="current_password" class="{{ $labelClass }}">Current password</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $inputClass }}">
                    @error('current_password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="{{ $labelClass }}">New password</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $inputClass }}">
                    @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $labelClass }}">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        @include('admin.partials.save-bar', [
            'saveLabel' => 'Save profile',
            'viewUrl' => $user->profileUrl() ?: url('/'),
            'viewLabel' => $user->profileUrl() ? 'View profile' : 'View site',
        ])
    </form>
@endsection
