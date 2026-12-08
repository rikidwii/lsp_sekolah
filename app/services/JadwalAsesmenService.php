<?php

namespace App\Services;

use App\Models\JadwalAsesmen;
use App\Models\Pendaftaran;
use App\Models\PesertaJadwal;
use App\Models\TempatUji;
use Illuminate\Support\Facades\DB;
use App\Models\SkemaSertifikasi;
use Illuminate\Support\Carbon;

class JadwalAsesmenService
{
    public function simpan(JadwalAsesmen $jadwal, array $data, array $pendaftaranIds, bool $terbitkan, int $adminId): JadwalAsesmen
    {
        return DB::transaction(function () use ($jadwal, $data, $pendaftaranIds, $terbitkan, $adminId) {
            $wasTerbit = $jadwal->exists && $jadwal->status === 'terbit';

            $lama = $jadwal->exists ? [
                'tanggal' => $jadwal->tanggal->toDateString(),
                'mulai' => substr($jadwal->jam_mulai, 0, 5),
                'selesai' => substr($jadwal->jam_selesai, 0, 5),
                'tuk' => (int) $jadwal->tempat_uji_id,
                'utama' => (int) $jadwal->asesor_id,
                'pendamping' => (int) $jadwal->asesor_pendamping_id,
            ] : null;

            $data['lokasi'] = TempatUji::whereKey($data['tempat_uji_id'])->value('nama') ?? '-';
            $data['status'] = ($terbitkan || $wasTerbit) ? 'terbit' : 'draft';

            $pertamaTerbit = $data['status'] === 'terbit' && ! $jadwal->diterbitkan_pada;
            if ($pertamaTerbit) {
                $data['diterbitkan_pada'] = now();
            }
            if (! $jadwal->exists) {
                $data['dibuat_oleh'] = $adminId;
            }

            $jadwal->fill($data)->save();

            // Samakan peserta dengan pilihan di form
            $ada = PesertaJadwal::where('jadwal_id', $jadwal->id)->pluck('pendaftaran_id')->map(fn ($i) => (int) $i)->all();
            $baru = array_values(array_diff($pendaftaranIds, $ada));
            $keluar = array_values(array_diff($ada, $pendaftaranIds));

            if ($keluar) {
                PesertaJadwal::where('jadwal_id', $jadwal->id)->whereIn('pendaftaran_id', $keluar)->delete();
                Pendaftaran::whereIn('id', $keluar)->where('status', 'terjadwal')->update(['status' => 'terverifikasi']);
            }

            foreach ($baru as $id) {
                PesertaJadwal::create(['jadwal_id' => $jadwal->id, 'pendaftaran_id' => $id, 'status_kehadiran' => 'wajib_hadir']);
            }

            if ($jadwal->status === 'terbit' && $pendaftaranIds) {
                Pendaftaran::whereIn('id', $pendaftaranIds)->where('status', 'terverifikasi')->update(['status' => 'terjadwal']);
            }

            $this->kabari($jadwal, $lama, $wasTerbit, $pertamaTerbit, $baru, $keluar, $pendaftaranIds);

            return $jadwal;
        });
    }

   
    public function sinkronDariSkema(SkemaSertifikasi $skema, ?string $tanggalLama, int $adminId): ?JadwalAsesmen
    {
        if (! $skema->tanggal_pelaksanaan || ! $skema->waktu_mulai) {
            return null;
        }

        $tanggal = $skema->tanggal_pelaksanaan->toDateString();
        $mulai = Carbon::parse($skema->waktu_mulai);
        $selesai = $mulai->copy()->addMinutes((int) ($skema->durasi_ujian ?: 240));

        if (! $selesai->isSameDay($mulai)) {
            $selesai = $mulai->copy()->setTime(23, 59);
        }

        $jamMulai = $mulai->format('H:i:s');
        $jamSelesai = $selesai->format('H:i:s');

        // Cocokkan dengan sesi baku (pagi/siang/full day), selain itu "kustom"
        $sesi = 'kustom';
        foreach (JadwalAsesmen::SESI as $kunci => $s) {
            if ($s['mulai'] === $mulai->format('H:i') && $s['selesai'] === $selesai->format('H:i')) {
                $sesi = $kunci;
                break;
            }
        }

        // Draf lama dari tanggal sebelumnya ikut digeser. Sesi yang sudah terbit tidak disentuh.
        $draf = $tanggalLama
            ? JadwalAsesmen::where('skema_id', $skema->id)->where('status', 'draft')->whereDate('tanggal', $tanggalLama)->first()
            : null;

        if ($draf) {
            $draf->update([
                'tanggal' => $tanggal,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'sesi' => $sesi,
                'kuota' => (int) $skema->kuota_gelombang,
            ]);

            return $draf;
        }

        // Jangan membuat duplikat kalau sudah ada sesi skema ini di tanggal tersebut
        $sudahAda = JadwalAsesmen::where('skema_id', $skema->id)
            ->whereDate('tanggal', $tanggal)
            ->where('status', '!=', 'dibatalkan')
            ->exists();

        if ($sudahAda) {
            return null;
        }

        return JadwalAsesmen::create([
            'skema_id' => $skema->id,
            'asesor_id' => null,
            'tempat_uji_id' => null,
            'kategori' => 'reguler',
            'sesi' => $sesi,
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'lokasi' => '-',
            'moda' => 'offline',
            'kuota' => (int) $skema->kuota_gelombang,
            'status' => 'draft',
            'kirim_undangan' => true,
            'terbitkan_surat_tugas' => true,
            'tampilkan_banner' => true,
            'dibuat_oleh' => $adminId,
        ]);
    }

    public function batalkan(JadwalAsesmen $jadwal): void
    {
        DB::transaction(function () use ($jadwal) {
            $jadwal->load('skema');
            $wasTerbit = $jadwal->status === 'terbit';

            $pendaftaranIds = PesertaJadwal::where('jadwal_id', $jadwal->id)->pluck('pendaftaran_id')->all();
            $asesiIds = Pendaftaran::whereIn('id', $pendaftaranIds)->pluck('asesi_id')->all();

            PesertaJadwal::where('jadwal_id', $jadwal->id)->delete();
            Pendaftaran::whereIn('id', $pendaftaranIds)->where('status', 'terjadwal')->update(['status' => 'terverifikasi']);
            $jadwal->update(['status' => 'dibatalkan']);

            if ($wasTerbit) {
                $info = $this->ringkas($jadwal);
                $this->kirim($asesiIds, 'Jadwal Asesmen Dibatalkan', "Sesi asesmen {$info} dibatalkan. Admin LSP akan menjadwalkan ulang Anda.", 'error');
                $this->kirim([$jadwal->asesor_id, $jadwal->asesor_pendamping_id], 'Penugasan Asesmen Dibatalkan', "Sesi asesmen {$info} dibatalkan.", 'error');
            }
        });
    }

    private function kabari(JadwalAsesmen $jadwal, ?array $lama, bool $wasTerbit, bool $pertamaTerbit, array $baru, array $keluar, array $semua): void
    {
        if ($jadwal->status !== 'terbit') {
            return;
        }

        $jadwal->load('skema');
        $info = $this->ringkas($jadwal);
        $asesiDari = fn (array $ids) => Pendaftaran::whereIn('id', $ids)->pluck('asesi_id')->all();
        $kabariAsesi = $jadwal->kirim_undangan || $jadwal->tampilkan_banner;
        $catatan = filled($jadwal->instruksi_peserta) ? ' Instruksi: '.$jadwal->instruksi_peserta : '';

        $asesorLama = $lama ? array_values(array_filter([$lama['utama'], $lama['pendamping']])) : [];
        $asesorBaru = array_values(array_filter([(int) $jadwal->asesor_id, (int) $jadwal->asesor_pendamping_id]));
        $tugasBaru = $pertamaTerbit ? $asesorBaru : array_values(array_diff($asesorBaru, $asesorLama));

        // Peserta
        if ($pertamaTerbit && $kabariAsesi) {
            $this->kirim($asesiDari($semua), 'Undangan Jadwal Asesmen', "Anda dijadwalkan mengikuti asesmen {$info}.{$catatan}", 'info');
        }

        if ($wasTerbit) {
            $berubah = $lama && (
                $lama['tanggal'] !== $jadwal->tanggal->toDateString()
                || $lama['mulai'] !== substr($jadwal->jam_mulai, 0, 5)
                || $lama['selesai'] !== substr($jadwal->jam_selesai, 0, 5)
                || $lama['tuk'] !== (int) $jadwal->tempat_uji_id
            );

            if ($berubah) {
                $tetap = array_values(array_diff($semua, $baru));
                $this->kirim($asesiDari($tetap), 'Jadwal Asesmen Diperbarui', "Jadwal asesmen Anda berubah: {$info}.", 'warning');
                $this->kirim(array_intersect($asesorBaru, $asesorLama), 'Jadwal Penugasan Diperbarui', "Jadwal asesmen yang Anda tangani berubah: {$info}.", 'warning');
            }

            if ($baru && $kabariAsesi) {
                $this->kirim($asesiDari($baru), 'Undangan Jadwal Asesmen', "Anda dijadwalkan mengikuti asesmen {$info}.{$catatan}", 'info');
            }

            if ($keluar) {
                $this->kirim($asesiDari($keluar), 'Dikeluarkan dari Jadwal Asesmen', "Anda tidak lagi terdaftar pada sesi {$info}. Hubungi admin LSP untuk penjadwalan ulang.", 'warning');
            }

            $lepas = array_diff($asesorLama, $asesorBaru);
            $this->kirim($lepas, 'Penugasan Asesmen Dilepas', "Anda tidak lagi bertugas pada sesi {$info}.", 'warning');
        }

        // Asesor
        if ($jadwal->terbitkan_surat_tugas) {
            foreach ([[$jadwal->asesor_id, 'Asesor Utama'], [$jadwal->asesor_pendamping_id, 'Asesor Pendamping']] as [$id, $peran]) {
                if ($id && in_array((int) $id, $tugasBaru, true)) {
                    $this->kirim([$id], 'Surat Tugas Asesmen', "Anda ditugaskan sebagai {$peran} pada asesmen {$info}.", 'success');
                }
            }
        }
    }

    private function ringkas(JadwalAsesmen $jadwal): string
    {
        $tanggal = $jadwal->tanggal->copy()->locale('id')->translatedFormat('l, d F Y');

        return ($jadwal->skema?->nama_skema ?? 'sesi asesmen')." pada {$tanggal}, pukul "
            .substr($jadwal->jam_mulai, 0, 5).'–'.substr($jadwal->jam_selesai, 0, 5)." WIB di {$jadwal->lokasi}";
    }

    private function kirim(array $userIds, string $judul, string $pesan, string $jenis): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        if (! $userIds) {
            return;
        }

        $now = now();

        DB::table('notifikasi')->insert(array_map(fn ($id) => [
            'user_id' => $id,
            'judul' => $judul,
            'pesan' => $pesan,
            'jenis' => $jenis,
            'is_read' => false,
            'created_at' => $now,
        ], $userIds));
    }
}