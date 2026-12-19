@extends('admin.layout')

@section('title', $user->exists ? 'Edit admin account' : 'New admin account')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <form method="POST" action="{{ $action }}" class="mx-auto max-w-2xl space-y-6">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">{{ $user->exists ? 'Edit admin account' : 'Create admin account' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Admins can sign in at {{ route('admin.login') }} and manage all site content.</p>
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

        @include('admin.partials.save-bar', [
            'saveLabel' => $user->exists ? 'Save changes' : 'Create admin account',
            'cancelUrl' => route('admin.users.index'),
        ])
    </form>
@endsection
