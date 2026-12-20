@if($user->exists)
    <x-admin.card title="Member activity" description="Sign-in and engagement details tracked automatically for this account." icon="fa-chart-line">
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-inset ring-slate-200/70">
                <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Signed up</dt>
                <dd class="mt-1 text-sm font-semibold text-brand-900">{{ $user->created_at?->format('j M Y, H:i') ?? '—' }}</dd>
                <dd class="mt-0.5 text-[11px] text-slate-500">{{ $user->registrationSourceLabel() }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-inset ring-slate-200/70">
                <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Last login</dt>
                <dd class="mt-1 text-sm font-semibold text-brand-900">{{ $user->last_login_at?->format('j M Y, H:i') ?? 'Never' }}</dd>
                <dd class="mt-0.5 text-[11px] text-slate-500">{{ (int) $user->login_count }} {{ \Illuminate\Support\Str::plural('sign-in', (int) $user->login_count) }}@if($user->last_login_ip) &middot; {{ $user->last_login_ip }}@endif</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-inset ring-slate-200/70">
                <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Last seen</dt>
                <dd class="mt-1 text-sm font-semibold text-brand-900">{{ $user->last_seen_at?->diffForHumans() ?? 'Never' }}</dd>
                <dd class="mt-0.5 text-[11px] text-slate-500">Updated while browsing the site</dd>
            </div>
            <div class="rounded-xl bg-slate-50 p-3.5 ring-1 ring-inset ring-slate-200/70">
                <dt class="font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sign-in method</dt>
                <dd class="mt-1 flex flex-wrap gap-1.5">
                    @if($user->hasGoogleAccount())
                        <x-admin.badge tone="sky">Google</x-admin.badge>
                    @endif
                    @if($user->hasPassword())
                        <x-admin.badge tone="slate">Password</x-admin.badge>
                    @endif
                    @if(! $user->hasGoogleAccount() && ! $user->hasPassword())
                        <x-admin.badge tone="amber">None</x-admin.badge>
                    @endif
                </dd>
                <dd class="mt-1 text-[11px] text-slate-500">
                    {{ (int) $user->favorites_count }} favorites &middot; {{ (int) $user->reviews_count }} reviews
                </dd>
            </div>
        </dl>
    </x-admin.card>
@endif
