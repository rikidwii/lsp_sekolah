<x-layouts.app :title="$title">
    @php
        $u = $profile->user;
        $status = $profile->status_verifikasi;
        $statusStyle = [
            'menunggu' => 'bg-amber-50 text-amber-700',
            'perlu_revisi' => 'bg-indigo-50 text-indigo-700',
            'disetujui' => 'bg-emerald-50 text-emerald-700',
            'ditolak' => 'bg-rose-50 text-rose-700',
        ];
        $bannerStyle = [
            'perlu_revisi' => 'bg-indigo-50 text-indigo-800',
            'disetujui' => 'bg-emerald-50 text-emerald-800',
            'ditolak' => 'bg-rose-50 text-rose-800',
        ];
        $fmt = fn ($d) => $d ? $d->copy()->locale('id')->translatedFormat('d M Y, H:i').' WIB' : '-';
        $kompetensi = $profile->kompetensi->first();
        $inisial = mb_strtoupper(collect(explode(' ', $u->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));
        $checklist = old('checklist', []);
    @endphp

    {{-- Breadcrumb --}}
    <p class="text-sm text-slate-500 mb-4">
        <a href="{{ route('admin.verifikasi.index') }}" class="hover:text-emerald-700">← Kembali ke Verifikasi Pendaftaran</a>
        <span class="mx-1 text-slate-300">/</span>
        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium">{{ $u->name }}</span>
    </p>

    {{-- Judul --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-3 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-2xl font-bold text-slate-900">Verifikasi Akun Asesor</h2>
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-medium {{ $statusStyle[$status] ?? 'bg-slate-100 text-slate-600' }}">{{ $profile->status_label }}</span>
            </div>
            <p class="inline-block mt-2 px-2 py-1 rounded bg-slate-100 text-slate-600 text-xs font-mono">Detail Calon Asesor: {{ $u->name }}</p>
            <p class="text-sm text-slate-500 mt-2">Validasi berkas portofolio, kredensial lisensi BNSP, dan otorisasi hak akses penguji.</p>
        </div>
        @if (in_array($status, ['menunggu', 'perlu_revisi'], true))
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-50 text-amber-700 text-xs font-medium"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Perlu Verifikasi Admin LSP</span>
        @endif
    </div>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid xl:grid-cols-3 gap-6 items-start">
        {{-- Kolom kiri --}}
        <div class="xl:col-span-2 space-y-6 min-w-0">
            {{-- Profil --}}
            <div class="bg-white border border-slate-100 border-t-4 border-t-emerald-500 rounded-2xl p-6">
                <div class="flex items-start gap-4">
                    <span class="w-16 h-16 rounded-2xl bg-emerald-800 text-white text-xl font-bold flex items-center justify-center shrink-0">{{ $inisial }}</span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xl font-bold text-slate-900">{{ $u->name }}</h3>
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $status === 'disetujui' ? 'Asesor Aktif' : 'Calon Asesor' }}</span>
                        </div>
                        <p class="text-sm text-emerald-700 mt-1">Bidang: {{ $kompetensi?->nama_kompetensi ?? '-' }}</p>
                        <p class="text-xs font-mono text-slate-400 mt-1">Status Registrasi: Pendaftaran Mandiri Form Asesor</p>
                    </div>
                </div>

                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-5 mt-6 pt-6 border-t border-slate-100 text-sm">
                    <div><dt class="text-xs text-slate-400">Nama Lengkap & Gelar</dt><dd class="font-medium text-slate-800 mt-1">{{ $u->name }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Alamat Email</dt><dd class="font-medium text-slate-800 mt-1 break-all">{{ $u->email }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Nomor HP / WhatsApp</dt><dd class="font-mono font-medium text-slate-800 mt-1">{{ $u->phone ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Instansi / Institusi Asal</dt><dd class="font-medium text-slate-800 mt-1">{{ $profile->instansi_asal ?: '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Bidang Kompetensi Terpilih</dt><dd class="font-medium text-slate-800 mt-1">{{ $kompetensi?->nama_kompetensi ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Keamanan Sandi Akun</dt><dd class="font-medium text-slate-800 mt-1">•••••••••••• <span class="text-xs text-emerald-600">(Terenkripsi)</span></dd></div>
                </dl>
            </div>

            {{-- Kredensial --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="font-semibold text-slate-900 uppercase tracking-wide text-sm">Nomor Registrasi & Kredensial BNSP</h3>

                <div class="grid sm:grid-cols-3 gap-3 mt-4">
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/50 p-4">
                        <p class="text-xs text-emerald-700">Nomor Registrasi BNSP (Form)</p>
                        <p class="font-mono text-sm font-bold text-slate-900 mt-2 break-all">{{ $profile->no_registrasi_bnsp ?: '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="text-xs text-slate-400">Bidang Asesmen Terpilih</p>
                        <p class="text-sm font-semibold text-slate-900 mt-2">{{ $kompetensi?->nama_kompetensi ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <p class="text-xs text-slate-400">Tanggal Pendaftaran</p>
                        <p class="text-sm font-semibold text-slate-900 mt-2">{{ $fmt($profile->created_at) }}</p>
                    </div>
                </div>

                <p class="text-sm font-medium text-slate-700 mt-5">Skema Penugasan Asesmen:</p>
                <div class="flex flex-wrap gap-2 mt-2">
                    @forelse ($skema as $s)
                        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-sky-50 text-sky-700 text-sm">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span> {{ $s->nama_skema }} <span class="font-mono text-[11px] text-sky-500">{{ $s->kode_skema }}</span>
                        </span>
                    @empty
                        <p class="text-sm text-slate-400">Belum ditugaskan ke skema mana pun. Penugasan dilakukan setelah akun disetujui, lewat menu Skema Sertifikasi.</p>
                    @endforelse
                </div>
            </div>

            {{-- Berkas --}}
            <div id="berkas" class="scroll-mt-20 bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold text-slate-900 uppercase tracking-wide text-sm">Berkas Unggahan Form Registrasi Asesor</h3>
                    <span class="text-xs text-slate-400">Unggahan Berkas Asesor (Maks. 5MB)</span>
                </div>

                @forelse ($berkas as $b)
                    <div class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/40 p-4">
                        <span class="w-11 h-11 rounded-xl bg-rose-50 text-rose-500 text-[11px] font-bold flex items-center justify-center shrink-0">{{ strtoupper($b['ext']) }}</span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-800">{{ $b['judul'] }}</p>
                            <p class="text-xs font-mono text-slate-500 truncate">{{ $b['nama'] }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                @if ($b['ada']) {{ $b['ukuran'] }} · Berkas tersimpan @else Berkas tidak ditemukan di penyimpanan @endif
                            </p>
                        </div>
                        @if ($b['ada'])
                            <a href="{{ $b['url'] }}" target="_blank" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat Dokumen</a>
                        @endif
                    </div>
                @empty
                    <p class="mt-4 text-sm text-slate-400 bg-amber-50 rounded-xl px-4 py-3">Calon asesor belum mengunggah berkas apa pun.</p>
                @endforelse

                @php $pratinjau = $berkas->first(fn ($b) => $b['ada']); @endphp
                @if ($pratinjau)
                    <div class="mt-5 rounded-2xl border border-slate-100 bg-slate-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-sm">
                            <p class="font-medium text-slate-700 flex items-center gap-2"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Pratinjau Unggahan: <span class="font-mono text-xs">{{ $pratinjau['nama'] }}</span></p>
                            <a href="{{ $pratinjau['url'] }}" download class="text-xs font-medium text-emerald-700 hover:text-emerald-900">Unduh Salinan Asli (.{{ $pratinjau['ext'] }})</a>
                        </div>
                        @if ($pratinjau['image'])
                            <img src="{{ $pratinjau['url'] }}" alt="Pratinjau sertifikat asesor" class="max-h-[28rem] w-auto mx-auto rounded-lg border border-slate-200 bg-white">
                        @elseif ($pratinjau['ext'] === 'pdf')
                            <iframe src="{{ $pratinjau['url'] }}" title="Pratinjau sertifikat asesor" class="w-full h-[28rem] rounded-lg border border-slate-200 bg-white"></iframe>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Kolom kanan --}}
        <aside class="space-y-6 min-w-0">
            {{-- Keputusan --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="font-semibold text-slate-900 uppercase tracking-wide text-sm">Keputusan & Otorisasi Asesor</h3>
                <p class="text-xs text-slate-400 mt-1">Verifikasi tunggal oleh Administrator LSP</p>

                @if (isset($bannerStyle[$status]))
                    <div class="mt-4 rounded-xl px-4 py-3 text-sm {{ $bannerStyle[$status] }}">
                        <p>Status saat ini: <span class="font-semibold">{{ $profile->status_label }}</span></p>
                        @if ($profile->diverifikasi_pada)
                            <p class="text-xs mt-1 opacity-80">Oleh {{ $profile->pemverifikasi?->name ?? 'admin' }} · {{ $fmt($profile->diverifikasi_pada) }}</p>
                        @endif
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-4 px-4 py-3 rounded-lg bg-rose-50 text-rose-600 text-sm">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.verifikasi.approve', $profile) }}" class="mt-5">
                    @csrf
                    @method('PATCH')

                    <p class="text-sm font-medium text-slate-700 mb-2">Checklist Standar Verifikasi Pendaftaran:</p>
                    <div class="space-y-2">
                        @foreach ([
                            'registrasi' => ['Data Registrasi Sesuai Form Asesor', 'Nama, email, No HP, dan asal instansi telah valid.'],
                            'lisensi' => ['Lisensi resmi aktif di database BNSP', 'REG. '.($profile->no_registrasi_bnsp ?: '-').' sudah diperiksa pada sistem BNSP Pusat.'],
                            'sertifikat' => ['Sertifikat Asesor Terunggah Memenuhi Syarat', 'File sertifikat terbaca jelas dan otentik.'],
                        ] as $key => [$judul, $ket])
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 cursor-pointer has-[:checked]:border-emerald-200 has-[:checked]:bg-emerald-50/50">
                                <input type="checkbox" name="checklist[]" value="{{ $key }}" class="mt-0.5 rounded border-slate-300 text-emerald-700" @checked(in_array($key, $checklist, true))>
                                <span>
                                    <span class="block text-sm font-medium text-slate-800">{{ $judul }}</span>
                                    <span class="block text-[11px] text-slate-400 mt-0.5">{{ $ket }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <label for="catatan" class="block text-sm font-medium text-slate-700 mt-5 mb-1.5">Catatan Verifikator untuk Calon Asesor:</label>
                    <textarea id="catatan" name="catatan" rows="4" placeholder="Wajib diisi bila menolak atau meminta revisi."
                              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">{{ old('catatan', $profile->catatan_verifikasi) }}</textarea>

                    <button type="submit" formaction="{{ route('admin.verifikasi.revisi', $profile) }}"
                            class="mt-3 w-full px-4 py-2.5 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 text-sm font-medium hover:bg-indigo-100">
                        Minta Revisi Berkas
                    </button>

                    <div class="grid grid-cols-2 gap-3 mt-3">
                        <button type="submit" formaction="{{ route('admin.verifikasi.reject', $profile) }}"
                                onclick="return confirm('Tolak pendaftaran asesor ini?')"
                                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border border-rose-200 bg-rose-50 text-rose-600 text-sm font-semibold hover:bg-rose-100">
                            <x-icon name="close" /> Tolak
                        </button>
                        <button type="submit"
                                onclick="return confirm('Setujui dan terbitkan akun asesor ini?')"
                                class="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">
                            <x-icon name="check" /> Setujui & Terbitkan Akun
                        </button>
                    </div>
                </form>
            </div>

            {{-- Riwayat --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900 uppercase tracking-wide text-sm">Riwayat Audit & Verifikator</h3>
                    <span class="text-[10px] font-mono text-slate-400">Log Sistem Otomatis</span>
                </div>

                <ol class="mt-5 space-y-5">
                    <li class="flex gap-3">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-slate-400 shrink-0"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800">Pendaftaran Mandiri oleh Calon Asesor</p>
                            <p class="text-xs text-slate-400">{{ $berkas->count() }} dokumen portofolio berhasil diunggah.</p>
                            <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $fmt($profile->created_at) }}</p>
                        </div>
                    </li>

                    @if ($profile->diverifikasi_pada)
                        <li class="flex gap-3">
                            <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $status === 'disetujui' ? 'bg-emerald-500' : ($status === 'ditolak' ? 'bg-rose-500' : 'bg-indigo-500') }}"></span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800">Keputusan: {{ $profile->status_label }}</p>
                                <p class="text-xs text-slate-400">Oleh {{ $profile->pemverifikasi?->name ?? 'admin' }}</p>
                                @if ($profile->catatan_verifikasi)
                                    <p class="text-xs text-slate-500 mt-1 italic">"{{ $profile->catatan_verifikasi }}"</p>
                                @endif
                                <p class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $fmt($profile->diverifikasi_pada) }}</p>
                            </div>
                        </li>
                    @else
                        <li class="flex gap-3">
                            <span class="mt-1.5 w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0"></span>
                            <div>
                                <p class="text-sm font-medium text-slate-800">Menunggu peninjauan</p>
                                <p class="text-xs text-slate-400">Belum ada keputusan dari Administrator LSP.</p>
                            </div>
                        </li>
                    @endif
                </ol>

                <div class="mt-6 pt-5 border-t border-slate-100 flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-emerald-800 text-white text-xs font-semibold flex items-center justify-center shrink-0">{{ $inisial }}</span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-slate-800 truncate">{{ $u->name }}</p>
                        <p class="text-[11px] text-slate-400">Kontak calon asesor</p>
                    </div>
                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="px-3 py-2 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">Hubungi WA</a>
                    @endif
                </div>
            </div>
        </aside>
    </div>
</x-layouts.app>