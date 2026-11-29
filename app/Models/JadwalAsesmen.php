<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalAsesmen extends Model
{
    protected $table = 'jadwal_asesmen';

    public $timestamps = false;

    protected $fillable = [
        'skema_id',
        'asesor_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'kuota',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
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

    public function pesertaJadwal(): HasMany
    {
        return $this->hasMany(PesertaJadwal::class, 'jadwal_id');
    }
}