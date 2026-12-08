<x-layouts.app :title="$title">
    @php
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
        $g = $grafik['g'];
        $mode = $grafik['mode'];
        $dari = $grafik['dari'];
    $sampai = $grafik['sampai'];
    $perBulan = $grafik['perBulan'];
    $rentangTeks = $perBulan ? (string) $dari : $dari.'–'.$sampai;
    $urlGrafik = fn (string $m) => route('admin.dashboard', ['dari' => $dari, 'sampai' => $sampai, 'grafik' => $m]).'#grafik';

        $chip = fn (?bool $naik) => match ($naik) {
            true => 'bg-emerald-50 text-emerald-700',
            false => 'bg-rose-50 text-rose-600',
            default => 'bg-slate-100 text-slate-500',
        };

        $tot = $kelulusan['total'];
        $pK = $tot ? $kelulusan['kompeten'] / $tot * 100 : 0;
        $pB = $tot ? $kelulusan['bk'] / $tot * 100 : 0;
        $pP = $tot ? $kelulusan['proses'] / $tot * 100 : 0;
        $gradien = $tot
            ? sprintf('conic-gradient(#10b981 0 %.2F%%, #f43f5e %.2F%% %.2F%%, #0ea5e9 %.2F%% 100%%)', $pK, $pK, $pK + $pB, $pK + $pB)
            : 'conic-gradient(#e2e8f0 0 100%)';
        $pct = fn ($v) => number_format($v, 0, ',', '.');

        $inisial = fn ($nama) => mb_strtoupper(collect(explode(' ', $nama))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));
        $warnaAvatar = ['bg-violet-500', 'bg-teal-500', 'bg-pink-500', 'bg-amber-600'];

        $titikLog = function (string $aksi) {
            $kata = \Illuminate\Support\Str::lower((string) strtok($aksi, ' '));

            return match (true) {
                in_array($kata, ['menolak', 'menghapus', 'mereset', 'membatalkan'], true) => 'bg-rose-500',
                in_array($kata, ['meminta', 'mengubah'], true) => 'bg-amber-500',
                default => 'bg-emerald-500',
            };
        };

        $js = [
            'bulan' => $grafik['bulan'],
            'x' => collect($g['sumbuX'])->pluck('x')->values()->all(),
            'ya' => collect($g['seri'][0]['titik'])->pluck('y')->values()->all(),
            'lebar' => $g['lebar'],
            'tinggi' => $g['tinggi'],
            'puncak' => $grafik['puncak'],
            'namaA' => $grafik['namaA'],
            'namaB' => $grafik['namaB'],
        ];
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-3xl font-bold text-emerald-900">Dashboard Overview Admin</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-2xl">Pantau pendaftaran asesi, penugasan asesor, statistik kelulusan, dan penerbitan sertifikat secara ringkas.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-emerald-800 text-white text-sm font-medium whitespace-nowrap">
            <x-icon name="clock" class="w-4 h-4" /> {{ $hariIni }}
        </span>
    </div>

    {{-- Kartu ringkasan --}}
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Asesi</p>
                <span class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center"><x-icon name="user-check" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($kartu['asesi']['total']) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $n($kartu['asesi']['aktif']) }} Akun Aktif</p>
            <p class="mt-4 pt-3 border-t border-slate-100">
                <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $chip($kartu['asesi']['tumbuh']['naik']) }}">{{ $kartu['asesi']['tumbuh']['teks'] }}</span>
            </p>
        </div>

        <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Asesor</p>
                <span class="w-10 h-10 rounded-xl bg-sky-600 text-white flex items-center justify-center"><x-icon name="users" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($kartu['asesor']['total']) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $n($kartu['asesor']['menguji']) }} Aktif Menguji</p>
            <p class="mt-4 pt-3 border-t border-slate-100">
                <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $kartu['asesor']['baru'] > 0 ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500' }}">{{ $n($kartu['asesor']['baru']) }} penguji baru bulan ini</span>
            </p>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Skema Sertifikasi</p>
                <span class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center"><x-icon name="book" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($kartu['skema']['total']) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $n($kartu['skema']['aktif']) }} Skema Aktif</p>
            <p class="mt-4 pt-3 border-t border-slate-100">
                <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700">{{ $n($kartu['skema']['unit']) }} Unit Kompetensi</span>
            </p>
        </div>

        <div class="rounded-2xl border border-violet-100 bg-gradient-to-br from-violet-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Sertifikat Terbit</p>
                <span class="w-10 h-10 rounded-xl bg-violet-600 text-white flex items-center justify-center"><x-icon name="certificate" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $n($kartu['sertifikat']['total']) }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $n($kartu['sertifikat']['aktif']) }} Berstatus Aktif</p>
            <p class="mt-4 pt-3 border-t border-slate-100">
                <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $kartu['sertifikat']['tahun_ini'] > 0 ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-500' }}">+{{ $n($kartu['sertifikat']['tahun_ini']) }} tahun ini</span>
            </p>
        </div>
    </div>

    <div class="grid xl:grid-cols-3 gap-6 mb-6">
        {{-- Grafik --}}
        <section id="grafik" class="xl:col-span-2 scroll-mt-20 bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Statistik Pendaftaran & Asesmen</h3>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ $perBulan ? 'Data per bulan pada tahun kalender '.$dari : 'Data per tahun, '.$dari.' sampai '.$sampai }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex gap-1 bg-slate-100/70 rounded-xl p-1">
                        <a href="{{ $urlGrafik('pendaftaran') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $mode === 'pendaftaran' ? 'bg-emerald-800 text-white' : 'text-slate-500 hover:text-slate-700' }}">Pendaftaran</a>
                        <a href="{{ $urlGrafik('kelulusan') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $mode === 'kelulusan' ? 'bg-emerald-800 text-white' : 'text-slate-500 hover:text-slate-700' }}">Kelulusan</a>
                    </div>

                    <form method="GET" action="{{ route('admin.dashboard') }}#grafik" class="flex items-center gap-1.5">
                        <input type="hidden" name="grafik" value="{{ $mode }}">
                        <select name="dari" aria-label="Dari tahun" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            @foreach ($grafik['tahunList'] as $th)
                                <option value="{{ $th }}" @selected($th === $dari)>{{ $th }}</option>
                            @endforeach
                        </select>
                        <span class="text-xs text-slate-400">s.d.</span>
                        <select name="sampai" aria-label="Sampai tahun" onchange="this.form.submit()" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            @foreach ($grafik['tahunList'] as $th)
                                <option value="{{ $th }}" @selected($th === $sampai)>{{ $th }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>

            <div id="grafik-wrap" class="relative mt-5">
                <svg id="grafik-svg" viewBox="0 0 {{ $g['lebar'] }} {{ $g['tinggi'] }}" class="block w-full h-auto select-none" role="img" aria-label="Grafik {{ $mode }} per bulan">
                    <defs>
                        <linearGradient id="gradA" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.28" />
                            <stop offset="100%" stop-color="#10b981" stop-opacity="0" />
                        </linearGradient>
                    </defs>

                    @foreach ($g['ticks'] as $t)
                        <line x1="{{ $g['kiri'] }}" x2="{{ $g['lebar'] - $g['kanan'] }}" y1="{{ $t['y'] }}" y2="{{ $t['y'] }}" stroke="#e2e8f0" stroke-dasharray="3 4" />
                        <text x="{{ $g['kiri'] - 8 }}" y="{{ $t['y'] + 4 }}" text-anchor="end" font-size="11" fill="#94a3b8">{{ $t['label'] }}</text>
                    @endforeach

                    <path d="{{ $g['seri'][0]['area'] }}" fill="url(#gradA)" />
                    <path d="{{ $g['seri'][1]['jalur'] }}" fill="none" stroke="#0ea5e9" stroke-width="2" stroke-dasharray="5 4" stroke-linecap="round" />
                    <path d="{{ $g['seri'][0]['jalur'] }}" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" />

                    <line id="grafik-guide" x1="0" x2="0" y1="{{ $g['atas'] }}" y2="{{ $g['dasar'] }}" stroke="#10b981" stroke-dasharray="4 4" opacity="0" />

                    @foreach ($g['seri'][1]['titik'] as $i => $t)
                        <circle data-dot="{{ $i }}" data-seri="b" cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="3" fill="#fff" stroke="#0ea5e9" stroke-width="2" />
                    @endforeach
                    @foreach ($g['seri'][0]['titik'] as $i => $t)
                        <circle data-dot="{{ $i }}" data-seri="a" cx="{{ $t['x'] }}" cy="{{ $t['y'] }}" r="3.5" fill="#fff" stroke="#10b981" stroke-width="2.5" />
                    @endforeach

                    @foreach ($g['sumbuX'] as $s)
                        <text x="{{ $s['x'] }}" y="{{ $g['tinggi'] - 10 }}" text-anchor="middle" font-size="11" fill="#94a3b8">{{ $s['label'] }}</text>
                    @endforeach

                    @foreach ($g['sumbuX'] as $i => $s)
                        <rect data-hit="{{ $i }}" x="{{ $s['x'] - $g['lebarKolom'] / 2 }}" y="{{ $g['atas'] }}" width="{{ $g['lebarKolom'] }}" height="{{ $g['tinggiPlot'] }}" fill="transparent" class="cursor-pointer" />
                    @endforeach
                </svg>

                <div id="grafik-tip" class="hidden absolute z-10 w-56 rounded-xl bg-slate-900 text-white p-3 shadow-lg text-xs pointer-events-none"></div>

                @if ($grafik['kosong'])
                    <div class="absolute inset-0 flex items-center justify-center text-sm text-slate-400 pointer-events-none">Belum ada data pada tahun {{ $rentangTeks }}.</div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-slate-100 text-xs">
                <div class="flex flex-wrap items-center gap-4 text-slate-500">
                    <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-emerald-500"></span> {{ $grafik['namaA'] }}</span>
                    <span class="inline-flex items-center gap-2"><span class="w-3 h-3 rounded-full bg-sky-500"></span> {{ $grafik['namaB'] }}</span>
                </div>
                @if ($grafik['yoy'])
                    <span class="px-3 py-1.5 rounded-lg font-semibold {{ $grafik['yoy']['naik'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600' }}">{{ $grafik['yoy']['teks'] }}</span>
                @endif
            </div>
        </section>

        {{-- Status kelulusan --}}
        <section class="bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <h3 class="text-xl font-bold text-slate-900">Status Kelulusan</h3>
            <p class="text-xs text-slate-400 mt-1">Distribusi hasil asesmen kompetensi (seluruh periode)</p>

            <div class="relative w-44 h-44 rounded-full mx-auto mt-6" style="background: {{ $gradien }}">
                <div class="absolute inset-4 rounded-full bg-white flex flex-col items-center justify-center text-center">
                    @if ($tot)
                        <p class="text-3xl font-bold text-slate-900">{{ $pct($pK) }}%</p>
                        <p class="text-[10px] font-semibold text-slate-500 leading-tight mt-1">LULUS<br>KOMPETEN</p>
                        <p class="text-[10px] text-slate-400 mt-1">{{ $n($tot) }} Asesi</p>
                    @else
                        <p class="text-sm font-semibold text-slate-400">Belum ada data</p>
                    @endif
                </div>
            </div>

            <div class="mt-6 space-y-2 text-sm">
                <div class="flex items-center justify-between rounded-xl bg-emerald-50 px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-medium text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Lulus / Kompeten (K)</span>
                    <span class="text-right"><span class="block font-bold text-emerald-700">{{ $pct($pK) }}%</span><span class="block text-[11px] text-slate-400">{{ $n($kelulusan['kompeten']) }} Asesi</span></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-rose-50 px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-medium text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Belum Kompeten (BK)</span>
                    <span class="text-right"><span class="block font-bold text-rose-600">{{ $pct($pB) }}%</span><span class="block text-[11px] text-slate-400">{{ $n($kelulusan['bk']) }} Asesi</span></span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-sky-50 px-4 py-3">
                    <span class="inline-flex items-center gap-2 font-medium text-slate-700"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Sedang Proses Uji</span>
                    <span class="text-right"><span class="block font-bold text-sky-700">{{ $pct($pP) }}%</span><span class="block text-[11px] text-slate-400">{{ $n($kelulusan['proses']) }} Asesi</span></span>
                </div>
            </div>

            <div class="flex items-center justify-between gap-3 mt-5 pt-4 border-t border-slate-100 text-xs">
                <span class="text-slate-500">Rata-rata Skor Praktik: <span class="font-bold text-slate-800">{{ $kelulusan['praktik'] !== null ? number_format($kelulusan['praktik'], 1, ',', '.') : '-' }}</span> / 100</span>
                <span class="font-semibold text-emerald-700">{{ $n($kartu['sertifikat']['total']) }} Sertifikat Terbit</span>
            </div>
        </section>
    </div>

    <div class="grid xl:grid-cols-3 gap-6">
        {{-- Menunggu verifikasi --}}
        <section class="xl:col-span-2 bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h3 class="text-xl font-bold text-slate-900">Menunggu Verifikasi</h3>
                        <span class="px-2.5 py-1 rounded-full bg-rose-500 text-white text-[11px] font-bold">{{ $n($menungguTotal) }} Asesor</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Pendaftaran asesor terbaru yang memerlukan peninjauan berkas</p>
                </div>
                <a href="{{ route('admin.verifikasi.index') }}" class="px-4 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">Lihat Semua ({{ $n($menungguTotal) }}) →</a>
            </div>

            @if ($menunggu->isEmpty())
                <p class="mt-6 text-sm text-slate-400 text-center py-8">Tidak ada pendaftaran asesor yang menunggu verifikasi.</p>
            @else
                <div class="overflow-x-auto mt-5">
                    <table class="w-full text-sm min-w-[560px]">
                        <thead class="text-slate-400 text-xs uppercase tracking-wide">
                            <tr>
                                <th class="text-left py-3 font-semibold">Calon Asesor</th>
                                <th class="text-left py-3 font-semibold">Bidang Keahlian</th>
                                <th class="text-left py-3 font-semibold">Tanggal</th>
                                <th class="text-left py-3 font-semibold">Status Berkas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($menunggu as $p)
                                @php $lengkap = $p->kompetensi->contains(fn ($k) => filled($k->file_sertifikat)); @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3.5">
                                        <a href="{{ route('admin.verifikasi.show', $p) }}" class="flex items-center gap-3">
                                            <span class="w-10 h-10 rounded-xl {{ $warnaAvatar[$p->id % count($warnaAvatar)] }} text-white text-xs font-semibold flex items-center justify-center shrink-0">{{ $inisial($p->user->name) }}</span>
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-slate-800 truncate">{{ $p->user->name }}</span>
                                                <span class="block text-[11px] text-slate-400 truncate">{{ $p->user->email }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="py-3.5 pr-3 text-slate-600">{{ $p->kompetensi->first()?->nama_kompetensi ?? '-' }}</td>
                                    <td class="py-3.5 pr-3 text-slate-600">
                                        {{ $p->created_at?->copy()->locale('id')->translatedFormat('d M Y') }}
                                        <span class="block text-[11px] text-slate-400">{{ $p->created_at?->format('H:i') }} WIB</span>
                                    </td>
                                    <td class="py-3.5">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium {{ $lengkap ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $lengkap ? 'bg-emerald-500' : 'bg-amber-500' }}"></span> {{ $lengkap ? 'Lengkap' : 'Belum Ada' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 mt-4 pt-4 border-t border-slate-100 text-xs">
                <span class="text-slate-500">Menampilkan {{ $menunggu->count() }} dari {{ $n($menungguTotal) }} pendaftaran tertunda</span>
                <a href="{{ route('admin.verifikasi.index') }}" class="font-semibold text-emerald-700 hover:text-emerald-900">Kelola Batch Verifikasi Massal →</a>
            </div>
        </section>

        {{-- Log aktivitas --}}
        <section class="bg-white border border-slate-100 rounded-2xl p-6 min-w-0">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-xl font-bold text-slate-900">Log Aktivitas Sistem</h3>
                    <p class="text-xs text-slate-400 mt-1">Aksi administrator terbaru</p>
                </div>
            </div>

            @forelse ($logs as $log)
                <div class="relative mt-5 pl-6 border-l-2 border-emerald-100">
                    <span class="absolute -left-[7px] top-1 w-3 h-3 rounded-full ring-4 ring-white {{ $titikLog($log->aksi) }}"></span>
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-sm font-semibold text-slate-800">{{ $log->aksi }}</p>
                        <span class="text-[11px] text-slate-400 whitespace-nowrap">{{ $log->created_at?->copy()->locale('id')->diffForHumans() }}</span>
                    </div>
                    @if ($log->deskripsi)
                        <p class="text-xs text-slate-500 mt-0.5">{{ $log->deskripsi }}</p>
                    @endif
                    <p class="text-[11px] text-slate-400 mt-1">Oleh {{ $log->user?->name ?? 'akun terhapus' }}</p>
                </div>
            @empty
                <p class="mt-6 text-sm text-slate-400 text-center py-8">Belum ada aktivitas tercatat.</p>
            @endforelse

            <a href="{{ route('admin.profil') }}" class="inline-block mt-6 text-sm font-medium text-emerald-700 hover:text-emerald-900">Lihat di Profil Administrator →</a>
        </section>
    </div>

    <script>
        (() => {
            const D = @js($js);
            const tip = document.getElementById('grafik-tip');
            const guide = document.getElementById('grafik-guide');
            const dots = document.querySelectorAll('[data-dot]');
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const rate = (b) => (b.rate === null ? '-' : String(b.rate).replace('.', ',') + '%');

            function tampil(i) {
                if (i === null || i === undefined || !D.bulan[i]) {
                    tip.classList.add('hidden');
                    guide.setAttribute('opacity', '0');
                    return;
                }

                const b = D.bulan[i];
                guide.setAttribute('x1', D.x[i]);
                guide.setAttribute('x2', D.x[i]);
                guide.setAttribute('opacity', '1');

                dots.forEach((d) => {
                    const aktif = Number(d.dataset.dot) === i;
                    const a = d.dataset.seri === 'a';
                    d.setAttribute('r', aktif ? (a ? 6 : 5) : (a ? 3.5 : 3));
                });

                tip.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5 font-semibold"><span class="w-2 h-2 rounded-full bg-emerald-400"></span>${esc(b.label)}</span>
                        ${i === D.puncak ? '<span class="px-1.5 py-0.5 rounded bg-emerald-500 text-[10px] font-bold">PUNCAK</span>' : ''}
                    </div>
                    <div class="mt-2 space-y-1">
                        <div class="flex justify-between gap-3"><span class="text-slate-300">${esc(D.namaA)}</span><span class="font-semibold">${b.a}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-300">${esc(D.namaB)}</span><span class="font-semibold">${b.b}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-slate-300">Tingkat Lulus</span><span class="font-semibold text-emerald-300">${rate(b)}</span></div>
                    </div>`;

                tip.classList.remove('hidden');
                tip.style.left = Math.min(Math.max(D.x[i] / D.lebar * 100, 16), 84) + '%';
                tip.style.top = (D.ya[i] / D.tinggi * 100) + '%';
                tip.style.transform = D.ya[i] / D.tinggi < 0.4 ? 'translate(-50%, 16px)' : 'translate(-50%, calc(-100% - 16px))';
            }

            document.querySelectorAll('[data-hit]').forEach((r) => {
                r.addEventListener('mouseenter', () => tampil(Number(r.dataset.hit)));
            });
            document.getElementById('grafik-wrap').addEventListener('mouseleave', () => tampil(D.puncak));

            tampil(D.puncak);
        })();
    </script>
</x-layouts.app>