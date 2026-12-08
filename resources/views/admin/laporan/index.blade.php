<x-layouts.app :title="$title">
    @php
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
        $p = fn ($v) => number_format((float) $v, 1, ',', '.');
        $kosong = $d['total'] === 0;

        $selisih = $d['total_lalu'] > 0 ? round(($d['total'] - $d['total_lalu']) / $d['total_lalu'] * 100, 1) : null;
        $gelLabel = ['' => 'Semua Gelombang (Ganjil & Genap)', 'ganjil' => 'Semester Ganjil (Jul – Des)', 'genap' => 'Semester Genap (Jan – Jun)'];

        $maksBar = max(1, (int) collect($d['bulan'])->max('total'));

        $gradien = $d['total']
            ? sprintf('conic-gradient(#10b981 0 %.2F%%, #f43f5e %.2F%% 100%%)', $d['persen_lulus'], $d['persen_lulus'])
            : 'conic-gradient(#e2e8f0 0 100%)';

        $paramEkspor = array_filter([
            'ta' => $f['ta'], 'gelombang' => $f['gelombang'], 'skema' => $f['skema'], 'status' => $f['status'],
        ], fn ($v) => filled($v));

        $sel = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500';
    @endphp

    <style>
        @media print {
            #app-sidebar, #sidebar-backdrop, body > div > header, .no-print { display: none !important; }
            body > div { padding-left: 0 !important; }
            body { background: #fff !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>

    {{-- Kop khusus cetak --}}
    <div class="hidden print:block mb-4">
        <h1 class="text-xl font-bold">Laporan & Rekapitulasi Sertifikasi</h1>
        <p class="text-sm text-slate-600">Tahun Ajaran {{ $f['ta'] }} · {{ $gelLabel[$f['gelombang']] }} · Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB oleh {{ auth()->user()->name }}</p>
    </div>

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-3xl font-bold text-emerald-800">Laporan & Rekapitulasi Sertifikasi</h2>
                <span class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold">TA {{ $f['ta'] }}</span>
            </div>
            <p class="text-sm text-slate-500 mt-2 max-w-2xl">Analisis performa asesmen, tingkat kelulusan kompetensi per skema kejuruan, serta rekapitulasi data asesi.</p>
        </div>

        <div class="no-print flex items-center gap-3">
            <a href="{{ route('admin.laporan.ekspor', $paramEkspor) }}" title="Unduh CSV yang dapat dibuka di Excel"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium">
                <x-icon name="download" class="w-4 h-4" /> Ekspor Excel
            </a>
            <a href="{{ route('admin.laporan.pdf', $paramEkspor) }}" title="Unduh laporan sebagai PDF"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-500 hover:bg-rose-600 text-white text-sm font-medium">
                <x-icon name="download" class="w-4 h-4" /> Ekspor PDF
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="no-print bg-white border border-slate-100 rounded-2xl p-5 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h3 class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="filter" class="w-5 h-5 text-slate-400" /> Parameter Filter Laporan</h3>
            <span class="text-xs text-slate-400">Menyaring {{ $n($d['total']) }} Rekap Asesi</span>
        </div>

        <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div>
                <label for="ta" class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Periode Tahun Ajaran</label>
                <select id="ta" name="ta" class="{{ $sel }}">
                    @foreach ($taList as $ta)
                        <option value="{{ $ta }}" @selected($f['ta'] === $ta)>Tahun Ajaran {{ $ta }}{{ $ta === $taSekarang ? ' (Aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gelombang" class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Gelombang Ujian</label>
                <select id="gelombang" name="gelombang" class="{{ $sel }}">
                    @foreach ($gelLabel as $k => $label)
                        <option value="{{ $k }}" @selected($f['gelombang'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="skema" class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Skema Kejuruan</label>
                <select id="skema" name="skema" class="{{ $sel }}">
                    <option value="">Semua Skema Kejuruan ({{ $skemaList->count() }} Skema)</option>
                    @foreach ($skemaList as $s)
                        <option value="{{ $s->id }}" @selected($f['skema'] === $s->id)>{{ $s->nama_skema }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Status Kelulusan</label>
                <select id="status" name="status" class="{{ $sel }}">
                    <option value="">Semua Status (Kompeten & BK)</option>
                    <option value="kompeten" @selected($f['status'] === 'kompeten')>Kompeten</option>
                    <option value="belum_kompeten" @selected($f['status'] === 'belum_kompeten')>Belum Kompeten</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 mt-5">
            <p class="text-xs text-slate-400">Angka dihitung langsung dari hasil penilaian asesor yang sudah diputuskan.</p>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.laporan.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-medium">Reset Filter</a>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">
                    <x-icon name="filter" class="w-4 h-4" /> Terapkan Filter
                </button>
            </div>
        </div>
    </form>

    @if ($kosong)
        <div class="mb-6 px-5 py-4 rounded-xl bg-amber-50 text-amber-800 text-sm">
            Belum ada hasil penilaian yang diputuskan pada periode dan filter ini. Data akan muncul setelah asesor menilai peserta ujian.
        </div>
    @endif

    {{-- Kartu statistik --}}
    <div class="grid sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
        <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5">
            <p class="text-[11px] font-semibold text-sky-700 uppercase tracking-wide">Total Asesi</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($d['total']) }}</p>
            <p class="mt-3 text-[11px] font-semibold {{ $selisih === null ? 'text-slate-400' : ($selisih >= 0 ? 'text-emerald-600' : 'text-rose-600') }}">
                {{ $selisih === null ? 'Belum ada data TA lalu' : (($selisih >= 0 ? '+' : '').$p($selisih).'% dari TA lalu') }}
            </p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5">
            <p class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wide">Lulus (Kompeten)</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($d['kompeten']) }}</p>
            <p class="mt-3 inline-flex px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">{{ $p($d['persen_lulus']) }}% Capaian Kelulusan</p>
        </div>

        <div class="rounded-2xl border border-rose-100 bg-gradient-to-br from-rose-50 to-white p-5">
            <p class="text-[11px] font-semibold text-rose-700 uppercase tracking-wide">Belum Kompeten</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($d['bk']) }}</p>
            <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-semibold">
                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700">{{ $p($d['persen_bk']) }}% Perlu Remedial</span>
                <span class="px-2.5 py-1 rounded-full bg-white text-rose-600 border border-rose-100">{{ $d['skema_bk'] }} Skema</span>
            </div>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5">
            <p class="text-[11px] font-semibold text-amber-700 uppercase tracking-wide">Rata-rata Skor</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $d['rata'] !== null ? $p($d['rata']) : '-' }}<span class="text-sm font-medium text-slate-400">/100</span></p>
            <p class="mt-3 text-[11px] text-slate-500">Teori: <span class="font-semibold text-slate-700">{{ $d['teori'] !== null ? $p($d['teori']) : '-' }}</span> · Praktik: <span class="font-semibold text-slate-700">{{ $d['praktik'] !== null ? $p($d['praktik']) : '-' }}</span></p>
        </div>

        <div class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-5">
            <p class="text-[11px] font-semibold text-violet-700 uppercase tracking-wide">Sertifikat Terbit</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($d['sertifikat']) }}</p>
            <p class="mt-3 text-[11px] font-semibold text-violet-700">{{ $p($d['persen_sertifikat']) }}% dari yang kompeten</p>
        </div>
    </div>

    {{-- Grafik --}}
    <div class="grid xl:grid-cols-3 gap-6 mb-6">
        <section class="xl:col-span-2 bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Tren Kelulusan & Peserta Asesmen</h3>
                    <p class="text-xs text-slate-400 mt-1">Perbandingan jumlah asesi yang dinilai dengan yang dinyatakan kompeten per bulan</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-teal-200"></span> Total Peserta</span>
                    <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-emerald-600"></span> Kompeten</span>
                </div>
            </div>

            <div class="relative mt-6">
                <div class="absolute inset-x-0 top-0 h-44 flex flex-col justify-between pointer-events-none">
                    @foreach ([0, 1, 2, 3] as $garis)
                        <div class="border-t border-dashed border-slate-100"></div>
                    @endforeach
                </div>

                <div class="relative flex items-end justify-between gap-1 sm:gap-3 h-44">
                    @foreach ($d['bulan'] as $b)
                        @php
                            $tinggiTotal = round($b['total'] / $maksBar * 100, 2);
                            $persenBulan = $b['total'] > 0 ? round($b['kompeten'] / $b['total'] * 100, 1) : null;
                        @endphp
                        <div class="group relative flex-1 h-full flex items-end justify-center gap-1 rounded-md hover:bg-slate-50/80">
                            <div class="w-full max-w-[14px] rounded-t bg-teal-200" style="height: {{ $tinggiTotal }}%"></div>
                            <div class="w-full max-w-[14px] rounded-t bg-emerald-600" style="height: {{ round($b['kompeten'] / $maksBar * 100, 2) }}%"></div>

                            <div class="pointer-events-none hidden group-hover:block absolute left-1/2 -translate-x-1/2 z-20 w-44 rounded-xl bg-slate-900 text-white p-3 shadow-lg"
                                style="bottom: calc({{ $tinggiTotal }}% + 10px)">
                                <p class="text-xs font-bold">{{ $b['panjang'] }}</p>
                                <div class="mt-2 space-y-1 text-[11px]">
                                    <p class="flex justify-between"><span class="text-slate-300 inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-teal-200"></span>Total Peserta</span><b>{{ $n($b['total']) }}</b></p>
                                    <p class="flex justify-between"><span class="text-slate-300 inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Kompeten</span><b>{{ $n($b['kompeten']) }}</b></p>
                                    <p class="flex justify-between border-t border-slate-700 pt-1"><span class="text-slate-300">Kelulusan</span><b>{{ $persenBulan !== null ? $p($persenBulan).'%' : '-' }}</b></p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between gap-1 sm:gap-3 mt-2 text-xs text-slate-400">
                    @foreach ($d['bulan'] as $b)
                        <span class="flex-1 text-center">{{ $b['label'] }}</span>
                    @endforeach
                </div>
            </div>

            <p class="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-500">
                @if ($d['puncak'])
                    *Tingkat kelulusan tertinggi dicapai pada {{ $d['puncak']['label'] }} ({{ $p($d['puncak']['persen']) }}%). Skala batang: maksimum {{ $n($maksBar) }} peserta per bulan.
                @else
                    *Belum ada data untuk menentukan bulan dengan tingkat kelulusan tertinggi.
                @endif
            </p>
        </section>

        <section class="bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <h3 class="text-xl font-bold text-slate-900">Distribusi Capaian Asesmen</h3>
            <p class="text-xs text-slate-400 mt-1">Rasio kelulusan asesi secara keseluruhan</p>

            <div class="relative w-44 h-44 rounded-full mx-auto mt-6" style="background: {{ $gradien }}">
                <div class="absolute inset-4 rounded-full bg-white flex flex-col items-center justify-center text-center">
                    @if ($d['total'])
                        <p class="text-3xl font-bold text-slate-900">{{ $p($d['persen_lulus']) }}%</p>
                        <p class="text-[10px] font-semibold text-slate-500 mt-1">KOMPETEN</p>
                    @else
                        <p class="text-sm font-semibold text-slate-400">Belum ada data</p>
                    @endif
                </div>
            </div>

            <div class="mt-6 space-y-2 text-sm">
                <div class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-medium text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Kompeten (K)</span>
                    <span class="flex items-center gap-2"><span class="text-slate-500">{{ $n($d['kompeten']) }} Asesi</span><span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[11px] font-bold">{{ $p($d['persen_lulus']) }}%</span></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-rose-50 px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-medium text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Belum Kompeten (BK)</span>
                    <span class="flex items-center gap-2"><span class="text-slate-500">{{ $n($d['bk']) }} Asesi</span><span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[11px] font-bold">{{ $p($d['persen_bk']) }}%</span></span>
                </div>
            </div>
        </section>
    </div>

    {{-- Per skema --}}
    <section class="bg-white border border-slate-100 rounded-2xl p-6 mb-6">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="text-xl font-bold text-slate-900">Tingkat Kelulusan per Skema Sertifikasi</h3>
                <p class="text-xs text-slate-400 mt-1">Efektivitas kompetensi siswa pada tiap program keahlian kejuruan</p>
            </div>
            <span class="text-xs text-slate-400">Standar ambang batas: min. {{ $ambang }}%</span>
        </div>

        @if ($d['per_skema']->isEmpty())
            <p class="mt-6 text-sm text-slate-400 text-center py-6">Belum ada data kelulusan per skema pada periode ini.</p>
        @else
            <div class="mt-5 space-y-3">
                @foreach ($d['per_skema'] as $s)
                    @php $lolos = $s['persen'] >= $ambang; @endphp
                    <div class="rounded-2xl bg-slate-50 px-5 py-4">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-semibold text-slate-800 text-sm">{{ $s['nama'] }}</p>
                            <p class="font-bold text-lg {{ $lolos ? 'text-emerald-800' : 'text-amber-600' }}">{{ $p($s['persen']) }}%</p>
                        </div>
                        <div class="h-3 rounded-full bg-slate-200 mt-2.5 overflow-hidden">
                            <div class="h-full rounded-full {{ $lolos ? 'bg-emerald-700' : 'bg-amber-500' }}" style="width: {{ min(100, $s['persen']) }}%"></div>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-500">{{ $n($s['total']) }} Asesi dinilai</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Catatan perhitungan --}}
    <div class="flex gap-3 bg-emerald-50 border border-emerald-100 rounded-2xl p-5 text-sm">
        <x-icon name="alert" class="text-emerald-600 shrink-0" />
        <div class="text-emerald-900">
            <p class="font-semibold">Dasar Perhitungan Laporan</p>
            <p class="text-emerald-800/80 mt-1">Rekap hanya menghitung penilaian yang sudah diputuskan (Kompeten atau Belum Kompeten); peserta yang masih berstatus proses tidak ikut dihitung. Periode mengikuti tanggal penilaian. Tahun ajaran dimulai Juli, Semester Ganjil = Juli–Desember, Semester Genap = Januari–Juni.</p>
        </div>
    </div>
</x-layouts.app>