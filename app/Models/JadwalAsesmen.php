<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class JadwalAsesmen extends Model
{
    /** Batas beban yang ditampilkan di kartu asesor. */
    public const MAKS_SESI_ASESOR_PER_BULAN = 6;

    public const KATEGORI = [
        'reguler' => [
            'label' => 'Uji Reguler',
            'ket' => 'Siswa Angkatan Terjadwal SMK',
            'tag' => 'DIPRIORITASKAN',
        ],
        'remedial' => [
            'label' => 'Remedial',
            'ket' => 'Uji Ulang Unit Belum Kompeten',
            'tag' => 'RE-ASESMEN',
        ],
        'mandiri' => [
            'label' => 'Mandiri',
            'ket' => 'Peserta Alumni / Profesi',
            'tag' => 'JALUR UMUM',
        ],
    ];

    public const SESI = [
        'pagi' => [
            'label' => 'Sesi Pagi',
            'mulai' => '08:00',
            'selesai' => '12:00',
        ],
        'siang' => [
            'label' => 'Sesi Siang',
            'mulai' => '13:00',
            'selesai' => '17:00',
        ],
        'full_day' => [
            'label' => 'Full Day',
            'mulai' => '08:00',
            'selesai' => '16:00',
        ],
    ];

    public const MODA = [
        'offline' => 'Tatap Muka Langsung (Offline di TUK)',
        'online' => 'Daring (Online)',
        'hybrid' => 'Gabungan (Hybrid)',
    ];

    protected $table = 'jadwal_asesmen';

    public $timestamps = false;

    protected $fillable = [
        'skema_id',
        'asesor_id',
        'tempat_uji_id',
        'asesor_pendamping_id',
        'kategori',
        'sesi',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'moda',
        'alokasi_meja',
        'kuota',
        'instruksi_peserta',
        'catatan_logistik',
        'status',
        'kirim_undangan',
        'terbitkan_surat_tugas',
        'tampilkan_banner',
        'diterbitkan_pada',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'kirim_undangan' => 'boolean',
        'terbitkan_surat_tugas' => 'boolean',
        'tampilkan_banner' => 'boolean',
        'diterbitkan_pada' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function skema(): BelongsTo
    {
        return $this->belongsTo(SkemaSertifikasi::class, 'skema_id');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    public function pendamping(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_pendamping_id');
    }

    public function tempatUji(): BelongsTo
    {
        return $this->belongsTo(TempatUji::class, 'tempat_uji_id');
    }

    // Relasi dari branch integrasi
    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaJadwal::class, 'jadwal_id');
    }

    // Relasi dari branch reset-awal
    public function pesertaJadwal(): HasMany
    {
        return $this->hasMany(PesertaJadwal::class, 'jadwal_id');
    }

    public function waktuSelesai(): Carbon
    {
        return Carbon::parse(
            $this->tanggal->toDateString() . ' ' . $this->jam_selesai
        );
    }

    /** Status untuk tampilan. */
    public function getStatusTampilAttribute(): string
    {
        if (
            $this->status === 'terbit'
            && $this->waktuSelesai()->isPast()
        ) {
            return 'selesai';
        }

        return (string) $this->status;
    }

    public function bisaDiubah(): bool
    {
        return in_array(
            $this->status_tampil,
            ['draft', 'terbit'],
            true
        );
    }

    /** Label untuk audit log. */
    public function getLogLabelAttribute(): string
    {
        return trim(
            ($this->skema?->nama_skema ?? 'Sesi asesmen')
            . ' · '
            . $this->tanggal->format('d/m/Y')
        );
    }
}
