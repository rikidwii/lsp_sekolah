<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKompetensi extends Model
{
    protected $table = 'unit_kompetensi';

    public $timestamps = false;

    protected $fillable = [
        'skema_id',
        'kode_unit',
        'judul_unit',
        'kriteria_penilaian',
        'urutan',
    ];

    public function skema(): BelongsTo
    {
        return $this->belongsTo(SkemaSertifikasi::class, 'skema_id');
    }

    public function detailPenilaian(): HasMany
    {
        return $this->hasMany(DetailPenilaianUnit::class, 'unit_kompetensi_id');
    }
}