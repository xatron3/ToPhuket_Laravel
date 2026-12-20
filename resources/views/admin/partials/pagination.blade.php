@if($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Pagination">
        <p class="font-ui text-xs font-medium text-slate-500">
            Showing <span class="font-semibold text-brand-800">{{ $paginator->firstItem() }}</span>&ndash;<span class="font-semibold text-brand-800">{{ $paginator->lastItem() }}</span> of {{ $paginator->total() }}
        </p>
        <div class="flex items-center gap-1.5">
            @if($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-card text-xs font-medium text-slate-400">
                    <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i> Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                    <i class="fa-solid fa-chevron-left text-[10px]" aria-hidden="true"></i> Previous
                </a>
            @endif
            <span class="rounded-full bg-brand-50 px-3.5 py-2 font-ui text-xs font-semibold text-brand-700">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>
            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                    Next <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-4 py-2 font-card text-xs font-medium text-slate-400">
                    Next <i class="fa-solid fa-chevron-right text-[10px]" aria-hidden="true"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
