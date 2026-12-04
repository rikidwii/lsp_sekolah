<?php

namespace Database\Seeders;

use App\Models\TempatUji;
use Illuminate\Database\Seeder;

class TukSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['Lab Komputer A', 'Gedung Teknologi R.201', 25, 'Standard Core i7'],
            ['Lab Komputer B', 'Gedung Teknologi R.202', 30, 'Standard Core i5'],
            ['Lab Jaringan', 'Gedung Teknologi R.203', 20, 'Perangkat jaringan & server'],
            ['Ruang Praktik Bisnis', 'Gedung Bisnis R.101', 30, 'Komputer & aplikasi akuntansi'],
        ];

        foreach ($data as [$nama, $lokasi, $kapasitas, $keterangan]) {
            TempatUji::updateOrCreate(
                ['nama' => $nama],
                ['lokasi' => $lokasi, 'kapasitas' => $kapasitas, 'keterangan' => $keterangan, 'status' => 'aktif']
            );
        }
    }
}