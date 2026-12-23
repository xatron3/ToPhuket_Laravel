@php $anchor = $anchor ?? ''; @endphp

@if($paginator->hasPages())
    <nav class="mt-8 flex items-center justify-between gap-3" aria-label="{{ $label ?? 'Pagination' }}">
        @if($paginator->onFirstPage())
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 font-card text-sm font-medium text-slate-400">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}{{ $anchor }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Previous</a>
        @endif
        <span class="font-ui text-xs text-slate-500">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}{{ $anchor }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Next <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></a>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-4 py-2 font-card text-sm font-medium text-slate-400">Next</span>
        @endif
    </nav>
@endif
