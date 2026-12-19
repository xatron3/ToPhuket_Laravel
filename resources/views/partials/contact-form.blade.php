@if(session('status'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[15px] text-emerald-800" role="status">{{ session('status') }}</div>
@endif

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[15px] text-red-800" role="alert">
        Please check the highlighted fields and try again.
    </div>
@endif

<form class="contact-form my-5 max-w-2xl space-y-4" action="{{ route('contact.store') }}" method="post">
    @csrf
    <div>
        <label for="contact-name" class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Name</label>
        <input id="contact-name" type="text" name="name" value="{{ old('name') }}" placeholder="Name" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
        @error('name') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
    </div>
    <div>
        <label for="contact-email" class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Email</label>
        <input id="contact-email" type="email" name="email" value="{{ old('email') }}" placeholder="Email" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
        @error('email') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
    </div>
    <div>
        <label for="contact-message" class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Message</label>
        <textarea id="contact-message" name="message" rows="5" placeholder="Message" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">{{ old('message') }}</textarea>
        @error('message') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
    </div>
    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-7 py-3 font-card text-[15px] font-medium text-white transition hover:-translate-y-0.5 hover:bg-accent-dark">Send message</button>
</form>

<div class="mt-6 max-w-2xl">
    @include('partials.advertise-cta', ['variant' => 'card'])
</div>
