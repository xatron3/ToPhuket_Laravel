@extends('account.auth.layout')

@section('auth-title', 'Create your account')
@section('auth-subtitle', 'Save the places you love and help other travellers with honest reviews.')

@section('auth-content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[13px] font-semibold text-brand-800';
    @endphp

    <form method="POST" action="{{ route('account.register.store') }}" class="space-y-4">
        @csrf
        @if(($redirect ?? '') !== '')
            <input type="hidden" name="redirect" value="{{ $redirect }}">
        @endif
        <div>
            <label for="register-name" class="{{ $labelClass }}">Name</label>
            <input id="register-name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus class="{{ $inputClass }}">
            @error('name') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-email" class="{{ $labelClass }}">Email address</label>
            <input id="register-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="{{ $inputClass }}">
            @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-password" class="{{ $labelClass }}">Password</label>
            <input id="register-password" type="password" name="password" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
            @error('password') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
        </div>
        <div>
            <label for="register-password-confirmation" class="{{ $labelClass }}">Confirm password</label>
            <input id="register-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
        </div>
        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">Create account</button>
    </form>

    @if($googleEnabled ?? false)
        <div class="my-5 flex items-center gap-3" aria-hidden="true">
            <span class="h-px flex-1 bg-slate-200"></span>
            <span class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-400">or</span>
            <span class="h-px flex-1 bg-slate-200"></span>
        </div>
        <a href="{{ route('auth.google.redirect', array_filter(['redirect' => $redirect ?? null])) }}" class="inline-flex w-full items-center justify-center gap-2.5 rounded-full border border-slate-200 bg-white px-6 py-3 font-card text-[15px] font-medium text-brand-900 transition hover:border-brand-300 hover:bg-brand-50">
            <i class="fa-brands fa-google text-[17px] text-[#4285F4]" aria-hidden="true"></i> Sign up with Google
        </a>
    @endif
@endsection

@section('auth-footer')
    Already have an account?
    <a href="{{ route('account.login', array_filter(['redirect' => $redirect ?? null])) }}" class="font-ui font-semibold text-brand-700 transition hover:text-accent">Sign in</a>
@endsection
