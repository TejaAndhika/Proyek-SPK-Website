<?php
require __DIR__ . '/includes/fungsi.php';

$kriteria = db()->query('SELECT * FROM kriteria ORDER BY id')->fetchAll();
$ids = array_column($kriteria, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekToken();
    $pasangan = json_decode($_POST['pasangan'] ?? '', true); // [[i, j, "1/3"], ...]
    $baris = [];
    foreach (is_array($pasangan) ? $pasangan : [] as [$i, $j, $teks]) {
        if (!isset($ids[$i], $ids[$j]) || $i >= $j || !preg_match('#^(1/)?[1-9]$#', $teks)) {
            alihkan('ahp.php', 'gagal', 'Data perbandingan tidak valid.');
        }
        $nilai = str_starts_with($teks, '1/') ? 1 / (int) substr($teks, 2) : (int) $teks;
        $baris["$i-$j"] = [$ids[$i], $ids[$j], round($nilai, 8)];
    }
    if (count($baris) !== count($ids) * (count($ids) - 1) / 2) {
        alihkan('ahp.php', 'gagal', 'Perbandingan belum lengkap.');
    }

    db()->beginTransaction();
    db()->exec('DELETE FROM perbandingan_ahp');
    $sisip = db()->prepare('INSERT INTO perbandingan_ahp (kriteria_1, kriteria_2, nilai) VALUES (?, ?, ?)');
    foreach ($baris as $b) {
        $sisip->execute($b);
    }
    $hasil = Ahp::hitung(matriksAhp($ids)[0]);
    $ubah = db()->prepare('UPDATE kriteria SET bobot_ahp = ? WHERE id = ?');
    foreach ($ids as $id) {
        $ubah->execute([$hasil['konsisten'] ? round($hasil['bobot'][$id], 8) : null, $id]);
    }
    dataBerubah();
    db()->commit();

    $hasil['konsisten']
        ? alihkan('ahp.php', 'sukses', 'Bobot AHP tersimpan.')
        : alihkan('ahp.php', 'gagal', 'CR lebih dari 0,1. Perbaiki perbandingannya.');
}

[$matriks, $lengkap] = matriksAhp($ids);
$ahp = $lengkap && count($ids) > 1 ? Ahp::hitung($matriks) : null;

$judul = 'Pembobotan AHP';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala"><div>
  <h1>Pembobotan AHP</h1>
  <p>Nilai 1 berarti sama penting, 9 berarti baris jauh lebih penting daripada kolom, dan 1/9 sebaliknya.</p>
</div></header>

<form method="post" id="form-ahp">
  <input type="hidden" name="token" value="<?= token() ?>">
  <input type="hidden" name="pasangan">
  <section class="panel panel-tabel">
    <div class="panel-judul"><h2>Matriks perbandingan</h2></div>
    <table id="matriks-perbandingan"><thead></thead><tbody></tbody></table>
  </section>
  <div class="kanan"><button class="tombol" type="submit">Simpan bobot</button></div>
</form>

<?php if ($ahp): ?>
<div class="baris">
  <section class="panel panel-tabel lebar">
    <div class="panel-judul"><h2>Matriks ternormalisasi</h2></div>
    <table id="matriks-normalisasi"><thead></thead><tbody></tbody></table>
  </section>
  <section class="panel sempit">
    <div class="panel-judul"><h2>Bobot AHP</h2></div>
    <div class="chart chart-batang" id="chart-bobot"></div>
  </section>
</div>
<section class="panel form">
  <h2>Uji konsistensi</h2>
  <div class="dua-kolom">
    <?php foreach (['λ maks' => 'lambda', 'CI' => 'ci', 'RI' => 'ri', 'CR' => 'cr'] as $label => $kunci): ?>
      <div><div class="label"><?= $label ?></div><div class="nilai-besar"><?= number_format($ahp[$kunci], 4) ?></div></div>
    <?php endforeach; ?>
  </div>
  <p class="status<?= $ahp['konsisten'] ? '' : ' peringatan' ?>"><?= $ahp['konsisten'] ? 'Konsisten.' : 'Tidak konsisten (CR > 0,1).' ?></p>
</section>
<?php if ($ahp['konsisten']): ?>
<form method="post" action="hitung.php" class="kanan">
  <input type="hidden" name="token" value="<?= token() ?>">
  <button class="tombol" type="submit">Hitung semua metode</button>
</form>
<?php endif; endif; ?>

<?php
ob_start(); ?>
<script>
  const kriteria = <?= js(array_column($kriteria, 'nama')) ?>;
  const teks = (v) => v >= 1 ? String(Math.round(v)) : `1/${Math.round(1 / v)}`;
  const nilai = <?= js(array_map('array_values', array_values($matriks))) ?>.map((b) => b.map(teks));

  function gambar() {
    UI.matriksAhp('#matriks-perbandingan', kriteria, (i, j) => nilai[i][j], (i, j, v) => {
      nilai[i][j] = v;
      nilai[j][i] = v === '1' ? '1' : v.startsWith('1/') ? v.slice(2) : `1/${v}`;
      gambar();
    });
  }
  if (kriteria.length) gambar();

  document.querySelector('#form-ahp').addEventListener('submit', (e) => {
    const pasangan = [];
    nilai.forEach((b, i) => b.forEach((v, j) => { if (j > i) pasangan.push([i, j, v]); }));
    e.target.elements.pasangan.value = JSON.stringify(pasangan);
  });

  const ahp = <?= js($ahp ? ['n' => array_map('array_values', array_values($ahp['normalisasi'])), 'w' => array_values($ahp['bobot'])] : null) ?>;
  if (ahp) {
    UI.tabel('#matriks-normalisasi', {
      kolom: [...kriteria, 'Bobot'],
      baris: kriteria.map((nama, i) => ({ nama, sel: [...ahp.n[i], ahp.w[i]].map((v) => v.toFixed(4)) })),
    });
    UI.chartBatang('#chart-bobot', { item: kriteria.map((nama, i) => ({ id: i, nama, nilai: ahp.w[i] })), format: (v) => v.toFixed(3) });
  }
</script>
<?php
$skrip = ob_get_clean();
require __DIR__ . '/includes/footer.php';