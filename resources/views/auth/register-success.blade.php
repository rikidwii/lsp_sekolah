{{-- resources/views/auth/register-success.blade.php --}}
@php
    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'cap'    => '<path d="m12 5 9 4.5-9 4.5-9-4.5Z"/><path d="M7 12v4.5c1.5 1.25 3.25 1.75 5 1.75s3.5-.5 5-1.75V12m3-2v5"/>',
        'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'circok' => '<circle cx="12" cy="12" r="10"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/>',
        'build'  => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'info'   => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'login'  => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'home'   => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    ];
    $langkah = [
        ['Pilih Skema Sertifikasi', 'Telusuri skema kompetensi kejuruan yang tersedia.'],
        ['Lengkapi Data Diri', 'Unggah dokumen & isi data diri anda.'],
        ['Dapatkan Jadwal Uji Kompetensi', 'Pastikan anda dapat hadir sesuai jadwal yang tertera.'],
    ];
@endphp

<x-layouts.guest title="Pendaftaran Berhasil — Lembaga Sertifikasi">

    {{-- Slot bawaan layout dikosongkan: halaman ini menggambar sendiri seluruh layar (overlay penuh). --}}
    <x-slot:leftPanel></x-slot:leftPanel>

    <style>
        /* Animasi ikon sukses: cincin muncul -> lingkaran "pop" -> centang tergambar -> denyut lembut */
        @keyframes okRing { from { opacity: 0; transform: scale(.55); } to { opacity: 1; transform: scale(1); } }
        @keyframes okPop  { 0% { opacity: 0; transform: scale(0); } 60% { opacity: 1; transform: scale(1.14); } 100% { opacity: 1; transform: scale(1); } }
        @keyframes okDraw { to { stroke-dashoffset: 0; } }
        @keyframes okPing { 0% { opacity: .45; transform: scale(1); } 100% { opacity: 0; transform: scale(1.65); } }
        @keyframes okUp   { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        .ok-ring-a { animation: okRing .5s cubic-bezier(.22, 1, .36, 1) .05s backwards; }
        .ok-ring-b { animation: okRing .5s cubic-bezier(.22, 1, .36, 1) .2s backwards; }
        .ok-pop    { animation: okPop .55s cubic-bezier(.34, 1.56, .64, 1) .35s backwards; }
        .ok-check  { stroke-dasharray: 26; stroke-dashoffset: 26; animation: okDraw .45s ease-out .8s forwards; }
        .ok-ping   { animation: okPing 2.2s ease-out 1.4s infinite; }
        .ok-up     { animation: okUp .6s cubic-bezier(.22, 1, .36, 1) backwards; }
        @media (prefers-reduced-motion: reduce) {
            .ok-ring-a, .ok-ring-b, .ok-pop, .ok-up { animation: none; }
            .ok-check { animation: none; stroke-dashoffset: 0; }
            .ok-ping { display: none; }
        }
    </style>

    <div class="fixed inset-0 z-50 overflow-y-auto bg-white lg:overflow-hidden">
    <div class="grid min-h-screen w-full grid-cols-1 lg:h-screen lg:min-h-0 lg:grid-cols-[42.5vw_minmax(0,1fr)]">

    {{-- ===================== PANEL KIRI ===================== --}}
<div class="hidden h-full min-w-0 lg:block">
    <div class="relative flex h-full w-full flex-col justify-start overflow-hidden px-9 py-8 text-white"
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

            {{-- Blok judul --}}
            <div class="mt-[clamp(1.75rem,4vh,3rem)]">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/25 bg-emerald-950/60 px-3 py-1 text-[11px] font-semibold text-emerald-300">
                    <svg class="h-3 w-3" stroke-width="2.4" {!! $a !!}>{!! $ic['check'] !!}</svg>Akun Asesi Aktif
                </span>
                <h2 class="mt-4 text-[40px] font-bold leading-[1.15] tracking-tight xl:text-[44px]">
                    Selamat Bergabung<br>dengan Kami<br>
                    <span class="text-emerald-300">Sertifikasi Kompetensi.</span>
                </h2>
                <p class="mt-4 max-w-[500px] text-[15px] leading-relaxed text-emerald-50/80">
                    Langkah awal menuju pengakuan keahlian berstandar nasional dan industri resmi dimulai dari sini.
                </p>
            </div>

            {{-- Tahapan selanjutnya --}}
            <div class="mt-6">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-emerald-300">Tahapan selanjutnya untuk Anda:</p>
                <div class="mt-2.5 space-y-2.5">
                    @foreach ($langkah as [$judul, $ket])
                        <div class="ok-up flex items-center gap-3.5 rounded-2xl border px-4 py-2.5 backdrop-blur-sm {{ $loop->first ? 'border-white/20 bg-white/[.12]' : 'border-white/10 bg-white/[.05]' }}" style="animation-delay:{{ .9 + $loop->index * .12 }}s">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[13px] font-semibold {{ $loop->first ? 'bg-emerald-400/25 text-emerald-100' : 'bg-white/10 text-emerald-100/80' }}">{{ $loop->iteration }}</span>
                            <div class="min-w-0">
                                <p class="text-[14.5px] font-semibold text-white">{{ $judul }}</p>
                                <p class="mt-0.5 text-[12.5px] leading-snug text-emerald-100/65">{{ $ket }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Footer panel kiri --}}
        <div class="mt-6 flex items-center gap-3 border-t border-white/10 pt-4 text-[11.5px] leading-snug text-emerald-100/70">
            <svg class="h-4 w-4 shrink-0 text-emerald-300" {!! $a !!}>{!! $ic['shield'] !!}</svg>
            <span>Terhubung langsung dengan Master Asesor BNSP &amp; Dunia Industri</span>
        </div>
    </div>
</div>

    {{-- ===================== PANEL KANAN ===================== --}}
    <div class="flex h-full min-w-0 w-full flex-col items-center justify-center bg-white px-6 py-4 sm:px-10">
        <div class="w-full max-w-[600px] text-center">

            {{-- Ikon sukses beranimasi --}}
            <div class="relative mx-auto grid h-[92px] w-[92px] place-items-center" role="img" aria-label="Registrasi berhasil">
                <span class="ok-ping absolute inset-[13px] rounded-full bg-emerald-400/40"></span>
                <span class="ok-ring-a absolute inset-0 rounded-full bg-emerald-100/60"></span>
                <span class="ok-ring-b absolute inset-[11px] rounded-full border border-emerald-200 bg-emerald-100"></span>
                <span class="ok-pop relative grid h-[46px] w-[46px] place-items-center rounded-full bg-[#0b5a49] text-white shadow-[0_8px_20px_rgba(11,90,73,.35)]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path class="ok-check" d="m6 12.5 4 4L18 8"/></svg>
                </span>
            </div>

            <span class="ok-up mt-3.5 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-4 py-1 text-[10.5px] font-bold uppercase tracking-wider text-emerald-800" style="animation-delay:.5s">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Registrasi Berhasil
            </span>

            <h1 class="ok-up mt-3 text-[34px] font-bold leading-tight tracking-tight text-slate-900 sm:text-[36px]" style="animation-delay:.6s">Pendaftaran Berhasil!</h1>
            <p class="ok-up mx-auto mt-1.5 max-w-[490px] text-[13.5px] leading-snug text-slate-500" style="animation-delay:.68s">
                Akun Asesi Anda telah aktif. Silakan masuk (login) ke dashboard untuk mulai memilih skema sertifikasi dan mengunggah dokumen persyaratan.
            </p>

            {{-- Ringkasan akun --}}
            <div class="ok-up mt-4 rounded-2xl border border-slate-200 bg-slate-50/60 px-6 py-0.5 text-left text-[13.5px]" style="animation-delay:.76s">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['user'] !!}</svg>ID Asesi / No. Akun</span>
                    <span class="rounded-md border border-slate-300 bg-white px-2.5 py-0.5 font-mono text-[12px] font-bold tracking-wide text-slate-800">{{ session('id_asesi', '*****') }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['circok'] !!}</svg>Status Akun</span>
                    <span class="inline-flex items-center gap-1.5 font-semibold text-[#0b5a49]"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Aktif &amp; Terdaftar</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['build'] !!}</svg>Layanan</span>
                    <span class="font-medium text-slate-800">Portal Asesi Mandiri (SMK / Vokasi)</span>
                </div>
            </div>

            <div class="ok-up mt-3.5 flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-2.5 text-left text-[12.5px] leading-snug text-emerald-900/80" style="animation-delay:.84s">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" {!! $a !!}>{!! $ic['info'] !!}</svg>
                <p>Informasi kredensial masuk serta panduan awal telah dikirimkan ke alamat email terdaftar Anda.</p>
            </div>

            <div class="ok-up mt-4 space-y-2.5" style="animation-delay:.92s">
                <a href="{{ route('login') }}" class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#0b5a49] py-3 text-[14.5px] font-semibold text-white shadow-[0_8px_20px_rgba(11,90,73,.28)] transition-colors hover:bg-[#074237]">
                    Login Sekarang <svg class="h-4 w-4" {!! $a !!}>{!! $ic['login'] !!}</svg>
                </a>
                <a href="{{ route('guest.index') }}" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white py-3 text-[14.5px] font-medium text-slate-800 transition-colors hover:bg-slate-50">
                    <svg class="h-4 w-4" {!! $a !!}>{!! $ic['home'] !!}</svg>Kembali ke Beranda
                </a>
            </div>

            <p class="ok-up mt-4 text-[12px] text-slate-400" style="animation-delay:1s">
                Perlu bantuan teknis? <a href="#" class="text-[#0b5a49] hover:underline">Hubungi Bantuan Asesi LSP Sekolah</a>
            </p>
        </div>
    </div>

    </div>{{-- /grid --}}
    </div>{{-- /overlay --}}
</x-layouts.guest>