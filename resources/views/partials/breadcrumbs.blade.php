@if(!empty($items) && count($items) > 1)
    @php $isDark = ($tone ?? 'light') === 'dark'; @endphp
    <nav aria-label="Breadcrumb" class="font-ui text-xs sm:text-[13px]">
        <ol class="flex flex-wrap items-center gap-1.5 {{ $isDark ? 'text-white/70' : 'text-slate-500' }}">
            @foreach($items as $item)
                <li class="flex items-center gap-1.5">
                    @unless($loop->first)
                        <i class="fa-solid fa-chevron-right text-[9px] {{ $isDark ? 'text-white/40' : 'text-slate-300' }}" aria-hidden="true"></i>
                    @endunless

                    @if(!empty($item['url']) && !$loop->last)
                        <a href="{{ $item['url'] }}" class="transition hover:text-accent hover:underline">{{ $item['label'] }}</a>
                    @else
                        <span aria-current="page" class="font-semibold {{ $isDark ? 'text-white' : 'text-brand-800' }}">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
