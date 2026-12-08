<x-layouts.app :title="$title">
    @php
        $kategoriStyle = fn ($k) => match ($k) {
            'Teknologi Informasi' => 'bg-sky-50 text-sky-700',
            'Bisnis & Manajemen' => 'bg-amber-50 text-amber-700',
            'Seni & Ekonomi Kreatif' => 'bg-violet-50 text-violet-700',
            'Teknik & Rekayasa' => 'bg-rose-50 text-rose-700',
            default => 'bg-slate-100 text-slate-600',
        };
        $avatarColors = ['bg-emerald-700', 'bg-sky-600', 'bg-violet-600', 'bg-amber-500', 'bg-rose-500'];
    $chips = [
            ['label' => "Semua Skema ({$stats['total']})", 'params' => [], 'on' => ! $filters['status'] && ! $filters['jenis']],
            ['label' => "Aktif ({$stats['aktif']})", 'params' => ['status' => 'aktif'], 'on' => $filters['status'] === 'aktif'],
            ['label' => "Inaktif ({$stats['nonaktif']})", 'params' => ['status' => 'nonaktif'], 'on' => $filters['status'] === 'nonaktif'],
            ['label' => "KKNI ({$stats['kkni']})", 'params' => ['jenis' => 'kkni'], 'on' => $filters['jenis'] === 'kkni'],
            ['label' => "Klaster ({$stats['klaster']})", 'params' => ['jenis' => 'klaster'], 'on' => $filters['jenis'] === 'klaster'],
            ['label' => "Okupasi ({$stats['okupasi']})", 'params' => ['jenis' => 'okupasi'], 'on' => $filters['jenis'] === 'okupasi'],
        ];
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <p class="text-xs text-slate-400">Portal Admin <span class="mx-1">›</span> <span class="text-emerald-700 font-medium">Kelola Skema Sertifikasi</span></p>
            <h2 class="text-2xl font-bold text-slate-900 mt-2">Kelola Skema Sertifikasi</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-xl">Manajemen daftar skema kompetensi aktif, penetapan klaster kejuruan, unit kompetensi SKKNI, dan penugasan tim asesor penguji.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.skema.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                <x-icon name="plus" /> Tambah Skema Baru
            </a>
        </div>
    </div>

        {{-- Statistik --}}
    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Skema</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $stats['total'] }} Skema</p>
            <p class="text-xs text-emerald-600 mt-1">{{ $stats['kategori'] }} kategori keahlian</p>
        </div>
        <div class="bg-white border border-slate-100 border-t-4 border-t-sky-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Skema Aktif</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $stats['aktif'] }} Skema</p>
            <p class="text-xs text-sky-600 mt-1">Rata-rata {{ $stats['rata_unit'] }} unit / skema</p>
        </div>
        <div class="bg-white border border-slate-100 border-t-4 border-t-amber-500 rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Skema Tidak Aktif</p>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ $stats['nonaktif'] }} Skema</p>
            <p class="text-xs text-amber-600 mt-1">Telah selesai dilaksanakan</p>
        </div>
    </div>

    
    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('admin.skema.index') }}" class="bg-white border border-slate-100 rounded-2xl p-4 mb-6">
        @if ($filters['jenis'])
            <input type="hidden" name="jenis" value="{{ $filters['jenis'] }}">
        @endif

        <div class="flex flex-col lg:flex-row gap-3">
           <div class="relative flex-1">
                <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                <input type="text" name="q" id="search-skema" value="{{ $filters['search'] }}"
                    placeholder="Cari nama skema, kode kompetensi, atau kata kunci..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <button type="button" id="search-clear" aria-label="Hapus pencarian"
                        class="{{ $filters['search'] ? '' : 'hidden' }} absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-full text-slate-400 hover:bg-slate-200 hover:text-slate-600">
                    <x-icon name="close" class="w-4 h-4" />
                </button>
            </div>

            <select name="kategori" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $k)
                    <option value="{{ $k }}" @selected($filters['kategori'] === $k)>{{ $k }}</option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($filters['status'] === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected($filters['status'] === 'nonaktif')>Inaktif</option>
            </select>

            <button type="submit" aria-label="Terapkan filter"
                    class="px-3.5 py-2.5 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50">
                <x-icon name="filter" />
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2 mt-4 pt-4 border-t border-slate-100 text-xs">
            <span class="text-slate-400">Filter Cepat:</span>
            @foreach ($chips as $chip)
                <a href="{{ route('admin.skema.index', $chip['params']) }}"
                   class="px-3 py-1.5 rounded-full border {{ $chip['on'] ? 'bg-emerald-50 border-emerald-200 text-emerald-700 font-medium' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    {{ $chip['label'] }}
                </a>
            @endforeach
        </div>
    </form>

    {{-- Tabel --}}
    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[900px]">
                <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-center px-6 py-4 font-semibold">Nama & Kode Skema</th>
                        <th class="text-left px-4 py-4 font-semibold">Kategori Keahlian</th>
                        <th class="text-left px-4 py-4 font-semibold">Jumlah Unit</th>
                        <th class="text-left px-4 py-4 font-semibold">Asesor Aktif</th>
                        <th class="text-left px-4 py-4 font-semibold">Status</th>
                        <th class="text-center px-6 py-4 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($skema as $item)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $kategoriStyle($item->kategori) }}">
                                        <x-icon name="book" />
                                    </span>
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $item->nama_skema }}</p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $item->kode_skema }}</span>
                                            <span class="text-xs text-slate-400">{{ $item->jenis_label }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                <span class="inline-flex px-3 py-1.5 rounded-full text-xs font-medium {{ $kategoriStyle($item->kategori) }}">
                                    {{ $item->kategori ?? '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-4 font-semibold text-slate-700">{{ $item->unit_kompetensi_count }} Unit</td>

                            <td class="px-4 py-4">
                                @if ($item->asesor->isEmpty())
                                    <span class="text-xs text-slate-400">Belum ada asesor</span>
                                @else
                                    <div class="flex items-center">
                                        <div class="flex -space-x-2">
                                            @foreach ($item->asesor->take(3) as $a)
                                                <span title="{{ $a->name }}"
                                                      class="w-8 h-8 rounded-full ring-2 ring-white text-white text-[11px] font-semibold flex items-center justify-center {{ $avatarColors[$loop->index % count($avatarColors)] }}">
                                                    {{ collect(explode(' ', $a->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                                                </span>
                                            @endforeach
                                        </div>
                                        <span class="ml-2 text-xs text-slate-500">
                                            {{ $item->asesor_count > 3 ? '+'.($item->asesor_count - 3) : $item->asesor_count }} Asesor
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-4">
                                @if ($item->status === 'aktif')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inaktif
                                    </span>
                                @endif
                            </td>

                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-1 text-slate-400">
                                    <a href="{{ route('admin.skema.show', $item) }}" title="Lihat detail"
                                       class="p-2 rounded-lg hover:bg-slate-100 hover:text-slate-700"><x-icon name="eye" /></a>
                                    <a href="{{ route('admin.skema.edit', $item) }}" title="Edit"
                                       class="p-2 rounded-lg hover:bg-slate-100 hover:text-slate-700"><x-icon name="pencil" /></a>
                                    <form method="POST" action="{{ route('admin.skema.destroy', $item) }}"
                                          onsubmit="return confirm(@js('Hapus skema '.$item->nama_skema.'? Tindakan ini tidak dapat dibatalkan.'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                                class="p-2 rounded-lg hover:bg-rose-50 hover:text-rose-600"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">Tidak ada skema yang cocok dengan pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 text-sm text-slate-500">
            <p>
                @if ($skema->total() > 0)
                    Menampilkan {{ $skema->firstItem() }} hingga {{ $skema->lastItem() }} dari {{ $skema->total() }} skema sertifikasi
                @else
                    Tidak ada data
                @endif
            </p>

            @if ($skema->hasPages())
                <div class="flex items-center gap-1">
                    @if ($skema->onFirstPage())
                        <span class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-300"><x-icon name="chevron-left" /></span>
                    @else
                        <a href="{{ $skema->previousPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"><x-icon name="chevron-left" /></a>
                    @endif

                    @foreach ($skema->getUrlRange(1, $skema->lastPage()) as $page => $url)
                        <a href="{{ $url }}"
                           class="w-9 h-9 flex items-center justify-center rounded-lg font-medium {{ $page === $skema->currentPage() ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $page }}</a>
                    @endforeach

                    @if ($skema->hasMorePages())
                        <a href="{{ $skema->nextPageUrl() }}" class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"><x-icon name="chevron-right" /></a>
                    @else
                        <span class="w-9 h-9 flex items-center justify-center rounded-lg text-slate-300"><x-icon name="chevron-right" /></span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Info BNSP --}}
    <div class="mt-6 flex gap-3 bg-emerald-50 border border-emerald-100 rounded-2xl p-5 text-sm">
        <x-icon name="certificate" class="text-emerald-600 shrink-0" />
        <div>
            <p class="font-semibold text-emerald-900">Standarisasi & Kepatuhan BNSP</p>
            <p class="text-emerald-800/80 mt-1">Seluruh paket skema sertifikasi pada portal ini mengacu pada penetapan Standar Kompetensi Kerja Nasional Indonesia (SKKNI) yang telah diverifikasi oleh Badan Nasional Sertifikasi Profesi (BNSP). Pembaruan silabus dan perangkat asesmen otomatis diselaraskan dengan lisensi LSP-P1 Sekolah.</p>
        </div>
    </div>
    <script>
    (() => {
        const input = document.getElementById('search-skema');
        const clear = document.getElementById('search-clear');
        if (!input || !clear) return;

        input.addEventListener('input', () => clear.classList.toggle('hidden', input.value === ''));
        clear.addEventListener('click', () => {
            input.value = '';
            input.form.submit();
        });
    })();
</script>
</x-layouts.app>