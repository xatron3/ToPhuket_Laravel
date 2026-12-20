@props(['href', 'icon', 'active' => false, 'badge' => null])

<a href="{{ $href }}" @if($active) aria-current="page" @endif {{ $attributes->class([
    'group flex items-center gap-2.5 rounded-xl px-3 py-2 font-ui text-[13px] font-medium transition',
    'bg-brand-50 text-brand-900 ring-1 ring-inset ring-brand-100' => $active,
    'text-slate-600 hover:bg-slate-100 hover:text-brand-900' => ! $active,
]) }}>
    <span class="inline-flex h-6 w-7 shrink-0 items-center justify-center rounded-lg text-[11px] transition {{ $active ? 'bg-brand-600 text-white' : 'bg-slate-100/80 text-slate-500 group-hover:bg-white group-hover:text-brand-600' }}">
        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
    </span>
    <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
    @if($badge !== null && $badge !== '')
        <span class="rounded-full px-1.5 py-0.5 font-ui text-[10px] font-semibold {{ $active ? 'bg-white text-brand-700' : 'bg-slate-100 text-slate-500 group-hover:bg-white' }}">{{ $badge }}</span>
    @endif
</a>
