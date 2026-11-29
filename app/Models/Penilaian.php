<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends Model
{
    protected $table = 'penilaian';

    public $timestamps = false;

    protected $fillable = [
        'peserta_jadwal_id',
        'asesor_id',
        'skor_ujian_teori',
        'skor_ujian_praktik',
        'catatan_asesor',
        'status_kelulusan',
        'tanggal_penilaian',
    ];

    protected $casts = [
        'skor_ujian_teori' => 'decimal:2',
        'skor_ujian_praktik' => 'decimal:2',
        'tanggal_penilaian' => 'date',
        'created_at' => 'datetime',
    ];

    public function pesertaJadwal(): BelongsTo
    {
        return $this->belongsTo(PesertaJadwal::class, 'peserta_jadwal_id');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    public function detailUnit(): HasMany
    {
        return $this->hasMany(DetailPenilaianUnit::class, 'penilaian_id');
    }
}