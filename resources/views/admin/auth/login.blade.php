<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign in - {{ config('site.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&family=Roboto:wght@400;500;600;700&family=Roboto+Slab:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-brand-900 font-sans text-slate-700 antialiased">
    <div class="relative isolate flex min-h-screen items-center justify-center overflow-hidden px-4 py-12">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700"></div>
        <div class="pointer-events-none absolute -left-24 top-10 -z-10 h-80 w-80 rounded-full bg-sun/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 -z-10 h-96 w-96 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-accent text-white shadow-card">
                    <i class="fa-solid fa-umbrella-beach text-lg" aria-hidden="true"></i>
                </span>
                <p class="mt-3 font-ui text-xs font-semibold uppercase tracking-[0.2em] text-sand">{{ config('site.name') }} Admin</p>
                <h1 class="mt-1 font-display text-3xl font-bold text-white">Sign in</h1>
                <p class="mt-2 text-sm text-brand-100">Manage pages, guides and listings for the site.</p>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-lift sm:p-8">
                @if(session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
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
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-semibold text-white transition hover:bg-accent-dark">
                        <i class="fa-solid fa-arrow-right-to-bracket text-xs" aria-hidden="true"></i> Sign in
                    </button>
                </form>
            </div>

            <p class="mt-5 text-center text-xs text-brand-200">
                <a href="{{ url('/') }}" class="transition hover:text-sand"><i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Back to {{ config('site.name') }}</a>
            </p>
        </div>
    </div>
</body>
</html>
