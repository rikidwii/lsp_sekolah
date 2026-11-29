{{-- resources/views/asesor/riwayat/index.blade.php --}}
@php
    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'export'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'doc'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>',
        'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'warn'     => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'cal'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'chevron'  => '<path d="m6 9 6 6 6-6"/>',
        'download' => '<path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16"/>',
        'file-sm'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'chevl'    => '<path d="m15 18-6-6 6-6"/>',
        'chevr'    => '<path d="m9 18 6-6-6-6"/>',
        'inbox'    => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
    ];

    $statusCur = $filter['status'] ?? 'semua';
    $sortCur = $filter['sort'] ?? 'terbaru';
    $skemaBadges = [
        'bg-purple-100/80 text-purple-700',
        'bg-indigo-100/80 text-indigo-700',
        'bg-pink-100/80 text-pink-700',
        'bg-sky-100/80 text-sky-700',
        'bg-emerald-100/80 text-emerald-700',
    ];
    $avatarColors = [
        'bg-emerald-100 text-emerald-800',
        'bg-sky-100 text-sky-800',
        'bg-rose-100 text-rose-700',
        'bg-amber-100 text-amber-800',
        'bg-indigo-100 text-indigo-800',
    ];

    $tabUrl = fn (string $st) => request()->fullUrlWithQuery(['status' => $st === 'semua' ? null : $st, 'page' => null]);
    $exportUrl = route('asesor.riwayat.export', array_filter([
        'q' => $filter['q'] ?? null,
        'dari' => $filter['dari'] ?? null,
        'sampai' => $filter['sampai'] ?? null,
        'skema' => $filter['skema'] ?? null,
        'status' => $statusCur !== 'semua' ? $statusCur : null,
    ]));
@endphp

<x-layouts.app :title="$title ?? 'Riwayat Penilaian'">
<div id="riwayat-penilaian-page" class="max-w-[1140px] space-y-6">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
        <span>Portal Asesor</span>
        <span>›</span>
        <span class="font-semibold text-[#0b5a49]">Riwayat Penilaian</span>
    </nav>

    {{-- Header + Tombol Ekspor --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Riwayat Penilaian</h1>
            <p class="mt-1 text-sm text-slate-500">
                Rekapitulasi keputusan asesmen kompetensi dan penerbitan berita acara resmi asesi.
            </p>
        </div>

        <a href="{{ $exportUrl }}"
           class="inline-flex items-center justify-center gap-2 self-start sm:self-auto rounded-xl bg-[#0b5a49] hover:bg-[#074237] px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors">
            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['export'] !!}</svg> Ekspor Data
        </a>
    </div>

    {{-- 3 Kartu Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        {{-- Total Asesi Dinilai --}}
        <div class="rounded-2xl border border-sky-200/70 bg-gradient-to-br from-sky-50/70 via-white to-white p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Asesi Dinilai</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-slate-900 tabular-nums">{{ $ringkasan['total'] ?? 0 }}</span>
                        <span class="text-xs font-medium text-slate-400">Asesi</span>
                    </div>
                </div>
                <span class="w-10 h-10 rounded-xl bg-sky-100/80 text-sky-700 grid place-items-center shrink-0">
                    <svg class="w-5 h-5" {!! $a !!}>{!! $ic['doc'] !!}</svg>
                </span>
            </div>
            <div class="mt-4">
                <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                    Terekam pada sistem LSP
                </span>
            </div>
        </div>

        {{-- Kompeten (K) --}}
        <div class="rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-emerald-50/70 via-white to-white p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0b5a49]">Kompeten (K)</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-[#0b5a49] tabular-nums">{{ $ringkasan['kompeten'] ?? 0 }}</span>
                        <span class="text-xs font-medium text-slate-400">Asesi</span>
                    </div>
                </div>
                <span class="w-10 h-10 rounded-xl bg-emerald-100 text-[#0b5a49] grid place-items-center shrink-0">
                    <svg class="w-5 h-5" {!! $a !!}>{!! $ic['check'] !!}</svg>
                </span>
            </div>
            <div class="mt-4">
                <div class="flex items-center gap-3">
                    <div class="h-1.5 flex-1 rounded-full bg-emerald-100 overflow-hidden">
                        <div class="h-full rounded-full bg-[#0b5a49]" style="width: {{ min(100, $ringkasan['persen_kompeten'] ?? 0) }}%"></div>
                    </div>
                    <span class="text-xs font-bold text-[#0b5a49] tabular-nums">{{ number_format($ringkasan['persen_kompeten'] ?? 0, 1) }}%</span>
                </div>
            </div>
        </div>

        {{-- Belum Kompeten (BK) --}}
        <div class="rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/70 via-white to-white p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Belum Kompeten (BK)</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-rose-600 tabular-nums">{{ $ringkasan['belum_kompeten'] ?? 0 }}</span>
                        <span class="text-xs font-medium text-slate-400">Asesi</span>
                    </div>
                </div>
                <span class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 grid place-items-center shrink-0">
                    <svg class="w-5 h-5" {!! $a !!}>{!! $ic['warn'] !!}</svg>
                </span>
            </div>
            <div class="mt-4">
                <p class="text-xs text-rose-600/90 font-medium">
                    Perlu tindak lanjut / remedial sesuai ketentuan
                </p>
            </div>
        </div>
    </div>

    {{-- Filter + Tab Status + Tabel --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
        <form id="form-filter-riwayat" method="GET" action="{{ route('asesor.riwayat.index') }}" class="p-4 sm:p-5 space-y-4 border-b border-slate-100">
            @if ($statusCur !== 'semua')
                <input type="hidden" name="status" value="{{ $statusCur }}">
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3">
                {{-- Pencarian --}}
                <label class="relative lg:col-span-5">
                    <span class="sr-only">Cari nama asesi atau NIS</span>
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" {!! $a !!}>{!! $ic['search'] !!}</svg>
                    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}"
                           placeholder="Cari nama siswa, NIS, atau NISN..."
                           class="h-10 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                </label>

                {{-- Rentang Tanggal --}}
                <div class="lg:col-span-4 flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 h-10 text-xs text-slate-600">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" {!! $a !!}>{!! $ic['cal'] !!}</svg>
                    <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" aria-label="Tanggal mulai"
                           data-auto-submit class="w-full bg-transparent text-xs text-slate-700 focus:outline-none">
                    <span class="text-slate-300">-</span>
                    <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" aria-label="Tanggal akhir"
                           data-auto-submit class="w-full bg-transparent text-xs text-slate-700 focus:outline-none">
                </div>

                {{-- Dropdown Skema --}}
                <label class="relative lg:col-span-3">
                    <span class="sr-only">Filter skema sertifikasi</span>
                    <select name="skema" data-auto-submit
                            class="h-10 w-full appearance-none rounded-xl border border-slate-200 bg-white pl-3.5 pr-9 text-xs sm:text-sm text-slate-700 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100 cursor-pointer">
                        <option value="">Semua Skema Sertifikasi</option>
                        @foreach ($skemaList as $sk)
                            <option value="{{ $sk }}" @selected(($filter['skema'] ?? '') === $sk)>{{ $sk }}</option>
                        @endforeach
                    </select>
                    <svg class="w-4 h-4 text-slate-400 pointer-events-none absolute right-3 top-1/2 -translate-y-1/2" {!! $a !!}>{!! $ic['chevron'] !!}</svg>
                </label>
            </div>

            {{-- Baris Tab Status & Urutkan --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-400 font-medium mr-1">Status:</span>
                    <a href="{{ $tabUrl('semua') }}"
                       class="rounded-full px-3.5 py-1.5 font-semibold transition-colors {{ $statusCur === 'semua' ? 'bg-[#0b5a49] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                        Semua ({{ $ringkasan['total'] ?? 0 }})
                    </a>
                    <a href="{{ $tabUrl('kompeten') }}"
                       class="rounded-full px-3.5 py-1.5 font-semibold transition-colors {{ $statusCur === 'kompeten' ? 'bg-[#0b5a49] text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100/70' }}">
                        Kompeten ({{ $ringkasan['kompeten'] ?? 0 }})
                    </a>
                    <a href="{{ $tabUrl('belum_kompeten') }}"
                       class="rounded-full px-3.5 py-1.5 font-semibold transition-colors {{ $statusCur === 'belum_kompeten' ? 'bg-[#0b5a49] text-white' : 'bg-amber-50 text-amber-800 hover:bg-amber-100/70' }}">
                        Belum Kompeten ({{ $ringkasan['belum_kompeten'] ?? 0 }})
                    </a>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <span class="text-slate-400 font-medium">Urutkan:</span>
                    <label class="relative">
                        <select name="sort" data-auto-submit
                                class="h-8 appearance-none rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-semibold text-slate-700 focus:border-[#0b5a49] focus:outline-none cursor-pointer">
                            <option value="terbaru" @selected($sortCur === 'terbaru')>Terbaru</option>
                            <option value="terlama" @selected($sortCur === 'terlama')>Terlama</option>
                            <option value="nama_asc" @selected($sortCur === 'nama_asc')>Nama (A-Z)</option>
                        </select>
                        <svg class="w-3.5 h-3.5 text-slate-400 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" {!! $a !!}>{!! $ic['chevron'] !!}</svg>
                    </label>
                </div>
            </div>
        </form>

        {{-- Tabel Riwayat --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <th class="py-3.5 px-5">Nama Asesi</th>
                        <th class="py-3.5 px-4 text-center">Skema Sertifikasi</th>
                        <th class="py-3.5 px-4">Tanggal &amp; Waktu</th>
                        <th class="py-3.5 px-4 text-center">Hasil Keputusan</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    @forelse ($riwayat as $row)
                        @php
                            $badgeSkema = $skemaBadges[$loop->index % count($skemaBadges)];
                            $badgeAvatar = $avatarColors[$loop->index % count($avatarColors)];
                            $isKompeten = $row->hasil === 'kompeten';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <span class="w-9 h-9 rounded-full font-bold text-xs grid place-items-center shrink-0 {{ $badgeAvatar }}">
                                        {{ $row->inisial ?: 'AS' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $row->nama }}</p>
                                        <p class="text-[11px] text-slate-400 truncate">
                                            NIS: {{ $row->nis }} • {{ $row->kelas_sekolah }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-4 text-center">
                                <span class="inline-block rounded-lg px-3 py-1 text-xs font-semibold {{ $badgeSkema }}">
                                    {{ $row->skema }}
                                </span>
                            </td>

                            <td class="py-4 px-4">
                                <p class="font-semibold text-slate-800">{{ $row->tanggal }}</p>
                                <p class="text-[11px] text-slate-400">{{ $row->waktu }}</p>
                            </td>

                            <td class="py-4 px-4 text-center">
                                @if ($isKompeten)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['check'] !!}</svg> Kompeten
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 border border-rose-200 px-3 py-1 text-xs font-semibold text-rose-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Belum Kompeten
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-5">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ $row->url_detail }}"
                                       class="inline-flex items-center rounded-lg border border-slate-200 bg-white hover:border-[#0b5a49] hover:text-[#0b5a49] px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors">
                                        Lihat Detail
                                    </a>
                                    <a href="{{ $row->url_unduh }}"
                                       title="{{ $isKompeten ? 'Unduh dokumen / sertifikat' : 'Unduh berita acara asesmen' }}"
                                       class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 hover:text-[#0b5a49] grid place-items-center transition-colors">
                                        <svg class="w-4 h-4" {!! $a !!}>{!! $isKompeten ? $ic['download'] : $ic['file-sm'] !!}</svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 px-6 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 grid place-items-center mx-auto mb-3">
                                    <svg class="w-6 h-6" {!! $a !!}>{!! $ic['inbox'] !!}</svg>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">Belum ada riwayat penilaian</p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Data riwayat akan tampil otomatis setelah asesmen asesi disubmit dengan keputusan Kompeten atau Belum Kompeten.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer Paginasi --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-t border-slate-100 text-xs text-slate-500">
            <p>
                Menampilkan
                <span class="font-bold text-slate-800">{{ $riwayat->firstItem() ?? 0 }}</span> -
                <span class="font-bold text-slate-800">{{ $riwayat->lastItem() ?? 0 }}</span>
                dari total <span class="font-bold text-slate-800">{{ $riwayat->total() }}</span> data riwayat penilaian
            </p>

            @if ($riwayat->hasPages())
                <div class="flex items-center gap-1.5">
                    @if ($riwayat->onFirstPage())
                        <span class="w-8 h-8 rounded-lg border border-slate-100 text-slate-300 grid place-items-center">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['chevl'] !!}</svg>
                        </span>
                    @else
                        <a href="{{ $riwayat->previousPageUrl() }}"
                           class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:border-[#0b5a49] text-slate-700 grid place-items-center">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['chevl'] !!}</svg>
                        </a>
                    @endif

                    @foreach ($riwayat->getUrlRange(1, $riwayat->lastPage()) as $page => $url)
                        @if ($page === $riwayat->currentPage())
                            <span class="w-8 h-8 rounded-lg bg-[#0b5a49] text-white font-bold grid place-items-center">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}"
                               class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:border-[#0b5a49] text-slate-700 font-semibold grid place-items-center">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($riwayat->hasMorePages())
                        <a href="{{ $riwayat->nextPageUrl() }}"
                           class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:border-[#0b5a49] text-slate-700 grid place-items-center">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['chevr'] !!}</svg>
                        </a>
                    @else
                        <span class="w-8 h-8 rounded-lg border border-slate-100 text-slate-300 grid place-items-center">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['chevr'] !!}</svg>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    </section>
</div>

<script>
(() => {
    const form = document.getElementById('form-filter-riwayat');
    if (!form) return;
    form.querySelectorAll('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', () => form.submit());
    });
})();
</script>
</x-layouts.app>