@extends('admin.layout')

@section('title', $user->exists ? 'Edit user account' : 'New user account')
@section('breadcrumb', 'Audience / Users & authors / '.($user->exists ? 'Edit' : 'New'))

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header :title="$user->exists ? ($user->name ?: 'Edit user account') : 'New user account'" eyebrow="Users & members" :description="$user->exists ? 'Update account access, the public author profile and view member activity.' : 'Accounts created here by an admin. Administrators can sign in; authors get a public profile on the site.'">
        <x-admin.button :href="route('admin.users.index')" variant="secondary" size="sm" icon="fa-arrow-left">All users</x-admin.button>
    </x-admin.page-header>

    <form method="POST" action="{{ $action }}" class="space-y-6" data-dirty-guard>
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <div class="mx-auto grid max-w-4xl gap-6">
            <x-admin.card title="Account details" description="Sign-in credentials and contact email." icon="fa-user">
                <div class="grid gap-5 sm:grid-cols-2">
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
            </x-admin.card>

            <x-admin.card :title="'Access & visibility'" description="Who can sign in and whether a public author profile is shown." icon="fa-key">
                <div class="space-y-3">
                    <input type="hidden" name="is_admin" value="0">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 transition hover:border-brand-300">
                        <input type="checkbox" name="is_admin" value="1" @checked((string) old('is_admin', (int) $user->is_admin) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block font-semibold text-brand-900">Administrator access</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Can sign in to the admin area and manage content, accounts and settings.</span>
                        </span>
                    </label>
                    <input type="hidden" name="is_author" value="0">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 transition hover:border-brand-300">
                        <input type="checkbox" name="is_author" value="1" @checked((string) old('is_author', (int) $user->is_author) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block font-semibold text-brand-900">Public author profile</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Shows this person on <span class="font-mono">/authors/</span>, links their bylines to a profile and adds ProfilePage schema for Google.</span>
                        </span>
                    </label>
                </div>
            </x-admin.card>

            @include('admin.partials.user-activity', ['user' => $user])

            @include('admin.partials.author-profile-fields', ['user' => $user])

            @include('admin.partials.save-bar', [
                'saveLabel' => $user->exists ? 'Save changes' : 'Create user account',
                'cancelUrl' => route('admin.users.index'),
                'viewUrl' => $user->exists ? $user->profileUrl() : null,
                'viewLabel' => 'View profile',
            ])
        </div>
    </form>
@endsection
