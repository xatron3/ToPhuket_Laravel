@extends('account.layout')

@section('account-title', 'My account')
@section('account-subtitle', 'An overview of your saved places, reviews and sign-in details.')

@section('account-content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[13px] font-semibold text-brand-800';
        $stats = [
            ['label' => 'Saved favorites', 'value' => $favoritesCount, 'icon' => 'fa-heart', 'url' => route('account.favorites')],
            ['label' => 'Trips planned', 'value' => $tripsCount, 'icon' => 'fa-route', 'url' => route('account.trips.index')],
            ['label' => 'Reviews written', 'value' => $reviewsCount, 'icon' => 'fa-star', 'url' => route('account.reviews')],
            ['label' => 'Member since', 'value' => $user->created_at?->format('M Y') ?? '—', 'icon' => 'fa-calendar-days', 'url' => null],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($stats as $stat)
            @if($stat['url'])
                <a href="{{ $stat['url'] }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid {{ $stat['icon'] }} text-sm" aria-hidden="true"></i></span>
                    <p class="mt-3 font-display text-2xl font-bold leading-none text-brand-900">{{ $stat['value'] }}</p>
                    <p class="mt-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</p>
                </a>
            @else
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i class="fa-solid {{ $stat['icon'] }} text-sm" aria-hidden="true"></i></span>
                    <p class="mt-3 font-display text-2xl font-bold leading-none text-brand-900">{{ $stat['value'] }}</p>
                    <p class="mt-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</p>
                </div>
            @endif
        @endforeach
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-8">
            <section id="profile" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-display text-xl font-bold text-brand-900">Profile details</h2>
                <p class="mt-1 text-sm text-slate-500">The name and email shown on your reviews and account.</p>
                <form method="POST" action="{{ route('account.profile.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="account-name" class="{{ $labelClass }}">Name</label>
                        <input id="account-name" type="text" name="name" required value="{{ old('name', $user->name) }}" class="{{ $inputClass }}">
                        @error('name') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="account-email" class="{{ $labelClass }}">Email address</label>
                        <input id="account-email" type="email" name="email" required value="{{ old('email', $user->email) }}" class="{{ $inputClass }}">
                        @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Save profile</button>
                </form>
            </section>

            <section id="security" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-display text-xl font-bold text-brand-900">{{ $user->hasPassword() ? 'Change password' : 'Set a password' }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    @if($user->hasPassword())
                        Use at least 8 characters. You will stay signed in after changing it.
                    @else
                        You signed up with Google and have no password yet. Set one to also sign in with your email.
                    @endif
                </p>
                <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')
                    @if($user->hasPassword())
                        <div>
                            <label for="current-password" class="{{ $labelClass }}">Current password</label>
                            <input id="current-password" type="password" name="current_password" autocomplete="current-password" required class="{{ $inputClass }}">
                            @error('current_password') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
                        </div>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="new-password" class="{{ $labelClass }}">New password</label>
                            <input id="new-password" type="password" name="password" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
                            @error('password') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="new-password-confirmation" class="{{ $labelClass }}">Confirm new password</label>
                            <input id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" class="{{ $inputClass }}">
                        </div>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">{{ $user->hasPassword() ? 'Change password' : 'Set password' }}</button>
                </form>
            </section>
        </div>

        <aside class="space-y-6">
            @include('account.partials.recent-trips')
            @include('account.partials.connected-accounts')
            @include('account.partials.recent-favorites')
        </aside>
    </div>
@endsection
