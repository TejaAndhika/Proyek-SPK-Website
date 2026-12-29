<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/auth.php';
foreach (['Ahp', 'Saw', 'Wp', 'Topsis'] as $kelas) {
    require __DIR__ . "/../spk/$kelas.php";
}

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function js($data): string
{
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
}

function token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(16));
}

function cekToken(): void
{
    if (!hash_equals(token(), $_POST['token'] ?? '')) {
        http_response_code(403);
        exit('Sesi tidak valid, muat ulang halaman.');
    }
}

function alihkan(string $tujuan, string $jenis, string $pesan): never
{
    $_SESSION[$jenis] = $pesan;
    header("Location: $tujuan");
    exit;
}

/** Matriks AHP penuh dari segitiga atas. Hasil: [matriks, sudah lengkap?] */
function matriksAhp(array $ids): array
{
    $simpan = [];
    foreach (db()->query('SELECT * FROM perbandingan_ahp') as $p) {
        $simpan[$p['kriteria_1']][$p['kriteria_2']] = (float) $p['nilai'];
    }
    $matriks = [];
    $lengkap = true;
    foreach ($ids as $i) {
        foreach ($ids as $j) {
            if ($i == $j) {
                $matriks[$i][$j] = 1;
            } elseif (isset($simpan[$i][$j])) {
                $matriks[$i][$j] = $simpan[$i][$j];
            } elseif (isset($simpan[$j][$i])) {
                $matriks[$i][$j] = 1 / $simpan[$j][$i];
            } else {
                $matriks[$i][$j] = 1;
                $lengkap = false;
            }
        }
    }
    return [$matriks, $lengkap];
}

/** Ambil semua data untuk perhitungan */
function ambilData(): array
{
    $kriteria = db()->query('SELECT * FROM kriteria ORDER BY id')->fetchAll();
    $nama = db()->query('SELECT id, nama FROM alternatif ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    $x = [];
    foreach (db()->query('SELECT * FROM nilai ORDER BY alternatif_id, kriteria_id') as $n) {
        $x[$n['alternatif_id']][$n['kriteria_id']] = (float) $n['nilai'];
    }
    $ids = array_column($kriteria, 'id');
    [$matriks, $lengkap] = matriksAhp($ids);
    $ahp = $lengkap && count($ids) > 1 ? Ahp::hitung($matriks) : null;

    $galat = null;
    if (count($ids) < 2 || count($nama) < 2) {
        $galat = 'Isi minimal 2 kriteria dan 2 usulan.';
    } elseif (count($x) !== count($nama) || array_filter($x, fn ($b) => count($b) !== count($ids))) {
        $galat = 'Masih ada nilai usulan yang belum diisi.';
    } elseif (!$ahp || !$ahp['konsisten']) {
        $galat = 'Lengkapi perbandingan AHP sampai CR tidak lebih dari 0,1.';
    }

    return [
        'galat' => $galat,
        'x' => $x,
        'nama' => $nama,
        'kode' => array_column($kriteria, 'kode', 'id'),
        'jenis' => array_column($kriteria, 'jenis', 'id'),
        'bobot' => $ahp['bobot'] ?? [],
        'cr' => $ahp['cr'] ?? 0,
    ];
}

function jalankan(string $metode, array $d): array
{
    $samaRata = array_fill_keys(array_keys($d['bobot']), 1 / count($d['bobot']));
    return match ($metode) {
        'SAW' => Saw::hitung($d['x'], $d['bobot'], $d['jenis']),
        'WP' => Wp::hitung($d['x'], $d['bobot'], $d['jenis']),
        'TOPSIS' => Topsis::hitung($d['x'], $samaRata, $d['jenis']),
        'AHP-TOPSIS' => Topsis::hitung($d['x'], $d['bobot'], $d['jenis']),
    };
}

/** Data berubah: hasil lama tidak berlaku lagi */
function dataBerubah(): void
{
    db()->exec('DELETE FROM perhitungan');
}

jagaHalaman();