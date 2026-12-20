@extends('admin.layout')

@section('title', 'My profile')
@section('breadcrumb', 'Administration / My profile')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header title="My profile" eyebrow="Account" :description="'Signed in as '.$user->email">
        @if($user->profileUrl())
            <x-admin.button :href="$user->profileUrl()" target="_blank" rel="noopener" variant="secondary" size="sm" icon="fa-arrow-up-right-from-square">View profile</x-admin.button>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-6" data-dirty-guard>
        @csrf
        @method('PUT')

        <div class="mx-auto grid max-w-4xl gap-6">
            <x-admin.card title="Account details" description="Your name and sign-in email." icon="fa-user">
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
                </div>
            </x-admin.card>

            <x-admin.card title="Public profile visibility" description="Control whether your author profile is published on the site." icon="fa-eye">
                <input type="hidden" name="is_author" value="0">
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 transition hover:border-brand-300">
                    <input type="checkbox" name="is_author" value="1" @checked((string) old('is_author', (int) $user->is_author) === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block font-semibold text-brand-900">Publish my author profile</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Show this profile on <span class="font-mono">/authors/</span> and link your bylines to it.</span>
                    </span>
                </label>
            </x-admin.card>

            @include('admin.partials.author-profile-fields', ['user' => $user])

            <x-admin.card title="Change password" description="Leave these fields blank to keep your current password." icon="fa-lock">
                <div class="grid gap-5 sm:grid-cols-2">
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
            </x-admin.card>

            @include('admin.partials.save-bar', [
                'saveLabel' => 'Save profile',
                'viewUrl' => $user->profileUrl() ?: url('/'),
                'viewLabel' => $user->profileUrl() ? 'View profile' : 'View site',
            ])
        </div>
    </form>
@endsection
