@extends('account.auth.layout')

@section('auth-title', 'Choose a new password')
@section('auth-subtitle', 'Enter a new password for your ToPhuket account.')

@section('auth-content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[13px] font-semibold text-brand-800';
    @endphp

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="reset-email" class="{{ $labelClass }}">Email address</label>
            <input id="reset-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required class="{{ $inputClass }}">
            @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="reset-password" class="{{ $labelClass }}">New password</label>
            <input id="reset-password" type="password" name="password" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
            @error('password') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="reset-password-confirmation" class="{{ $labelClass }}">Confirm new password</label>
            <input id="reset-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
        </div>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">Reset password</button>
    </form>
@endsection

@section('auth-footer')
    <a href="{{ route('account.login') }}" class="font-ui font-semibold text-brand-700 transition hover:text-accent">Back to sign in</a>
@endsection
