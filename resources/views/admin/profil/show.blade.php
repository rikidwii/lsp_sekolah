<x-layouts.app :title="$title">
    @php
        $super = $user->tingkat_admin === 'super_admin';
        $level = $super ? 'Super Admin • Level 1' : 'Admin Staf • Level 2';
        $roleLabel = $super ? 'Super Administrator LSP' : 'Administrator Staf LSP';
        $kodeAdmin = 'LSP-ADM-'.str_pad($user->id, 6, '0', STR_PAD_LEFT);
        $inisial = mb_strtoupper(collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode(''));

        $inp = 'w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500';
        $lbl = 'block text-xs font-semibold text-slate-500 mb-1.5';

        $waktu = function ($d) {
            if (! $d) return '-';
            if ($d->isToday()) return 'Hari ini, '.$d->format('H:i').' WIB';
            if ($d->isYesterday()) return 'Kemarin, '.$d->format('H:i').' WIB';
            return $d->copy()->locale('id')->translatedFormat('d M Y, H:i').' WIB';
        };

        $titik = function ($aksi) {
            $kata = \Illuminate\Support\Str::lower(strtok($aksi, ' '));
            return match (true) {
                in_array($kata, ['menolak', 'menghapus', 'mereset'], true) => 'bg-rose-500',
                in_array($kata, ['meminta', 'mengubah'], true) => 'bg-amber-500',
                default => 'bg-emerald-500',
            };
        };

        $matriks = [
            ['icon' => 'book', 'judul' => 'Manajemen Skema & Unit Kompetensi', 'ket' => 'Membuat, mengubah, dan menghapus skema, unit kompetensi, serta penugasan asesor.', 'chips' => ['CREATE', 'EDIT', 'DELETE', 'VIEW'], 'aktif' => true],
            ['icon' => 'user-check', 'judul' => 'Verifikasi Pendaftaran Asesor', 'ket' => 'Pemeriksaan berkas dan keputusan akun asesor penguji.', 'chips' => ['APPROVE', 'REJECT', 'REVISI'], 'aktif' => true],
            ['icon' => 'users', 'judul' => 'Manajemen Pengguna', 'ket' => 'Status akun, reset sandi, dan penghapusan akun.', 'chips' => ['AKTIFKAN', 'RESET SANDI', 'DELETE'], 'aktif' => true],
            ['icon' => 'calendar', 'judul' => 'Jadwal Asesmen & Penugasan', 'ket' => 'Plotting tempat uji, penugasan asesor, dan kuota peserta.', 'chips' => ['SEGERA HADIR'], 'aktif' => false],
            ['icon' => 'certificate', 'judul' => 'Penerbitan & Blangko BNSP', 'ket' => 'Penerbitan sertifikat dan pencetakan blangko resmi.', 'chips' => ['SEGERA HADIR'], 'aktif' => false],
        ];
    @endphp

    @if (session('success'))
        <div class="mb-4 px-4 py-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Breadcrumb --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <p class="text-sm text-slate-500">
            LSP Portal <span class="mx-1 text-slate-300">›</span> Akun & Keamanan <span class="mx-1 text-slate-300">›</span>
            <span class="text-emerald-700 font-medium">Profil Administrator</span>
        </p>
        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-medium">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> {{ $super ? 'Super Admin Aktif' : 'Admin Staf Aktif' }}
        </span>
    </div>

    {{-- Hero --}}
    <div class="rounded-2xl bg-gradient-to-r from-emerald-900 to-emerald-700 text-white p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 mb-6">
        <div>
            <div class="flex flex-wrap items-center gap-3 text-[11px]">
                <span class="px-2.5 py-1 rounded-md bg-white/15 font-semibold uppercase tracking-wide">{{ $level }}</span>
                <span class="font-mono text-emerald-100/80">ID: {{ $kodeAdmin }}</span>
            </div>
            <h2 class="text-3xl font-bold mt-3">Profil Administrator</h2>
            <p class="text-sm text-emerald-100/80 mt-2 max-w-xl">Kelola data identitas personal, hak akses administratif, kredensial otentikasi, dan rekam audit aktivitas sistem.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('placeholder', ['title' => 'Log Aktivitas Lengkap']) }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-medium">Log Aktivitas Lengkap</a>
            <button type="submit" form="form-biodata" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-300 hover:bg-emerald-200 text-emerald-950 text-sm font-semibold">
                <x-icon name="check" class="w-4 h-4" /> Simpan Perubahan Profil
            </button>
        </div>
    </div>

    <div class="grid xl:grid-cols-3 gap-6 items-start">
        {{-- ============ Kolom kiri ============ --}}
        <div class="space-y-6 min-w-0">
            {{-- Foto --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6 text-center">
                @if ($user->foto_profil)
                    <img src="{{ asset('storage/'.$user->foto_profil) }}" alt="Foto profil" class="w-32 h-32 rounded-2xl object-cover mx-auto">
                @else
                    <span class="w-32 h-32 rounded-2xl bg-emerald-800 text-white text-4xl font-bold flex items-center justify-center mx-auto">{{ $inisial }}</span>
                @endif

                <h3 class="text-xl font-bold text-slate-900 mt-4">{{ $user->name }}</h3>
                <span class="inline-flex mt-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $roleLabel }}</span>
                <p class="text-xs text-slate-500 mt-3">NIP. {{ $user->nip ?: '-' }}</p>
                <p class="text-xs text-emerald-700 mt-1 flex items-center justify-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Akses Penuh (Full Privileges)</p>

                <div class="flex items-center gap-2 mt-5">
                    <form method="POST" action="{{ route('admin.profil.foto') }}" enctype="multipart/form-data" class="flex-1">
                        @csrf
                        <label class="flex items-center justify-center w-full px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-medium cursor-pointer">
                            Unggah Baru
                            <input type="file" name="foto" accept="image/png,image/jpeg" class="sr-only" onchange="this.form.submit()">
                        </label>
                    </form>

                    <form method="POST" action="{{ route('admin.profil.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" @disabled(! $user->foto_profil)
                                class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-sm font-medium hover:bg-rose-50 hover:text-rose-600 disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-slate-100 disabled:hover:text-slate-600">Hapus</button>
                    </form>
                </div>

                @if ($errors->foto->any())
                    <p class="text-rose-500 text-xs mt-3">{{ $errors->foto->first('foto') }}</p>
                @endif
                <p class="text-[11px] text-slate-400 mt-3">JPG atau PNG maks. 2MB (disarankan rasio 1:1, latar belakang formal)</p>

                <div class="grid grid-cols-3 gap-2 mt-6 pt-5 border-t border-slate-100">
                    <div class="rounded-xl bg-slate-50 py-3">
                        <p class="text-lg font-bold text-emerald-800">{{ number_format($stats['aksi'], 0, ',', '.') }}</p>
                        <p class="text-[10px] font-semibold text-slate-400 uppercase mt-0.5">Aksi Sistem</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 py-3">
                        <p class="text-lg font-bold text-emerald-800">{{ $stats['skema'] }}</p>
                        <p class="text-[10px] font-semibold text-slate-400 uppercase mt-0.5">Skema Aktif</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 py-3">
                        <p class="text-lg font-bold text-emerald-800">{{ $stats['hari'] }}</p>
                        <p class="text-[10px] font-semibold text-slate-400 uppercase mt-0.5">Hari Bergabung</p>
                    </div>
                </div>
            </div>

            {{-- Kredensial --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <h3 class="font-semibold text-slate-900">Kredensial & Sandi</h3>
                <p class="text-xs text-slate-400 mt-1">Perbarui otentikasi login admin</p>

                <form method="POST" action="{{ route('admin.profil.sandi') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    @foreach ([
                        ['sandi_lama', 'Kata Sandi Saat Ini', 'current-password'],
                        ['sandi_baru', 'Kata Sandi Baru', 'new-password'],
                        ['sandi_baru_confirmation', 'Ulangi Kata Sandi Baru', 'new-password'],
                    ] as [$nama, $label, $auto])
                        <div>
                            <label class="{{ $lbl }}">{{ $label }}</label>
                            <div class="relative">
                                <input type="password" name="{{ $nama }}" id="{{ $nama }}" autocomplete="{{ $auto }}" class="{{ $inp }} pr-11">
                                <button type="button" data-toggle-sandi="{{ $nama }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" aria-label="Tampilkan sandi">
                                    <span data-ikon="tampil"><x-icon name="eye" /></span>
                                    <span data-ikon="sembunyi" class="hidden"><x-icon name="eye-off" /></span>
                                </button>
                            </div>
                            @if ($nama === 'sandi_baru')
                                <div class="mt-2">
                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div id="meter-bar" class="h-full w-0 rounded-full bg-slate-300 transition-all"></div></div>
                                    <p class="flex justify-between text-[11px] mt-1"><span class="text-slate-400">Kekuatan Sandi</span><span id="meter-text" class="font-semibold text-slate-400">Belum diisi</span></p>
                                </div>
                            @endif
                            @error($nama, 'sandi') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endforeach

                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                        <x-icon name="key" class="w-4 h-4" /> Perbarui Kata Sandi
                    </button>
                </form>

                <div class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-800">Autentikasi 2-Faktor</p>
                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-200 text-slate-500">Belum tersedia</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-2">Perlindungan tambahan lewat aplikasi autentikator akan tersedia pada pembaruan berikutnya.</p>
                    <button type="button" disabled class="mt-3 w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-300 cursor-not-allowed">Kelola Perangkat 2FA</button>
                </div>
            </div>
        </div>

        {{-- ============ Kolom kanan ============ --}}
        <div class="xl:col-span-2 space-y-6 min-w-0">
            {{-- Biodata --}}
            <form id="form-biodata" method="POST" action="{{ route('admin.profil.update') }}" class="bg-white border border-slate-100 rounded-2xl p-6">
                @csrf
                @method('PATCH')

                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900 text-lg">Informasi Pribadi & Pegawai</h3>
                        <p class="text-xs text-slate-400 mt-1">Data legalitas sesuai SK LSP-P1 dan induk sekolah</p>
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <div>
                        <label class="{{ $lbl }}">Nama Lengkap beserta Gelar Akademik *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="{{ $inp }}">
                        @error('name') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $lbl }}">NIP Pegawai / ASN</label>
                            <input type="text" name="nip" value="{{ old('nip', $user->nip) }}" class="{{ $inp }} font-mono">
                            @error('nip') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Nomor Induk Kependudukan (NIK)</label>
                            <input type="text" name="nik" inputmode="numeric" maxlength="16" value="{{ old('nik', $user->nik) }}" class="{{ $inp }} font-mono">
                            @error('nik') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="{{ $lbl }} flex items-center justify-between">
                                <span>Email Resmi Kedinasan *</span>
                                @if ($user->email_verified_at)
                                    <span class="text-[11px] font-medium text-emerald-600">✓ Terverifikasi</span>
                                @else
                                    <span class="text-[11px] font-medium text-amber-600">Belum terverifikasi</span>
                                @endif
                            </label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="{{ $inp }}">
                            @error('email') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Nomor Handphone / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="{{ $inp }} font-mono">
                            @error('phone') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Jabatan Struktural di Organisasi LSP</label>
                        <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="{{ $inp }}">
                        @error('jabatan') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Unit Kerja / Sekolah Induk Penugasan</label>
                        <input type="text" name="unit_kerja" value="{{ old('unit_kerja', $user->unit_kerja) }}" class="{{ $inp }}">
                        @error('unit_kerja') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Alamat Domisili Tetap</label>
                        <textarea name="address" rows="3" class="{{ $inp }}">{{ old('address', $user->address) }}</textarea>
                        @error('address') <p class="text-rose-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 mt-6">
                    <a href="{{ route('admin.profil') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-sm font-medium hover:bg-slate-200">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-sm font-semibold">Simpan Biodata</button>
                </div>
            </form>

            {{-- Matriks peran --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-900 text-lg">Matriks Peran & Hak Akses</h3>
                        <p class="text-xs text-slate-400 mt-1">Kewenangan operasional pada portal LSP-P1</p>
                    </div>
                    <span class="px-3 py-1.5 rounded-lg bg-emerald-800 text-white text-xs font-medium">{{ $super ? 'Tier 1 • Super Admin' : 'Tier 2 • Admin Staf' }}</span>
                </div>

                <div class="grid md:grid-cols-2 gap-3 mt-5">
                    @foreach ($matriks as $m)
                        <div class="rounded-2xl border p-4 {{ $m['aktif'] ? 'border-slate-100 bg-slate-50/60' : 'border-dashed border-slate-200 bg-white opacity-70' }}">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $m['aktif'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}"><x-icon :name="$m['icon']" /></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800">{{ $m['judul'] }}</p>
                                    <p class="text-xs text-slate-500 mt-1">{{ $m['ket'] }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-3">
                                @foreach ($m['chips'] as $chip)
                                    <span class="px-2 py-1 rounded-md text-[10px] font-semibold {{ $m['aktif'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">{{ $chip }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="text-xs text-slate-400 mt-4">Saat ini seluruh akun administrator memiliki akses yang sama. Pembedaan hak akses Super Admin dan Admin Staf belum diterapkan.</p>
            </div>

            {{-- Audit log --}}
            <div class="bg-white border border-slate-100 rounded-2xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900 text-lg">Riwayat Aktivitas & Audit Log Terkini</h3>
                        <p class="text-xs text-slate-400 mt-1">Catatan waktu dan aksi administrator tersimpan otomatis</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-500 text-[11px] font-mono">Session IP: {{ request()->ip() }}</span>
                </div>

                @forelse ($logs as $log)
                    <div class="flex gap-4 mt-5">
                        <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $titik($log->aksi) }}"></span>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-start justify-between gap-1">
                                <p class="text-sm font-semibold text-slate-800">{{ $log->aksi }}</p>
                                <p class="text-[11px] font-mono text-slate-400">{{ $waktu($log->created_at) }}</p>
                            </div>
                            @if ($log->deskripsi)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $log->deskripsi }}</p>
                            @endif
                            <p class="text-[11px] text-slate-400 mt-0.5">Oleh {{ $log->user?->name ?? 'akun terhapus' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="mt-5 text-sm text-slate-400 text-center py-6">Belum ada aktivitas yang tercatat. Aksi seperti menambah skema atau memverifikasi asesor akan muncul di sini.</p>
                @endforelse

                <a href="{{ route('placeholder', ['title' => 'Riwayat Log Audit Sistem']) }}" class="inline-block mt-6 text-sm font-medium text-emerald-700 hover:text-emerald-900">Lihat Seluruh Riwayat Log Audit Sistem →</a>
            </div>
        </div>
    </div>

    <script>
        // Tampilkan / sembunyikan sandi
        document.querySelectorAll('[data-toggle-sandi]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.toggleSandi);
                const tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                btn.querySelector('[data-ikon="tampil"]').classList.toggle('hidden', tampil);
                btn.querySelector('[data-ikon="sembunyi"]').classList.toggle('hidden', !tampil);
            });
        });

        // Indikator kekuatan sandi (hanya tampilan; aturan sebenarnya divalidasi server)
        const sandiBaru = document.getElementById('sandi_baru');
        const bar = document.getElementById('meter-bar');
        const teks = document.getElementById('meter-text');
        const label = ['Belum diisi', 'Sangat Lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];
        const warna = ['bg-slate-300', 'bg-rose-500', 'bg-orange-500', 'bg-amber-500', 'bg-emerald-500', 'bg-emerald-600'];

        sandiBaru?.addEventListener('input', () => {
            const v = sandiBaru.value;
            let s = 0;
            if (v.length >= 8) s++;
            if (v.length >= 12) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v)) s++;
            if (!v) s = 0;

            bar.style.width = (s * 20) + '%';
            bar.className = 'h-full rounded-full transition-all ' + warna[s];
            teks.textContent = label[s];
        });
    </script>
</x-layouts.app>