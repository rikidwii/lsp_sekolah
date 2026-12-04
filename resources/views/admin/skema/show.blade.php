<x-layouts.app :title="$title">
    @php
        $fmt = fn ($d) => $d ? $d->copy()->locale('id')->translatedFormat('d M Y') : '-';
        $waktu = $skema->waktu_mulai ? substr($skema->waktu_mulai, 0, 5).' WIB' : '-';
        $aktif = $skema->status === 'aktif';

        $kuota = (int) $skema->kuota_gelombang;
        $persen = $kuota > 0 ? (int) round($terdaftar / $kuota * 100) : 0;
        $persenText = $persen >= 100 ? 'text-rose-600' : ($persen >= 80 ? 'text-amber-600' : 'text-emerald-600');
        $persenBar = $persen >= 100 ? 'bg-rose-500' : ($persen >= 80 ? 'bg-amber-500' : 'bg-emerald-600');

        $sisaHari = $skema->batas_daftar
            ? (int) round(\Illuminate\Support\Carbon::today()->diffInDays($skema->batas_daftar, false))
            : null;
        $sisaText = $sisaHari === null ? '' : ($sisaHari > 0 ? $sisaHari.' Hari Lagi' : ($sisaHari === 0 ? 'Hari ini' : 'Sudah lewat'));

        $dp = $skema->diperbarui_pada;
        $logText = ! $dp
            ? '-'
            : ($dp->isToday() ? 'Hari ini' : ($dp->isYesterday() ? 'Kemarin' : $fmt($dp))).', '.$dp->format('H:i').' WIB'
                .($skema->pengubah ? ' oleh '.$skema->pengubah->name : '');

        $tagStyles = ['bg-sky-50 text-sky-700', 'bg-indigo-50 text-indigo-700', 'bg-emerald-50 text-emerald-700', 'bg-amber-50 text-amber-700', 'bg-rose-50 text-rose-700'];
        $avatarColors = ['bg-emerald-700', 'bg-slate-700', 'bg-indigo-600', 'bg-amber-500', 'bg-rose-500'];
        $warnaPeserta = ['bg-emerald-100 text-emerald-700', 'bg-indigo-100 text-indigo-700', 'bg-rose-100 text-rose-600', 'bg-amber-100 text-amber-700', 'bg-slate-200 text-slate-600'];
        $persyaratan = $skema->persyaratan_dokumen ?: \App\Models\SkemaSertifikasi::PERSYARATAN_DEFAULT;
        $totalUnit = $skema->unitKompetensi->count();
    @endphp

    {{-- Breadcrumb --}}
    <p class="text-sm text-slate-500 mb-4">
        <a href="{{ route('admin.skema.index') }}" class="hover:text-emerald-700">← Kembali ke Kelola Skema</a>
        <span class="mx-1 text-slate-300">/</span>
        <span class="text-slate-800 font-medium">Detail Skema Sertifikasi</span>
    </p>

    {{-- Kartu ringkasan --}}
    <div class="bg-white border border-slate-100 rounded-2xl p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-semibold uppercase tracking-wide">{{ $skema->jenis_label }}</span>
                    @if ($skema->kategori)
                        <span class="px-3 py-1 rounded-md bg-indigo-50 text-indigo-700 text-xs font-semibold uppercase tracking-wide">{{ $skema->kategori }}</span>
                    @endif
                </div>
                <h2 class="text-3xl font-bold text-slate-900 mt-3">{{ $skema->nama_skema }}</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($skema->file_silabus)
                    <a href="{{ asset('storage/'.$skema->file_silabus) }}" target="_blank"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-700 hover:bg-slate-50">Lihat Dokumen Silabus (PDF)</a>
                @else
                    <span title="Belum ada silabus diunggah" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-medium text-slate-300 cursor-not-allowed">Lihat Dokumen Silabus (PDF)</span>
                @endif
                <a href="{{ route('admin.skema.edit', $skema) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium">
                    <x-icon name="pencil" class="w-4 h-4" /> Edit Skema
                </a>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-100">
            <div class="rounded-2xl border border-slate-100 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Total Kompetensi</p>
                <p class="text-xl font-bold text-slate-900 mt-2">{{ $totalUnit }} Unit SKKNI</p>
            </div>
            <div class="rounded-2xl border border-slate-100 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Tanggal Pelaksanaan</p>
                <p class="text-xl font-bold text-emerald-700 mt-2">{{ $fmt($skema->tanggal_pelaksanaan) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-100 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Waktu Mulai</p>
                <p class="text-xl font-bold text-slate-900 mt-2">{{ $waktu }}</p>
            </div>
            <div class="rounded-2xl border border-slate-100 p-4">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Kuota Gelombang</p>
                <p class="text-xl font-bold text-slate-900 mt-2">
                    {{ $terdaftar }} / {{ $kuota }}
                    <span class="text-xs font-semibold {{ $persenText }}">({{ $persen }}% Penuh)</span>
                </p>
            </div>
        </div>
    </div>

    <div class="grid xl:grid-cols-3 gap-6 items-start">
        {{-- Kolom kiri --}}
        <div class="xl:col-span-2 space-y-6 min-w-0">
            <nav id="skema-tabs" class="flex overflow-x-auto border-b border-slate-200">
                @foreach ([['ringkasan', 'Ringkasan & Informasi Dasar'], ['unit', 'Daftar Unit Kompetensi'], ['asesor', 'Asesor Penguji']] as [$id, $label])
                    <a href="#{{ $id }}" data-tab="{{ $id }}"
                       class="px-5 py-3 text-sm font-medium whitespace-nowrap border-b-2 -mb-px border-transparent text-slate-500 hover:text-slate-700">{{ $label }}</a>
                @endforeach
            </nav>

            {{-- Ringkasan --}}
            <section id="ringkasan" class="scroll-mt-24 bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="flex items-center gap-2 font-semibold text-slate-900">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Tentang Skema / Deskripsi Lengkap
                </h3>
                <div class="mt-4 text-sm leading-relaxed text-slate-600">{!! nl2br(e($skema->deskripsi)) !!}</div>

                @if (! empty($skema->peluang_karir))
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide mb-3">Peluang Karir & Okupasi Lulusan</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($skema->peluang_karir as $tag)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium {{ $tagStyles[$loop->index % count($tagStyles)] }}">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current opacity-70"></span> {{ $tag }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- Unit kompetensi --}}
            <section id="unit" class="scroll-mt-24 bg-white border border-slate-100 rounded-2xl overflow-hidden">
                <div class="px-6 py-5">
                    <h3 class="font-semibold text-slate-900">Daftar Unit Kompetensi SKKNI</h3>
                    <p class="text-xs text-slate-400 mt-1">Total {{ $totalUnit }} Unit Kompetensi aktif yang diujikan dalam skema ini</p>
                </div>

                @if ($totalUnit === 0)
                    <p class="px-6 py-8 text-center text-sm text-slate-400 border-t border-slate-100">Belum ada unit kompetensi pada skema ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm min-w-[640px]">
                            <thead class="bg-slate-50 text-slate-400 text-xs uppercase tracking-wide">
                                <tr>
                                    <th class="text-left px-6 py-3 w-14">No</th>
                                    <th class="text-left px-3 py-3">Kode Unit</th>
                                    <th class="text-left px-3 py-3">Judul Unit Kompetensi</th>
                                    <th class="text-left px-3 py-3">Standar Acuan</th>
                                    <th class="text-right px-6 py-3">Elemen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($skema->unitKompetensi as $unit)
                                    <tr>
                                        <td class="px-6 py-3.5 text-slate-400">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-3.5"><span class="font-mono text-xs px-2 py-1 rounded bg-slate-100 text-slate-700">{{ $unit->kode_unit }}</span></td>
                                        <td class="px-3 py-3.5 font-medium text-slate-800">{{ $unit->judul_unit }}</td>
                                        <td class="px-3 py-3.5 text-slate-500">{{ $unit->standar_rujukan ?: '-' }}</td>
                                        <td class="px-6 py-3.5 text-right">
                                            <span class="inline-flex px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">{{ $unit->jumlah_elemen }} Elemen</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 border-t border-slate-100 bg-slate-50/60 text-xs">
                    <p class="text-slate-500">Menampilkan seluruh {{ $totalUnit }} dari {{ $totalUnit }} unit terdaftar</p>
                    <a href="{{ route('admin.skema.edit', $skema) }}" class="font-medium text-emerald-700 hover:text-emerald-900">Kelola Kriteria Unjuk Kerja (KUK) Lengkap ›</a>
                </div>
            </section>

            {{-- Asesor --}}
            <section id="asesor" class="scroll-mt-24 bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900">Tim Asesor Penguji Resmi</h3>
                        <p class="text-xs text-slate-400 mt-1">Asesor kompetensi berlisensi BNSP yang ditugaskan pada skema ini</p>
                    </div>
                    <span class="text-xs px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-medium">{{ $skema->asesor->count() }} Asesor Terverifikasi</span>
                </div>

                @if ($skema->asesor->isEmpty())
                    <p class="mt-5 text-sm text-slate-400 text-center py-6">Belum ada asesor yang ditugaskan.</p>
                @else
                    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3 mt-5">
                        @foreach ($skema->asesor as $a)
                            <div class="rounded-2xl border border-slate-100 p-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl {{ $avatarColors[$loop->index % count($avatarColors)] }} text-white text-xs font-semibold flex items-center justify-center shrink-0">
                                        {{ collect(explode(' ', $a->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800 leading-tight">{{ $a->name }}</p>
                                        <p class="text-[11px] font-mono text-slate-400 truncate">{{ $a->asesorProfile?->no_registrasi_bnsp ?: '-' }}</p>
                                    </div>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-3 truncate">{{ $a->asesorProfile?->kompetensi->first()?->nama_kompetensi ?: '-' }}</p>
                                <p class="flex items-center gap-1.5 text-[11px] mt-1">
                                    <span class="text-slate-400">BNSP Active</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span class="text-emerald-700 font-medium">Siap Asesmen</span>
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Kolom kanan --}}
        <aside class="space-y-6 min-w-0">
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">Informasi Pendaftaran</h3>
                    @if ($aktif)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Dibuka</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 text-xs font-medium"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Ditutup</span>
                    @endif
                </div>

                <div class="mt-4 rounded-2xl bg-emerald-50 p-4 flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl bg-emerald-700 text-white flex items-center justify-center shrink-0"><x-icon name="calendar" /></span>
                    <div>
                        <p class="text-[11px] font-semibold text-emerald-700/70 uppercase tracking-wide">Tanggal Pelaksanaan</p>
                        <p class="text-xl font-bold text-slate-900">{{ $fmt($skema->tanggal_pelaksanaan) }}</p>
                        <p class="text-[11px] text-emerald-700">Terjadwal otomatis untuk peserta</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-4 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Waktu Mulai</dt>
                        <dd class="font-semibold text-slate-800">{{ $waktu }}</dd>
                    </div>
                    <div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Kuota Gelombang</dt>
                            <dd class="font-semibold text-slate-800">{{ $terdaftar }} / {{ $kuota }} Peserta</dd>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-100 mt-2 overflow-hidden">
                            <div class="h-full rounded-full {{ $persenBar }}" style="width: {{ min(100, $persen) }}%"></div>
                        </div>
                    </div>
                    <div class="flex items-start justify-between">
                        <dt class="text-slate-500">Batas Akhir Registrasi</dt>
                        <dd class="text-right">
                            <span class="block font-semibold text-rose-600">{{ $fmt($skema->batas_daftar) }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $sisaText }}</span>
                        </dd>
                    </div>
                </dl>

                <button type="button" id="buka-peserta" aria-haspopup="dialog"
                        class="mt-5 flex items-center justify-between w-full px-4 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-medium">
                    Lihat Peserta Terdaftar ({{ $terdaftar }} Asesi) <x-icon name="chevron-right" class="w-4 h-4" />
                </button>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="clipboard" class="w-5 h-5 text-slate-400" /> Persyaratan Dokumen Asesi</h3>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($persyaratan as $p)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-5 h-5 rounded-md flex items-center justify-center text-[11px] shrink-0 {{ $p['wajib'] ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">✓</span>
                            <span class="text-slate-700">
                                {{ $p['nama'] }}
                                <span class="ml-1 text-[10px] font-semibold {{ $p['wajib'] ? 'text-rose-500' : 'text-slate-400' }}">{{ $p['wajib'] ? 'WAJIB' : 'OPSIONAL' }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 pt-4 border-t border-slate-100 text-xs font-medium text-slate-300 cursor-not-allowed" title="Fitur belum tersedia">Unduh Template Berkas Kelengkapan (ZIP)</p>
            </div>

            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="font-semibold text-slate-900">Validasi & Metadata LSP</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Kode Skema Nasional</dt>
                        <dd class="font-mono font-semibold text-slate-800 text-right">{{ $skema->kode_skema }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-500">Nomor Lisensi LSP</dt>
                        <dd class="font-semibold text-slate-800 text-right">{{ \App\Models\Pengaturan::ambil('nomor_lisensi', config('lsp.nomor_lisensi')) }}</dd>
                    </div>
                </dl>
                <div class="mt-4 pt-4 border-t border-slate-100 text-xs">
                    <p class="text-slate-400">Log Terakhir Diperbarui:</p>
                    <p class="text-slate-700 mt-0.5">{{ $logText }}</p>
                </div>
            </div>
        </aside>
    </div>

    {{-- Popup daftar peserta terdaftar --}}
    <dialog id="modal-peserta" aria-labelledby="modal-peserta-judul"
            class="m-auto w-[calc(100%-2rem)] max-w-3xl max-h-[88vh] overflow-hidden rounded-3xl bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50 backdrop:backdrop-blur-sm open:flex open:flex-col">

        <div class="flex items-start justify-between gap-4 px-6 sm:px-8 py-6 border-b border-slate-100 bg-gradient-to-br from-emerald-50 to-white">
            <div class="min-w-0">
                <p class="text-xs font-bold tracking-wide text-emerald-700 uppercase">Peserta Terdaftar</p>
                <h3 id="modal-peserta-judul" class="text-2xl font-bold text-slate-900 mt-1">{{ $skema->nama_skema }}</h3>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-3 text-sm text-slate-500">
                    <span class="px-2.5 py-1 rounded-md border border-slate-200 bg-white font-mono text-xs text-slate-700">{{ $skema->kode_skema }}</span>
                    <span>{{ $skema->tanggal_pelaksanaan?->copy()->locale('id')->translatedFormat('l, d F Y') ?? '-' }} • {{ $waktu }}</span>
                    @if ($skema->kategori)
                        <span>{{ $skema->kategori }}</span>
                    @endif
                </div>
            </div>
            <button type="button" data-tutup aria-label="Tutup" class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 shrink-0">
                <x-icon name="close" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto px-6 sm:px-8 py-6">
            @if ($peserta->isEmpty())
                <p class="text-sm text-slate-400 text-center py-10">Belum ada asesi yang mendaftar pada skema ini.</p>
            @else
                <div class="rounded-2xl border border-slate-100 overflow-x-auto">
                    <table class="w-full text-sm min-w-[520px]">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wide">
                            <tr>
                                <th class="text-left px-5 py-3.5 font-semibold w-14">No</th>
                                <th class="text-left px-3 py-3.5 font-semibold">Nama</th>
                                <th class="text-left px-3 py-3.5 font-semibold">NIS/NISN</th>
                                <th class="text-left px-5 py-3.5 font-semibold">Asal Sekolah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($peserta as $ps)
                                @php
                                    $namaPeserta = $ps->asesi->name;
                                    $profil = $ps->asesi->asesiProfile;
                                    $huruf = mb_strtoupper(collect(explode(' ', $namaPeserta))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));
                                @endphp
                                <tr>
                                    <td class="px-5 py-3.5 text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="px-3 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <span class="w-10 h-10 rounded-xl text-xs font-bold flex items-center justify-center shrink-0 {{ $warnaPeserta[$loop->index % count($warnaPeserta)] }}">{{ $huruf }}</span>
                                            <span class="font-semibold text-slate-800">{{ $namaPeserta }}</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 font-mono text-xs text-slate-500">{{ $profil?->nis_nisn ?: '-' }}</td>
                                    <td class="px-5 py-3.5 text-slate-600">{{ $profil?->asal_sekolah ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-between gap-3 px-6 sm:px-8 py-4 border-t border-slate-100 bg-slate-50/60">
            <p class="text-sm text-slate-500"><span class="font-bold text-slate-800">{{ $terdaftar }}</span> dari kuota <span class="font-bold text-slate-800">{{ $kuota }}</span> asesi terdaftar</p>
            <button type="button" data-tutup class="px-5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
        </div>
    </dialog>

    <script>
        document.documentElement.style.scrollBehavior = 'smooth';

        // ---------- Tab ----------
        const links = document.querySelectorAll('[data-tab]');
        const on = ['border-emerald-700', 'text-emerald-800', 'bg-emerald-50'];
        const off = ['border-transparent', 'text-slate-500'];

        function setActive(id) {
            links.forEach((l) => {
                const a = l.dataset.tab === id;
                on.forEach((c) => l.classList.toggle(c, a));
                off.forEach((c) => l.classList.toggle(c, !a));
            });
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((e) => { if (e.isIntersecting) setActive(e.target.id); });
        }, { rootMargin: '-20% 0px -60% 0px' });

        ['ringkasan', 'unit', 'asesor'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) observer.observe(el);
        });
        links.forEach((l) => l.addEventListener('click', () => setActive(l.dataset.tab)));
        setActive('ringkasan');

        
        (() => {
            const modal = document.getElementById('modal-peserta');
            const buka = document.getElementById('buka-peserta');
            if (!modal || !buka) return;

            const root = document.documentElement;

            buka.addEventListener('click', () => {
                modal.showModal();
                root.classList.add('overflow-hidden');   // cegah halaman di belakang ikut bergulir
            });
            modal.addEventListener('close', () => root.classList.remove('overflow-hidden'));
            modal.addEventListener('click', (e) => { if (e.target === modal) modal.close(); }); // klik area gelap
            modal.querySelectorAll('[data-tutup]').forEach((b) => b.addEventListener('click', () => modal.close()));
        })();
    </script>
</x-layouts.app>