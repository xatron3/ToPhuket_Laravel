@php
    $label = $label ?? 'Check availability';
    $eyebrow = $eyebrow ?? 'Phuket stays';
    $headline = $headline ?? 'Check live rates';
    $disclosure = $disclosure ?? false;
@endphp

{{-- Sticky bottom booking bar for mobile/tablet, where the sidebar sits after the article. --}}
@if(! empty($url))
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 shadow-[0_-8px_24px_rgba(4,56,74,0.14)] backdrop-blur lg:hidden" data-booking-bar>
        <div class="mx-auto w-full max-w-7xl px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-ui text-[10px] font-semibold uppercase tracking-wider text-brand-600">{{ $eyebrow }}</p>
                    <p class="truncate font-card text-[15px] font-semibold leading-tight text-brand-900">{{ $headline }}</p>
                </div>
                <a href="{{ $url }}" target="_blank" rel="{{ \App\Support\Affiliate::rel($url) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-accent px-5 py-3 text-center font-card text-sm font-semibold text-white shadow-card transition hover:bg-accent-dark">
                    {{ $label }}
                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
            @if($disclosure)
                @include('partials.affiliate-disclosure', ['class' => 'mt-1.5 text-center text-[10px] leading-tight text-slate-500'])
            @endif
        </div>
    </div>
@endif
