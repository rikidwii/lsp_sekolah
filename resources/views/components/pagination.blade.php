@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect([1, $last, $current - 1, $current, $current + 1])
            ->filter(fn ($p) => $p >= 1 && $p <= $last)
            ->unique()
            ->sort()
            ->values();
        $prev = null;
    @endphp

    <div class="flex items-center gap-1">
        @if ($paginator->onFirstPage())
            <span class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-300"><x-icon name="chevron-left" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"><x-icon name="chevron-left" /></a>
        @endif

        @foreach ($pages as $page)
            @if ($prev !== null && $page - $prev > 1)
                <span class="w-6 text-center text-slate-400">…</span>
            @endif
            <a href="{{ $paginator->url($page) }}"
               class="w-9 h-9 flex items-center justify-center rounded-lg text-sm font-medium {{ $page === $current ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $page }}</a>
            @php $prev = $page; @endphp
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"><x-icon name="chevron-right" /></a>
        @else
            <span class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-300"><x-icon name="chevron-right" /></span>
        @endif
    </div>
@endif