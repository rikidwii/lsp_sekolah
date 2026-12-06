<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendaftaran extends Model
{
    protected $table = 'pendaftaran';

    public $timestamps = false;

    protected $fillable = [
        'kode_pendaftaran',
        'asesi_id',
        'skema_id',
        'status',
        'catatan_admin',
        'tanggal_daftar',
    ];

    protected $casts = [
        'tanggal_daftar' => 'date',
        'created_at' => 'datetime',
    ];

    public function asesi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesi_id');
    }

    public function skema(): BelongsTo
    {
        return $this->belongsTo(SkemaSertifikasi::class, 'skema_id');
    }

    /** Penempatan pendaftaran pada jadwal asesmen. */
    public function pesertaJadwal(): HasOne
    {
        return $this->hasOne(PesertaJadwal::class, 'pendaftaran_id');
    }

    /** Dokumen persyaratan pendaftaran. */
    public function dokumen(): HasMany
    {
        return $this->hasMany(
            DokumenPersyaratan::class,
            'pendaftaran_id'
        );
    }
}
