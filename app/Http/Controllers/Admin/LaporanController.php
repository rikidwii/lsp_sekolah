<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\SkemaSertifikasi;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan) {}

    public function index(Request $request): View
    {
        $f = $this->laporan->filter($request->query());

        return view('admin.laporan.index', [
            'title' => 'Laporan & Rekapitulasi',
            'f' => $f,
            'd' => $this->laporan->ringkasan($f),
            'taList' => $this->laporan->daftarTa(),
            'taSekarang' => LaporanService::taSekarang(),
            'skemaList' => SkemaSertifikasi::orderBy('nama_skema')->get(['id', 'nama_skema']),
            'ambang' => LaporanService::AMBANG_KELULUSAN,
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $f = $this->laporan->filter($request->query());
        $d = $this->laporan->ringkasan($f);
        $gel = ['' => 'Semua Gelombang', 'ganjil' => 'Semester Ganjil (Jul – Des)', 'genap' => 'Semester Genap (Jan – Jun)'];

        $nama = 'rekap-asesmen-'.str_replace('/', '-', $f['ta']).($f['gelombang'] ? '-'.$f['gelombang'] : '').'.xlsx';

        // Ekspor data peserta adalah aksi sensitif, jadi dicatat pada audit log.
        LogAktivitas::create([
            'user_id' => $request->user()->id,
            'aksi' => 'Mengekspor laporan rekapitulasi (Excel)',
            'deskripsi' => 'Tahun ajaran '.$f['ta'].($f['gelombang'] ? ', semester '.$f['gelombang'] : ''),
            'created_at' => now(),
        ]);

        $wb = new Spreadsheet;

        // 1. Ringkasan
        $s = $wb->getActiveSheet()->setTitle('Ringkasan');
        $r = 1;
        $this->baris($s, $r++, ['Laporan & Rekapitulasi Sertifikasi'], true);
        foreach ([
            ['Tahun Ajaran', $f['ta']],
            ['Gelombang', $gel[$f['gelombang']] ?? 'Semua Gelombang'],
            ['Diunduh', now()->locale('id')->translatedFormat('d F Y, H:i').' WIB'],
            ['', ''],
            ['Total Asesi', (int) $d['total']],
            ['Total Asesi TA Lalu', (int) $d['total_lalu']],
            ['Kompeten', (int) $d['kompeten']],
            ['Persentase Kompeten (%)', round((float) $d['persen_lulus'], 1)],
            ['Belum Kompeten', (int) $d['bk']],
            ['Persentase Belum Kompeten (%)', round((float) $d['persen_bk'], 1)],
            ['Jumlah Skema dengan BK', (int) $d['skema_bk']],
            ['Rata-rata Skor', $d['rata'] !== null ? round((float) $d['rata'], 1) : '-'],
            ['Rata-rata Skor Teori', $d['teori'] !== null ? round((float) $d['teori'], 1) : '-'],
            ['Rata-rata Skor Praktik', $d['praktik'] !== null ? round((float) $d['praktik'], 1) : '-'],
            ['Sertifikat Terbit', (int) $d['sertifikat']],
            ['Sertifikat dari yang Kompeten (%)', round((float) $d['persen_sertifikat'], 1)],
        ] as $baris) {
            $this->baris($s, $r++, $baris);
        }

        // 2. Per skema
        $s = $wb->createSheet()->setTitle('Per Skema');
        $this->baris($s, 1, ['Skema', 'Singkatan', 'Jumlah Asesi', 'Tingkat Kelulusan (%)', 'Status Ambang'], true);
        foreach ($d['per_skema'] as $i => $k) {
            $this->baris($s, $i + 2, [
                $k['nama'], $k['singkatan'], (int) $k['total'], round((float) $k['persen'], 1),
                $k['persen'] >= LaporanService::AMBANG_KELULUSAN ? 'Memenuhi' : 'Di bawah ambang',
            ]);
        }

        // 3. Tren bulanan
        $s = $wb->createSheet()->setTitle('Tren Bulanan');
        $this->baris($s, 1, ['Bulan', 'Total Peserta', 'Kompeten', 'Kelulusan (%)'], true);
        foreach (array_values($d['bulan']) as $i => $b) {
            $this->baris($s, $i + 2, [
                $b['panjang'], (int) $b['total'], (int) $b['kompeten'],
                $b['total'] > 0 ? round($b['kompeten'] / $b['total'] * 100, 1) : '-',
            ]);
        }

        // 4. Data asesi (semua kolom)
        $s = $wb->createSheet()->setTitle('Data Asesi');
        $this->baris($s, 1, [
            'No', 'Nama Asesi', 'NIS/NISN', 'Asal Sekolah', 'Kelas/Jurusan', 'Skema', 'Kode Skema',
            'Tanggal Penilaian', 'Skor Teori', 'Skor Praktik', 'Status Kelulusan', 'Asesor', 'Nomor Sertifikat',
        ], true);

        $baris = 2;
        foreach ($this->laporan->barisEkspor($f) as $x) {
            $this->baris($s, $baris, [
                $baris - 1,
                $x->asesi, $x->nis_nisn, $x->asal_sekolah, $x->kelas_jurusan,
                $x->nama_skema, $x->kode_skema, $x->tanggal,
                $x->skor_ujian_teori !== null ? (float) $x->skor_ujian_teori : '-',
                $x->skor_ujian_praktik !== null ? (float) $x->skor_ujian_praktik : '-',
                $x->status_kelulusan === 'kompeten' ? 'Kompeten' : 'Belum Kompeten',
                $x->asesor, $x->nomor_sertifikat,
            ]);
            $baris++;
        }
        $s->freezePane('A2');

        foreach ($wb->getAllSheets() as $sheet) {
            foreach (range(1, Coordinate::columnIndexFromString($sheet->getHighestColumn())) as $i) {
                $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
            }
        }
        $wb->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($wb) {
            (new Xlsx($wb))->save('php://output');
        }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Request $request)
    {
        $f = $this->laporan->filter($request->query());

        LogAktivitas::create([
            'user_id' => $request->user()->id,
            'aksi' => 'Mengekspor laporan rekapitulasi (PDF)',
            'deskripsi' => 'Tahun ajaran '.$f['ta'].($f['gelombang'] ? ', semester '.$f['gelombang'] : ''),
            'created_at' => now(),
        ]);

        $nama = 'laporan-asesmen-'.str_replace('/', '-', $f['ta']).($f['gelombang'] ? '-'.$f['gelombang'] : '').'.pdf';

        return Pdf::loadView('admin.laporan.pdf', [
            'f' => $f,
            'd' => $this->laporan->ringkasan($f),
            'ambang' => LaporanService::AMBANG_KELULUSAN,
            'pembuat' => $request->user()->name,
        ])->setPaper('a4', 'portrait')->download($nama);
    }

    /** Tulis satu baris. Teks selalu disimpan sebagai string, jadi aman dari rumus dan NISN tidak jadi angka ilmiah. */
    private function baris(Worksheet $s, int $r, array $nilai, bool $tebal = false): void
    {
        foreach (array_values($nilai) as $i => $v) {
            $sel = Coordinate::stringFromColumnIndex($i + 1).$r;

            if (is_int($v) || is_float($v)) {
                $s->setCellValue($sel, $v);
            } else {
                $s->setCellValueExplicit($sel, ($v === null || $v === '') ? '-' : (string) $v, DataType::TYPE_STRING);
            }
        }

        if ($tebal) {
            $akhir = Coordinate::stringFromColumnIndex(max(count($nilai), 1)).$r;
            $s->getStyle("A{$r}:{$akhir}")->getFont()->setBold(true);
        }
    }
}