@extends('account.auth.layout')

@section('auth-title', 'Welcome back')
@section('auth-subtitle', 'Sign in to save your favorite Phuket places and share reviews.')

@section('auth-content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[13px] font-semibold text-brand-800';
    @endphp

    <form method="POST" action="{{ route('account.login.store') }}" class="space-y-4">
        @csrf
        @if(($redirect ?? '') !== '')
            <input type="hidden" name="redirect" value="{{ $redirect }}">
        @endif
        <div>
            <label for="login-email" class="{{ $labelClass }}">Email address</label>
            <input id="login-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="{{ $inputClass }}">
            @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="login-password" class="{{ $labelClass }}">Password</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">Forgot password?</a>
            </div>
            <input id="login-password" type="password" name="password" autocomplete="current-password" required class="{{ $inputClass }}">
            @error('password') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Keep me signed in
        </label>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">Sign in</button>
    </form>

    @if($googleEnabled ?? false)
        <div class="my-5 flex items-center gap-3" aria-hidden="true">
            <span class="h-px flex-1 bg-slate-200"></span>
            <span class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-400">or</span>
            <span class="h-px flex-1 bg-slate-200"></span>
        </div>
        <a href="{{ route('auth.google.redirect', array_filter(['redirect' => $redirect ?? null])) }}" class="inline-flex w-full items-center justify-center gap-2.5 rounded-full border border-slate-200 bg-white px-6 py-3 font-card text-[15px] font-medium text-brand-900 transition hover:border-brand-300 hover:bg-brand-50">
            <i class="fa-brands fa-google text-[17px] text-[#4285F4]" aria-hidden="true"></i> Continue with Google
        </a>
    @endif
@endsection

@section('auth-footer')
    New to ToPhuket?
    <a href="{{ route('account.register', array_filter(['redirect' => $redirect ?? null])) }}" class="font-ui font-semibold text-brand-700 transition hover:text-accent">Create a free account</a>
@endsection
