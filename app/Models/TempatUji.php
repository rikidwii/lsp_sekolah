<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TempatUji extends Model
{
    protected $table = 'tempat_uji';

    public $timestamps = false;

    protected $fillable = ['nama', 'lokasi', 'kapasitas', 'keterangan', 'status'];
}