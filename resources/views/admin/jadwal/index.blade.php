<x-layouts.app :title="$title">
    @php
        $warna = [
            'Teknologi Informasi' => ['solid' => 'bg-sky-600 text-white', 'draft' => 'bg-sky-50 text-sky-700 border-sky-300', 'dot' => 'bg-sky-500'],
            'Bisnis & Manajemen' => ['solid' => 'bg-amber-500 text-white', 'draft' => 'bg-amber-50 text-amber-700 border-amber-300', 'dot' => 'bg-amber-500'],
            'Seni & Ekonomi Kreatif' => ['solid' => 'bg-violet-600 text-white', 'draft' => 'bg-violet-50 text-violet-700 border-violet-300', 'dot' => 'bg-violet-500'],
            'Teknik & Rekayasa' => ['solid' => 'bg-rose-500 text-white', 'draft' => 'bg-rose-50 text-rose-700 border-rose-300', 'dot' => 'bg-rose-500'],
        ];
        $netral = ['solid' => 'bg-emerald-700 text-white', 'draft' => 'bg-emerald-50 text-emerald-700 border-emerald-300', 'dot' => 'bg-emerald-500'];
        $w = fn ($j) => $warna[$j->skema?->kategori] ?? $netral;

        $kelasChip = fn ($j) => match ($j->status_tampil) {
            'draft' => $w($j)['draft'].' border border-dashed',
            'selesai' => 'bg-slate-200 text-slate-500',
            'dibatalkan' => 'bg-slate-100 text-slate-400 line-through',
            default => $w($j)['solid'],
        };

        $jam = fn ($j) => substr($j->jam_mulai, 0, 5);
        $rentang = fn ($j) => substr($j->jam_mulai, 0, 5).'–'.substr($j->jam_selesai, 0, 5);
        $statusLabel = ['draft' => 'Draf', 'terbit' => 'Terbit', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
        $statusStyle = ['draft' => 'bg-amber-50 text-amber-700', 'terbit' => 'bg-emerald-50 text-emerald-700', 'selesai' => 'bg-slate-100 text-slate-500', 'dibatalkan' => 'bg-rose-50 text-rose-600'];
        $hariNama = ['SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB', 'MIN'];

        $url = fn (array $o = []) => route('admin.jadwal.index', array_filter(
            array_merge(['tampilan' => $tampilan, 'tanggal' => $ref->toDateString(), 'skema' => $fSkema, 'tuk' => $fTuk], $o),
            fn ($v) => filled($v)
        ));

        $t = $stats['terdekat'];
        $labelHari = $t
            ? ($t->tanggal->isToday() ? 'Hari Ini' : ($t->tanggal->isTomorrow() ? 'Besok' : $t->tanggal->copy()->locale('id')->translatedFormat('j M Y')))
            : null;

        $sel = 'rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500';
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            <p class="text-xs text-slate-400">Portal Admin <span class="mx-1">›</span> <span class="text-emerald-700 font-medium">Kelola Jadwal Asesmen</span></p>
            <h2 class="text-2xl font-bold text-slate-900 mt-2">Kelola Jadwal Asesmen</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-2xl">Manajemen jadwal uji kompetensi, plotting penugasan asesor, dan alokasi asesi ke jadwal aktif.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" disabled title="Fitur belum tersedia" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-300 cursor-not-allowed">Ekspor Jadwal</button>
            <a href="{{ route('admin.jadwal.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                <x-icon name="plus" /> Buat Jadwal Baru
            </a>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-slate-100 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Total Sesi Bulan Ini</p>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><x-icon name="calendar" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['sesi'] }} <span class="text-lg">Sesi</span>
                <span class="ml-1 text-[11px] font-semibold px-2 py-0.5 rounded-md {{ $stats['selisih'] >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600' }}">{{ $stats['selisih'] >= 0 ? '+' : '' }}{{ $stats['selisih'] }} dari bulan lalu</span>
            </p>
            <p class="text-xs text-slate-400 mt-2">Terbagi dalam {{ $stats['skema'] }} skema kejuruan</p>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Asesor Ditugaskan</p>
                <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center"><x-icon name="users" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['asesor'] }} <span class="text-lg">Asesor</span></p>
            <p class="text-xs text-slate-400 mt-2">Bertugas bulan ini, dari {{ $stats['asesor_total'] }} asesor aktif</p>
        </div>

        <div class="bg-white border border-slate-100 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Asesi Siap Uji</p>
                <span class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center"><x-icon name="user-check" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $stats['asesi'] }} <span class="text-lg">Asesi</span>
                <span class="ml-1 text-[11px] font-semibold px-2 py-0.5 rounded-md bg-violet-50 text-violet-700">{{ $stats['persen'] }}% Kuota</span>
            </p>
            <p class="text-xs text-slate-400 mt-2">Dari total kuota {{ $stats['kuota'] }} asesi pada sesi mendatang</p>
        </div>

        <div class="bg-amber-50/60 border border-amber-200 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-amber-700 uppercase tracking-wide">Sesi Terdekat</p>
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center"><x-icon name="clock" /></span>
            </div>
            @if ($t)
                <p class="text-xl font-bold text-slate-900 mt-2">{{ $labelHari }}, {{ substr($t->jam_mulai, 0, 5) }} WIB</p>
                <p class="text-xs text-slate-600 mt-1">{{ $t->skema?->nama_skema }} · {{ $t->tempatUji?->nama ?? $t->lokasi }}</p>
                <p class="text-[11px] text-amber-700 mt-1 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> {{ \App\Models\JadwalAsesmen::KATEGORI[$t->kategori]['label'] ?? '' }}</p>
            @else
                <p class="text-lg font-semibold text-slate-400 mt-2">Belum ada sesi terbit</p>
                <p class="text-xs text-slate-400 mt-1">Sesi yang sudah diterbitkan akan tampil di sini.</p>
            @endif
        </div>
    </div>

    {{-- Kalender --}}
    <div class="bg-white border border-slate-100 rounded-2xl overflow-hidden">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 px-6 py-5 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="text-2xl font-bold text-slate-900">{{ $judul }}</h3>
                <div class="flex items-center rounded-xl border border-slate-200 overflow-hidden">
                    <a href="{{ $url(['tanggal' => $prev]) }}" class="px-3 py-2 text-slate-500 hover:bg-slate-50" aria-label="Sebelumnya"><x-icon name="chevron-left" class="w-4 h-4" /></a>
                    <a href="{{ $url(['tanggal' => $next]) }}" class="px-3 py-2 text-slate-500 hover:bg-slate-50 border-l border-slate-200" aria-label="Berikutnya"><x-icon name="chevron-right" class="w-4 h-4" /></a>
                </div>
                <a href="{{ $url(['tanggal' => today()->toDateString()]) }}" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50">Hari Ini</a>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('admin.jadwal.index') }}" class="flex flex-wrap items-center gap-3">
                    <input type="hidden" name="tampilan" value="{{ $tampilan }}">
                    <input type="hidden" name="tanggal" value="{{ $ref->toDateString() }}">
                    <select name="skema" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="">Semua Skema Sertifikasi</option>
                        @foreach ($skemaList as $s)
                            <option value="{{ $s->id }}" @selected($fSkema === $s->id)>{{ $s->nama_skema }}</option>
                        @endforeach
                    </select>
                    <select name="tuk" onchange="this.form.submit()" class="{{ $sel }}">
                        <option value="">Semua Tempat Uji (TUK)</option>
                        @foreach ($tukList as $tk)
                            <option value="{{ $tk->id }}" @selected($fTuk === $tk->id)>{{ $tk->nama }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="flex gap-1 bg-slate-100/70 rounded-xl p-1">
                    @foreach (['bulan' => 'Bulan', 'minggu' => 'Minggu', 'daftar' => 'Daftar'] as $key => $label)
                        <a href="{{ $url(['tampilan' => $key]) }}" class="px-4 py-1.5 rounded-lg text-sm font-medium {{ $tampilan === $key ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Legenda --}}
        <div class="flex flex-wrap items-center gap-2 px-6 py-3 border-b border-slate-100 text-xs">
            <span class="text-slate-400">Kategori Skema:</span>
            @foreach ($kategoriList as $k)
                @php $c = $warna[$k] ?? $netral; @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-slate-200 text-slate-600"><span class="w-1.5 h-1.5 rounded-full {{ $c['dot'] }}"></span> {{ $k }}</span>
            @endforeach
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-dashed border-slate-300 text-slate-500">Garis putus = draf</span>
            <span class="ml-auto text-slate-400">Klik tanda + pada tanggal untuk membuat jadwal baru</span>
        </div>

        {{-- ========== BULAN ========== --}}
        @if ($tampilan === 'bulan')
            <div class="overflow-x-auto">
                <div class="min-w-[880px]">
                    <div class="grid grid-cols-7 bg-slate-50 border-b border-slate-100 text-xs font-semibold text-slate-400 tracking-wide">
                        @foreach ($hariNama as $i => $n)
                            <div class="px-3 py-3 text-center {{ $i === 6 ? 'text-rose-400' : '' }}">{{ $n }}</div>
                        @endforeach
                    </div>

                    @foreach ($hari->chunk(7) as $pekan)
                        <div class="grid grid-cols-7 border-b border-slate-100 last:border-b-0">
                            @foreach ($pekan as $d)
                                @php
                                    $tgl = $d->toDateString();
                                    $sesiHari = $perHari->get($tgl, collect());
                                    $bulanIni = $d->month === $ref->month;
                                @endphp
                                <div class="group min-h-[8.5rem] p-2 border-r border-slate-100 last:border-r-0 {{ $bulanIni ? '' : 'bg-slate-50/60' }}">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="text-xs font-semibold {{ $d->isToday() ? 'w-6 h-6 rounded-full bg-emerald-700 text-white flex items-center justify-center' : ($bulanIni ? 'text-slate-600' : 'text-slate-300') }}">{{ $d->day }}</span>
                                        <div class="flex items-center gap-1">
                                            @if ($sesiHari->isNotEmpty())
                                                <span class="text-[10px] font-medium text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded">{{ $sesiHari->count() }} Sesi</span>
                                            @endif
                                            @if ($d->gte(today()))
                                                <a href="{{ route('admin.jadwal.create', ['tanggal' => $tgl]) }}" title="Buat jadwal pada tanggal ini"
                                                   class="w-5 h-5 rounded-md text-slate-300 hover:bg-emerald-50 hover:text-emerald-700 flex items-center justify-center opacity-0 group-hover:opacity-100 focus:opacity-100">
                                                    <x-icon name="plus" class="w-3.5 h-3.5" />
                                                </a>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        @foreach ($sesiHari->take(3) as $j)
                                            <a @if ($j->bisaDiubah()) href="{{ route('admin.jadwal.edit', $j) }}" @endif
                                               title="{{ $j->skema?->nama_skema }} · {{ $rentang($j) }} · {{ $j->tempatUji?->nama ?? $j->lokasi }} · Asesor: {{ $j->asesor?->name }}"
                                               class="block rounded-lg px-2 py-1.5 text-[11px] leading-tight {{ $kelasChip($j) }}">
                                                <span class="font-semibold">{{ $jam($j) }}</span>
                                                <span>{{ \Illuminate\Support\Str::limit($j->skema?->nama_skema, 18) }}</span>
                                                <span class="block opacity-80">{{ $j->peserta_count }} Asesi{{ $j->status === 'draft' ? ' · Draf' : '' }}</span>
                                            </a>
                                        @endforeach

                                        @if ($sesiHari->count() > 3)
                                            <a href="{{ $url(['tampilan' => 'minggu', 'tanggal' => $tgl]) }}" class="block text-[11px] font-medium text-emerald-700 hover:underline px-1">+{{ $sesiHari->count() - 3 }} sesi lagi</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- ========== MINGGU ========== --}}
        @elseif ($tampilan === 'minggu')
            <div class="overflow-x-auto">
                <div class="grid grid-cols-7 min-w-[1000px] divide-x divide-slate-100">
                    @foreach ($hari as $i => $d)
                        @php
                            $tgl = $d->toDateString();
                            $sesiHari = $perHari->get($tgl, collect());
                        @endphp
                        <div class="min-h-[22rem] p-3 {{ $d->isToday() ? 'bg-emerald-50/40' : '' }}">
                            <div class="text-center pb-3 mb-3 border-b border-slate-100">
                                <p class="text-[11px] font-semibold tracking-wide {{ $i === 6 ? 'text-rose-400' : 'text-slate-400' }}">{{ $hariNama[$i] }}</p>
                                <p class="text-lg font-bold {{ $d->isToday() ? 'text-emerald-700' : 'text-slate-800' }}">{{ $d->day }}</p>
                            </div>

                            <div class="space-y-2">
                                @foreach ($sesiHari as $j)
                                    <a @if ($j->bisaDiubah()) href="{{ route('admin.jadwal.edit', $j) }}" @endif class="block rounded-xl p-2.5 text-[11px] leading-snug {{ $kelasChip($j) }}">
                                        <span class="block font-semibold">{{ $rentang($j) }}</span>
                                        <span class="block font-semibold mt-0.5">{{ $j->skema?->nama_skema }}</span>
                                        <span class="block opacity-90 mt-1">{{ $j->tempatUji?->nama ?? $j->lokasi }}</span>
                                        <span class="block opacity-90">Asesor: {{ $j->asesor?->name }}</span>
                                        <span class="block opacity-90">{{ $j->peserta_count }}/{{ $j->kuota }} Asesi{{ $j->status === 'draft' ? ' · Draf' : '' }}</span>
                                    </a>
                                @endforeach
                            </div>

                            @if ($d->gte(today()))
                                <a href="{{ route('admin.jadwal.create', ['tanggal' => $tgl]) }}" class="mt-3 flex items-center justify-center gap-1 rounded-lg border border-dashed border-slate-200 py-1.5 text-[11px] text-slate-400 hover:border-emerald-300 hover:text-emerald-700">
                                    <x-icon name="plus" class="w-3 h-3" /> Jadwal
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- ========== DAFTAR ========== --}}
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[900px]">
                    <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                        <tr>
                            <th class="text-left px-6 py-3 font-semibold">Tanggal & Waktu</th>
                            <th class="text-left px-3 py-3 font-semibold">Skema</th>
                            <th class="text-left px-3 py-3 font-semibold">Tempat Uji</th>
                            <th class="text-left px-3 py-3 font-semibold">Asesor</th>
                            <th class="text-left px-3 py-3 font-semibold">Peserta</th>
                            <th class="text-left px-3 py-3 font-semibold">Status</th>
                            <th class="text-right px-6 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $j)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-800">{{ $j->tanggal->copy()->locale('id')->translatedFormat('D, d M Y') }}</p>
                                    <p class="text-xs text-slate-400">{{ $rentang($j) }} WIB</p>
                                </td>
                                <td class="px-3 py-4">
                                    <p class="font-medium text-slate-800">{{ $j->skema?->nama_skema }}</p>
                                    <p class="text-xs text-slate-400">{{ \App\Models\JadwalAsesmen::KATEGORI[$j->kategori]['label'] ?? '' }}</p>
                                </td>
                                <td class="px-3 py-4 text-slate-600">{{ $j->tempatUji?->nama ?? $j->lokasi }}</td>
                                <td class="px-3 py-4 text-slate-600">
                                    {{ $j->asesor?->name ?? '-' }}
                                    @if ($j->pendamping) <p class="text-xs text-slate-400">Pendamping: {{ $j->pendamping->name }}</p> @endif
                                </td>
                                <td class="px-3 py-4 text-slate-600">{{ $j->peserta_count }} / {{ $j->kuota }}</td>
                                <td class="px-3 py-4"><span class="inline-flex px-3 py-1 rounded-full text-xs font-medium {{ $statusStyle[$j->status_tampil] ?? '' }}">{{ $statusLabel[$j->status_tampil] ?? $j->status_tampil }}</span></td>
                                <td class="px-6 py-4 text-right">
                                    @if ($j->bisaDiubah())
                                        <a href="{{ route('admin.jadwal.edit', $j) }}" class="inline-flex p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700" title="Edit"><x-icon name="pencil" /></a>
                                    @else
                                        <span class="text-xs text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">Belum ada sesi pada bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 text-xs">
            <p class="flex items-center gap-2 text-slate-500">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Status jadwal: {{ $ringkasStatus->get('terbit', 0) }} sesi terbit, {{ $ringkasStatus->get('draft', 0) }} draf belum diterbitkan.
            </p>
            <span class="text-slate-300" title="Fitur belum tersedia">Unduh Rekap PDF Kalender</span>
        </div>
    </div>
</x-layouts.app>