@extends('admin.layout')

@section('title', $user->exists ? 'Edit user account' : 'New user account')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <form method="POST" action="{{ $action }}" class="mx-auto max-w-3xl space-y-6">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">{{ $user->exists ? 'Edit user account' : 'Create user account' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Accounts are created here by an admin. Administrators can sign in at {{ route('admin.login') }}; authors get a public profile on the site.</p>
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
                <div>
                    <label for="password" class="{{ $labelClass }}">Password {{ $user->exists ? '(leave blank to keep current)' : '' }}</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" @required(! $user->exists) class="{{ $inputClass }}">
                    @error('password')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $labelClass }}">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $user->exists) class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">Access &amp; visibility</h2>
            <div class="mt-4 space-y-3">
                <input type="hidden" name="is_admin" value="0">
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" name="is_admin" value="1" @checked((string) old('is_admin', (int) $user->is_admin) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block font-semibold text-brand-900">Administrator access</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Can sign in to the admin area and manage content, accounts and settings.</span>
                    </span>
                </label>
                <input type="hidden" name="is_author" value="0">
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                    <input type="checkbox" name="is_author" value="1" @checked((string) old('is_author', (int) $user->is_author) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block font-semibold text-brand-900">Public author profile</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Shows this person on <span class="font-mono">/authors/</span>, links their bylines to a profile and adds ProfilePage schema for Google.</span>
                    </span>
                </label>
            </div>
        </section>

        @include('admin.partials.author-profile-fields', ['user' => $user])

        @include('admin.partials.save-bar', [
            'saveLabel' => $user->exists ? 'Save changes' : 'Create user account',
            'cancelUrl' => route('admin.users.index'),
            'viewUrl' => $user->exists ? $user->profileUrl() : null,
            'viewLabel' => 'View profile',
        ])
    </form>
@endsection
