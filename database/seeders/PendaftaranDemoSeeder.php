<?php

namespace Database\Seeders;

use App\Models\AsesiProfile;
use App\Models\Pendaftaran;
use App\Models\SkemaSertifikasi;
use App\Models\User;
use Illuminate\Database\Seeder;

class PendaftaranDemoSeeder extends Seeder
{
    public function run(): void
    {
        $skemaAktif = SkemaSertifikasi::where('status', 'aktif')->orderBy('id')->take(3)->get();

        if ($skemaAktif->isEmpty()) {
            $this->command?->warn('Belum ada skema aktif. Jalankan SkemaSeeder dulu.');

            return;
        }

        $nama = ['Ahmad Ramadhan', 'Siti Nurhaliza', 'Budi Perkasa', 'Dimas Wahyu', 'Clarissa Aurelia', 'Rizky Pratama',
            'Nadia Safitri', 'Farhan Hidayat', 'Putri Maharani', 'Galih Prasetyo', 'Anisa Rahmawati', 'Bayu Saputra'];

        foreach ($nama as $i => $n) {
            $no = $i + 1;

            $user = User::updateOrCreate(
                ['email' => "asesi.demo{$no}@lsp.test"],
                [
                    'name' => $n,
                    'password' => 'password123',
                    'phone' => '08123456'.str_pad((string) $no, 4, '0', STR_PAD_LEFT),
                    'role' => 'asesi',
                    'status' => 'aktif',
                    'email_verified_at' => now(),
                ]
            );

            AsesiProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nis_nisn' => '0099'.str_pad((string) $no, 6, '0', STR_PAD_LEFT),
                    'asal_sekolah' => 'SMK Negeri 1 (data demo)',
                    'kelas_jurusan' => $no % 2 ? 'XII RPL 1' : 'XII RPL 2',
                ]
            );

            foreach ($skemaAktif as $k => $skema) {
                if ((($i + $k * 4) % 12) >= 8) {
                    continue;
                }

                Pendaftaran::firstOrCreate(
                    ['kode_pendaftaran' => "PND-DEMO-{$skema->id}-{$no}"],
                    ['asesi_id' => $user->id, 'skema_id' => $skema->id, 'status' => 'terverifikasi', 'tanggal_daftar' => today()]
                );
            }
        }
    }
}