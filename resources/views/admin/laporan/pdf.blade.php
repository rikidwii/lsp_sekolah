@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $p = fn ($v) => number_format((float) $v, 1, ',', '.');
    $gelLabel = ['' => 'Semua Gelombang', 'ganjil' => 'Semester Ganjil (Jul – Des)', 'genap' => 'Semester Genap (Jan – Jun)'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
    h1 { font-size: 18px; margin: 0; color: #065f46; }
    h2 { font-size: 13px; margin: 22px 0 8px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #ecfdf5; text-align: left; font-size: 10px; text-transform: uppercase; }
    th, td { padding: 6px 8px; border: 1px solid #e2e8f0; }
    .r { text-align: right; }
    .bar { background: #e2e8f0; height: 8px; }
    .bar div { height: 8px; }
</style>
</head>
<body>
    <h1>Laporan & Rekapitulasi Sertifikasi</h1>
    <p class="muted">
        Tahun Ajaran {{ $f['ta'] }} · {{ $gelLabel[$f['gelombang']] ?? 'Semua Gelombang' }}<br>
        Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB oleh {{ $pembuat }}
    </p>

    <h2>Ringkasan</h2>
    <table>
        <tr><th>Total Asesi</th><th>Kompeten</th><th>Belum Kompeten</th><th>Rata-rata Skor</th><th>Sertifikat Terbit</th></tr>
        <tr>
            <td>{{ $n($d['total']) }}</td>
            <td>{{ $n($d['kompeten']) }} ({{ $p($d['persen_lulus']) }}%)</td>
            <td>{{ $n($d['bk']) }} ({{ $p($d['persen_bk']) }}%)</td>
            <td>{{ $d['rata'] !== null ? $p($d['rata']) : '-' }} (Teori {{ $d['teori'] !== null ? $p($d['teori']) : '-' }} · Praktik {{ $d['praktik'] !== null ? $p($d['praktik']) : '-' }})</td>
            <td>{{ $n($d['sertifikat']) }} ({{ $p($d['persen_sertifikat']) }}%)</td>
        </tr>
    </table>

    <h2>Tingkat Kelulusan per Skema Sertifikasi <span class="muted">(ambang min. {{ $ambang }}%)</span></h2>
    <table>
        <tr><th>Skema</th><th class="r">Asesi</th><th class="r">Kelulusan</th><th style="width:30%">Grafik</th></tr>
        @forelse ($d['per_skema'] as $s)
            @php $lolos = $s['persen'] >= $ambang; @endphp
            <tr>
                <td>{{ $s['nama'] }}</td>
                <td class="r">{{ $n($s['total']) }}</td>
                <td class="r"><b>{{ $p($s['persen']) }}%</b></td>
                <td><div class="bar"><div style="width: {{ min(100, $s['persen']) }}%; background: {{ $lolos ? '#047857' : '#f59e0b' }}"></div></div></td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Belum ada data.</td></tr>
        @endforelse
    </table>

    <h2>Tren per Bulan</h2>
    <table>
        <tr><th>Bulan</th><th class="r">Total Peserta</th><th class="r">Kompeten</th><th class="r">Kelulusan</th></tr>
        @foreach ($d['bulan'] as $b)
            <tr>
                <td>{{ $b['panjang'] }}</td>
                <td class="r">{{ $n($b['total']) }}</td>
                <td class="r">{{ $n($b['kompeten']) }}</td>
                <td class="r">{{ $b['total'] > 0 ? $p($b['kompeten'] / $b['total'] * 100).'%' : '-' }}</td>
            </tr>
        @endforeach
    </table>

    <p class="muted" style="margin-top:18px">Rekap hanya menghitung penilaian yang sudah diputuskan. Data lengkap per asesi tersedia di ekspor Excel.</p>
</body>
</html>