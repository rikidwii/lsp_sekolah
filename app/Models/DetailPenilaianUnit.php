<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenilaianUnit extends Model
{
    protected $table = 'detail_penilaian_unit';

    public $timestamps = false;

    protected $fillable = [
        'penilaian_id',
        'unit_kompetensi_id',
        'hasil',
        'catatan',
        'bukti_file',
    ];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class, 'penilaian_id');
    }

    public function unitKompetensi(): BelongsTo
    {
        return $this->belongsTo(UnitKompetensi::class, 'unit_kompetensi_id');
    }
}