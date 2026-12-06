{{-- resources/views/asesor/profil/index.blade.php --}}
@php
    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'sync'     => '<path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>',
        'save'     => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'award'    => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'history'  => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
        'trash'    => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
    ];

    $inisial = collect(preg_split('/\s+/', trim($user->name ?? 'AS')))
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->join('');

    $verifStatus = $profile->status_verifikasi ?? 'menunggu';
    $verifBadge = match ($verifStatus) {
        'disetujui' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'Terverifikasi BNSP RI'],
        'ditolak'   => ['bg-rose-50 text-rose-700 border-rose-200', 'Verifikasi Ditolak'],
        default     => ['bg-amber-50 text-amber-800 border-amber-200', 'Menunggu Verifikasi'],
    };
@endphp

<x-layouts.app :title="$title ?? 'Profil Asesor'">
<div id="profil-asesor-page" class="max-w-[1160px] space-y-6">

    {{-- Notifikasi Sukses / Error --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-700">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
        <span>Portal Asesor</span>
        <span>›</span>
        <span class="font-semibold text-[#0b5a49]">Profil Asesor</span>
    </nav>

    {{-- Header + Tombol Aksi Utama --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Profil Asesor</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold {{ $verifBadge[0] }}">
                    <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['shield'] !!}</svg>
                    {{ $verifBadge[1] }}
                </span>
            </div>
            <p class="mt-1 text-sm text-slate-500">
                Kelola informasi pribadi, lisensi keprofesian, kompetensi teknis, dan riwayat penugasan asesmen Anda.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('asesor.profil.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 transition-colors">
                Batal
            </a>

            <form method="POST" action="{{ route('asesor.profil.sync') }}">
                @csrf
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/70 px-4 py-2.5 text-xs sm:text-sm font-semibold text-[#0b5a49] transition-colors cursor-pointer">
                    <svg class="w-4 h-4" {!! $a !!}>{!! $ic['sync'] !!}</svg>
                    Sinkronisasi BNSP
                </button>
            </form>

            <button type="submit" form="form-profil-asesor"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0b5a49] hover:bg-[#074237] px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer">
                <svg class="w-4 h-4" {!! $a !!}>{!! $ic['save'] !!}</svg>
                Simpan Perubahan
            </button>
        </div>
    </div>

    {{-- Grid Utama: Kiri (Kartu Profil & Keamanan) + Kanan (Biodata, Sertifikat & Aktivitas) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Kolom Kiri (4 kolom) --}}
        <div class="lg:col-span-4 space-y-6">

            {{-- Kartu Identitas & Statistik --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs text-center">
                <div class="relative mx-auto w-24 h-24">
                    @if ($user->foto_profil)
                        <img id="preview-foto-asesor" src="{{ asset('storage/' . $user->foto_profil) }}" alt="{{ $user->name }}"
                             class="w-24 h-24 rounded-full object-cover ring-4 ring-emerald-50 border border-slate-200">
                    @else
                        <div id="avatar-inisial-asesor"
                             class="w-24 h-24 rounded-full bg-emerald-100 text-[#0b5a49] font-extrabold text-2xl grid place-items-center ring-4 ring-emerald-50 border border-emerald-200">
                            {{ $inisial ?: 'AS' }}
                        </div>
                        <img id="preview-foto-asesor" src="" alt="{{ $user->name }}"
                             class="hidden w-24 h-24 rounded-full object-cover ring-4 ring-emerald-50 border border-slate-200">
                    @endif
                    <span title="Status Aktif"
                          class="w-6 h-6 rounded-full bg-[#0b5a49] text-white border-2 border-white grid place-items-center absolute bottom-0.5 right-0.5">
                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['save'] !!}</svg>
                    </span>
                </div>

                <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $user->name }}</h2>
                <p class="text-xs font-semibold text-[#0b5a49] mt-0.5">Asesor Kompetensi BNSP</p>
                <p class="text-xs text-slate-400 mt-1">{{ $profile->instansi_asal ?: 'Lembaga Sertifikasi Profesi Sekolah' }}</p>

                {{-- Kotak Nomor Registrasi --}}
                <div class="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70 px-4 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">No. Registrasi Asesor</p>
                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">
                        {{ $profile->no_registrasi_bnsp ?: 'Belum Diisi' }}
                    </p>
                    <p class="mt-0.5 text-[11px] font-semibold text-[#0b5a49]">
                        Status: {{ ucfirst($verifStatus) }}
                    </p>
                </div>

                {{-- Tombol Unggah & Hapus Foto --}}
                <div class="mt-4 flex items-center justify-center gap-2">
                    <label for="input-foto-asesor"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/70 px-3.5 py-2 text-xs font-semibold text-[#0b5a49] cursor-pointer transition-colors">
                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['upload'] !!}</svg>
                        Unggah Foto
                    </label>

                    @if ($user->foto_profil)
                        <button type="submit" form="form-hapus-foto"
                                class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:text-rose-600 px-3 py-2 text-xs font-semibold text-slate-600 transition-colors cursor-pointer">
                            Hapus
                        </button>
                    @endif
                </div>
                <p class="mt-2 text-[11px] text-slate-400">Format JPG, PNG, WEBP max 2MB. Disarankan formal.</p>

                {{-- 3 Mini Statistik --}}
                <div class="mt-5 pt-5 border-t border-slate-100 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50/80 p-2.5">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Asesi Diuji</p>
                        <p class="mt-1 text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['asesi_diuji'] }}</p>
                        <p class="text-[10px] text-slate-400">Total berkas</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50/60 p-2.5">
                        <p class="text-[10px] font-bold uppercase text-[#0b5a49]">Kelulusan</p>
                        <p class="mt-1 text-base font-extrabold text-[#0b5a49] tabular-nums">{{ $stats['kelulusan'] }}%</p>
                        <p class="text-[10px] text-slate-400">Kompeten</p>
                    </div>
                    <div class="rounded-xl bg-slate-50/80 p-2.5">
                        <p class="text-[10px] font-bold uppercase text-slate-400">Jam Uji</p>
                        <p class="mt-1 text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['jam_uji'] }}</p>
                        <p class="text-[10px] text-slate-400">Jam terbang</p>
                    </div>
                </div>
            </div>

            {{-- Kartu Keamanan Akun --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
                <div class="flex items-center gap-3 mb-4">
                    <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 grid place-items-center shrink-0">
                        <svg class="w-4 h-4" {!! $a !!}>{!! $ic['lock'] !!}</svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Keamanan Akun</h3>
                        <p class="text-xs text-slate-400">Kelola kredensial &amp; kata sandi portal</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('asesor.profil.password') }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Password Saat Ini
                        </label>
                        <div class="relative">
                            <input id="pw-current" type="password" name="current_password" required
                                   placeholder="••••••••••••"
                                   class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 pr-9 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                            <button type="button" data-toggle-pw="pw-current"
                                    class="text-slate-400 hover:text-slate-600 absolute right-3 top-1/2 -translate-y-1/2 cursor-pointer">
                                <svg class="w-4 h-4" {!! $a !!}>{!! $ic['eye'] !!}</svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Password Baru
                        </label>
                        <input type="password" name="password" required
                               placeholder="Minimal 8 karakter kombinasi"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Konfirmasi Password Baru
                        </label>
                        <input type="password" name="password_confirmation" required
                               placeholder="Ulangi password baru"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <button type="submit"
                            class="w-full rounded-xl border border-[#0b5a49] bg-white hover:bg-emerald-50 py-2.5 text-xs sm:text-sm font-semibold text-[#0b5a49] transition-colors cursor-pointer">
                        Perbarui Password
                    </button>
                </form>

                <div class="mt-4 rounded-xl border border-emerald-200/80 bg-emerald-50/60 p-3.5 flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#0b5a49] text-white grid place-items-center shrink-0 mt-0.5">
                        <svg class="w-3 h-3" {!! $a !!}>{!! $ic['save'] !!}</svg>
                    </span>
                    <p class="text-[11px] leading-relaxed text-emerald-900">
                        <strong class="font-semibold">Keamanan Akun Asesor:</strong> Pastikan kata sandi diperbarui secara berkala dan tidak dibagikan kepada pihak lain.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan (8 kolom) --}}
        <div class="lg:col-span-8 space-y-6">

            {{-- Form Informasi Pribadi & Instansi --}}
            <form id="form-profil-asesor" method="POST" action="{{ route('asesor.profil.update') }}" enctype="multipart/form-data"
                  class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-5">
                @csrf
                @method('PUT')

                <input id="input-foto-asesor" type="file" name="foto_profil" accept="image/jpeg,image/png,image/webp" class="hidden">

                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-[#0b5a49] grid place-items-center shrink-0">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['user'] !!}</svg>
                        </span>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Informasi Pribadi &amp; Instansi</h3>
                            <p class="text-xs text-slate-400">Data identitas resmi asesor dan lembaga asal</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['edit'] !!}</svg> Mode Edit
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Nama Lengkap
                        </label>
                        <input type="text" name="nama_lengkap"
                               value="{{ old('nama_lengkap', $namaTanpaGelar) }}" required
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm font-medium text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Gelar Akademik / Profesi
                        </label>
                        <input type="text" name="gelar"
                               value="{{ old('gelar', $profile->gelar) }}"
                               placeholder="Contoh: M.Kom / S.Kom"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            No. Registrasi BNSP
                        </label>
                        <input type="text" name="no_registrasi_bnsp"
                               value="{{ old('no_registrasi_bnsp', $profile->no_registrasi_bnsp) }}"
                               placeholder="Contoh: MET.000.002819.2026"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm font-mono text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Email Resmi
                        </label>
                        <input type="email" name="email"
                               value="{{ old('email', $user->email) }}" required
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Nomor WhatsApp / HP
                        </label>
                        <input type="text" name="no_hp"
                               value="{{ old('no_hp', $user->no_hp ?? '') }}"
                               placeholder="08xxxxxxxxxx"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Jabatan / Peran
                        </label>
                        <input type="text" name="jabatan"
                               value="{{ old('jabatan', $extraMeta['jabatan'] ?? '') }}"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Instansi / Lembaga Asal
                        </label>
                        <input type="text" name="instansi_asal"
                               value="{{ old('instansi_asal', $profile->instansi_asal) }}"
                               placeholder="Contoh: SMKN 1 Purwosari / LSP Sekolah"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Alamat Domisili Lengkap
                        </label>
                        <input type="text" name="alamat"
                               value="{{ old('alamat', $user->alamat ?? '') }}"
                               placeholder="Alamat lengkap asesor"
                               class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-xs sm:text-sm text-slate-800 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    </div>
                </div>

                {{-- Info Rekening / Honorarium --}}
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Bank &amp; Rekening Honorarium Asesmen
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input type="text" name="bank_nama"
                               value="{{ old('bank_nama', $extraMeta['bank_nama'] ?? '') }}"
                               placeholder="Nama Bank"
                               class="h-9 rounded-xl border border-slate-200 bg-slate-50/60 px-3 text-xs text-slate-800 focus:bg-white focus:border-[#0b5a49] focus:outline-none">
                        <input type="text" name="bank_rekening"
                               value="{{ old('bank_rekening', $extraMeta['bank_rekening'] ?? '') }}"
                               placeholder="No. Rekening"
                               class="h-9 rounded-xl border border-slate-200 bg-slate-50/60 px-3 text-xs font-mono text-slate-800 focus:bg-white focus:border-[#0b5a49] focus:outline-none">
                        <input type="text" name="bank_atas_nama"
                               value="{{ old('bank_atas_nama', $extraMeta['bank_atas_nama'] ?? '') }}"
                               placeholder="Atas Nama"
                               class="h-9 rounded-xl border border-slate-200 bg-slate-50/60 px-3 text-xs text-slate-800 focus:bg-white focus:border-[#0b5a49] focus:outline-none">
                    </div>
                </div>
            </form>

            {{-- Form Hapus Foto Terpisah --}}
            @if ($user->foto_profil)
                <form id="form-hapus-foto" method="POST" action="{{ route('asesor.profil.foto.destroy') }}" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endif

            {{-- Sertifikat Asesor & Kompetensi Teknis --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-[#0b5a49] grid place-items-center shrink-0">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['award'] !!}</svg>
                        </span>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Sertifikat Asesor &amp; Kompetensi Teknis</h3>
                            <p class="text-xs text-slate-400">Lisensi kompetensi dan sertifikat pendukung asesor</p>
                        </div>
                    </div>

                    <button type="button" id="btn-toggle-tambah-sertifikat"
                            class="inline-flex items-center gap-1.5 self-start sm:self-auto rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/70 px-3.5 py-2 text-xs font-semibold text-[#0b5a49] transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['plus'] !!}</svg>
                        Tambah Sertifikat
                    </button>
                </div>

                {{-- Form Tambah Kompetensi --}}
                <form id="form-tambah-kompetensi" method="POST" action="{{ route('asesor.profil.kompetensi.store') }}"
                      enctype="multipart/form-data"
                      class="hidden rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-4 space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Kompetensi / Sertifikat *</label>
                            <input type="text" name="nama_kompetensi" required
                                   placeholder="Contoh: Asesor Kompetensi BNSP / Junior Web Dev"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 focus:border-[#0b5a49] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Penerbit</label>
                            <input type="text" name="penerbit"
                                   placeholder="Contoh: BNSP RI"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 focus:border-[#0b5a49] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">No. ID / Registrasi Sertifikat</label>
                            <input type="text" name="no_id_sertifikat"
                                   placeholder="Contoh: MET.000.001.12"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 focus:border-[#0b5a49] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Terbit</label>
                            <input type="date" name="tanggal_terbit" value="{{ now()->toDateString() }}"
                                   class="h-9 w-full rounded-lg border border-slate-200 bg-white px-3 text-xs text-slate-800 focus:border-[#0b5a49] focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Berkas Sertifikat (PDF/JPG/PNG, max 4MB)</label>
                            <input type="file" name="file_sertifikat" accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0b5a49] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#074237]">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="submit"
                                class="rounded-lg bg-[#0b5a49] hover:bg-[#074237] px-4 py-2 text-xs font-semibold text-white cursor-pointer">
                            Simpan Sertifikat
                        </button>
                    </div>
                </form>

                {{-- Daftar Sertifikat --}}
                <div class="space-y-3">
                    @forelse ($kompetensiList as $komp)
                        <div class="rounded-xl border border-slate-200/80 p-4 flex items-start justify-between gap-4 hover:border-slate-300 transition-colors">
                            <div class="flex items-start gap-3.5 min-w-0">
                                <span class="w-10 h-10 rounded-xl bg-emerald-50 text-[#0b5a49] grid place-items-center shrink-0">
                                    <svg class="w-5 h-5" {!! $a !!}>{!! $ic['award'] !!}</svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-bold text-slate-900">{{ $komp->nama_kompetensi }}</p>
                                        <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase text-[#0b5a49]">
                                            Aktif
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $komp->penerbit ?: 'Lembaga Sertifikasi' }}</p>
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        Terbit: {{ $komp->tanggal_terbit ? Carbon\Carbon::parse($komp->tanggal_terbit)->locale('id')->translatedFormat('M Y') : '-' }}
                                        @if ($komp->no_id_sertifikat)
                                            • No. Reg: <span class="font-mono">{{ $komp->no_id_sertifikat }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                @if ($komp->file_sertifikat)
                                    <a href="{{ asset('storage/' . $komp->file_sertifikat) }}" target="_blank"
                                       title="Lihat berkas sertifikat"
                                       class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 grid place-items-center">
                                        <svg class="w-4 h-4" {!! $a !!}>{!! $ic['file'] !!}</svg>
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('asesor.profil.kompetensi.destroy', $komp->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus sertifikat"
                                            class="w-8 h-8 rounded-lg border border-slate-200 hover:border-rose-200 hover:bg-rose-50 text-slate-400 hover:text-rose-600 grid place-items-center cursor-pointer">
                                        <svg class="w-4 h-4" {!! $a !!}>{!! $ic['trash'] !!}</svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 py-8 px-4 text-center">
                            <p class="text-xs font-semibold text-slate-600">Belum ada sertifikat kompetensi tercatat</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Klik "Tambah Sertifikat" untuk mencatat lisensi atau sertifikat keahlian Anda.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Riwayat Aktivitas & Log Penugasan Asesor --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-[#0b5a49] grid place-items-center shrink-0">
                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['history'] !!}</svg>
                        </span>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-900">Riwayat Aktivitas &amp; Log Penugasan Asesor</h3>
                            <p class="text-xs text-slate-400">Pencatatan rekam jejak penilaian asesmen dan aktivitas sistem</p>
                        </div>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                        Live Sync
                    </span>
                </div>

                <div class="relative pl-5 border-l-2 border-slate-100 space-y-5">
                    @foreach ($aktivitas as $act)
                        <div class="relative">
                            <span class="w-2.5 h-2.5 rounded-full {{ $loop->first ? 'bg-[#0b5a49] ring-4 ring-emerald-100' : 'bg-slate-300' }} absolute -left-[26px] top-1"></span>
                            <span class="inline-block rounded-md {{ $loop->first ? 'bg-emerald-50 text-[#0b5a49]' : 'bg-slate-100 text-slate-500' }} px-2 py-0.5 text-[10px] font-bold">
                                {{ $act->waktu }}
                            </span>
                            <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900">{{ $act->judul }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $act->deskripsi }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <a href="{{ route('asesor.riwayat.index') }}"
                       class="inline-flex items-center gap-1 text-xs font-bold text-[#0b5a49] hover:underline">
                        Lihat Semua Riwayat Penilaian Asesor →
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const btnToggleSert = document.getElementById('btn-toggle-tambah-sertifikat');
    const formSert = document.getElementById('form-tambah-kompetensi');
    btnToggleSert?.addEventListener('click', () => {
        formSert?.classList.toggle('hidden');
    });

    const inputFoto = document.getElementById('input-foto-asesor');
    const previewImg = document.getElementById('preview-foto-asesor');
    const avatarInisial = document.getElementById('avatar-inisial-asesor');
    inputFoto?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file || !previewImg) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            previewImg.src = ev.target?.result || '';
            previewImg.classList.remove('hidden');
            avatarInisial?.classList.add('hidden');
        };
        reader.readAsDataURL(file);
    });

    document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-toggle-pw'));
            if (!target) return;
            target.type = target.type === 'password' ? 'text' : 'password';
        });
    });
})();
</script>
</x-layouts.app>