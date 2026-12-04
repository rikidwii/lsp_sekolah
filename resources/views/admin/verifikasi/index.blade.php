<x-layouts.app :title="$title">
    @php
        $tabs = [
            'semua' => 'Semua Pendaftaran',
            'menunggu' => 'Menunggu Verifikasi',
            'perlu_revisi' => 'Perlu Revisi',
            'disetujui' => 'Disetujui / Aktif',
            'ditolak' => 'Ditolak',
        ];
        $statusStyle = [
            'menunggu' => 'bg-amber-50 text-amber-700',
            'perlu_revisi' => 'bg-indigo-50 text-indigo-700',
            'disetujui' => 'bg-emerald-50 text-emerald-700',
            'ditolak' => 'bg-rose-50 text-rose-700',
        ];
        $avatar = ['bg-violet-500', 'bg-teal-500', 'bg-pink-500', 'bg-amber-600', 'bg-rose-500', 'bg-sky-500'];
        $inisial = fn ($n) => mb_strtoupper(collect(explode(' ', $n))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));
        $sel = 'rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500';
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ $errors->first() }}</div>
    @endif

    {{-- Header --}}
    <div class="mb-6">
        <p class="text-xs text-slate-400">Portal Admin <span class="mx-1">›</span> <span class="text-emerald-700 font-medium">Verifikasi Pendaftaran</span></p>
        <span class="inline-flex items-center gap-1.5 mt-3 px-3 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[11px] font-semibold uppercase tracking-wide">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Manajemen Asesor
        </span>
        <h2 class="text-2xl font-bold text-slate-900 mt-2">Verifikasi Pendaftaran Asesor</h2>
        <p class="text-sm text-slate-500 mt-1 max-w-2xl">Tinjau berkas portofolio, sertifikat kompetensi BNSP, dan validasi kredensial calon asesor penguji baru sebelum diberikan hak akses penuh ke sistem asesmen.</p>
    </div>

    {{-- Statistik --}}
    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white border border-slate-100 border-t-4 border-t-amber-400 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Menunggu Verifikasi</p>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center"><x-icon name="clock" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $jumlah['menunggu'] }} <span class="text-sm font-medium text-slate-500">Kandidat Asesor</span></p>
            <div class="flex items-center gap-2 mt-3 text-[11px]">
                @if ($jumlah['menunggu'] > 0)
                    <span class="px-2 py-1 rounded-md bg-amber-50 text-amber-700 font-semibold">Butuh Tindakan Segera</span>
                @else
                    <span class="px-2 py-1 rounded-md bg-slate-100 text-slate-500 font-semibold">Tidak ada antrean</span>
                @endif
                <span class="text-slate-400">+{{ $stats['hari_ini'] }} pendaftar hari ini</span>
            </div>
        </div>

        <div class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Disetujui & Aktif</p>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><x-icon name="check" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $jumlah['disetujui'] }} <span class="text-sm font-medium text-slate-500">Asesor Penguji</span></p>
            <div class="flex items-center gap-2 mt-3 text-[11px]">
                <span class="px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 font-semibold">+{{ $stats['bulan_ini'] }} Asesor baru</span>
                <span class="text-slate-400">Bulan {{ now()->locale('id')->translatedFormat('F Y') }}</span>
            </div>
        </div>

        <div class="bg-white border border-slate-100 border-t-4 border-t-indigo-500 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Berkas Perlu Revisi</p>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center"><x-icon name="pencil" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $jumlah['perlu_revisi'] }} <span class="text-sm font-medium text-slate-500">Pendaftar</span></p>
            <div class="flex items-center gap-2 mt-3 text-[11px]">
                <span class="px-2 py-1 rounded-md bg-indigo-50 text-indigo-700 font-semibold">Menunggu Respon</span>
                <span class="text-slate-400">Klarifikasi sertifikat</span>
            </div>
        </div>

        <div class="bg-white border border-slate-100 border-t-4 border-t-rose-500 rounded-2xl p-5">
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Ditolak / Diskualifikasi</p>
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center"><x-icon name="close" /></span>
            </div>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $jumlah['ditolak'] }} <span class="text-sm font-medium text-slate-500">Pendaftar</span></p>
            <div class="flex items-center gap-2 mt-3 text-[11px]">
                <span class="px-2 py-1 rounded-md bg-rose-50 text-rose-700 font-semibold">Tidak Memenuhi Syarat</span>
            </div>
        </div>
    </div>

    {{-- Tab, pencarian, filter --}}
    <div class="bg-white border border-slate-100 rounded-2xl p-4 mb-6 space-y-4">
        <div class="flex gap-1 bg-slate-100/70 rounded-xl p-1 w-fit max-w-full overflow-x-auto">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.verifikasi.index', array_merge(request()->except(['page', 'status']), ['status' => $key])) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap {{ $status === $key ? 'bg-white text-emerald-800 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    {{ $label }}
                    <span class="text-[11px] px-1.5 py-0.5 rounded-md {{ $status === $key ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/70 text-slate-500' }}">{{ $jumlah[$key] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.verifikasi.index') }}" class="space-y-3">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="flex items-center gap-3 text-sm">
                <label for="urut" class="text-slate-400">Penyortiran:</label>
                <select id="urut" name="urut" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="terbaru" @selected($filters['urut'] === 'terbaru')>Paling Baru Mendaftar</option>
                    <option value="terlama" @selected($filters['urut'] === 'terlama')>Paling Lama Mendaftar</option>
                    <option value="nama" @selected($filters['urut'] === 'nama')>Nama A–Z</option>
                </select>
            </div>

            <div class="flex flex-col lg:flex-row gap-3">
                <div class="relative flex-1">
                    <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Cari nama calon asesor, email, bidang kompetensi..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 pl-11 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <select name="bidang" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua Bidang Keahlian</option>
                    @foreach ($bidangList as $b)
                        <option value="{{ $b }}" @selected($filters['bidang'] === $b)>{{ $b }}</option>
                    @endforeach
                </select>
                <select name="instansi" onchange="this.form.submit()" class="{{ $sel }}">
                    <option value="">Semua Asal Instansi</option>
                    @foreach ($instansiList as $i)
                        <option value="{{ $i }}" @selected($filters['instansi'] === $i)>{{ $i }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-medium hover:bg-slate-200">
                    <x-icon name="filter" /> Filter Lanjutan
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.verifikasi.bulk') }}" class="bg-white border border-slate-100 rounded-2xl overflow-hidden">
        @csrf

        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[980px]">
                <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="pl-6 pr-2 py-4 w-10"><input type="checkbox" id="check-all" class="rounded border-slate-300 text-emerald-700" aria-label="Pilih semua"></th>
                        <th class="text-left px-3 py-4 font-semibold">Calon Asesor / Identitas</th>
                        <th class="text-left px-3 py-4 font-semibold">Bidang Kompetensi</th>
                        <th class="text-left px-3 py-4 font-semibold">Kelengkapan Berkas</th>
                        <th class="text-left px-3 py-4 font-semibold">Status</th>
                        <th class="text-right px-6 py-4 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($profiles as $p)
                        @php
                            $u = $p->user;
                            $bisaDiputuskan = in_array($p->status_verifikasi, ['menunggu', 'perlu_revisi'], true);
                            $kompetensi = $p->kompetensi->first();
                            $berkasAda = $p->kompetensi->contains(fn ($k) => filled($k->file_sertifikat));
                        @endphp
                        <tr class="hover:bg-slate-50/60 align-top">
                            <td class="pl-6 pr-2 py-5">
                                <input type="checkbox" name="ids[]" value="{{ $p->id }}" class="row-check rounded border-slate-300 text-emerald-700" @disabled(! $bisaDiputuskan)>
                            </td>
                            <td class="px-3 py-5">
                                <div class="flex items-start gap-3">
                                    <span class="w-11 h-11 rounded-xl {{ $avatar[$p->id % count($avatar)] }} text-white text-sm font-semibold flex items-center justify-center shrink-0">{{ $inisial($u->name) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800">{{ $u->name }}</p>
                                        <p class="text-xs text-slate-500 truncate">{{ $u->email }}</p>
                                        <p class="text-[11px] font-mono text-slate-400 mt-0.5">WA: {{ $u->phone ?: '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-5">
                                <span class="inline-flex px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-medium">{{ $kompetensi?->nama_kompetensi ?? '-' }}</span>
                                <p class="text-[11px] text-slate-400 mt-1.5">{{ $p->instansi_asal ?: '-' }}</p>
                            </td>
                            <td class="px-3 py-5">
                                @if ($berkasAda)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-semibold"><x-icon name="check" /> 1/1 Berkas Lengkap</span>
                                    <p class="text-[11px] text-slate-400 mt-1.5">Sertifikat Asesor</p>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-xs font-semibold"><x-icon name="alert" /> 0/1 Berkas Belum Ada</span>
                                @endif
                            </td>
                            <td class="px-3 py-5">
                                <span class="inline-flex px-3 py-1 rounded-full text-xs font-medium {{ $statusStyle[$p->status_verifikasi] ?? 'bg-slate-100 text-slate-600' }}">{{ $p->status_label }}</span>
                            </td>
                            <td class="px-6 py-5">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($bisaDiputuskan)
                                        <a href="{{ route('admin.verifikasi.show', $p) }}" class="px-4 py-2 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-semibold">Verifikasi →</a>
                                    @else
                                        <a href="{{ route('admin.verifikasi.show', $p) }}" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold">Detail ›</a>
                                    @endif
                                    <a href="{{ route('admin.verifikasi.show', $p) }}#berkas" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">Tinjau Berkas</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">Tidak ada pendaftaran yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 px-6 py-4 border-t border-slate-100 text-sm text-slate-500">
            <div class="flex items-center gap-3">
                <label for="aksi" class="text-slate-400">Aksi Massal:</label>
                <select id="aksi" name="aksi" class="{{ $sel }}">
                    <option value="">Pilih Tindakan Massal</option>
                    <option value="setujui">Setujui yang dipilih</option>
                    <option value="tolak">Tolak yang dipilih</option>
                </select>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">Terapkan</button>
            </div>

            <div class="flex items-center gap-4">
                <p>
                    @if ($profiles->total() > 0)
                        Menampilkan {{ $profiles->firstItem() }} - {{ $profiles->lastItem() }} dari {{ $profiles->total() }} antrean verifikasi
                    @else
                        Tidak ada data
                    @endif
                </p>
                <x-pagination :paginator="$profiles" />
            </div>
        </div>
    </form>

    {{-- Petunjuk --}}
    <div class="mt-6 flex gap-3 bg-emerald-50 border border-emerald-100 rounded-2xl p-5 text-sm">
        <x-icon name="certificate" class="text-emerald-600 shrink-0" />
        <div>
            <p class="font-semibold text-emerald-900">Petunjuk Verifikasi Kredensial Asesor Penguji BNSP</p>
            <p class="text-emerald-800/80 mt-1">Pastikan No. Registrasi MET asesor berstatus aktif pada sistem BNSP Pusat dan memiliki masa berlaku minimal 6 bulan sebelum ditugaskan pada kluster asesmen kompetensi siswa. Klik tombol "Verifikasi" untuk membuka halaman tinjauan dokumen lengkap masing-masing akun.</p>
        </div>
    </div>

    <script>
        const bulkForm = document.getElementById('bulk-form');
        const checkAll = document.getElementById('check-all');
        const barisAktif = () => bulkForm.querySelectorAll('.row-check:not(:disabled)');

        checkAll?.addEventListener('change', () => {
            barisAktif().forEach((c) => { c.checked = checkAll.checked; });
        });

        bulkForm.addEventListener('submit', (e) => {
            const aksi = bulkForm.elements['aksi'].value;
            const jumlah = [...barisAktif()].filter((c) => c.checked).length;
            if (!aksi || jumlah === 0) return; // pesan kesalahan ditampilkan oleh server

            const kata = aksi === 'setujui' ? 'Setujui' : 'Tolak';
            if (!confirm(`${kata} ${jumlah} calon asesor terpilih? Berkas tidak ditinjau satu per satu pada aksi massal.`)) {
                e.preventDefault();
            }
        });
    </script>
</x-layouts.app>