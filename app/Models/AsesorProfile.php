<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsesorProfile extends Model
{
    public const STATUS_LABEL = [
        'menunggu' => 'Menunggu Verifikasi',
        'perlu_revisi' => 'Perlu Revisi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    public $timestamps = false;

    protected $fillable = [
        'user_id', 'gelar', 'no_registrasi_bnsp', 'instansi_asal',
        'status_verifikasi', 'catatan_verifikasi', 'diverifikasi_oleh', 'diverifikasi_pada',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'diverifikasi_pada' => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABEL[$this->status_verifikasi] ?? ucfirst((string) $this->status_verifikasi);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemverifikasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function kompetensi(): HasMany
    {
        return $this->hasMany(KompetensiAsesor::class);
    }
}