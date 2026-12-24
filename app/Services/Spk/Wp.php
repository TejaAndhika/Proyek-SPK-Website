<?php

namespace App\Services\Spk;

class Wp
{
    public static function hitung(array $x, array $bobot, array $jenis): array
    {
        $total = array_sum($bobot);
        $pangkat = [];
        foreach ($bobot as $k => $w) {
            $pangkat[$k] = ($jenis[$k] === 'cost' ? -1 : 1) * $w / $total;
        }

        $terpangkat = $s = [];
        foreach ($x as $a => $baris) {
            $s[$a] = 1;
            foreach ($pangkat as $k => $p) {
                $terpangkat[$a][$k] = $baris[$k] ** $p;
                $s[$a] *= $terpangkat[$a][$k];
            }
        }

        $jumlahS = array_sum($s);
        $skor = array_map(fn ($nilai) => $nilai / $jumlahS, $s);

        return compact('pangkat', 'terpangkat', 's', 'skor') + ['peringkat' => Saw::peringkat($skor)];
    }
}