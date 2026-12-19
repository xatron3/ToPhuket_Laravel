@php
    $navigation = $navigation ?? \App\Support\Navigation::primary();
@endphp

<ul class="flex flex-col lg:flex-row lg:items-center lg:justify-center lg:gap-x-2 xl:gap-x-6" data-mega-nav>
    @foreach($navigation as $item)
        @php
            $hasPanel = ! empty($item['groups']) || ! empty($item['featured']);
            $panelId = 'nav-panel-'.$item['key'];
        @endphp
        <li class="relative border-b border-slate-100 last:border-b-0 lg:static lg:border-b-0 lg:py-1.5" data-mega-item>
            <div class="flex items-center justify-between gap-1 lg:justify-center">
                <a href="{{ $item['url'] }}" class="flex-1 whitespace-nowrap py-3 font-ui text-[15px] font-semibold text-brand-900 transition-colors hover:text-accent lg:flex-none lg:py-6 lg:text-[13px] xl:text-sm">
                    {{ $item['label'] }}
                </a>
                @if($hasPanel)
                    <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 text-brand-700 transition hover:border-brand-300 hover:bg-brand-50 lg:h-4 lg:w-4 lg:border-transparent lg:hover:border-brand-200" data-mega-toggle aria-expanded="false" aria-controls="{{ $panelId }}" aria-label="Show {{ $item['label'] }} menu">
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-200 lg:text-[8px]" aria-hidden="true"></i>
                    </button>
                @endif
            </div>

            @if($hasPanel)
                <div id="{{ $panelId }}" class="hidden pt-2 lg:absolute lg:inset-x-0 lg:top-full lg:z-50 lg:pt-3" data-mega-panel>
                    @include('partials.navigation-panel', ['item' => $item])
                </div>
            @endif
        </li>
    @endforeach
</ul>
