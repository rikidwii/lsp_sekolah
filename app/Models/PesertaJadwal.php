<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesertaJadwal extends Model
{
    protected $table = 'peserta_jadwal';

    public $timestamps = false;

    protected $fillable = ['jadwal_id', 'pendaftaran_id', 'status_kehadiran'];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalAsesmen::class, 'jadwal_id');
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }
}