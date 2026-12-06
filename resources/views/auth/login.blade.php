{{-- resources/views/auth/login.blade.php --}}
@php
    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'cap'    => '<path d="m12 5 9 4.5-9 4.5-9-4.5Z"/><path d="M7 12v4.5c1.5 1.25 3.25 1.75 5 1.75s3.5-.5 5-1.75V12m3-2v5"/>',
        'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'lock'   => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'mail'   => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'eye'    => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'eyeoff' => '<path d="M9.9 4.2A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3 3.9M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1M2 2l20 20M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'info'   => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'arrow'  => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'left'   => '<path d="M19 12H5m6-6-6 6 6 6"/>',
    ];
@endphp

<x-layouts.guest title="Login — Lembaga Sertifikasi">

    {{-- Slot bawaan layout dikosongkan: halaman ini menggambar sendiri seluruh layar (overlay penuh),
         sehingga kartu/padding bawaan x-layouts.guest tidak ikut tampil. --}}
    <x-slot:leftPanel></x-slot:leftPanel>

    <div class="fixed inset-0 z-50 overflow-y-auto bg-white lg:overflow-hidden">
    <div class="grid min-h-screen grid-cols-1 lg:h-screen lg:min-h-0 lg:grid-cols-[42.5%_minmax(0,1fr)]">

    {{-- ===================== PANEL KIRI ===================== --}}
<div class="hidden h-full lg:flex">
    <div class="relative flex h-full w-full flex-col justify-between overflow-hidden px-9 py-8 text-white"
         style="background:radial-gradient(95% 60% at 0% 0%,rgba(17,118,93,.85) 0%,rgba(17,118,93,0) 60%),radial-gradient(85% 55% at 100% 100%,rgba(15,110,86,.75) 0%,rgba(15,110,86,0) 62%),linear-gradient(165deg,#06362b 0%,#052c23 50%,#041f19 100%)">

        <div>
            {{-- Logo --}}
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-white/15 bg-emerald-400/15 text-emerald-200 shadow-inner">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" stroke-miterlimit="3.5">{!! $ic['cap'] !!}</svg>
                </span>
                <div class="leading-tight">
                    <p class="flex items-center gap-2 text-[17px] font-medium tracking-[0.06em] text-white">LEMBAGA SERTIFIKASI <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span></p>
                    <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.12em] text-emerald-300">Pihak Pertama</p>
                </div>
            </div>

            <span class="mt-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-medium text-emerald-50">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>Lisensi LSP-P1 • BNSP
            </span>

            {{-- Judul + Kartu fitur --}}
            <div class="mt-[clamp(4rem,4vh,3rem)]">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/25 bg-emerald-950/60 px-3 py-1 text-[11px] font-semibold text-emerald-300">
                    <svg class="h-3 w-3" stroke-width="2.4" {!! $a !!}>{!! $ic['check'] !!}</svg>Akses Masuk Terpadu
                </span>
                <h2 class="mt-4 text-[40px] font-bold leading-[1.15] tracking-tight xl:text-[44px]">
                    Selamat Datang di<br>
                    <span class="text-emerald-300">Portal Sertifikasi</span><br>
                    Kompetensi.
                </h2>
                <p class="mt-4 max-w-[500px] text-[15px] leading-relaxed text-emerald-50/80">
                    Masuk ke akun Anda untuk mengelola jadwal uji kompetensi, verifikasi portofolio APL-01 &amp; APL-02, serta pantau penerbitan sertifikat resmi berstandar nasional.
                </p>

                <div class="mt-5 space-y-2.5">
                    @foreach ([
                        ['lock',   'Autentikasi Aman & Enkripsi 256-bit', 'Data identitas & dokumen sertifikasi terlindungi penuh'],
                        ['shield', 'Sinkronisasi Basis Data BNSP',        'Terhubung langsung ke register skema kompetensi resmi'],
                    ] as [$ik, $judul, $ket])
                        <div class="flex items-center gap-3.5 rounded-2xl border border-white/10 bg-white/[.06] px-4 py-2.5 backdrop-blur-sm">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-400/15 text-emerald-300">
                                <svg class="h-[18px] w-[18px]" {!! $a !!}>{!! $ic[$ik] !!}</svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[15px] font-semibold text-white">{{ $judul }}</p>
                                <p class="mt-0.5 text-[13px] leading-snug text-emerald-100/65">{{ $ket }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Footer panel kiri --}}
        <div class="mt-8 flex items-center justify-between border-t border-white/10 pt-10 text-[11.5px] text-emerald-100/70">
            <span class="inline-flex items-center gap-2"><svg class="h-3.5 w-3.5 text-emerald-300" {!! $a !!}>{!! $ic['shield'] !!}</svg>Standar Mutu ISO 17024</span>
            <span>LSP-P1 SMK / Vokasi Terpadu</span>
        </div>
    </div>
</div>

    {{-- ===================== PANEL KANAN (LAYOUT & FONT ASLI) ===================== --}}
    <div class="flex h-full w-full flex-col bg-white px-6 sm:px-10">

        {{-- Bar atas --}}
        <div class="flex items-center justify-between py-5 text-[12px]">
            <a href="{{ route('guest.index') }}" class="inline-flex items-center gap-2 text-slate-500 transition-colors hover:text-slate-800">
                <svg class="h-3.5 w-3.5" {!! $a !!}>{!! $ic['left'] !!}</svg>Kembali ke Beranda
            </a>
        </div>

        {{-- Form --}}
        <div class="mx-auto flex w-full max-w-[600px] flex-1 flex-col justify-center pb-4">
            <h1 class="text-[30px] font-bold tracking-tight text-slate-900">Halo, Selamat Datang!</h1>
            <p class="mt-1 text-[13px] text-slate-500">Silakan masuk untuk memulai langkah profesional Anda.</p>

            @if ($errors->any())
                <div class="mt-3.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-[13px] text-rose-700" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="mt-5 space-y-3.5">
                @csrf

                <div>
                    <label for="email_login" class="block text-[11px] font-bold uppercase tracking-wide text-slate-700">Alamat Email<span class="text-rose-500">*</span></label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['mail'] !!}</svg></span>
                        <input type="email" name="email" id="email_login" value="{{ old('email') }}" required autocomplete="username" autofocus
                               class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3 pl-11 pr-4 text-[14px] text-slate-800 outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-600/20">
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Gunakan alamat email terdaftar.</p>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="password_login" class="block text-[11px] font-bold uppercase tracking-wide text-slate-700">Kata Sandi <span class="text-rose-500">*</span></label>
                        <a href="#" class="text-[12px] font-semibold text-[#0b5a49] hover:underline">Lupa kata sandi?</a>
                    </div>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['lock'] !!}</svg></span>
                        <input type="password" name="password" id="password_login" required autocomplete="current-password"
                               class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3 pl-11 pr-12 text-[14px] text-slate-800 outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-600/20">
                        <button type="button" data-pw-toggle="password_login" aria-label="Tampilkan kata sandi"
                                class="absolute right-3 top-1/2 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg text-slate-400 transition-colors hover:text-slate-700">
                            <svg data-eye class="h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eye'] !!}</svg>
                            <svg data-eyeoff class="hidden h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eyeoff'] !!}</svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-[12px] text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old() ? old('remember') : true) class="peer sr-only">
                        <span class="grid h-4 w-4 place-items-center rounded-[4px] border border-slate-300 bg-white text-white transition peer-checked:border-[#0b5a49] peer-checked:bg-[#0b5a49] peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600/40">
                            <svg class="h-3 w-3" stroke-width="3" {!! $a !!}>{!! $ic['check'] !!}</svg>
                        </span>
                        Ingat saya di perangkat ini
                    </label>
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700">
                        <svg class="h-3 w-3" {!! $a !!}>{!! $ic['shield'] !!}</svg>SSL Secured
                    </span>
                </div>

                <button type="submit"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0b5a49] py-3 text-[14px] font-semibold text-white shadow-[0_8px_20px_rgba(11,90,73,.28)] transition-colors hover:bg-[#074237]">
                    Masuk Sekarang <svg class="h-4 w-4" {!! $a !!}>{!! $ic['arrow'] !!}</svg>
                </button>

                <div class="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/80 px-4 py-3 text-[12px] leading-relaxed text-emerald-900/80">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" {!! $a !!}>{!! $ic['info'] !!}</svg>
                    <p><b class="text-emerald-900">Petunjuk Akses:</b> Akun Asesor memerlukan persetujuan admin LSP sebelum dapat digunakan. Untuk Asesi, silakan gunakan email pendaftaran.</p>
                </div>
            </form>

            <div class="mt-6 border-t border-slate-100 pt-4 text-center text-[12px] text-slate-500">
                Belum memiliki akun LSP Sekolah?
                <a href="{{ route('register') }}" class="mt-1.5 block text-[12px] font-bold text-[#0b5a49] hover:underline">Daftar →</a>
            </div>
        </div>

        <p class="pb-4 text-center text-[11px] text-slate-400">© {{ date('Y') }} LSP Sekolah. Lembaga Sertifikasi Profesi Terlisensi BNSP Republik Indonesia.</p>
    </div>

    </div>{{-- /grid --}}
    </div>{{-- /overlay --}}

    @verbatim
    <script>
        // Tampilkan / sembunyikan kata sandi
        document.querySelectorAll('[data-pw-toggle]').forEach((btn) => btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.pwToggle);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('[data-eye]').classList.toggle('hidden', show);
            btn.querySelector('[data-eyeoff]').classList.toggle('hidden', !show);
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }));
    </script>
    @endverbatim
</x-layouts.guest>