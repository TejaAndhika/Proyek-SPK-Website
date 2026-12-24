<?php

namespace App\Services\Spk;

/** Dipakai untuk TOPSIS (bobot sama rata) dan AHP-TOPSIS (bobot AHP). */
class Topsis
{
    public static function hitung(array $x, array $bobot, array $jenis): array
    {
        $normalisasi = $terbobot = $positif = $negatif = [];

        foreach ($bobot as $k => $w) {
            $pembagi = sqrt(array_sum(array_map(fn ($v) => $v ** 2, array_column($x, $k))));
            foreach ($x as $a => $baris) {
                $normalisasi[$a][$k] = $baris[$k] / $pembagi;
                $terbobot[$a][$k] = $normalisasi[$a][$k] * $w;
            }
            $kolom = array_column($terbobot, $k);
            $cost = $jenis[$k] === 'cost';
            $positif[$k] = $cost ? min($kolom) : max($kolom);
            $negatif[$k] = $cost ? max($kolom) : min($kolom);
        }

        $dPlus = $dMin = $skor = [];
        foreach ($terbobot as $a => $baris) {
            $plus = $min = 0;
            foreach ($bobot as $k => $w) {
                $plus += ($baris[$k] - $positif[$k]) ** 2;
                $min += ($baris[$k] - $negatif[$k]) ** 2;
            }
            $dPlus[$a] = sqrt($plus);
            $dMin[$a] = sqrt($min);
            $jumlah = $dPlus[$a] + $dMin[$a];
            // Semua alternatif identik: tidak ada yang lebih unggul
            $skor[$a] = $jumlah > 0 ? $dMin[$a] / $jumlah : 0;
        }

        return compact('normalisasi', 'terbobot', 'positif', 'negatif', 'dPlus', 'dMin', 'skor')
            + ['peringkat' => Saw::peringkat($skor)];
    }
}