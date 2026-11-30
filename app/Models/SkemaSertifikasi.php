<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SkemaSertifikasi extends Model
{
    protected $table = 'skema_sertifikasi';

    public $timestamps = false;

    protected $fillable = [
        'kode_skema', 'nama_skema', 'tipe', 'kategori', 'deskripsi', 'file_silabus',
        'durasi_ujian', 'kuota_gelombang', 'biaya', 'batas_daftar',
        'peluang_karir', 'status', 'dibuat_oleh',
    ];

    protected $casts = [
        'batas_daftar' => 'date',
        'biaya' => 'decimal:2',
        'peluang_karir' => 'array',
        'created_at' => 'datetime',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'skema_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalAsesmen::class, 'skema_id');
    }

    public function unit(): HasMany
    {
        return $this->hasMany(UnitKompetensi::class, 'skema_id')->orderBy('urutan');
    }
}