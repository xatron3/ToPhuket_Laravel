@php
    $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    $socials = is_array($user->social_links) ? $user->social_links : [];
    $slugPreview = old('slug', $user->slug ?: 'your-name');
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-display text-lg font-bold text-brand-900">Public author profile</h2>
            <p class="mt-1 text-sm text-slate-500">Shown on the author page, article bylines and Google profile schema.</p>
        </div>
        @if($user->exists && $user->profileUrl())
            <a href="{{ $user->profileUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i> View profile
            </a>
        @endif
    </div>

    <div class="mt-4 grid gap-5 sm:grid-cols-2">
        <div>
            <label for="slug" class="{{ $labelClass }}">Profile URL slug</label>
            <input id="slug" name="slug" type="text" value="{{ old('slug', $user->slug) }}" placeholder="e.g. jane-doe" class="{{ $inputClass }}">
            <p class="mt-1.5 text-xs text-slate-500">Public URL: <span class="font-mono text-slate-600">/author/{{ $slugPreview }}/</span>. Leave blank to generate from the name.</p>
            @error('slug')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="job_title" class="{{ $labelClass }}">Role / job title</label>
            <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $user->job_title) }}" placeholder="Travel Writer &amp; Phuket Expert" class="{{ $inputClass }}">
            @error('job_title')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="location" class="{{ $labelClass }}">Based in</label>
            <input id="location" name="location" type="text" value="{{ old('location', $user->location) }}" placeholder="Phuket, Thailand" class="{{ $inputClass }}">
            @error('location')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="years_experience" class="{{ $labelClass }}">Years of experience</label>
            <input id="years_experience" name="years_experience" type="number" min="0" max="80" value="{{ old('years_experience', $user->years_experience) }}" placeholder="e.g. 10" class="{{ $inputClass }}">
            @error('years_experience')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="bio" class="{{ $labelClass }}">Short bio</label>
            <textarea id="bio" name="bio" rows="3" maxlength="2000" placeholder="One or two sentences for bylines and author cards." class="{{ $inputClass }}">{{ old('bio', $user->bio) }}</textarea>
            <p class="mt-1.5 text-xs text-slate-500">Keep it factual and specific — this also becomes the author page meta description.</p>
            @error('bio')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="about" class="{{ $labelClass }}">Extended bio</label>
            <textarea id="about" name="about" rows="6" maxlength="10000" placeholder="Longer background for the author profile page. Separate paragraphs with a blank line." class="{{ $inputClass }}">{{ old('about', $user->about) }}</textarea>
            <p class="mt-1.5 text-xs text-slate-500">Shown in the “About” section of the author profile. Falls back to the short bio when empty.</p>
            @error('about')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label class="{{ $labelClass }}">Profile photo</label>
            @include('admin.partials.media-field', ['inputName' => 'avatar_media_id', 'value' => old('avatar_media_id', $user->avatar_media_id)])
            <p class="mt-1.5 text-xs text-slate-500">Square photos work best. Shown in bylines, author cards and the Person schema image.</p>
            @error('avatar_media_id')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="expertise" class="{{ $labelClass }}">Areas of expertise</label>
            <input id="expertise" name="expertise" type="text" value="{{ old('expertise', implode(', ', $user->expertiseList())) }}" placeholder="Phuket beaches, Thai food, Island hopping" class="{{ $inputClass }}">
            <p class="mt-1.5 text-xs text-slate-500">Comma separated. Used on the profile page and <span class="font-mono">knowsAbout</span> schema.</p>
            @error('expertise')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="languages" class="{{ $labelClass }}">Languages</label>
            <input id="languages" name="languages" type="text" value="{{ old('languages', implode(', ', $user->languagesList())) }}" placeholder="English, Thai" class="{{ $inputClass }}">
            <p class="mt-1.5 text-xs text-slate-500">Comma separated.</p>
            @error('languages')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="mt-6 border-t border-slate-100 pt-5">
        <h3 class="font-display text-base font-bold text-brand-900">Social &amp; verification links</h3>
        <p class="mt-1 text-sm text-slate-500">Added as <span class="font-mono text-xs">sameAs</span> links in the Person schema so Google can connect this author across the web.</p>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            @foreach(\App\Models\User::SOCIAL_PLATFORMS as $platform => $meta)
                <div>
                    <label for="social_{{ $platform }}" class="{{ $labelClass }}">{{ $meta['label'] }}</label>
                    <input id="social_{{ $platform }}" name="social_{{ $platform }}" type="url" value="{{ old('social_'.$platform, $socials[$platform] ?? '') }}" placeholder="https://..." class="{{ $inputClass }}">
                    @error('social_'.$platform)<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </div>
</section>
