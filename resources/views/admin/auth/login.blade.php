<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign in - {{ config('site.name') }}</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;600;700&family=Roboto+Slab:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-700 antialiased">
<div class="flex min-h-screen">
    <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 p-10 text-white lg:flex">
        <div class="pointer-events-none absolute -left-24 top-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 h-96 w-96 rounded-full bg-cyan-400/15 blur-3xl" aria-hidden="true"></div>

        <a href="{{ url('/') }}" class="relative inline-flex items-center gap-2.5">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-accent text-white shadow-card">
                <i class="fa-solid fa-umbrella-beach" aria-hidden="true"></i>
            </span>
            <span class="font-card text-lg font-bold tracking-tight">{{ config('site.name') }}</span>
        </a>

        <div class="relative max-w-md">
            <p class="font-ui text-xs font-semibold uppercase tracking-[0.2em] text-sand">Admin workspace</p>
            <h2 class="mt-3 font-display text-4xl font-bold leading-tight">Everything you publish, in one calm place.</h2>
            <p class="mt-4 text-sm leading-relaxed text-brand-100">Write guides, manage hotels, restaurants and beaches, curate media and keep the site running — all from a single dashboard.</p>
        </div>

        <p class="relative text-xs text-brand-200">&copy; {{ date('Y') }} {{ config('site.name') }}</p>
    </div>

    <div class="flex w-full items-center justify-center px-4 py-12 lg:w-1/2">
        <div class="w-full max-w-md">
            <div class="mb-6 lg:hidden">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-900 text-sand shadow-card">
                    <i class="fa-solid fa-umbrella-beach text-lg" aria-hidden="true"></i>
                </span>
                <p class="mt-3 font-ui text-xs font-semibold uppercase tracking-[0.2em] text-brand-600">{{ config('site.name') }} Admin</p>
            </div>

            <h1 class="font-display text-3xl font-bold tracking-tight text-brand-900">Sign in</h1>
            <p class="mt-2 text-sm text-slate-500">Manage pages, guides and listings for the site.</p>

            <div class="mt-6 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-card sm:p-8">
                @if(session('status'))
                    <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                        <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500" aria-hidden="true"></i>
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500" aria-hidden="true"></i>
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Keep me signed in
                    </label>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white shadow-sm transition hover:bg-accent-dark focus:outline-none focus-visible:ring-4 focus-visible:ring-accent/30">
                        <i class="fa-solid fa-arrow-right-to-bracket text-xs" aria-hidden="true"></i> Sign in
                    </button>
                </form>
            </div>

            <p class="mt-5 text-center text-xs text-slate-500">
                <a href="{{ url('/') }}" class="font-ui font-medium transition hover:text-brand-700"><i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Back to {{ config('site.name') }}</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>

