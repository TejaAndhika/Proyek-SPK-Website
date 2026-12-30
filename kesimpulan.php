<?php
require __DIR__ . '/includes/fungsi.php';

$terakhir = db()->query('SELECT * FROM perhitungan ORDER BY id DESC LIMIT 1')->fetch();
$usulan = [];
if ($terakhir) {
    $q = db()->prepare('SELECT h.alternatif_id, h.metode, h.peringkat, a.nama, a.rw FROM hasil h
        JOIN alternatif a ON a.id = h.alternatif_id WHERE h.perhitungan_id = ?');
    $q->execute([$terakhir['id']]);
    foreach ($q as $b) {
        $id = $b['alternatif_id'];
        $usulan[$id]['nama'] = $b['nama'];
        $usulan[$id]['rw'] = $b['rw'];
        $usulan[$id]['peringkat'][$b['metode']] = (int) $b['peringkat'];
    }
    foreach ($usulan as &$u) {
        $u['rata'] = array_sum($u['peringkat']) / count($u['peringkat']);
    }
    unset($u);
    // Rata-rata peringkat terkecil menang. Jika seri, lihat peringkat AHP-TOPSIS.
    uasort($usulan, fn ($p, $q) => [$p['rata'], $p['peringkat']['AHP-TOPSIS']] <=> [$q['rata'], $q['peringkat']['AHP-TOPSIS']]);
}

$judul = 'Kesimpulan';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala"><div><h1><?= e($judul) ?></h1></div></header>

<?php if (!$usulan): ?>
  <p class="status peringatan" role="alert">Belum ada hasil. Tekan Hitung di Dashboard terlebih dahulu.</p>
<?php else:
    $idJuara = array_key_first($usulan);
    $juara = $usulan[$idJuara];
    $pertama = count(array_keys($juara['peringkat'], 1));
    $q = db()->prepare('SELECT k.nama, k.satuan, k.jenis, n.nilai,
            (SELECT CASE WHEN k.jenis = \'cost\' THEN MIN(nilai) ELSE MAX(nilai) END
             FROM nilai WHERE kriteria_id = k.id) AS terbaik
        FROM nilai n JOIN kriteria k ON k.id = n.kriteria_id
        WHERE n.alternatif_id = ? ORDER BY k.id');
    $q->execute([$idJuara]);
?>
  <section class="panel">
    <h2>Prioritas utama: <?= e($juara['nama']) ?> (RW <?= e($juara['rw']) ?>)</h2>
    <p>Usulan ini memiliki rata-rata peringkat <?= number_format($juara['rata'], 2) ?> dan menempati peringkat pertama pada <?= $pertama ?> dari 4 metode. Perhitungan tanggal <?= e($terakhir['dibuat_pada']) ?>.</p>
  </section>

  <section class="panel panel-tabel">
    <div class="panel-judul rapat"><h2>Nilai usulan terpilih</h2><span>Berdasarkan data saat ini</span></div>
    <div class="gulir">
      <table>
        <thead><tr><th>Kriteria</th><th>Jenis</th><th>Nilai</th><th>Catatan</th></tr></thead>
        <tbody>
        <?php foreach ($q as $n): ?>
          <tr>
            <td><?= e($n['nama']) ?></td>
            <td><?= e($n['jenis']) ?></td>
            <td><?= e((float) $n['nilai']) ?> <?= e($n['satuan']) ?></td>
            <td><?= (float) $n['nilai'] === (float) $n['terbaik'] ? 'Terbaik di antara usulan' : '' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="panel panel-tabel">
    <div class="panel-judul rapat"><h2>Urutan prioritas</h2><span>Rata-rata peringkat 4 metode; jika seri, dipakai AHP-TOPSIS</span></div>
    <div class="gulir">
      <table>
        <thead><tr><th>Urutan</th><th>Usulan</th><th>Rata-rata peringkat</th></tr></thead>
        <tbody>
        <?php $urut = 0; foreach ($usulan as $u): ?>
          <tr><td><?= ++$urut ?></td><td><?= e($u['nama']) ?></td><td><?= number_format($u['rata'], 2) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php require __DIR__ . '/includes/analisis.php'; ?>
<?php endif;
require __DIR__ . '/includes/footer.php';