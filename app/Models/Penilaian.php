<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penilaian extends Model
{
    protected $table = 'penilaian';

    public $timestamps = false;

    protected $fillable = [
        'peserta_jadwal_id', 'asesor_id', 'skor_ujian_teori', 'skor_ujian_praktik',
        'catatan_asesor', 'status_kelulusan', 'tanggal_penilaian',
    ];

    protected $casts = [
        'skor_ujian_teori' => 'decimal:2',
        'skor_ujian_praktik' => 'decimal:2',
        'tanggal_penilaian' => 'date',
        'created_at' => 'datetime',
    ];

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaJadwal::class, 'peserta_jadwal_id');
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    /** Sertifikat yang diterbitkan admin untuk penilaian ini (sertifikat.penilaian_id unik). */
    public function sertifikat(): HasOne
    {
        return $this->hasOne(Sertifikat::class, 'penilaian_id');
    }

    /** Hasil K/BK per unit kompetensi yang diisi asesor. */
    public function detailUnit(): HasMany
    {
        return $this->hasMany(DetailPenilaianUnit::class, 'penilaian_id');
    }
}