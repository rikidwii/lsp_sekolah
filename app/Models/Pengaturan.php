<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    private static ?array $cache = null;

    /** Seluruh pengaturan, dibaca sekali per request. */
    public static function semua(): array
    {
        return self::$cache ??= static::query()->pluck('nilai', 'kunci')->all();
    }

    public static function ambil(string $kunci, mixed $default = null): mixed
    {
        $nilai = self::semua()[$kunci] ?? null;

        return filled($nilai) ? $nilai : $default;
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $kunci => $nilai) {
            static::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }

        self::$cache = null;
    }

    public static function terakhirDisimpan(): ?Carbon
    {
        $nilai = self::ambil('terakhir_disimpan');

        return $nilai ? Carbon::parse($nilai) : null;
    }
}