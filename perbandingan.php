<?php
require __DIR__ . '/includes/fungsi.php';

$daftarMetode = ['SAW', 'WP', 'TOPSIS', 'AHP-TOPSIS'];
$terakhir = db()->query('SELECT * FROM perhitungan ORDER BY id DESC LIMIT 1')->fetch();
$usulan = [];
if ($terakhir) {
    $q = db()->prepare('SELECT h.*, a.nama FROM hasil h
        JOIN alternatif a ON a.id = h.alternatif_id WHERE h.perhitungan_id = ?');
    $q->execute([$terakhir['id']]);
    foreach ($q as $b) {
        $usulan[$b['alternatif_id']]['nama'] = $b['nama'];
        $usulan[$b['alternatif_id']][$b['metode']] = ['skor' => (float) $b['skor'], 'peringkat' => (int) $b['peringkat']];
    }
    uasort($usulan, fn ($p, $q) => $p['AHP-TOPSIS']['peringkat'] <=> $q['AHP-TOPSIS']['peringkat']);
}

$judul = 'Perbandingan Hasil';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala"><div><h1><?= e($judul) ?></h1></div></header>

<?php if (!$usulan): ?>
  <p class="status peringatan" role="alert">Belum ada hasil. Tekan Hitung di Dashboard terlebih dahulu.</p>
<?php else: ?>
  <section class="panel panel-tabel">
    <div class="panel-judul rapat"><h2>Peringkat (skor)</h2><span>Dihitung <?= e($terakhir['dibuat_pada']) ?></span></div>
    <div class="gulir">
      <table>
        <thead><tr><th>Usulan</th><?php foreach ($daftarMetode as $m): ?><th><?= e($m) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($usulan as $u): ?>
          <tr>
            <td><?= e($u['nama']) ?></td>
            <?php foreach ($daftarMetode as $m): ?>
              <td><?= $u[$m]['peringkat'] ?> (<?= number_format($u[$m]['skor'], 4) ?>)</td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php foreach ($daftarMetode as $i => $m): ?>
    <section class="panel">
      <h2>Skor <?= e($m) ?></h2>
      <div class="gulir"><div class="chart chart-batang" id="chart-<?= $i ?>"></div></div>
    </section>
  <?php endforeach; ?>
<?php
    $grafik = [];
    foreach ($daftarMetode as $m) {
        $item = [];
        foreach ($usulan as $id => $u) {
            $item[] = ['id' => (string) $id, 'nama' => $u['nama'], 'nilai' => $u[$m]['skor']];
        }
        $grafik[] = $item;
    }
    $skrip = '<script>' . js($grafik) . '.forEach((item, i) => UI.chartBatang(`#chart-${i}`, { item, format: (v) => v.toFixed(3) }));</script>';
endif;
require __DIR__ . '/includes/footer.php';