@extends('layouts.app')

@section('content')
    <section class="relative isolate overflow-hidden bg-brand-50/60 py-12 sm:py-16">
        <div class="pointer-events-none absolute -right-24 -top-24 -z-10 h-72 w-72 rounded-full bg-sun/20 blur-3xl"></div>
        <x-container>
            <div class="mx-auto max-w-md">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-card sm:p-8">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-900 text-sand">
                            <i class="fa-solid fa-umbrella-beach text-sm" aria-hidden="true"></i>
                        </span>
                        <span class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">@yield('auth-eyebrow', 'ToPhuket members')</span>
                    </div>
                    <h1 class="mt-4 font-display text-2xl font-bold text-brand-900">@yield('auth-title')</h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">@yield('auth-subtitle')</p>

                    @if(session('status'))
                        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                            Please check the highlighted fields and try again.
                        </div>
                    @endif

                    <div class="mt-6">
                        @yield('auth-content')
                    </div>

                    @hasSection('auth-footer')
                        <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
                            @yield('auth-footer')
                        </div>
                    @endif
                </div>
            </div>
        </x-container>
    </section>
@endsection
