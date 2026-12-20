@extends('account.auth.layout')

@section('auth-title', 'Reset your password')
@section('auth-subtitle', 'Enter your email address and we will send you a link to choose a new password.')

@section('auth-content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[13px] font-semibold text-brand-800';
    @endphp

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="forgot-email" class="{{ $labelClass }}">Email address</label>
            <input id="forgot-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="{{ $inputClass }}">
            @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">Send reset link</button>
    </form>
@endsection

@section('auth-footer')
    Remembered your password?
    <a href="{{ route('account.login') }}" class="font-ui font-semibold text-brand-700 transition hover:text-accent">Back to sign in</a>
@endsection
