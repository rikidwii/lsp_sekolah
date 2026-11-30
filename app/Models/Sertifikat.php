<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sertifikat extends Model
{
    protected $table = 'sertifikat';

    public $timestamps = false;

    protected $fillable = [
        'nomor_sertifikat', 'penilaian_id', 'asesi_id', 'skema_id', 'tanggal_terbit', 'tanggal_kadaluarsa',
        'file_path', 'status', 'diterbitkan_oleh', 'dilihat_asesi_at',
    ];

    protected $casts = [
        'tanggal_terbit'     => 'date',
        'tanggal_kadaluarsa' => 'date',
        'dilihat_asesi_at'   => 'datetime',
        'created_at'         => 'datetime',
    ];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class, 'penilaian_id');
    }

    public function asesi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesi_id');
    }

    public function skema(): BelongsTo
    {
        return $this->belongsTo(SkemaSertifikasi::class, 'skema_id');
    }
}