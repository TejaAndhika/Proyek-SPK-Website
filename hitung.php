<?php
require __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ahp.php');
    exit;
}
cekToken();

$d = ambilData();
if ($d['galat']) {
    alihkan('ahp.php', 'gagal', $d['galat']);
}

db()->beginTransaction();
db()->prepare('INSERT INTO perhitungan (pengguna_id, cr, bobot) VALUES (?, ?, ?)')
    ->execute([$_SESSION['pengguna_id'] ?? null, round($d['cr'], 6), json_encode($d['bobot'])]);
$id = db()->lastInsertId();
$sisip = db()->prepare('INSERT INTO hasil (perhitungan_id, alternatif_id, metode, skor, peringkat) VALUES (?, ?, ?, ?, ?)');
foreach (['SAW', 'WP', 'TOPSIS', 'AHP-TOPSIS'] as $metode) {
    $h = jalankan($metode, $d);
    foreach ($h['skor'] as $alternatif => $skor) {
        $sisip->execute([$id, $alternatif, $metode, round($skor, 8), $h['peringkat'][$alternatif]]);
    }
}
db()->commit();

// Ke Dashboard. Selama index.php belum dibuat, tampilkan halaman SAW dulu.
alihkan(is_file(__DIR__ . '/index.php') ? 'index.php' : 'saw.php', 'sukses', 'Perhitungan selesai.');