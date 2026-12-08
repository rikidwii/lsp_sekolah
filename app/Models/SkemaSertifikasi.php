<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkemaSertifikasi extends Model
{
    public const KATEGORI = [
        'Teknologi Informasi',
        'Bisnis & Manajemen',
        'Seni & Ekonomi Kreatif',
        'Teknik & Rekayasa',
    ];

    /** Persyaratan default jika skema belum memiliki persyaratan sendiri. */
    public const PERSYARATAN_DEFAULT = [
        ['nama' => 'Fotokopi KTP / Kartu Pelajar', 'wajib' => true],
        ['nama' => 'Transkrip Nilai Rapor Semester Terakhir', 'wajib' => true],
        ['nama' => 'Pas Foto Formal 3x4', 'wajib' => true],
        ['nama' => 'Portofolio / Tugas Akhir', 'wajib' => false],
    ];

    protected $table = 'skema_sertifikasi';

    public $timestamps = false;

    protected $fillable = [
        'kode_skema',
        'nama_skema',
        'jenis_skema',
        'tipe',
        'kategori',
        'deskripsi',
        'peluang_karir',
        'kuota_gelombang',
        'tanggal_pelaksanaan',
        'waktu_mulai',
        'durasi_ujian',
        'biaya',
        'batas_daftar',
        'file_silabus',
        'persyaratan_dokumen',
        'status',
        'dibuat_oleh',
        'diperbarui_oleh',
        'diperbarui_pada',
    ];

    protected $casts = [
        'tanggal_pelaksanaan' => 'date',
        'batas_daftar' => 'date',
        'peluang_karir' => 'array',
        'persyaratan_dokumen' => 'array',
        'diperbarui_pada' => 'datetime',
        'biaya' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function getJenisLabelAttribute(): string
    {
        return $this->jenis_skema === 'kkni'
            ? 'KKNI'
            : ucfirst((string) $this->jenis_skema);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }

    public function unitKompetensi(): HasMany
    {
        return $this->hasMany(UnitKompetensi::class, 'skema_id');
    }

    public function asesor(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'skema_asesor',
            'skema_id',
            'asesor_id'
        );
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'skema_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalAsesmen::class, 'skema_id');
    }

    /** Unit kompetensi yang diurutkan berdasarkan urutan. */
    public function unit(): HasMany
    {
        return $this->hasMany(UnitKompetensi::class, 'skema_id')
            ->orderBy('urutan');
    }

    /** Skema tempat asesor bertugas (via skema_asesor atau jadwal asesmen). */
    public function scopeUntukAsesor($query, int $asesorId)
    {
        return $query->where(function ($q) use ($asesorId) {
            $q->whereHas('asesor', fn ($a) => $a->where('users.id', $asesorId))
                ->orWhereHas('jadwal', fn ($j) => $j->where('asesor_id', $asesorId)->orWhere('asesor_pendamping_id', $asesorId));
        });
    }
}
