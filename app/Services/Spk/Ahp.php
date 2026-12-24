<?php

namespace App\Services\Spk;

class Ahp
{
    private const RI = [1 => 0, 2 => 0, 3 => 0.58, 4 => 0.90, 5 => 1.12, 6 => 1.24, 7 => 1.32,
        8 => 1.41, 9 => 1.45, 10 => 1.49, 11 => 1.51, 12 => 1.48, 13 => 1.56, 14 => 1.57, 15 => 1.59];

    /** $matriks: [i => [j => nilai]] persegi, kunci = id kriteria */
    public static function hitung(array $matriks): array
    {
        $ids = array_keys($matriks);
        $n = count($ids);

        $jumlahKolom = [];
        foreach ($ids as $j) {
            $jumlahKolom[$j] = array_sum(array_column($matriks, $j));
        }

        $normalisasi = $bobot = [];
        foreach ($ids as $i) {
            foreach ($ids as $j) {
                $normalisasi[$i][$j] = $matriks[$i][$j] / $jumlahKolom[$j];
            }
            $bobot[$i] = array_sum($normalisasi[$i]) / $n;
        }

        $lambda = 0;
        foreach ($ids as $i) {
            $total = 0;
            foreach ($ids as $j) {
                $total += $matriks[$i][$j] * $bobot[$j];
            }
            $lambda += $total / $bobot[$i] / $n;
        }

        $ci = $n > 1 ? ($lambda - $n) / ($n - 1) : 0;
        $ri = self::RI[$n] ?? 1.59;
        $cr = $ri > 0 ? $ci / $ri : 0;

        return compact('normalisasi', 'bobot', 'lambda', 'ci', 'ri', 'cr') + ['konsisten' => $cr <= 0.1];
    }
}