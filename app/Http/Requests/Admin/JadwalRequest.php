<?php

namespace App\Http\Requests\Admin;

use App\Models\JadwalAsesmen;
use App\Models\Pendaftaran;
use App\Models\TempatUji;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware role:admin
    }

    public function terbitkan(): bool
    {
        return $this->input('aksi') === 'terbitkan';
    }

    public function pendaftaranIds(): array
    {
        return collect($this->input('pendaftaran_ids', []))->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    public function jadwalData(): array
    {
        return [
            'skema_id' => (int) $this->input('skema_id'),
            'tempat_uji_id' => (int) $this->input('tempat_uji_id'),
            'asesor_id' => (int) $this->input('asesor_id'),
            'asesor_pendamping_id' => $this->filled('asesor_pendamping_id') ? (int) $this->input('asesor_pendamping_id') : null,
            'kategori' => $this->input('kategori'),
            'sesi' => $this->input('sesi'),
            'tanggal' => $this->input('tanggal'),
            'jam_mulai' => $this->input('jam_mulai'),
            'jam_selesai' => $this->input('jam_selesai'),
            'moda' => $this->input('moda'),
            'alokasi_meja' => $this->input('alokasi_meja'),
            'kuota' => (int) $this->input('kuota'),
            'instruksi_peserta' => $this->input('instruksi_peserta'),
            'catatan_logistik' => $this->input('catatan_logistik'),
            'kirim_undangan' => $this->boolean('kirim_undangan'),
            'terbitkan_surat_tugas' => $this->boolean('terbitkan_surat_tugas'),
            'tampilkan_banner' => $this->boolean('tampilkan_banner'),
        ];
    }

    public function rules(): array
    {
        $jadwal = $this->route('jadwal');
        $tanggalBerubah = ! $jadwal || $jadwal->tanggal->toDateString() !== $this->input('tanggal');

        return [
            'skema_id' => ['required', 'integer', Rule::exists('skema_sertifikasi', 'id')],
            'kategori' => ['required', Rule::in(array_keys(JadwalAsesmen::KATEGORI))],
            'tempat_uji_id' => ['required', 'integer', Rule::exists('tempat_uji', 'id')],
            'tanggal' => array_merge(['required', 'date'], $tanggalBerubah ? ['after_or_equal:today'] : []),
            'sesi' => ['required', Rule::in(['pagi', 'siang', 'full_day', 'kustom'])],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'moda' => ['required', Rule::in(array_keys(JadwalAsesmen::MODA))],
            'alokasi_meja' => ['nullable', 'string', 'max:100'],
            'instruksi_peserta' => ['nullable', 'string', 'max:2000'],
            'catatan_logistik' => ['nullable', 'string', 'max:2000'],
            'asesor_id' => ['required', 'integer'],
            'asesor_pendamping_id' => ['nullable', 'integer', 'different:asesor_id'],
            'kuota' => ['required', 'integer', 'min:1', 'max:500'],
            'pendaftaran_ids' => ['nullable', 'array'],
            'pendaftaran_ids.*' => ['integer'],
            'aksi' => ['required', Rule::in(['draft', 'terbitkan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'skema_id.required' => 'Pilih skema sertifikasi.',
            'skema_id.exists' => 'Skema yang dipilih tidak ditemukan.',
            'kategori.required' => 'Pilih kategori asesmen.',
            'tempat_uji_id.required' => 'Pilih tempat uji kompetensi (TUK).',
            'tempat_uji_id.exists' => 'Tempat uji yang dipilih tidak ditemukan.',
            'tanggal.required' => 'Tanggal pelaksanaan wajib diisi.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal pelaksanaan tidak boleh sebelum hari ini.',
            'jam_mulai.required' => 'Waktu mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format waktu mulai tidak valid.',
            'jam_selesai.required' => 'Waktu selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format waktu selesai tidak valid.',
            'jam_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
            'moda.required' => 'Pilih moda pelaksanaan.',
            'asesor_id.required' => 'Pilih asesor utama.',
            'asesor_pendamping_id.different' => 'Asesor pendamping harus berbeda dari asesor utama.',
            'kuota.required' => 'Kuota asesi wajib diisi.',
            'kuota.min' => 'Kuota minimal 1 asesi.',
            'aksi.required' => 'Aksi penyimpanan tidak valid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isEmpty()) {
                $this->periksaAturanBisnis($v);
            }
        });
    }

    private function periksaAturanBisnis(Validator $v): void
    {
        $jadwal = $this->route('jadwal');
        $skemaId = (int) $this->input('skema_id');
        $tuk = TempatUji::find($this->input('tempat_uji_id'));
        $kuota = (int) $this->input('kuota');
        $ids = $this->pendaftaranIds();
        $err = fn (string $field, string $pesan) => $v->errors()->add($field, $pesan);

        // Tempat uji
        if ($tuk->status !== 'aktif' && (int) $jadwal?->tempat_uji_id !== $tuk->id) {
            $err('tempat_uji_id', "{$tuk->nama} sedang nonaktif.");
        }
        if ($kuota > $tuk->kapasitas) {
            $err('kuota', "Kuota ({$kuota}) melebihi kapasitas {$tuk->nama} ({$tuk->kapasitas} peserta).");
        }

        // Asesor harus aktif, disetujui, dan ditugaskan pada skema ini
        $layak = fn (int $id) => DB::table('skema_asesor')->where('skema_id', $skemaId)->where('asesor_id', $id)->exists()
            && User::where('id', $id)->where('role', 'asesor')->where('status', 'aktif')
                ->whereHas('asesorProfile', fn ($q) => $q->where('status_verifikasi', 'disetujui'))->exists();

        $utama = (int) $this->input('asesor_id');
        $pendamping = $this->filled('asesor_pendamping_id') ? (int) $this->input('asesor_pendamping_id') : null;

        if (! $layak($utama)) {
            $err('asesor_id', 'Asesor utama harus sudah disetujui dan ditugaskan pada skema ini.');
        }
        if ($pendamping && ! $layak($pendamping)) {
            $err('asesor_pendamping_id', 'Asesor pendamping harus sudah disetujui dan ditugaskan pada skema ini.');
        }

        // Bentrok jadwal pada tanggal dan jam yang sama
        $tanggal = $this->input('tanggal');
        $mulai = $this->input('jam_mulai');
        $selesai = $this->input('jam_selesai');

        $bentrok = fn () => JadwalAsesmen::query()
            ->with('skema:id,nama_skema')
            ->where('status', '!=', 'dibatalkan')
            ->whereDate('tanggal', $tanggal)
            ->where('jam_mulai', '<', $selesai.':00')
            ->where('jam_selesai', '>', $mulai.':00')
            ->when($jadwal, fn ($q) => $q->where('id', '!=', $jadwal->id));

        $ket = fn (JadwalAsesmen $j) => ($j->skema?->nama_skema ?? 'sesi lain').' ('.substr($j->jam_mulai, 0, 5).'–'.substr($j->jam_selesai, 0, 5).')';

        if ($b = $bentrok()->where('tempat_uji_id', $tuk->id)->first()) {
            $err('tempat_uji_id', "{$tuk->nama} sudah dipakai pada sesi {$ket($b)} di tanggal yang sama.");
        }

        foreach ([['asesor_id', $utama, 'Asesor utama'], ['asesor_pendamping_id', $pendamping, 'Asesor pendamping']] as [$field, $id, $peran]) {
            if (! $id) {
                continue;
            }

            $b = $bentrok()->where(fn ($q) => $q->where('asesor_id', $id)->orWhere('asesor_pendamping_id', $id))->first();

            if ($b) {
                $err($field, "{$peran} sudah bertugas pada sesi {$ket($b)} di tanggal yang sama.");
            }
        }

        // Peserta
        if (count($ids) > $kuota) {
            $err('pendaftaran_ids', 'Jumlah asesi terpilih ('.count($ids).") melebihi kuota ({$kuota}).");
        }

        if ($this->terbitkan() && count($ids) === 0) {
            $err('pendaftaran_ids', 'Pilih minimal 1 asesi sebelum menerbitkan jadwal.');
        }

        if ($ids) {
            $jadwalId = $jadwal?->id ?? 0;

            $valid = Pendaftaran::whereIn('id', $ids)
                ->where('skema_id', $skemaId)
                ->where(function ($q) use ($jadwalId) {
                    $q->where(fn ($w) => $w->where('status', 'terverifikasi')->whereDoesntHave('pesertaJadwal'))
                        ->orWhereHas('pesertaJadwal', fn ($p) => $p->where('jadwal_id', $jadwalId));
                })
                ->count();

            if ($valid !== count($ids)) {
                $err('pendaftaran_ids', 'Sebagian asesi tidak memenuhi syarat (beda skema, belum terverifikasi, atau sudah terjadwal di sesi lain). Muat ulang halaman lalu pilih ulang.');
            }
        }
    }
}