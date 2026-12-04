{{-- resources/views/auth/pending-verification.blade.php --}}
@php
    // Kontak LSP (ubah sesuai data sebenarnya)
    $emailVerifikasi = 'verifikasi@lsp-sekolah.sch.id';
    $emailHelpdesk   = 'admin@lsp-sekolah.sch.id';
    $telpSekretariat = '(021) 8765–4321';

    $tiket = session('no_tiket');

    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'cap'    => '<path d="m12 5 9 4.5-9 4.5-9-4.5Z"/><path d="M7 12v4.5c1.5 1.25 3.25 1.75 5 1.75s3.5-.5 5-1.75V12m3-2v5"/>',
        'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'key'    => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 9-9M17 6l3 3M14 9l2 2"/>',
        'ticket' => '<rect width="20" height="12" x="2" y="6" rx="2"/><path d="M6 10h.01M10 10h4M6 14h8"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'mail'   => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'info'   => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'home'   => '<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'help'   => '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 19a2 2 0 0 1-2 2h-1v-6h3zM3 19a2 2 0 0 0 2 2h1v-6H3z"/>',
    ];
@endphp

<x-layouts.guest title="Menunggu Verifikasi — Lembaga Sertifikasi">

    {{-- Slot bawaan layout dikosongkan: halaman ini menggambar sendiri seluruh layar (overlay penuh). --}}
    <x-slot:leftPanel></x-slot:leftPanel>

    <style>
        @keyframes pvRing { from { opacity: 0; transform: scale(.6); } to { opacity: 1; transform: scale(1); } }
        @keyframes pvPop  { 0% { opacity: 0; transform: scale(0); } 60% { opacity: 1; transform: scale(1.12); } 100% { opacity: 1; transform: scale(1); } }
        @keyframes pvPing { 0% { opacity: .4; transform: scale(1); } 100% { opacity: 0; transform: scale(1.6); } }
        @keyframes pvSpin { to { transform: rotate(360deg); } }
        @keyframes pvUp   { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        @keyframes pvBlink { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
        .pv-ring-a { animation: pvRing .5s cubic-bezier(.22, 1, .36, 1) .05s backwards; }
        .pv-ring-b { animation: pvRing .5s cubic-bezier(.22, 1, .36, 1) .2s backwards; }
        .pv-pop    { animation: pvPop .55s cubic-bezier(.34, 1.56, .64, 1) .35s backwards; }
        .pv-ping   { animation: pvPing 2.4s ease-out 1s infinite; }
        .pv-hand   { transform-box: view-box; transform-origin: 12px 12px; animation: pvSpin 8s linear infinite; }
        .pv-badge  { animation: pvPop .45s cubic-bezier(.34, 1.56, .64, 1) .8s backwards; }
        .pv-spin   { transform-box: view-box; transform-origin: 12px 12px; animation: pvSpin 6s linear infinite; }
        .pv-dot    { animation: pvBlink 1.4s ease-in-out infinite; }
        .pv-up     { animation: pvUp .6s cubic-bezier(.22, 1, .36, 1) backwards; }
        @media (prefers-reduced-motion: reduce) {
            .pv-ring-a, .pv-ring-b, .pv-pop, .pv-badge, .pv-up, .pv-hand, .pv-spin, .pv-dot { animation: none; }
            .pv-ping { display: none; }
        }
    </style>

    <div class="fixed inset-0 z-50 overflow-y-auto bg-[#f8fafc] [scrollbar-gutter:stable] lg:overflow-hidden">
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

            {{-- Judul --}}
            <div class="mt-[clamp(1.75rem,4vh,3rem)]">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/25 bg-emerald-950/60 px-3 py-1 text-[11px] font-semibold text-emerald-200">
                    <svg class="h-3 w-3" stroke-width="2.4" {!! $a !!}>{!! $ic['check'] !!}</svg>Terakreditasi BNSP Indonesia
                </span>
                <h2 class="mt-4 text-[40px] font-bold leading-[1.15] tracking-tight xl:text-[44px]">
                    Validasi Portofolio<br>
                    <span class="text-emerald-300">Asesor Sedang<br>Berlangsung.</span>
                </h2>
                <p class="mt-4 max-w-[500px] text-[15px] leading-relaxed text-emerald-50/80">
                    Tim verifikator dan Komite Skema LSP Sekolah sedang meninjau kelayakan dokumen, portofolio, dan nomor registrasi BNSP Anda untuk memastikan integritas asesmen nasional.
                </p>
            </div>

            {{-- Progres verifikasi --}}
            <div class="mt-5 space-y-2.5">
                {{-- 1. selesai --}}
                <div class="pv-up flex items-center gap-3.5 rounded-2xl border border-white/10 bg-white/[.05] px-4 py-2.5 backdrop-blur-sm" style="animation-delay:.5s">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-400/20 text-emerald-300"><svg class="h-4 w-4" stroke-width="2.2" {!! $a !!}>{!! $ic['check'] !!}</svg></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14.5px] font-semibold text-white">1. Formulir Registrasi Masuk</p>
                        <p class="mt-0.5 text-[12.5px] leading-snug text-emerald-100/65">Data identitas dan sertifikat terunggah.</p>
                    </div>
                    <span class="rounded-md bg-emerald-400/15 px-2.5 py-1 text-[10px] font-bold tracking-wider text-emerald-300">SELESAI</span>
                </div>
                {{-- 2. diproses --}}
                <div class="pv-up flex items-center gap-3.5 rounded-2xl border border-emerald-400/40 bg-emerald-400/[.12] px-4 py-2.5 backdrop-blur-sm" style="animation-delay:.62s">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-400/25 text-emerald-200">
                        <svg class="h-4 w-4" {!! $a !!}><circle cx="12" cy="12" r="8.5" opacity=".28"/><path class="pv-spin" d="M12 3.5a8.5 8.5 0 0 1 8.5 8.5"/><circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 text-[14.5px] font-semibold text-white">2. Verifikasi Kredensial &amp; SKKNI <span class="pv-dot h-1.5 w-1.5 rounded-full bg-emerald-300"></span></p>
                        <p class="mt-0.5 text-[12.5px] leading-snug text-emerald-100/75">Pengecekan Berkas oleh admin.</p>
                    </div>
                    <span class="rounded-md bg-emerald-300 px-2.5 py-1 text-[10px] font-bold tracking-wider text-emerald-950">DIPROSES</span>
                </div>
                {{-- 3. menunggu --}}
                <div class="pv-up flex items-center gap-3.5 rounded-2xl border border-white/10 bg-white/[.03] px-4 py-2.5 opacity-60" style="animation-delay:.74s">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white/10 text-emerald-100/70"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['key'] !!}</svg></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14.5px] font-semibold text-white">3. Aktivasi Akun &amp; Hak Asesmen</p>
                        <p class="mt-0.5 text-[12.5px] leading-snug text-emerald-100/65">Akses akun &amp; mula penilaian.</p>
                    </div>
                    <span class="rounded-md bg-white/10 px-2.5 py-1 text-[10px] font-bold tracking-wider text-emerald-100/70">MENUNGGU</span>
                </div>
            </div>
        </div>

        {{-- Footer panel kiri --}}
        <div class="mt-6 flex items-center justify-between border-t border-white/10 pt-4 text-[11.5px] text-emerald-100/70">
            <span class="inline-flex items-center gap-2"><svg class="h-3.5 w-3.5 text-emerald-300" {!! $a !!}>{!! $ic['shield'] !!}</svg>Standar Mutu Asesmen ISO 17024</span>
            <span>LSP-P1 SMK / Vokasi Terpadu</span>
        </div>
    </div>
</div>

    {{-- ===================== PANEL KANAN ===================== --}}
    <div class="flex h-full min-w-0 w-full flex-col items-center justify-center px-6 py-4 sm:px-10">
        <div class="w-full max-w-[500px] text-center">

            {{-- Ikon menunggu beranimasi --}}
            <div class="relative mx-auto grid h-[76px] w-[76px] place-items-center" role="img" aria-label="Menunggu verifikasi">
                <span class="pv-ping absolute inset-[11px] rounded-full bg-emerald-400/40"></span>
                <span class="pv-ring-a absolute inset-0 rounded-full bg-emerald-100/70"></span>
                <span class="pv-ring-b absolute inset-[8px] rounded-full border border-emerald-200 bg-emerald-100"></span>
                <span class="pv-pop relative grid h-[38px] w-[38px] place-items-center rounded-full bg-[#0b5a49] text-white shadow-[0_8px_18px_rgba(11,90,73,.35)]">
                    <svg class="h-[20px] w-[20px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path class="pv-hand" d="M12 12V7"/><path d="M12 12h3.5"/></svg>
                </span>
                <span class="pv-badge absolute bottom-[5px] right-[5px] grid h-[17px] w-[17px] place-items-center rounded-full border-2 border-white bg-teal-500 text-white"><svg class="h-2.5 w-2.5" stroke-width="3.2" {!! $a !!}>{!! $ic['check'] !!}</svg></span>
            </div>

            <span class="pv-up mt-3.5 inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-800" style="animation-delay:.5s">Status: Menunggu Verifikasi Admin</span>

            <h1 class="pv-up mt-3 text-[28px] font-semibold leading-tight tracking-tight text-slate-900" style="animation-delay:.58s">Pendaftaran Terkirim,<br>Menunggu Verifikasi</h1>
            <p class="pv-up mx-auto mt-2 max-w-[410px] text-[13px] leading-snug text-slate-500" style="animation-delay:.66s">
                Admin LSP Sekolah akan meninjau kredensial, sertifikat asesor, dan nomor registrasi BNSP Anda. Anda akan menerima notifikasi email setelah akun disetujui.
            </p>

            {{-- Ringkasan --}}
            <div class="pv-up mt-4 rounded-2xl border border-slate-200 bg-slate-50/60 px-5 py-0.5 text-left text-[12px]" style="animation-delay:.74s">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['ticket'] !!}</svg>No Registrasi Asesor</span>
                    <span class="rounded-md border border-slate-300 bg-white px-2 py-0.5 font-mono text-[11px] font-bold tracking-wide text-slate-800">{{ $tiket ? '#' . $tiket : '*****' }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['clock'] !!}</svg>Estimasi Waktu Proses</span>
                    <span class="font-semibold text-[#0b5a49]">1 × 24 Jam Kerja</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-2.5">
                    <span class="inline-flex items-center gap-2.5 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['mail'] !!}</svg>Email Konfirmasi</span>
                    <span class="font-medium text-slate-800">{{ $emailVerifikasi }}</span>
                </div>
            </div>

            <div class="pv-up mt-3.5 flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 px-4 py-2.5 text-left text-[12px] leading-snug text-emerald-900/80" style="animation-delay:.82s">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" {!! $a !!}>{!! $ic['info'] !!}</svg>
                <p>Pastikan Anda memeriksa folder Kotak Masuk atau Spam secara berkala untuk menerima surat keputusan asesmen serta kata sandi sementara akun.</p>
            </div>

            <div class="pv-up mt-4" style="animation-delay:.9s">
                <a href="{{ route('guest.index') }}" class="group flex w-full items-center justify-center gap-2.5 rounded-xl border-2 border-[#0b5a49] bg-white py-3.5 text-[15px] font-semibold text-[#0b5a49] transition-all duration-200 hover:border-[#074237] hover:bg-[#0b5a49] hover:text-white hover:shadow-[0_8px_20px_rgba(11,90,73,.22)] active:scale-[0.99]">
                    <svg class="h-[18px] w-[18px] transition-transform duration-200 group-hover:-translate-x-0.5" {!! $a !!}>{!! $ic['home'] !!}</svg>Kembali ke Beranda
                </a>
            </div>

            <div class="pv-up mt-4 border-t border-slate-100 pt-3.5 text-[12px] text-slate-400" style="animation-delay:.98s">
                <p>Butuh konfirmasi mendesak? Hubungi Sekretariat LSP:</p>
                <p class="mt-1 text-slate-700">{{ $emailHelpdesk }} <span class="mx-2 text-slate-400">•</span> {{ $telpSekretariat }}</p>
                <a href="mailto:{{ $emailHelpdesk }}" class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-[#0b5a49] transition-colors hover:bg-emerald-50">
                    <svg class="h-3.5 w-3.5" {!! $a !!}>{!! $ic['help'] !!}</svg>Hubungi Helpdesk
                </a>
            </div>
        </div>
    </div>

    </div>{{-- /grid --}}
    </div>{{-- /overlay --}}
</x-layouts.guest>