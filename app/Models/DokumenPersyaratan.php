<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPersyaratan extends Model
{
    protected $table = 'dokumen_persyaratan';

    public $timestamps = false;

    protected $fillable = [
        'pendaftaran_id', 'jenis_dokumen', 'nama_file', 'path_file', 'ukuran_file_kb',
        'status_verifikasi', 'catatan', 'uploaded_at',
    ];

    protected $casts = ['uploaded_at' => 'datetime'];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'pendaftaran_id');
    }
}