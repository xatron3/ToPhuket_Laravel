@php
    $googleEnabled = trim((string) config('services.google.client_id')) !== ''
        && trim((string) config('services.google.client_secret')) !== '';
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
    <h2 class="font-display text-xl font-bold text-brand-900">Connected accounts</h2>
    <p class="mt-1 text-sm text-slate-500">Link Google so you can sign in with one tap on any device.</p>

    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-[18px] text-[#4285F4] ring-1 ring-inset ring-slate-200">
                    <i class="fa-brands fa-google" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <p class="font-ui text-sm font-semibold text-brand-900">Google</p>
                    @if($googleAccount)
                        <p class="truncate text-xs text-slate-500">{{ $googleAccount->email ?: ($googleAccount->name ?: 'Connected') }}</p>
                    @else
                        <p class="text-xs text-slate-500">Not connected</p>
                    @endif
                </div>
            </div>
            @if($googleAccount)
                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700">
                    <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i> Connected
                </span>
            @endif
        </div>

        <div class="mt-4">
            @if($googleAccount)
                @if($user->hasPassword())
                    <form method="POST" action="{{ route('account.google.disconnect') }}" data-confirm="Disconnect your Google account?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2.5 font-card text-sm font-medium text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                            Disconnect Google
                        </button>
                    </form>
                @else
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs leading-relaxed text-amber-800">
                        Set a password above before disconnecting Google, so you do not lose access to your account.
                    </p>
                @endif
            @elseif($googleEnabled)
                <a href="{{ route('auth.google.redirect', ['connect' => 1]) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2.5 font-card text-sm font-medium text-brand-900 transition hover:border-brand-300 hover:bg-brand-50">
                    <i class="fa-brands fa-google text-[14px] text-[#4285F4]" aria-hidden="true"></i> Connect Google
                </a>
            @else
                <p class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs leading-relaxed text-slate-500">
                    Google sign-in is not configured on this site yet.
                </p>
            @endif
        </div>
    </div>
</section>
