<x-layouts.app :title="$title">
    @php
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
        $avatar = ['bg-emerald-500', 'bg-violet-500', 'bg-orange-500', 'bg-pink-500', 'bg-sky-500', 'bg-teal-600'];
        $inisial = fn ($nama) => mb_strtoupper(collect(explode(' ', $nama))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));

        $tabs = [
            'semua' => ['Semua Sertifikat', 'bg-emerald-100 text-emerald-700'],
            'terbit' => ['Tercetak & Terbit', 'bg-teal-50 text-teal-700'],
            'menunggu' => ['Menunggu Cetak', 'bg-amber-50 text-amber-700'],
            'arsip' => ['Arsip / Riwayat', 'bg-slate-100 text-slate-500'],
        ];

        $statusUi = [
            'terbit' => ['Tercetak & Terbit', 'bg-emerald-50 text-emerald-700 border-emerald-200', 'bg-emerald-500'],
            'menunggu' => ['Menunggu Cetak', 'bg-amber-50 text-amber-700 border-amber-200', 'bg-amber-500'],
            'draf' => ['Draf Tersimpan', 'bg-indigo-50 text-indigo-700 border-indigo-200', 'bg-indigo-500'],
            'dicabut' => ['Dicabut', 'bg-rose-50 text-rose-600 border-rose-200', 'bg-rose-500'],
            'kedaluwarsa' => ['Kedaluwarsa', 'bg-slate-100 text-slate-500 border-slate-200', 'bg-slate-400'],
        ];

        $dasarQuery = [
            'q' => $f['q'],
            'skema' => $f['skema'],
            'dari' => $f['dari'],
            'sampai' => $f['sampai'],
            'tab' => $f['tab'] === 'semua' ? null : $f['tab'],
            'urut' => $f['urut'] === 'nama' ? 'nama' : null,
        ];
        $url = fn (array $o = []) => route('admin.sertifikat.index', array_filter(array_merge($dasarQuery, $o), fn ($v) => filled($v)));
        $urlEkspor = route('admin.sertifikat.ekspor', array_filter($dasarQuery, fn ($v) => filled($v)));
        $adaFilter = filled($f['q']) || $f['skema'] || $f['dari'] || $f['sampai'];

        $sel = 'rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500';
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
            <p class="text-xs text-slate-400">Portal Admin <span class="mx-1">›</span> <span class="text-emerald-700 font-medium">Kelola Sertifikat</span></p>
            <h2 class="text-3xl font-bold text-slate-900 mt-2">Kelola Sertifikat</h2>
            <p class="text-sm text-slate-500 mt-1 max-w-2xl">Pusat manajemen penerbitan, validasi nomor registrasi, pencetakan blangko resmi BNSP, dan distribusi e-sertifikat kompetensi asesi.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ $urlEkspor }}" title="Unduh CSV sesuai filter yang aktif (dapat dibuka di Excel)"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-amber-300 bg-amber-50 text-amber-800 text-sm font-medium hover:bg-amber-100">
                <x-icon name="download" class="w-4 h-4" /> Ekspor
            </a>
            <a href="{{ route('admin.sertifikat.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium">
                <x-icon name="plus" class="w-4 h-4" /> Generate Sertifikat Baru
            </a>
        </div>
    </div>

    {{-- Kartu --}}
    <div class="grid md:grid-cols-3 gap-4 mb-6">
        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[11px] font-semibold text-emerald-800 uppercase tracking-wide leading-snug">Total Terbit<br>(Tahun {{ $kartu['tahun'] }})</p>
                <span class="w-11 h-11 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm"><x-icon name="certificate" /></span>
            </div>
            <p class="text-4xl font-bold text-slate-900 mt-3">{{ $n($kartu['terbit']) }} <span class="text-sm font-medium text-slate-500">Sertifikat</span></p>
            <p class="mt-3 text-xs text-slate-500">
                @if ($kartu['tumbuh'] !== null)
                    <span class="inline-flex px-2 py-1 rounded-md font-semibold {{ $kartu['tumbuh'] >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-600' }}">{{ $kartu['tumbuh'] >= 0 ? '↗ +' : '↘ ' }}{{ number_format($kartu['tumbuh'], 1, ',', '.') }}%</span>
                    dari periode yang sama tahun lalu
                @else
                    Belum ada pembanding tahun lalu
                @endif
            </p>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[11px] font-semibold text-amber-800 uppercase tracking-wide">Menunggu Penerbitan</p>
                <span class="w-11 h-11 rounded-xl bg-orange-500 text-white flex items-center justify-center shadow-sm"><x-icon name="printer" /></span>
            </div>
            <p class="text-4xl font-bold text-slate-900 mt-3">{{ $n($kartu['antrean']) }} <span class="text-sm font-medium text-slate-500">Antrean</span></p>
            <p class="mt-3 text-xs text-amber-700 flex items-center gap-2">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Siap diterbitkan pada antrean admin
                @if ($kartu['antrean'] > 0)
                    <a href="{{ $url(['tab' => 'menunggu']) }}" class="ml-auto font-semibold hover:underline">Lihat →</a>
                @endif
            </p>
        </div>

        <div class="rounded-2xl border border-sky-100 bg-gradient-to-br from-sky-50 to-white p-5">
            <div class="flex items-start justify-between">
                <p class="text-[11px] font-semibold text-sky-800 uppercase tracking-wide leading-snug">Rata-rata<br>Kelulusan</p>
                <span class="w-11 h-11 rounded-xl bg-teal-500 text-white flex items-center justify-center shadow-sm"><x-icon name="check" /></span>
            </div>
            <p class="text-4xl font-bold text-slate-900 mt-3">{{ $kartu['persen'] }}% <span class="px-2 py-1 rounded-md bg-sky-100 text-sky-700 text-xs font-semibold align-middle">Kompeten</span></p>
            <div class="flex items-center gap-3 mt-3">
                <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-teal-500" style="width: {{ $kartu['persen'] }}%"></div></div>
                <span class="text-xs text-slate-500 whitespace-nowrap">{{ $kartu['skema'] }} Skema</span>
            </div>
        </div>
    </div>

    {{-- Daftar --}}
    <section class="bg-white border border-slate-100 rounded-2xl">
        <form id="form-filter" method="GET" action="{{ route('admin.sertifikat.index') }}" class="p-6">
            <input type="hidden" name="tab" value="{{ $f['tab'] === 'semua' ? '' : $f['tab'] }}">
            <input type="hidden" name="urut" value="{{ $f['urut'] === 'nama' ? 'nama' : '' }}">

            <div class="flex flex-col xl:flex-row xl:items-start xl:justify-between gap-4">
                <div>
                    <h3 class="text-2xl font-bold text-slate-900">Daftar Sertifikat</h3>
                    <p class="text-sm text-slate-500 mt-1 max-w-sm">Kelola status pencetakan blangko fisik, unduhan, dan validasi data registrasi asesi.</p>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 xl:w-[36rem]">
                    <div class="relative flex-1">
                        <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                        <input type="text" name="q" value="{{ $f['q'] }}" placeholder="Cari nama atau nomor sertifikat..." class="w-full {{ $sel }} pl-11">
                    </div>
                    <select name="skema" onchange="this.form.submit()" class="{{ $sel }} sm:w-56">
                        <option value="">Semua Skema Sertifikasi</option>
                        @foreach ($skemaList as $s)
                            <option value="{{ $s->id }}" @selected($f['skema'] === $s->id)>{{ $s->nama_skema }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Filter tanggal --}}
            <div class="mt-5 pt-5 border-t border-slate-100 flex flex-wrap items-end gap-x-6 gap-y-4">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Tanggal Terbit</label>
                    <div class="flex items-center gap-2">
                        <input type="date" name="dari" value="{{ $f['dari'] }}" aria-label="Dari tanggal" class="{{ $sel }}">
                        <span class="text-sm text-slate-400">s.d.</span>
                        <input type="date" name="sampai" value="{{ $f['sampai'] }}" aria-label="Sampai tanggal" class="{{ $sel }}">
                    </div>
                </div>

                <div>
                    <p class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-1.5">Rentang Cepat</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['7' => '7 Hari', '30' => '30 Hari', 'bulan' => 'Bulan Ini', 'tahun' => 'Tahun Ini'] as $kode => $label)
                            <button type="button" data-preset="{{ $kode }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-600 hover:bg-emerald-50 hover:border-emerald-200 hover:text-emerald-700">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:ml-auto">
                    @if ($adaFilter)
                        <a href="{{ route('admin.sertifikat.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-sm font-medium">Reset</a>
                    @endif
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">
                        <x-icon name="filter" class="w-4 h-4" /> Terapkan
                    </button>
                </div>

                <p class="w-full text-[11px] text-slate-400">Menyaring berdasarkan tanggal terbit sertifikat. Untuk asesi yang masih menunggu cetak, dipakai tanggal kelulusan.</p>
            </div>
        </form>

        {{-- Tab --}}
        <div class="px-6">
            <div class="flex gap-1 bg-slate-100/70 rounded-xl p-1 overflow-x-auto">
                @foreach ($tabs as $key => [$label, $warna])
                    <a href="{{ $url(['tab' => $key === 'semua' ? null : $key]) }}"
                       class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-medium whitespace-nowrap {{ $f['tab'] === $key ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        {{ $label }}
                        <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold {{ $warna }}">{{ $n($hitung[$key]) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto mt-5">
            <table class="w-full text-sm min-w-[980px]">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-6 py-4 font-semibold">
                            <a href="{{ $url(['urut' => $f['urut'] === 'nama' ? null : 'nama']) }}" class="inline-flex items-center gap-1.5 hover:text-emerald-700" title="Urutkan nama A–Z">
                                Nama Asesi <x-icon name="arrow-down" class="w-3.5 h-3.5 {{ $f['urut'] === 'nama' ? 'text-emerald-700' : 'text-slate-300' }}" />
                            </a>
                        </th>
                        <th class="text-left px-3 py-4 font-semibold">Skema Kompetensi</th>
                        <th class="text-left px-3 py-4 font-semibold">Tanggal Terbit</th>
                        <th class="text-left px-3 py-4 font-semibold">Nomor Sertifikat</th>
                        <th class="text-left px-3 py-4 font-semibold">Status Blangko</th>
                        <th class="text-right px-6 py-4 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($baris as $r)
                        @php [$label, $kelas, $titik] = $statusUi[$r['status']]; @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-6 py-5">
                                <div class="flex items-center gap-3">
                                    <span class="w-11 h-11 rounded-xl {{ $avatar[$r['penilaian_id'] % count($avatar)] }} text-white text-xs font-bold flex items-center justify-center shrink-0">{{ $inisial($r['asesi']) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800">{{ $r['asesi'] }}</p>
                                        <p class="text-[11px] text-slate-400">NIS: {{ $r['nis'] ?: '-' }} · {{ $r['sekolah'] ?: '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-5 max-w-[16rem]">
                                <p class="font-medium text-slate-800">{{ $r['skema'] }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">{{ $r['jenis'] }} · <span class="font-mono">{{ $r['kode'] }}</span></p>
                            </td>
                            <td class="px-3 py-5">
                                @if ($r['terbit'])
                                    <p class="font-medium text-slate-800">{{ $r['terbit'] }}</p>
                                    @if ($r['berlaku'])
                                        <p class="text-[11px] text-slate-400">Berlaku s.d. {{ $r['berlaku'] }}</p>
                                    @endif
                                @else
                                    <span class="text-slate-300">–</span>
                                @endif
                            </td>
                            <td class="px-3 py-5">
                                @if ($r['nomor'])
                                    <span class="font-mono text-xs font-bold text-slate-800">{{ $r['nomor'] }}</span>
                                @else
                                    <span class="text-slate-300">–</span>
                                @endif
                            </td>
                            <td class="px-3 py-5">
                                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border text-xs font-semibold {{ $kelas }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $titik }}"></span> {{ $label }}
                                </span>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex items-center justify-end gap-2">
                                    @if (in_array($r['status'], ['terbit', 'dicabut', 'kedaluwarsa'], true))
                                        @if ($r['url_berkas'])
                                            <a href="{{ $r['url_berkas'] }}" target="_blank" rel="noopener" title="Lihat berkas" class="p-2 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100"><x-icon name="eye" /></a>
                                        @else
                                            <span title="Belum ada berkas diunggah" class="p-2 rounded-lg bg-slate-50 text-slate-300 cursor-not-allowed"><x-icon name="eye" /></span>
                                        @endif
                                        <a href="{{ route('admin.sertifikat.edit', $r['sertifikat_id']) }}" title="Edit sertifikat" class="p-2 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100"><x-icon name="pencil" /></a>
                                    @elseif ($r['status'] === 'draf')
                                        <a href="{{ route('admin.sertifikat.edit', $r['sertifikat_id']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold"><x-icon name="pencil" class="w-4 h-4" /> Lanjutkan Draf</a>
                                    @else
                                        <a href="{{ route('admin.sertifikat.create', ['penilaian' => $r['penilaian_id']]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold"><x-icon name="printer" class="w-4 h-4" /> Cetak Sertifikat</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center text-slate-400">
                                @if ($adaFilter || $f['tab'] !== 'semua')
                                    Tidak ada sertifikat yang cocok dengan filter ini.
                                @else
                                    Belum ada asesi yang dinyatakan kompeten. Data muncul setelah asesor menyelesaikan penilaian.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 text-sm text-slate-500">
            <p>
                @if ($baris->total() > 0)
                    Menampilkan {{ $baris->firstItem() }}–{{ $baris->lastItem() }} dari {{ $n($baris->total()) }} data sertifikat
                @else
                    Tidak ada data
                @endif
            </p>
            <x-pagination :paginator="$baris" />
        </div>
    </section>

    {{-- Banner --}}
    <div class="mt-6 rounded-2xl bg-gradient-to-r from-emerald-800 to-teal-800 text-white p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex gap-4">
            <span class="w-12 h-12 rounded-xl bg-white/15 flex items-center justify-center shrink-0"><x-icon name="certificate" class="w-6 h-6" /></span>
            <div>
                <p class="text-xl font-bold">Integritas Berkas Sertifikat</p>
                <p class="text-sm text-emerald-50/80 mt-1 max-w-2xl">Setiap berkas sertifikat yang diunggah disimpan bersama checksum SHA-256-nya, sehingga perubahan isi berkas dapat dideteksi. Sertifikat berstatus "Tercetak & Terbit" tersedia bagi asesi yang bersangkutan.</p>
            </div>
        </div>
        <button type="button" disabled title="Fitur belum tersedia" class="px-5 py-3 rounded-xl bg-white/90 text-emerald-900 text-sm font-semibold opacity-60 cursor-not-allowed whitespace-nowrap">Cek Portal Verifikasi</button>
    </div>

    <script>
        (() => {
            const form = document.getElementById('form-filter');
            const fmt = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');

            document.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => {
                const now = new Date();
                let dari = new Date(now);

                if (b.dataset.preset === '7') dari.setDate(now.getDate() - 6);
                else if (b.dataset.preset === '30') dari.setDate(now.getDate() - 29);
                else if (b.dataset.preset === 'bulan') dari = new Date(now.getFullYear(), now.getMonth(), 1);
                else if (b.dataset.preset === 'tahun') dari = new Date(now.getFullYear(), 0, 1);

                form.elements['dari'].value = fmt(dari);
                form.elements['sampai'].value = fmt(now);
                form.submit();
            }));
        })();
    </script>
</x-layouts.app>