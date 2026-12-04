<?php

namespace App\Support;

/**
 * Menghitung geometri grafik garis SVG di sisi server (tanpa pustaka JavaScript).
 */
class GrafikGaris
{
    public const LEBAR = 640;

    public const TINGGI = 300;

    public const KIRI = 44;

    public const KANAN = 16;

    public const ATAS = 16;

    public const BAWAH = 34;

    /**
     * @param  array<int, string>  $label  label sumbu X
     * @param  array<int, array{nama: string, nilai: array<int, int|float>}>  $seri
     */
    public static function bangun(array $label, array $seri): array
    {
        $n = count($label);

        $maksData = 1;
        foreach ($seri as $s) {
            $maksData = max($maksData, ...($s['nilai'] ?: [0]));
        }

        $langkah = 10000;
        foreach ([1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000] as $kandidat) {
            if ($maksData <= $kandidat * 4) {
                $langkah = $kandidat;
                break;
            }
        }
        $maks = $langkah * 4;

        $lebarPlot = self::LEBAR - self::KIRI - self::KANAN;
        $tinggiPlot = self::TINGGI - self::ATAS - self::BAWAH;
        $dasar = self::ATAS + $tinggiPlot;

        $x = fn (int $i): float => self::KIRI + ($n > 1 ? $i * $lebarPlot / ($n - 1) : $lebarPlot / 2);
        $y = fn (float $v): float => $dasar - ($v / $maks) * $tinggiPlot;

        $ticks = [];
        for ($k = 0; $k <= 4; $k++) {
            $ticks[] = ['y' => round($y($k * $langkah), 1), 'label' => (string) ($k * $langkah)];
        }

        $sumbuX = [];
        foreach (array_values($label) as $i => $teks) {
            $sumbuX[] = ['x' => round($x($i), 1), 'label' => $teks];
        }

        $hasil = [];
        foreach ($seri as $s) {
            $titik = [];
            foreach (array_values($s['nilai']) as $i => $v) {
                $titik[] = ['x' => $x($i), 'y' => $y($v), 'v' => $v];
            }

            $jalur = self::jalur($titik, self::ATAS, $dasar);
            $akhir = $titik[count($titik) - 1];
            $area = $jalur.' L'.self::f($akhir['x']).','.self::f($dasar).' L'.self::f($titik[0]['x']).','.self::f($dasar).' Z';

            $hasil[] = [
                'nama' => $s['nama'],
                'jalur' => $jalur,
                'area' => $area,
                'titik' => array_map(fn ($t) => ['x' => round($t['x'], 1), 'y' => round($t['y'], 1), 'v' => $t['v']], $titik),
            ];
        }

        return [
            'lebar' => self::LEBAR,
            'tinggi' => self::TINGGI,
            'kiri' => self::KIRI,
            'kanan' => self::KANAN,
            'atas' => self::ATAS,
            'tinggiPlot' => $tinggiPlot,
            'dasar' => $dasar,
            'lebarKolom' => $n > 1 ? round($lebarPlot / ($n - 1), 1) : $lebarPlot,
            'ticks' => $ticks,
            'sumbuX' => $sumbuX,
            'seri' => $hasil,
        ];
    }

    /** Kurva halus (cardinal spline); titik kontrol dijepit agar tidak menembus sumbu. */
    private static function jalur(array $t, float $atas, float $bawah): string
    {
        $n = count($t);
        $d = 'M'.self::f($t[0]['x']).','.self::f($t[0]['y']);

        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $t[max($i - 1, 0)];
            $p1 = $t[$i];
            $p2 = $t[$i + 1];
            $p3 = $t[min($i + 2, $n - 1)];

            $c1y = min(max($p1['y'] + ($p2['y'] - $p0['y']) / 6, $atas), $bawah);
            $c2y = min(max($p2['y'] - ($p3['y'] - $p1['y']) / 6, $atas), $bawah);

            $d .= ' C'.self::f($p1['x'] + ($p2['x'] - $p0['x']) / 6).','.self::f($c1y)
                .' '.self::f($p2['x'] - ($p3['x'] - $p1['x']) / 6).','.self::f($c2y)
                .' '.self::f($p2['x']).','.self::f($p2['y']);
        }

        return $d;
    }

    private static function f(float|int $v): string
    {
        return number_format($v, 1, '.', '');
    }
}