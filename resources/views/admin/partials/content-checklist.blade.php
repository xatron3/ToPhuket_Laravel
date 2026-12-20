@php
    $checklistItems = $checklist['items'] ?? [];
    $checklistPassed = (int) ($checklist['passed'] ?? 0);
    $checklistTotal = (int) ($checklist['total'] ?? count($checklistItems));
    $checklistMissing = (int) ($checklist['missing'] ?? max(0, $checklistTotal - $checklistPassed));
    $checklistPercent = $checklistTotal > 0 ? (int) round($checklistPassed / $checklistTotal * 100) : 0;
@endphp

<section id="content-checklist" class="scroll-mt-32 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-card" data-content-checklist>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 class="font-display text-lg font-bold text-brand-900">Page checklist</h2>
            <p class="mt-0.5 text-xs text-slate-500" data-checklist-summary>{{ $checklistPassed }} of {{ $checklistTotal }} complete</p>
        </div>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $checklistMissing === 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
            <i class="fa-solid {{ $checklistMissing === 0 ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true"></i>
            {{ $checklistMissing === 0 ? 'All set' : $checklistMissing.' missing' }}
        </span>
    </div>
    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
        <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ $checklistPercent }}%" data-checklist-progress></div>
    </div>
    <ul class="mt-4 space-y-0.5">
        @foreach($checklistItems as $item)
            <li data-checklist-item data-check-rule="{{ json_encode($item['rule']) }}" data-check-passed="{{ $item['passed'] ? '1' : '0' }}">
                <a href="{{ $item['target'] }}" data-check-link class="flex items-start gap-2 rounded-xl px-2 py-1.5 text-sm leading-snug transition hover:bg-slate-50 {{ $item['passed'] ? 'text-slate-600' : 'font-medium text-rose-700' }}" data-check-text>
                    <span class="mt-0.5 shrink-0 {{ $item['passed'] ? '' : 'hidden' }}" data-check-ok><i class="fa-solid fa-circle-check text-emerald-500" aria-hidden="true"></i></span>
                    <span class="mt-0.5 shrink-0 {{ $item['passed'] ? 'hidden' : '' }}" data-check-missing><i class="fa-solid fa-circle-xmark text-rose-500" aria-hidden="true"></i></span>
                    <span class="sr-only {{ $item['passed'] ? '' : 'hidden' }}" data-check-ok-label>Done:</span>
                    <span class="sr-only {{ $item['passed'] ? 'hidden' : '' }}" data-check-missing-label>Missing:</span>
                    <span class="min-w-0">
                        <span>{{ $item['label'] }}</span>
                        @if(($item['hint'] ?? '') !== '')
                            <span class="mt-0.5 block text-xs font-normal leading-snug text-slate-500 {{ $item['passed'] ? 'hidden' : '' }}" data-check-hint>{{ $item['hint'] }}</span>
                        @endif
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
