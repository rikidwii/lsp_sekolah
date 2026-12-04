<?php

namespace Database\Seeders;

use App\Models\SkemaSertifikasi;
use App\Models\UnitKompetensi;
use App\Models\User;
use Illuminate\Database\Seeder;

class SkemaSeeder extends Seeder
{
    public function run(): void
    {
        SkemaSertifikasi::whereIn('kode_skema', ['SKM-001', 'SKM-002', 'SKM-003'])->delete();

        $adminId = User::where('role', 'admin')->value('id');

        $asesorIds = User::where('role', 'asesor')
            ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))
            ->pluck('id');

        $data = [
            ['SKM-RPL-001', 'Rekayasa Perangkat Lunak', 'Teknologi Informasi', 'aktif'],
            ['SKM-TKJ-002', 'Teknik Komputer & Jaringan', 'Teknologi Informasi', 'aktif'],
            ['SKM-AKL-003', 'Akuntansi Keuangan Lembaga', 'Bisnis & Manajemen', 'nonaktif'],
            ['SKM-DKV-004', 'Desain Komunikasi Visual', 'Seni & Ekonomi Kreatif', 'aktif'],
            ['SKM-TKRO-005', 'Teknik Kendaraan Ringan Otomotif', 'Teknik & Rekayasa', 'aktif'],
            ['SKM-MPLB-006', 'Manajemen Perkantoran & Layanan Bisnis', 'Bisnis & Manajemen', 'nonaktif'],
            ['SKM-JWD-007', 'Junior Web Developer', 'Teknologi Informasi', 'aktif'],
        ];

        foreach ($data as [$kode, $nama, $kategori, $status]) {
            $skema = SkemaSertifikasi::updateOrCreate(
                ['kode_skema' => $kode],
                [
                    'nama_skema' => $nama,
                    'kategori' => $kategori,
                    'jenis_skema' => 'kkni',
                    'deskripsi' => "Skema sertifikasi kompetensi {$nama}.",
                    'kuota_gelombang' => 30,
                    'batas_daftar' => now()->addMonth(),
                    'tanggal_pelaksanaan' => now()->addMonth()->addDay(),
                    'waktu_mulai' => '08:00',
                    'status' => $status,
                    'dibuat_oleh' => $adminId,
                    'diperbarui_oleh' => $adminId,
                    'diperbarui_pada' => now(),
                ]
            );

            foreach (range(1, 5) as $i) {
                UnitKompetensi::updateOrCreate(
                    ['skema_id' => $skema->id, 'kode_unit' => "{$kode}-U0{$i}"],
                    [
                        'judul_unit' => "Unit Kompetensi {$i}",
                        'standar_rujukan' => 'SKKNI Kemnaker',
                        'jumlah_elemen' => 3,
                        'urutan' => $i,
                    ]
                );
            }

            if ($asesorIds->isNotEmpty()) {
                $skema->asesor()->syncWithoutDetaching($asesorIds->take(3));
            }
        }
    }
}