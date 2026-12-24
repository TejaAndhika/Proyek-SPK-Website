<?php

namespace App\Http\Controllers;

use App\Models\Hasil;
use App\Models\Perhitungan;
use App\Services\Spk\Ahp;
use App\Services\Spk\Saw;
use App\Services\Spk\Topsis;
use App\Services\Spk\Wp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class PerhitunganController extends Controller
{
    /** Tombol "Hitung": jalankan 4 metode, simpan, lalu ke Dashboard */
    public function hitung()
    {
        $d = $this->data();
        if ($d['galat']) {
            return redirect()->route('ahp.index')->with('gagal', $d['galat']);
        }

        DB::transaction(function () use ($d) {
            $perhitungan = Perhitungan::create([
                'pengguna_id' => auth()->id(),
                'cr' => round($d['cr'], 6),
                'bobot' => $d['bobot'],
            ]);

            foreach (['saw', 'wp', 'topsis', 'ahp-topsis'] as $metode) {
                $h = $this->jalankan($metode, $d);
                foreach ($h['skor'] as $alternatif => $skor) {
                    Hasil::create([
                        'perhitungan_id' => $perhitungan->id,
                        'alternatif_id' => $alternatif,
                        'metode' => strtoupper($metode),
                        'skor' => round($skor, 8),
                        'peringkat' => $h['peringkat'][$alternatif],
                    ]);
                }
            }
        });

        $tujuan = Route::has('dashboard') ? route('dashboard') : url('/dashboard');

        return redirect($tujuan)->with('sukses', 'Perhitungan selesai.');
    }

    /** Halaman tahapan tiap metode, dihitung dari data terbaru */
    public function tampil(string $metode)
    {
        $d = $this->data();

        return view("perhitungan.$metode", [
            'galat' => $d['galat'],
            'nama' => $d['nama'],
            'kode' => $d['kode'],
            'h' => $d['galat'] ? null : $this->jalankan($metode, $d),
        ]);
    }

    private function jalankan(string $metode, array $d): array
    {
        $samaRata = array_fill_keys(array_keys($d['bobot']), 1 / count($d['bobot']));

        return match ($metode) {
            'saw' => Saw::hitung($d['x'], $d['bobot'], $d['jenis']),
            'wp' => Wp::hitung($d['x'], $d['bobot'], $d['jenis']),
            'topsis' => Topsis::hitung($d['x'], $samaRata, $d['jenis']),
            'ahp-topsis' => Topsis::hitung($d['x'], $d['bobot'], $d['jenis']),
        };
    }

    private function data(): array
    {
        $kriteria = DB::table('kriteria')->orderBy('id')->get();
        $nama = DB::table('alternatif')->orderBy('id')->pluck('nama', 'id')->all();
        $x = [];
        foreach (DB::table('nilai')->get() as $n) {
            $x[$n->alternatif_id][$n->kriteria_id] = (float) $n->nilai;
        }
        ksort($x);

        $ids = $kriteria->pluck('id')->all();
        [$matriks, $lengkap] = AhpController::matriks($ids);
        $ahp = $lengkap && count($ids) > 1 ? Ahp::hitung($matriks) : null;

        $galat = null;
        if (count($ids) < 2 || count($nama) < 2) {
            $galat = 'Isi minimal 2 kriteria dan 2 usulan.';
        } elseif (count($x) !== count($nama) || array_filter($x, fn ($b) => count($b) !== count($ids))) {
            $galat = 'Masih ada nilai usulan yang belum diisi.';
        } elseif (! $ahp || ! $ahp['konsisten']) {
            $galat = 'Lengkapi perbandingan AHP sampai CR tidak lebih dari 0,1.';
        }

        return [
            'galat' => $galat,
            'x' => $x,
            'nama' => $nama,
            'kode' => $kriteria->pluck('kode', 'id')->all(),
            'jenis' => $kriteria->pluck('jenis', 'id')->all(),
            'bobot' => $ahp['bobot'] ?? [],
            'cr' => $ahp['cr'] ?? 0,
        ];
    }
}