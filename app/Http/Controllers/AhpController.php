<?php

namespace App\Http\Controllers;

use App\Models\PerbandinganAhp;
use App\Services\Spk\Ahp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AhpController extends Controller
{
    public function index()
    {
        $kriteria = DB::table('kriteria')->orderBy('id')->get();
        $ids = $kriteria->pluck('id')->all();
        [$matriks, $lengkap] = self::matriks($ids);

        return view('ahp.index', [
            'kriteria' => $kriteria,
            'matriks' => array_map('array_values', array_values($matriks)),
            'ahp' => $lengkap && count($ids) > 1 ? Ahp::hitung($matriks) : null,
        ]);
    }

    public function simpan(Request $request)
    {
        $ids = DB::table('kriteria')->orderBy('id')->pluck('id')->all();
        $data = $request->validate(['pasangan' => 'required|json']);
        $pasangan = json_decode($data['pasangan'], true); // [[i, j, "1/3"], ...]

        $baris = [];
        foreach ($pasangan as [$i, $j, $teks]) {
            abort_unless(isset($ids[$i], $ids[$j]) && $i < $j && preg_match('#^(1/)?[1-9]$#', $teks), 422);
            $nilai = str_starts_with($teks, '1/') ? 1 / (int) substr($teks, 2) : (int) $teks;
            $baris[] = ['kriteria_1' => $ids[$i], 'kriteria_2' => $ids[$j], 'nilai' => round($nilai, 8)];
        }
        abort_unless(count($baris) === count($ids) * (count($ids) - 1) / 2, 422);

        $hasil = DB::transaction(function () use ($ids, $baris) {
            PerbandinganAhp::query()->delete();
            PerbandinganAhp::insert($baris);

            $hasil = Ahp::hitung(self::matriks($ids)[0]);
            foreach ($ids as $id) {
                // Bobot hanya disimpan kalau konsisten
                DB::table('kriteria')->where('id', $id)
                    ->update(['bobot_ahp' => $hasil['konsisten'] ? $hasil['bobot'][$id] : null]);
            }

            return $hasil;
        });

        return redirect()->route('ahp.index')->with(
            $hasil['konsisten'] ? 'sukses' : 'gagal',
            $hasil['konsisten'] ? 'Bobot AHP tersimpan.' : 'CR lebih dari 0,1. Perbaiki perbandingannya.'
        );
    }

    /** Susun matriks penuh dari segitiga atas. Hasil: [matriks, semua pasangan sudah diisi?] */
    public static function matriks(array $ids): array
    {
        $tersimpan = [];
        foreach (PerbandinganAhp::all() as $p) {
            $tersimpan[$p->kriteria_1][$p->kriteria_2] = (float) $p->nilai;
        }

        $matriks = [];
        $lengkap = true;
        foreach ($ids as $i) {
            foreach ($ids as $j) {
                if ($i === $j) {
                    $matriks[$i][$j] = 1;
                } elseif (isset($tersimpan[$i][$j])) {
                    $matriks[$i][$j] = $tersimpan[$i][$j];
                } elseif (isset($tersimpan[$j][$i])) {
                    $matriks[$i][$j] = 1 / $tersimpan[$j][$i];
                } else {
                    $matriks[$i][$j] = 1;
                    $lengkap = false;
                }
            }
        }

        return [$matriks, $lengkap];
    }
}