<?php

namespace App\Services\Spk;

class Saw
{
    /**
     * $x[alternatif][kriteria] = nilai (> 0), $bobot[kriteria], $jenis[kriteria] = benefit|cost
     */
    public static function hitung(array $x, array $bobot, array $jenis): array
    {
        $normalisasi = $skor = [];

        foreach ($bobot as $k => $w) {
            $kolom = array_column($x, $k);
            $maks = max($kolom);
            $min = min($kolom);
            foreach ($x as $a => $baris) {
                $normalisasi[$a][$k] = $jenis[$k] === 'cost' ? $min / $baris[$k] : $baris[$k] / $maks;
            }
        }

        foreach ($normalisasi as $a => $baris) {
            $skor[$a] = 0;
            foreach ($bobot as $k => $w) {
                $skor[$a] += $baris[$k] * $w;
            }
        }

        return ['normalisasi' => $normalisasi, 'skor' => $skor, 'peringkat' => self::peringkat($skor)];
    }

    /** Skor terbesar = peringkat 1. Skor yang sama mendapat peringkat yang sama. */
    public static function peringkat(array $skor): array
    {
        $peringkat = [];
        foreach ($skor as $a => $s) {
            $peringkat[$a] = 1 + count(array_filter($skor, fn ($lain) => $lain - $s > 1e-9));
        }

        return $peringkat;
    }
}