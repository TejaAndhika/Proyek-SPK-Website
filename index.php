<?php
require __DIR__ . '/includes/fungsi.php';

$d = ambilData();
$jumlahKriteria = count($d['kode']);
$jumlahUsulan = count($d['nama']);
$jumlahNilai = array_sum(array_map('count', $d['x']));
$nilaiLengkap = $jumlahUsulan > 0 && $jumlahNilai === $jumlahKriteria * $jumlahUsulan;
$konsisten = $d['bobot'] && $d['cr'] <= 0.1;

$terakhir = db()->query('SELECT * FROM perhitungan ORDER BY id DESC LIMIT 1')->fetch();
$teratas = [];
if ($terakhir) {
    $q = db()->prepare('SELECT h.metode, h.skor, a.nama FROM hasil h
        JOIN alternatif a ON a.id = h.alternatif_id
        WHERE h.perhitungan_id = ? AND h.peringkat = 1 ORDER BY h.metode');
    $q->execute([$terakhir['id']]);
    $teratas = $q->fetchAll();
}

$tahapan = [
    ['Data kriteria', 'kriteria.php', $jumlahKriteria >= 2, "$jumlahKriteria kriteria"],
    ['Usulan dan nilai', 'alternatif.php', $jumlahUsulan >= 2 && $nilaiLengkap, "$jumlahUsulan usulan" . ($nilaiLengkap ? '' : ', nilai belum lengkap')],
    ['Perbandingan AHP', 'ahp.php', $konsisten, $d['bobot'] ? 'CR ' . number_format($d['cr'], 4) : 'Belum lengkap'],
    ['Hitung', 'ahp.php', (bool) $terakhir, $terakhir ? 'Terakhir ' . $terakhir['dibuat_pada'] : 'Belum pernah'],
];

$judul = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala"><div><h1><?= e($judul) ?></h1></div></header>

<section class="panel panel-tabel">
  <div class="panel-judul rapat"><h2>Tahapan</h2></div>
  <div class="gulir">
    <table>
      <thead><tr><th>Tahap</th><th>Keterangan</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($tahapan as [$nama, $tautan, $selesai, $ket]): ?>
        <tr>
          <td><a href="<?= e($tautan) ?>"><?= e($nama) ?></a></td>
          <td><?= e($ket) ?></td>
          <td><?= $selesai ? 'Selesai' : 'Belum' ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($d['galat']): ?>
  <p class="status peringatan" role="alert"><?= e($d['galat']) ?></p>
<?php else: ?>
  <form method="post" action="hitung.php">
    <input type="hidden" name="token" value="<?= e(token()) ?>">
    <button type="submit">Hitung</button>
  </form>
<?php endif; ?>

<section class="panel panel-tabel">
  <div class="panel-judul rapat"><h2>Peringkat pertama tiap metode</h2></div>
  <?php if (!$teratas): ?>
    <p>Belum ada hasil. Lengkapi tahapan di atas, lalu tekan Hitung.</p>
  <?php else: ?>
    <div class="gulir">
      <table>
        <thead><tr><th>Metode</th><th>Usulan</th><th>Skor</th></tr></thead>
        <tbody>
        <?php foreach ($teratas as $t): ?>
          <tr><td><?= e($t['metode']) ?></td><td><?= e($t['nama']) ?></td><td><?= number_format($t['skor'], 4) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';