{{-- resources/views/asesor/asesi/nilai.blade.php --}}
@php
    $a = 'fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    $ic = [
        'back'     => '<path d="M19 12H5m0 0 6-6m-6 6 6 6"/>',
        'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
        'cal'      => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'pin'      => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'monitor'  => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'note'     => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.4 2.6a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'trash'    => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6h14z"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    ];

    $namaAsesi = $asesi?->name ?? 'Asesi';
    $nisAsesi = $profile?->nis_nisn ?: '-';
    $sekolahAsesi = $profile?->asal_sekolah ?: '-';
    $fotoAsesi = $asesi?->foto_profil ? asset('storage/' . $asesi->foto_profil) : null;
    $inisial = collect(preg_split('/\s+/', trim($namaAsesi)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');

    $namaSkema = $skema?->nama_skema ?? 'Skema Sertifikasi';
    $kodeSkema = $skema?->kode_skema ?? '';
    $tanggalJadwal = $jadwal?->tanggal ? \Carbon\Carbon::parse($jadwal->tanggal)->locale('id')->translatedFormat('d M Y') : 'Belum dijadwalkan';
    $jamJadwal = ($jadwal?->jam_mulai && $jadwal?->jam_selesai)
        ? substr((string) $jadwal->jam_mulai, 0, 5) . ' - ' . substr((string) $jadwal->jam_selesai, 0, 5) . ' WIB'
        : '-';
    $lokasiJadwal = $jadwal?->lokasi ?? 'Belum ditentukan';

    $totalUnits = $units->count();
    $terisiAwal = 0;
    foreach ($units as $u) {
        $oldH = old("unit.{$u->id}.hasil");
        $curH = $oldH ?? ($detailMap->get($u->id)?->hasil ?? null);
        if (in_array($curH, ['kompeten', 'belum_kompeten'], true)) {
            $terisiAwal++;
        }
    }
    $persenAwal = $totalUnits > 0 ? round(($terisiAwal / $totalUnits) * 100) : 100;

    $rekomendasiVal = old('rekomendasi', $penilaian?->status_kelulusan === 'belum_kompeten' ? 'belum_kompeten' : 'kompeten');
    $skorTeoriVal = old('skor_ujian_teori', $penilaian?->skor_ujian_teori);
    $skorPraktikVal = old('skor_ujian_praktik', $penilaian?->skor_ujian_praktik);
    $catatanUmumVal = old('catatan_asesor', $penilaian?->catatan_asesor);
@endphp

<x-layouts.app :title="$title ?? 'Detail Penilaian Asesi'">
<div id="detail-penilaian-page" class="max-w-[1100px] pb-28 space-y-5">

    {{-- Kembali ke Daftar Asesi --}}
    <div>
        <a href="{{ route('asesor.asesi.index') }}"
           class="inline-flex items-center gap-2 text-xs font-semibold text-slate-500 hover:text-[#0b5a49] transition-colors">
            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['back'] !!}</svg> Kembali ke Daftar Asesi
        </a>
    </div>

    {{-- Notifikasi sukses & error --}}
    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800">
            <p class="font-bold">Periksa kembali isian penilaian:</p>
            <ul class="mt-1 list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Kartu Header Profil & Jadwal Asesi --}}
    <section class="rounded-2xl border border-emerald-200/80 bg-gradient-to-r from-emerald-50/80 via-white to-teal-50/60 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4">
                <div class="relative shrink-0">
                    @if ($fotoAsesi)
                        <img src="{{ $fotoAsesi }}" alt="Foto {{ $namaAsesi }}"
                             class="w-16 h-16 rounded-2xl object-cover border border-emerald-200 shadow-xs">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-[#0b5a49] text-white font-bold text-lg grid place-items-center shadow-xs">
                            {{ $inisial }}
                        </div>
                    @endif
                    <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-white border border-emerald-200 text-[#0b5a49] grid place-items-center shadow-xs">
                        <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['check'] !!}</svg>
                    </span>
                </div>

                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">{{ $namaAsesi }}</h1>
                        <span class="rounded-md bg-emerald-100/80 px-2.5 py-0.5 text-[11px] font-semibold text-[#0b5a49]">
                            NIS: {{ $nisAsesi }}
                        </span>
                        <span class="rounded-md bg-white border border-slate-200 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">
                            {{ $sekolahAsesi }}
                        </span>
                    </div>

                    <p class="text-sm font-semibold text-[#0b5a49]">
                        Skema: {{ $namaSkema }} @if ($kodeSkema)<span class="text-xs font-normal text-slate-500">({{ $kodeSkema }})</span>@endif
                    </p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/90 border border-slate-200/80 px-2.5 py-1">
                            <svg class="w-3.5 h-3.5 text-emerald-700" {!! $a !!}>{!! $ic['cal'] !!}</svg> {{ $tanggalJadwal }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/90 border border-slate-200/80 px-2.5 py-1">
                            <svg class="w-3.5 h-3.5 text-emerald-700" {!! $a !!}>{!! $ic['clock'] !!}</svg> {{ $jamJadwal }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/90 border border-slate-200/80 px-2.5 py-1">
                            <svg class="w-3.5 h-3.5 text-emerald-700" {!! $a !!}>{!! $ic['pin'] !!}</svg> TUK: {{ $lokasiJadwal }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-white px-4 py-3 text-center shrink-0 self-start lg:self-center">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Status Asesmen</p>
                <p class="mt-1 text-sm font-bold text-[#0b5a49]">
                    @if ($penilaian?->status_kelulusan === 'kompeten')
                        Kompeten
                    @elseif ($penilaian?->status_kelulusan === 'belum_kompeten')
                        Belum Kompeten
                    @elseif ($pendaftaran->status === 'selesai')
                        Selesai Pengujian
                    @else
                        Menunggu / Proses
                    @endif
                </p>
                <p class="mt-0.5 text-[11px] text-slate-400">FR.IA.05 &amp; FR.AK-02</p>
            </div>
        </div>
    </section>

    {{-- Form Utama Detail Penilaian --}}
    <form id="form-detail-penilaian" method="POST" action="{{ route('asesor.penilaian.store', $pendaftaran->id) }}"
          enctype="multipart/form-data" class="space-y-5">
        @csrf

        {{-- Input Skor Asesmen Manual (FR.IA.05 & Observasi) --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-slate-100">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                        <h2 class="text-sm sm:text-base font-bold uppercase tracking-wide text-slate-900">
                            Input Skor Asesmen Manual (FR.IA.05 &amp; Observasi)
                        </h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Masukkan akumulasi hasil evaluasi lembar tes tertulis/lisan dan tes performa praktik mandiri.
                    </p>
                </div>
                <span class="self-start rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-[#0b5a49]">
                    Skala Standar 0 - 100
                </span>
            </div>

            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-sky-200/80 bg-sky-50/40 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-sky-900">
                            <svg class="w-4 h-4 text-sky-700" {!! $a !!}>{!! $ic['book'] !!}</svg> Skor Ujian Teori / Tertulis
                        </span>
                        <span class="rounded-md bg-white border border-sky-200 px-2 py-0.5 text-[11px] font-semibold text-sky-800">
                            Passing Grade: 75
                        </span>
                    </div>
                    <div class="mt-3 flex items-center gap-2 rounded-xl border border-sky-200 bg-white px-3.5 py-2 focus-within:border-[#0b5a49] focus-within:ring-2 focus-within:ring-emerald-100">
                        <input type="number" step="0.01" min="0" max="100" name="skor_ujian_teori"
                               value="{{ $skorTeoriVal }}" placeholder="0 - 100"
                               class="w-full text-2xl font-bold text-sky-700 placeholder:text-slate-300 focus:outline-none tabular-nums">
                        <span class="text-xs font-medium text-slate-400 shrink-0">/ 100 Poin</span>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">
                        Nilai ujian tertulis/teori pilihan ganda &amp; esai diisi langsung oleh Asesor.
                    </p>
                </div>

                <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-emerald-950">
                            <svg class="w-4 h-4 text-[#0b5a49]" {!! $a !!}>{!! $ic['monitor'] !!}</svg> Skor Ujian Praktik / Observasi Demonstrasi
                        </span>
                        <span class="rounded-md bg-white border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-[#0b5a49]">
                            Passing Grade: 80
                        </span>
                    </div>
                    <div class="mt-3 flex items-center gap-2 rounded-xl border border-emerald-200 bg-white px-3.5 py-2 focus-within:border-[#0b5a49] focus-within:ring-2 focus-within:ring-emerald-100">
                        <input type="number" step="0.01" min="0" max="100" name="skor_ujian_praktik"
                               value="{{ $skorPraktikVal }}" placeholder="0 - 100"
                               class="w-full text-2xl font-bold text-[#0b5a49] placeholder:text-slate-300 focus:outline-none tabular-nums">
                        <span class="text-xs font-medium text-slate-400 shrink-0">/ 100 Poin</span>
                    </div>
                    <p class="mt-2 text-[11px] text-slate-500">
                        Nilai hasil verifikasi unjuk kerja praktik laboratorium &amp; demonstrasi langsung.
                    </p>
                </div>
            </div>
        </section>

        {{-- Daftar Unit Kompetensi / KUK --}}
        <div class="space-y-4">
            @forelse ($units as $idx => $unit)
                @php
                    $existingDetail = $detailMap->get($unit->id);
                    $hasilUnit = old("unit.{$unit->id}.hasil", $existingDetail?->hasil);
                    $catatanUnit = old("unit.{$unit->id}.catatan", $existingDetail?->catatan);
                    $buktiPath = $existingDetail?->bukti_file;
                @endphp

                <section class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                    {{-- Header Unit Kompetensi --}}
                    <div class="bg-[#0b5a49] text-white px-5 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider">
                                    Unit Kompetensi Ke-{{ $idx + 1 }} Dari {{ $totalUnits }}
                                </span>
                                <span class="text-xs text-emerald-100">{{ $kodeSkema ?: $namaSkema }}</span>
                            </div>
                            <h3 class="mt-1.5 text-base sm:text-lg font-bold tracking-tight">
                                Kode Unit: {{ $unit->kode_unit }}
                            </h3>
                            <p class="text-xs sm:text-sm text-emerald-50/90">
                                Judul Unit: {{ $unit->judul_unit }}
                            </p>
                        </div>

                        <span class="self-start sm:self-center rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-xs font-semibold">
                            Unit #{{ $unit->urutan ?: ($idx + 1) }}
                        </span>
                    </div>

                    {{-- Body Kriteria / Penilaian Unit --}}
                    <div class="p-5 sm:p-6 space-y-5">
                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 pb-4 border-b border-slate-100">
                            <div class="flex items-start gap-3">
                                <span class="w-7 h-7 rounded-full bg-emerald-100 text-[#0b5a49] text-xs font-bold grid place-items-center shrink-0 mt-0.5">
                                    {{ $idx + 1 }}.1
                                </span>
                                <div>
                                    <h4 class="text-sm sm:text-base font-bold text-slate-900">{{ $unit->judul_unit }}</h4>
                                    <p class="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                        <span class="font-semibold text-slate-800">Kriteria Unjuk Kerja (KUK):</span>
                                        {{ $unit->kriteria_penilaian ?: 'Verifikasi pencapaian elemen kompetensi sesuai standar skema sertifikasi.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0" data-unit-toggle>
                                <input type="hidden" name="unit[{{ $unit->id }}][hasil]" value="{{ $hasilUnit }}" data-hasil-input>
                                <button type="button" data-pick-hasil="belum_kompeten"
                                        class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $hasilUnit === 'belum_kompeten' ? 'border-amber-300 bg-amber-50 text-amber-800 ring-2 ring-amber-100' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                                    <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['x'] !!}</svg> Belum Kompeten (BK)
                                </button>
                                <button type="button" data-pick-hasil="kompeten"
                                        class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer {{ $hasilUnit === 'kompeten' ? 'border-[#0b5a49] bg-[#0b5a49] text-white shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:bg-emerald-50 hover:text-[#0b5a49]' }}">
                                    <svg class="w-3.5 h-3.5" {!! $a !!}>{!! $ic['check'] !!}</svg> Kompeten (K)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            {{-- Catatan Asesor --}}
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <label class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-700">
                                        <svg class="w-3.5 h-3.5 text-[#0b5a49]" {!! $a !!}>{!! $ic['note'] !!}</svg> Catatan Asesor (Opsional)
                                    </label>
                                    <span class="text-[11px] text-slate-400">Feedback verifikasi KUK</span>
                                </div>
                                <textarea name="unit[{{ $unit->id }}][catatan]" rows="3"
                                          placeholder="Tambahkan catatan khusus untuk kriteria ini... contoh: Asesi mampu menjelaskan alur dan demonstrasi dengan tepat."
                                          class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100 resize-none">{{ $catatanUnit }}</textarea>
                            </div>

                            {{-- Bukti Fisik / Foto --}}
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-700">
                                        <svg class="w-3.5 h-3.5 text-[#0b5a49]" {!! $a !!}>{!! $ic['upload'] !!}</svg> Bukti Fisik / Foto (Opsional)
                                    </span>
                                    <span class="text-[11px] text-slate-400">Maksimal 5MB (PDF/JPG/PNG)</span>
                                </div>

                                @if ($buktiPath)
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-9 h-9 rounded-lg bg-emerald-100 text-[#0b5a49] grid place-items-center shrink-0">
                                                <svg class="w-4 h-4" {!! $a !!}>{!! $ic['file'] !!}</svg>
                                            </span>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-slate-800 truncate">{{ basename($buktiPath) }}</p>
                                                <p class="text-[11px] text-emerald-700">Terlampir di penyimpanan</p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <a href="{{ asset('storage/' . $buktiPath) }}" target="_blank" rel="noopener"
                                               title="Lihat file bukti"
                                               class="w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:text-[#0b5a49] grid place-items-center transition-colors">
                                                <svg class="w-4 h-4" {!! $a !!}>{!! $ic['eye'] !!}</svg>
                                            </a>
                                            @if ($existingDetail)
                                                <button type="submit" form="form-hapus-bukti-{{ $existingDetail->id }}"
                                                        onclick="return confirm('Hapus file bukti ini?')"
                                                        title="Hapus file bukti"
                                                        class="w-8 h-8 rounded-lg border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 grid place-items-center transition-colors cursor-pointer">
                                                    <svg class="w-4 h-4" {!! $a !!}>{!! $ic['trash'] !!}</svg>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <label class="flex flex-col items-center justify-center rounded-xl border border-dashed border-emerald-300 bg-emerald-50/30 hover:bg-emerald-50/70 px-4 py-4 text-center cursor-pointer transition-colors">
                                        <span class="w-8 h-8 rounded-full bg-emerald-100 text-[#0b5a49] grid place-items-center mb-1.5">
                                            <svg class="w-4 h-4" {!! $a !!}>{!! $ic['upload'] !!}</svg>
                                        </span>
                                        <span data-file-label class="text-xs font-bold text-slate-700">Klik untuk pilih berkas Bukti</span>
                                        <span class="text-[11px] text-slate-400 mt-0.5">Dokumentasi foto kerja atau lembar observasi fisik</span>
                                        <input type="file" name="unit[{{ $unit->id }}][bukti_file]" accept=".pdf,.jpg,.jpeg,.png"
                                               class="sr-only" data-bukti-input>
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada unit kompetensi pada skema ini.</p>
                    <p class="mt-1 text-xs text-slate-400">Anda tetap dapat mengisi skor asesmen dan rekomendasi keputusan FR.AK-02 di bawah.</p>
                </div>
            @endforelse
        </div>

        {{-- Rekomendasi Keputusan Asesor (Form FR.AK-02) --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-emerald-50 text-[#0b5a49] grid place-items-center">
                    <svg class="w-4 h-4" {!! $a !!}>{!! $ic['shield'] !!}</svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold uppercase tracking-wide text-slate-900">
                        Rekomendasi Keputusan Asesor (Form FR.AK-02)
                    </h2>
                    <p class="text-xs text-slate-500">
                        Berikan rekomendasi akhir berdasarkan keseluruhan unjuk kerja portofolio, teori, dan demonstrasi praktik.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5" data-rekomendasi-group>
                <label data-rekomendasi-card="kompeten"
                       class="flex items-start gap-3 rounded-2xl border-2 p-4 cursor-pointer transition-all active:bg-emerald-200/70 active:border-emerald-700 {{ $rekomendasiVal === 'kompeten' ? 'border-[#0b5a49] bg-emerald-100/90 ring-4 ring-emerald-200/80 shadow-xs' : 'border-emerald-400 bg-white hover:border-emerald-600 hover:bg-emerald-50/80' }}">
                    <input type="radio" name="rekomendasi" value="kompeten" @checked($rekomendasiVal === 'kompeten')
                           class="mt-1 accent-[#0b5a49]">
                    <div>
                        <span class="text-sm font-bold text-[#0b5a49]">Kompeten (K)</span>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Asesi telah memenuhi seluruh kriteria unjuk kerja unit kompetensi yang dipersyaratkan.
                        </p>
                    </div>
                </label>

                <label data-rekomendasi-card="belum_kompeten"
                       class="flex items-start gap-3 rounded-2xl border-2 p-4 cursor-pointer transition-all active:bg-orange-200/70 active:border-orange-700 {{ $rekomendasiVal === 'belum_kompeten' ? 'border-orange-600 bg-orange-100/90 ring-4 ring-orange-200/80 shadow-xs' : 'border-orange-400 bg-white hover:border-orange-500 hover:bg-orange-50/80' }}">
                    <input type="radio" name="rekomendasi" value="belum_kompeten" @checked($rekomendasiVal === 'belum_kompeten')
                           class="mt-1 accent-orange-600">
                    <div>
                        <span class="text-sm font-bold text-orange-700">Belum Kompeten (BK)</span>
                        <p class="mt-0.5 text-xs text-slate-600">
                            Terdapat satu atau lebih elemen KUK yang belum memenuhi standar unjuk kerja.
                        </p>
                    </div>
                </label>
            </div>

            <div>
                <label class="block mb-1.5 text-xs font-semibold text-slate-700">Catatan Keseluruhan Asesor (Opsional)</label>
                <textarea name="catatan_asesor" rows="2" placeholder="Catatan umum hasil asesmen untuk asesi / komite teknis..."
                          class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-[#0b5a49] focus:outline-none focus:ring-2 focus:ring-emerald-100 resize-none">{{ $catatanUmumVal }}</textarea>
            </div>
        </section>

        {{-- Sticky Footer Progress & Submit Penilaian --}}
        <div class="fixed bottom-0 left-0 right-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur-xs shadow-[0_-4px_20px_rgba(15,23,42,.06)]">
            <div class="mx-auto max-w-[1100px] px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0 flex-1 max-w-md">
                    <div class="flex items-center gap-2 text-xs">
                        <span class="font-bold uppercase tracking-wide text-slate-500">Progress Penilaian</span>
                        <span id="dp-progress-teks" class="rounded-md bg-emerald-100 px-2 py-0.5 font-bold text-[#0b5a49] tabular-nums">
                            {{ $terisiAwal }} / {{ $totalUnits }} Unit Terisi ({{ $persenAwal }}%)
                        </span>
                    </div>
                    <div class="mt-1.5 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div id="dp-progress-bar" class="h-full rounded-full bg-[#0b5a49] transition-all duration-200"
                             style="width: {{ $persenAwal }}%"></div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4">
                    <div class="hidden md:block text-right">
                        <p class="text-[11px] text-slate-400">Status Pengambilan Keputusan:</p>
                        <p class="text-xs font-semibold text-[#0b5a49]">Siap Diserahkan ke Komite Teknis LSP</p>
                    </div>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0b5a49] hover:bg-[#074237] px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition-colors cursor-pointer">
                        <svg class="w-4 h-4" {!! $a !!}>{!! $ic['check'] !!}</svg> Submit Penilaian
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Form terpisah hapus bukti per unit --}}
    @foreach ($detailMap as $det)
        @if ($det->bukti_file)
            <form id="form-hapus-bukti-{{ $det->id }}" method="POST"
                  action="{{ route('asesor.penilaian.bukti.destroy', $det->id) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    @endforeach
</div>

<script>
(() => {
    const root = document.getElementById('detail-penilaian-page');
    if (!root) return;

    const totalUnits = {{ $totalUnits }};
    const progressTeks = document.getElementById('dp-progress-teks');
    const progressBar = document.getElementById('dp-progress-bar');

    const updateProgress = () => {
        if (!progressTeks || !progressBar) return;
        if (totalUnits === 0) {
            progressTeks.textContent = '0 / 0 Unit Terisi (100%)';
            progressBar.style.width = '100%';
            return;
        }
        const inputs = [...root.querySelectorAll('[data-hasil-input]')];
        const filled = inputs.filter((i) => i.value === 'kompeten' || i.value === 'belum_kompeten').length;
        const pct = Math.round((filled / totalUnits) * 100);
        progressTeks.textContent = `${filled} / ${totalUnits} Unit Terisi (${pct}%)`;
        progressBar.style.width = `${pct}%`;
    };

    root.querySelectorAll('[data-unit-toggle]').forEach((wrap) => {
        const hiddenInput = wrap.querySelector('[data-hasil-input]');
        const btnBK = wrap.querySelector('[data-pick-hasil="belum_kompeten"]');
        const btnK = wrap.querySelector('[data-pick-hasil="kompeten"]');

        const paint = (val) => {
            if (hiddenInput) hiddenInput.value = val || '';

            if (btnBK) {
                btnBK.className = 'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer ' +
                    (val === 'belum_kompeten'
                        ? 'border-amber-300 bg-amber-50 text-amber-800 ring-2 ring-amber-100'
                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50');
            }
            if (btnK) {
                btnK.className = 'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition-colors cursor-pointer ' +
                    (val === 'kompeten'
                        ? 'border-[#0b5a49] bg-[#0b5a49] text-white shadow-xs'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-emerald-50 hover:text-[#0b5a49]');
            }
            updateProgress();
        };

        btnBK?.addEventListener('click', () => paint(hiddenInput?.value === 'belum_kompeten' ? '' : 'belum_kompeten'));
        btnK?.addEventListener('click', () => paint(hiddenInput?.value === 'kompeten' ? '' : 'kompeten'));
    });

    root.querySelectorAll('[data-bukti-input]').forEach((inp) => {
        inp.addEventListener('change', () => {
            const label = inp.closest('label')?.querySelector('[data-file-label]');
            if (label && inp.files && inp.files[0]) {
                label.textContent = `Berkas dipilih: ${inp.files[0].name}`;
            }
        });
    });

    const rekGroup = root.querySelector('[data-rekomendasi-group]');
    if (rekGroup) {
        const rekBase = 'flex items-start gap-3 rounded-2xl border-2 p-4 cursor-pointer transition-all ';
        const rekStyle = {
            kompeten: {
                active: 'active:bg-emerald-200/70 active:border-emerald-700 border-[#0b5a49] bg-emerald-100/90 ring-4 ring-emerald-200/80 shadow-xs',
                idle: 'active:bg-emerald-200/70 active:border-emerald-700 border-emerald-400 bg-white hover:border-emerald-600 hover:bg-emerald-50/80',
            },
            belum_kompeten: {
                active: 'active:bg-orange-200/70 active:border-orange-700 border-orange-600 bg-orange-100/90 ring-4 ring-orange-200/80 shadow-xs',
                idle: 'active:bg-orange-200/70 active:border-orange-700 border-orange-400 bg-white hover:border-orange-500 hover:bg-orange-50/80',
            },
        };
        const paintRekomendasi = () => {
            const checkedVal = rekGroup.querySelector('input[name="rekomendasi"]:checked')?.value || '';
            rekGroup.querySelectorAll('[data-rekomendasi-card]').forEach((card) => {
                const key = card.dataset.rekomendasiCard;
                if (!rekStyle[key]) return;
                card.className = rekBase + (checkedVal === key ? rekStyle[key].active : rekStyle[key].idle);
            });
        };
        rekGroup.querySelectorAll('input[name="rekomendasi"]').forEach((r) => {
            r.addEventListener('change', paintRekomendasi);
        });
    }
})();
</script>
</x-layouts.app>                                                        