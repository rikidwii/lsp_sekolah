<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\SkemaSertifikasi;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Illuminate\View\View;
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

        $nama = 'rekap-asesmen-'.str_replace('/', '-', $f['ta']).($f['gelombang'] ? '-'.$f['gelombang'] : '').'.csv';

        // Ekspor data peserta adalah aksi sensitif, jadi dicatat pada audit log.
        LogAktivitas::create([
            'user_id' => $request->user()->id,
            'aksi' => 'Mengekspor laporan rekapitulasi (CSV)',
            'deskripsi' => 'Tahun ajaran '.$f['ta'].($f['gelombang'] ? ', semester '.$f['gelombang'] : ''),
            'created_at' => now(),
        ]);

        return response()->streamDownload(function () use ($f) {
            $out = fopen('php://output', 'w');
            $tulis = fn (array $baris) => fputcsv($out, $baris, ';', '"', '\\');

            fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
            fwrite($out, "sep=;\r\n");      // agar Excel memakai titik koma sebagai pemisah

            $tulis([
                'No', 'Nama Asesi', 'NIS/NISN', 'Asal Sekolah', 'Kelas/Jurusan', 'Skema', 'Kode Skema',
                'Tanggal Penilaian', 'Skor Teori', 'Skor Praktik', 'Status Kelulusan', 'Asesor', 'Nomor Sertifikat',
            ]);

            $no = 0;
            foreach ($this->laporan->barisEkspor($f) as $r) {
                $tulis(array_map([$this, 'aman'], [
                    ++$no,
                    $r->asesi,
                    $r->nis_nisn,
                    $r->asal_sekolah,
                    $r->kelas_jurusan,
                    $r->nama_skema,
                    $r->kode_skema,
                    $r->tanggal,
                    $this->angka($r->skor_ujian_teori),
                    $this->angka($r->skor_ujian_praktik),
                    $r->status_kelulusan === 'kompeten' ? 'Kompeten' : 'Belum Kompeten',
                    $r->asesor,
                    $r->nomor_sertifikat,
                ]));
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function angka(mixed $v): ?string
    {
        return $v === null ? null : number_format((float) $v, 2, ',', '');
    }

    /** Mencegah CSV injection: sel yang diawali = + - @ dibaca Excel sebagai rumus. */
    private function aman(mixed $v): mixed
    {
        return is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }
}