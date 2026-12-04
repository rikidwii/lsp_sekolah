{{-- resources/views/auth/register.blade.php --}}
@php
    $tab = old('_tab', request('type', 'asesi'));
    if (! in_array($tab, ['asesi', 'asesor'], true)) { $tab = 'asesi'; }

    // Hanya form yang sedang aktif yang menampilkan old() dan pesan error
    $o   = fn (string $k, string $t) => $tab === $t ? old($k) : null;
    $err = fn (string $k, string $t) => $tab === $t ? $errors->first($k) : null;

    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'cap'     => '<path d="m12 5 9 4.5-9 4.5-9-4.5Z"/><path d="M7 12v4.5c1.5 1.25 3.25 1.75 5 1.75s3.5-.5 5-1.75V12m3-2v5"/>',
        'check'   => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'mail'    => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'phone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'building'=> '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'idcard'  => '<rect width="20" height="14" x="2" y="5" rx="2"/><circle cx="8.5" cy="11" r="2"/><path d="M5.5 16c.6-1.6 1.7-2.3 3-2.3s2.4.7 3 2.3M14 10h4M14 14h3"/>',
        'cert'    => '<path d="M12 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12z"/><path d="m8.5 13.5-1.5 8 5-3 5 3-1.5-8"/>',
        'grid'    => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'lock'    => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'eye'     => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'eyeoff'  => '<path d="M9.9 4.2A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3 3.9M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1M2 2l20 20M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'upload'  => '<path d="M12 13v8m0-8-3 3m3-3 3 3"/><path d="M20 17.6A5 5 0 0 0 18 8h-1.3A8 8 0 1 0 4 16.3"/>',
        'info'    => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'arrow'   => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    ];

    // Daftar bidang kompetensi (bisa dikirim dari controller sebagai $bidangList)
    $bidangList ??= ['Rekayasa Perangkat Lunak', 'Teknik Komputer dan Jaringan', 'Multimedia', 'Akuntansi', 'Manajemen Perkantoran', 'Lainnya'];

    $lbl  = 'block text-[11px] font-bold uppercase tracking-wide text-slate-700';
    $inp  = 'w-full rounded-xl border border-slate-200 bg-white py-3.5 pl-11 pr-4 text-[14px] text-slate-800 placeholder:text-slate-400 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20';
    $ico  = 'pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400';
    $msg  = 'mt-1.5 text-[11px] text-rose-600';
    $btn  = 'flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0b5a49] py-3.5 text-[14px] font-semibold text-white shadow-[0_8px_20px_rgba(11,90,73,.28)] transition-colors hover:bg-[#074237]';
@endphp

<x-layouts.guest title="Daftar — Lembaga Sertifikasi">

    {{-- Slot bawaan layout dikosongkan: halaman ini menggambar sendiri seluruh layar (overlay penuh),
         sehingga kartu/padding bawaan x-layouts.guest tidak ikut tampil. --}}
    <x-slot:leftPanel></x-slot:leftPanel>

    <style>
        @keyframes rgIn { from { opacity: 0; transform: translateY(8px); } }
        .rg-in { animation: rgIn .35s cubic-bezier(.22, 1, .36, 1) backwards; }
        @media (prefers-reduced-motion: reduce) { .rg-in { animation: none; } }
    </style>

    <div id="register-page" data-tab="{{ $tab }}" class="fixed inset-0 z-50 overflow-y-auto bg-[#f8fafc] [scrollbar-gutter:stable]">
    <div class="grid min-h-screen grid-cols-1 lg:grid-cols-[42.5vw_minmax(0,1fr)]">

    {{-- ===================== PANEL KIRI ===================== --}}
<div class="hidden lg:block">
    <div class="sticky top-0 flex h-screen min-h-[720px] w-full flex-col justify-between overflow-hidden px-9 py-8 text-white"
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
            <div class="mt-[clamp(4rem,4vh,3rem)]">
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/25 bg-emerald-950/60 px-3 py-1 text-[11px] font-semibold text-emerald-200">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" fill="#6ee7b7"/><path d="m7.5 12.5 3 3 6-6.5" stroke="#06362b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Terakreditasi BNSP Indonesia
                </span>
                <h2 class="mt-4 text-[38px] font-bold leading-[1.15] tracking-tight xl:text-[42px]">
                    Tingkatkan Kompetensi,<br>
                    <span class="text-emerald-300">Raih Sertifikasi.</span>
                </h2>
                <p class="mt-4 max-w-md text-[15px] leading-relaxed text-emerald-50/80">
                    Bergabunglah dengan portal sertifikasi profesional kami. Validasi keahlian Anda dan buka peluang karir yang lebih luas di dunia industri.
                </p>

                <div class="mt-5 grid max-w-md grid-cols-2 gap-3">
                    @foreach ([['Standar Kompetensi', 'SKKNI Terintegrasi'], ['Uji Sertifikasi', 'Asesmen Obyektif']] as [$k, $v])
                        <div class="rounded-2xl border border-white/10 bg-white/[.06] px-4 py-3 backdrop-blur-sm">
                            <p class="text-[12px] text-emerald-300">{{ $k }}</p>
                            <p class="mt-0.5 text-[14px] font-semibold text-white">{{ $v }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Footer panel kiri --}}
        <div class="mt-8 flex items-center justify-between gap-4 border-t border-white/10 pt-5">
            <div class="flex items-center gap-3.5">
                <div class="flex shrink-0 -space-x-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-amber-400 text-[10px] font-bold text-amber-950 ring-2 ring-[#06362b]">RD</span>
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-sky-300 text-[10px] font-bold text-sky-950 ring-2 ring-[#06362b]">TR</span>
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-emerald-300 text-[10px] font-bold text-emerald-950 ring-2 ring-[#06362b]">CY</span>
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-teal-700 text-[10px] font-bold text-white ring-2 ring-[#06362b]">+1k</span>
                </div>
                <div class="min-w-0 leading-tight">
                    <p class="text-[13.5px] font-semibold text-white">Bergabung dengan 1,000+ kandidat lainnya.</p>
                    <p class="mt-0.5 text-[11px] text-emerald-100/65">Terdaftar dari berbagai instansi nasional</p>
                </div>
            </div>
        </div>
    </div>
</div>

    {{-- ===================== PANEL KANAN ===================== --}}
    <div class="flex min-h-screen w-full flex-col px-6 pb-10 pt-[clamp(2.5rem,10vh,6rem)] sm:px-10">
        {{-- Dimulai dari atas dengan jarak tetap (bukan rata tengah) supaya judul tidak melompat saat pindah tab --}}
        <div class="mx-auto flex w-full max-w-[600px] flex-1 flex-col">

            <h1 class="text-[30px] font-semibold tracking-tight text-slate-900"><span data-judul>Pendaftaran {{ $tab === 'asesor' ? 'Asesor' : 'Asesi' }}</span></h1>
            <p class="mt-1.5 text-[13px] text-slate-500">Lengkapi data di bawah ini untuk membuat akun baru.</p>

            {{-- Tab --}}
            <div class="mt-6 grid grid-cols-2 gap-1 rounded-2xl border border-slate-200/70 bg-slate-100/80 p-1" role="tablist">
                @foreach (['asesi' => 'Daftar sebagai Asesi', 'asesor' => 'Daftar sebagai Asesor'] as $kt => $lt)
                    <button type="button" role="tab" id="tab-{{ $kt }}" data-tab="{{ $kt }}" aria-selected="{{ $tab === $kt ? 'true' : 'false' }}"
                            class="flex cursor-pointer items-center justify-center gap-2 rounded-xl py-3 text-[13px] font-semibold text-slate-600 transition-colors hover:text-slate-900 aria-selected:bg-[#0b5a49] aria-selected:text-white aria-selected:shadow-[0_6px_16px_rgba(11,90,73,.25)] group">
                        <span class="hidden h-1.5 w-1.5 rounded-full bg-emerald-300 group-aria-selected:inline-block"></span>{{ $lt }}
                    </button>
                @endforeach
            </div>

            {{-- ================= FORM ASESI ================= --}}
            <form id="form-asesi" method="POST" action="{{ route('register.asesi') }}" class="mt-6 space-y-4 {{ $tab === 'asesi' ? '' : 'hidden' }}" novalidate>
                @csrf
                <input type="hidden" name="_tab" value="asesi">

                <div>
                    <label for="as_name" class="{{ $lbl }}">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <div class="relative mt-2">
                        <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['user'] !!}</svg></span>
                        <input type="text" id="as_name" name="name" value="{{ $o('name', 'asesi') }}" placeholder="John Doe" autocomplete="name" class="{{ $inp }}">
                    </div>
                    @if ($m = $err('name', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="as_email" class="{{ $lbl }}">Alamat Email <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['mail'] !!}</svg></span>
                            <input type="email" id="as_email" name="email" value="{{ $o('email', 'asesi') }}" placeholder="nama@email.com" autocomplete="email" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('email', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                    <div>
                        <label for="as_phone" class="{{ $lbl }}">Nomor HP <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['phone'] !!}</svg></span>
                            <input type="tel" id="as_phone" name="phone" value="{{ $o('phone', 'asesi') }}" placeholder="08123456789" autocomplete="tel" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('phone', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="as_sekolah" class="{{ $lbl }}">Asal Sekolah/Instansi <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['building'] !!}</svg></span>
                            <input type="text" id="as_sekolah" name="asal_sekolah" value="{{ $o('asal_sekolah', 'asesi') }}" placeholder="SMK Negeri 1" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('asal_sekolah', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                    <div>
                        <label for="as_nisn" class="{{ $lbl }}">NIS/NISN <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['idcard'] !!}</svg></span>
                            <input type="text" id="as_nisn" name="nis_nisn" value="{{ $o('nis_nisn', 'asesi') }}" placeholder="0034567890" inputmode="numeric" maxlength="12" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('nis_nisn', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                </div>

                <div>
                    <label for="password_asesi" class="{{ $lbl }}">Kata Sandi <span class="text-rose-500">*</span></label>
                    <div class="relative mt-2">
                        <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['lock'] !!}</svg></span>
                        <input type="password" id="password_asesi" name="password" placeholder="••••••••" autocomplete="new-password" class="{{ $inp }} pr-12">
                        <button type="button" data-pw-toggle="password_asesi" aria-label="Tampilkan kata sandi" class="absolute right-3 top-1/2 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg text-slate-400 transition-colors hover:text-slate-700">
                            <svg data-eye class="hidden h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eye'] !!}</svg>
                            <svg data-eyeoff class="h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eyeoff'] !!}</svg>
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                    @if ($m = $err('password', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-[12px] text-slate-600">
                        <input type="checkbox" name="agree" value="1" @checked($o('agree', 'asesi')) class="peer sr-only">
                        <span class="grid h-4 w-4 shrink-0 place-items-center rounded-[4px] border border-slate-300 bg-white text-white transition peer-checked:border-[#0b5a49] peer-checked:bg-[#0b5a49] peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600/40">
                            <svg class="h-3 w-3" stroke-width="3" {!! $a !!}>{!! $ic['check'] !!}</svg>
                        </span>
                        <span>Saya menyetujui <a href="#" class="text-[#0b5a49] hover:underline">Syarat &amp; Ketentuan</a> serta <a href="#" class="text-[#0b5a49] hover:underline">Kebijakan Privasi</a> yang berlaku.</span>
                    </label>
                    @if ($m = $err('agree', 'asesi'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <button type="submit" class="{{ $btn }}">Daftar Sekarang <svg class="h-4 w-4" {!! $a !!}>{!! $ic['arrow'] !!}</svg></button>
            </form>

            {{-- ================= FORM ASESOR ================= --}}
            <form id="form-asesor" method="POST" action="{{ route('register.asesor') }}" enctype="multipart/form-data" class="mt-6 space-y-4 {{ $tab === 'asesor' ? '' : 'hidden' }}" novalidate>
                @csrf
                <input type="hidden" name="_tab" value="asesor">

                <div>
                    <label for="ao_name" class="{{ $lbl }}">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                    <div class="relative mt-2">
                        <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['user'] !!}</svg></span>
                        <input type="text" id="ao_name" name="name" value="{{ $o('name', 'asesor') }}" placeholder="Dr. John Doe, M.Kom" autocomplete="name" class="{{ $inp }}">
                    </div>
                    @if ($m = $err('name', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ao_email" class="{{ $lbl }}">Alamat Email <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['mail'] !!}</svg></span>
                            <input type="email" id="ao_email" name="email" value="{{ $o('email', 'asesor') }}" placeholder="nama@email.com" autocomplete="email" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('email', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                    <div>
                        <label for="ao_phone" class="{{ $lbl }}">Nomor HP <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['phone'] !!}</svg></span>
                            <input type="tel" id="ao_phone" name="phone" value="{{ $o('phone', 'asesor') }}" placeholder="08123456789" autocomplete="tel" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('phone', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ao_instansi" class="{{ $lbl }}">Instansi/Institusi Asal <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['building'] !!}</svg></span>
                            <input type="text" id="ao_instansi" name="instansi_asal" value="{{ $o('instansi_asal', 'asesor') }}" placeholder="Universitas / Perusahaan" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('instansi_asal', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                    <div>
                        <label for="ao_reg" class="{{ $lbl }}">Nomor Registrasi/Sertifikasi BNSP <span class="text-rose-500">*</span></label>
                        <div class="relative mt-2">
                            <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['cert'] !!}</svg></span>
                            <input type="text" id="ao_reg" name="no_registrasi_bnsp" value="{{ $o('no_registrasi_bnsp', 'asesor') }}" placeholder="REG. BNSP" class="{{ $inp }}">
                        </div>
                        @if ($m = $err('no_registrasi_bnsp', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                    </div>
                </div>

                <div>
                    <label for="ao_bidang" class="{{ $lbl }}">Bidang Kompetensi <span class="text-rose-500">*</span></label>
                    <div class="relative mt-2">
                        <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['grid'] !!}</svg></span>
                        <select id="ao_bidang" name="bidang_kompetensi" class="{{ $inp }} cursor-pointer appearance-none pr-10">
                            <option value="">Pilih Bidang Kompetensi</option>
                            @foreach ($bidangList as $b)
                                <option value="{{ $b }}" @selected($o('bidang_kompetensi', 'asesor') === $b)>{{ $b }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-slate-500"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['chevron'] !!}</svg></span>
                    </div>
                    @if ($m = $err('bidang_kompetensi', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div>
                    <span class="{{ $lbl }}">Upload Sertifikat Asesor <span class="text-rose-500">*</span></span>
                    <label id="drop-sertifikat" class="mt-2 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 bg-white px-4 py-8 text-center transition-colors hover:border-emerald-500 hover:bg-emerald-50/40">
                        <input type="file" name="sertifikat" accept=".pdf,.jpg,.jpeg,.png" class="sr-only">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-emerald-50 text-emerald-700"><svg class="h-[18px] w-[18px]" {!! $a !!}>{!! $ic['upload'] !!}</svg></span>
                        <span class="text-[13px] text-slate-600" data-drop-text><b class="font-semibold text-[#0b5a49]">Pilih file</b> atau drag and drop</span>
                        <span class="text-[10px] text-slate-400">PDF, JPG, PNG Hingga 5MB</span>
                    </label>
                    @if ($m = $err('sertifikat', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div>
                    <label for="password_asesor" class="{{ $lbl }}">Kata Sandi <span class="text-rose-500">*</span></label>
                    <div class="relative mt-2">
                        <span class="{{ $ico }}"><svg class="h-4 w-4" {!! $a !!}>{!! $ic['lock'] !!}</svg></span>
                        <input type="password" id="password_asesor" name="password" placeholder="••••••••" autocomplete="new-password" class="{{ $inp }} pr-12">
                        <button type="button" data-pw-toggle="password_asesor" aria-label="Tampilkan kata sandi" class="absolute right-3 top-1/2 grid h-8 w-8 -translate-y-1/2 cursor-pointer place-items-center rounded-lg text-slate-400 transition-colors hover:text-slate-700">
                            <svg data-eye class="hidden h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eye'] !!}</svg>
                            <svg data-eyeoff class="h-[18px] w-[18px]" {!! $a !!}>{!! $ic['eyeoff'] !!}</svg>
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-400">Minimal 8 karakter, kombinasi huruf dan angka.</p>
                    @if ($m = $err('password', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-[12px] text-slate-600">
                        <input type="checkbox" name="agree" value="1" @checked($o('agree', 'asesor')) class="peer sr-only">
                        <span class="grid h-4 w-4 shrink-0 place-items-center rounded-[4px] border border-slate-300 bg-white text-white transition peer-checked:border-[#0b5a49] peer-checked:bg-[#0b5a49] peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-600/40">
                            <svg class="h-3 w-3" stroke-width="3" {!! $a !!}>{!! $ic['check'] !!}</svg>
                        </span>
                        <span>Saya menyetujui <a href="#" class="text-[#0b5a49] hover:underline">Syarat &amp; Ketentuan</a> serta <a href="#" class="text-[#0b5a49] hover:underline">Kebijakan Privasi</a> yang berlaku.</span>
                    </label>
                    @if ($m = $err('agree', 'asesor'))<p class="{{ $msg }}">{{ $m }}</p>@endif
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-sky-100 bg-sky-50/80 px-4 py-3.5 text-[12px] leading-relaxed text-slate-600">
                    <svg class="h-4 w-4 shrink-0 text-sky-600" {!! $a !!}>{!! $ic['info'] !!}</svg>
                    <p>Pendaftar sebagai Asesor akan diverifikasi terlebih dahulu oleh Admin LSP sebelum akun dapat digunakan sepenuhnya.</p>
                </div>

                <button type="submit" class="{{ $btn }}">Daftar Sekarang <svg class="h-4 w-4" {!! $a !!}>{!! $ic['arrow'] !!}</svg></button>
            </form>

            <p class="mt-6 text-center text-[13px] text-slate-500">
                Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-[#0b5a49] hover:underline">Login di sini</a>
            </p>
        </div>
    </div>

    </div>{{-- /grid --}}
    </div>{{-- /overlay --}}

    @verbatim
    <script>
        (() => {
            const root = document.getElementById('register-page');
            if (!root) return;

            // Tab Asesi / Asesor
            const judul = root.querySelector('[data-judul]');
            const forms = { asesi: document.getElementById('form-asesi'), asesor: document.getElementById('form-asesor') };
            const tabs = [...root.querySelectorAll('[data-tab]')];
            const show = (t) => {
                Object.entries(forms).forEach(([k, f]) => f.classList.toggle('hidden', k !== t));
                tabs.forEach((b) => b.setAttribute('aria-selected', b.dataset.tab === t ? 'true' : 'false'));
                judul.textContent = 'Pendaftaran ' + (t === 'asesor' ? 'Asesor' : 'Asesi');
                const f = forms[t];
                f.classList.remove('rg-in'); void f.offsetWidth; f.classList.add('rg-in');
            };
            tabs.forEach((b) => b.addEventListener('click', () => show(b.dataset.tab)));
            show(root.dataset.tab === 'asesor' ? 'asesor' : 'asesi');

            // Tampilkan / sembunyikan kata sandi
            root.querySelectorAll('[data-pw-toggle]').forEach((btn) => btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.pwToggle);
                if (!input) return;
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.querySelector('[data-eye]').classList.toggle('hidden', !show);
                btn.querySelector('[data-eyeoff]').classList.toggle('hidden', show);
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            }));

            // Upload sertifikat: tampilkan nama file + dukung drag and drop
            const drop = document.getElementById('drop-sertifikat');
            if (drop) {
                const file = drop.querySelector('input[type=file]');
                const text = drop.querySelector('[data-drop-text]');
                const awal = text.innerHTML;
                const refresh = () => {
                    if (file.files && file.files.length) text.textContent = file.files[0].name;
                    else text.innerHTML = awal;
                };
                file.addEventListener('change', refresh);
                ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('border-emerald-500', 'bg-emerald-50/40'); }));
                ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('border-emerald-500', 'bg-emerald-50/40'); }));
                drop.addEventListener('drop', (e) => {
                    if (e.dataTransfer && e.dataTransfer.files.length) { file.files = e.dataTransfer.files; refresh(); }
                });
            }
        })();
    </script>
    @endverbatim
</x-layouts.guest>