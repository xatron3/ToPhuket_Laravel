@if(session('status'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
        <i class="fa-solid fa-circle-check mt-0.5 text-emerald-500" aria-hidden="true"></i>
        <p class="font-medium">{{ session('status') }}</p>
    </div>
@endif

@if(session('error'))
    <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
        <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-500" aria-hidden="true"></i>
        <p class="font-medium">{{ session('error') }}</p>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
        <p class="font-ui text-xs font-semibold uppercase tracking-wider text-rose-600">Please fix the following</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
