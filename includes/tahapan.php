<?php
// Tampilan bersama untuk saw.php, wp.php, topsis.php, ahp-topsis.php. $metode diisi file pemanggil.
require __DIR__ . '/fungsi.php';

$d = ambilData();
$h = $d['galat'] ? null : jalankan($metode, $d);

$topsis = [
    ['Normalisasi', 'Nilai ÷ akar jumlah kuadrat kolomnya.'],
    ['Terbobot', 'Normalisasi × ' . ($metode === 'TOPSIS' ? 'bobot sama rata.' : 'bobot AHP.')],
    ['Solusi ideal', 'Nilai terbaik dan terburuk tiap kriteria.'],
    ['Jarak dan peringkat', 'Skor = D− ÷ (D+ + D−).'],
];
$tahap = match ($metode) {
    'SAW' => [['Normalisasi', 'Benefit: nilai ÷ terbesar. Cost: terkecil ÷ nilai.'], ['Skor dan peringkat', 'Jumlah dari normalisasi × bobot AHP.']],
    'WP' => [['Pangkat bobot', 'Positif untuk benefit, negatif untuk cost.'], ['Nilai dipangkatkan', 'Nilai pangkat bobot kriterianya.'], ['Vektor S dan V', 'V = S ÷ jumlah semua S.']],
    default => $topsis,
};

$judul = "Perhitungan $metode";
require __DIR__ . '/header.php';
?>
<header class="kepala"><div><h1><?= e($judul) ?></h1></div></header>

<?php if ($d['galat']): ?>
  <p class="status peringatan" role="alert"><?= e($d['galat']) ?></p>
<?php else: ?>
  <div class="tab" role="group" aria-label="Tahap perhitungan" data-grup="tahap">
    <?php foreach ($tahap as $i => [$nama]): ?>
      <button type="button" value="<?= $i + 1 ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>"><?= $i + 1 ?>. <?= e($nama) ?></button>
    <?php endforeach; ?>
  </div>
  <?php foreach ($tahap as $i => [$nama, $ket]): ?>
    <?php if ($i === count($tahap) - 1): ?>
      <section class="panel" data-tahap-dari="tahap" data-tahap="<?= $i + 1 ?>" hidden>
        <h2>Skor <?= e($metode) ?> tiap usulan</h2>
        <div class="gulir"><div class="chart chart-batang" id="chart-skor"></div></div>
      </section>
    <?php endif; ?>
    <section class="panel panel-tabel" data-tahap-dari="tahap" data-tahap="<?= $i + 1 ?>" <?= $i ? 'hidden' : '' ?>>
      <div class="panel-judul rapat"><h2><?= e($nama) ?></h2><span><?= e($ket) ?></span></div>
      <table id="tabel-tahap-<?= $i + 1 ?>"><thead></thead><tbody></tbody></table>
    </section>
  <?php endforeach; ?>
<?php endif;

if (!$d['galat']) {
    ob_start(); ?>
<script>
  const metode = <?= js($metode) ?>, nama = <?= js($d['nama']) ?>, kode = <?= js($d['kode']) ?>, h = <?= js($h) ?>;
  const k = Object.keys(kode), a = Object.keys(nama);
  const angka = (v) => Number(v).toFixed(4);
  const isi = (n, kolom, baris) => UI.tabel(`#tabel-tahap-${n}`, { kolom, baris });
  const perKriteria = (n, data) => isi(n, Object.values(kode), a.map((i) => ({ nama: nama[i], sel: k.map((j) => angka(data[i][j])) })));
  const akhir = (n, kolom, sel) => isi(n, [...kolom, 'Peringkat'], [...a].sort((p, q) => h.peringkat[p] - h.peringkat[q])
    .map((i) => ({ nama: nama[i], sel: [...sel(i).map(angka), h.peringkat[i]] })));

  if (metode === 'SAW') {
    perKriteria(1, h.normalisasi);
    akhir(2, ['Skor'], (i) => [h.skor[i]]);
  } else if (metode === 'WP') {
    isi(1, Object.values(kode), [{ nama: 'Pangkat', sel: k.map((j) => angka(h.pangkat[j])) }]);
    perKriteria(2, h.terpangkat);
    akhir(3, ['S', 'V'], (i) => [h.s[i], h.skor[i]]);
  } else {
    perKriteria(1, h.normalisasi);
    perKriteria(2, h.terbobot);
    isi(3, Object.values(kode), [['A+', h.positif], ['A−', h.negatif]].map(([n, s]) => ({ nama: n, sel: k.map((j) => angka(s[j])) })));
    akhir(4, ['D+', 'D−', 'Skor'], (i) => [h.dPlus[i], h.dMin[i], h.skor[i]]);
  }
  UI.chartBatang('#chart-skor', { item: a.map((i) => ({ id: i, nama: nama[i], nilai: h.skor[i] })), format: (v) => v.toFixed(3) });
</script>
<?php
    $skrip = ob_get_clean();
}
require __DIR__ . '/footer.php';