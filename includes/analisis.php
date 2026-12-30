<?php
// Analisis perbandingan metode, dipanggil dari kesimpulan.php
$d = ambilData();
if ($d['galat']) {
    echo '<p class="status peringatan" role="alert">Analisis belum bisa dibuat: ' . e($d['galat']) . '</p>';
    return;
}
$metode = ['SAW', 'WP', 'TOPSIS', 'AHP-TOPSIS'];
$n = count($d['nama']);

/** Spearman = korelasi Pearson atas peringkat; seri diberi peringkat rata-rata */
$spearman = function (array $a, array $b): float {
    $rata = function (array $p): array {
        $jumlah = array_count_values($p);
        return array_map(fn ($r) => $r + ($jumlah[$r] - 1) / 2, $p);
    };
    $a = $rata($a);
    $b = $rata($b);
    $ma = array_sum($a) / count($a);
    $mb = array_sum($b) / count($b);
    $atas = $ka = $kb = 0;
    foreach ($a as $i => $v) {
        $atas += ($v - $ma) * ($b[$i] - $mb);
        $ka += ($v - $ma) ** 2;
        $kb += ($b[$i] - $mb) ** 2;
    }
    return $ka && $kb ? $atas / sqrt($ka * $kb) : 0;
};

$hitung = fn (string $m, array $w) => match ($m) {
    'SAW' => Saw::hitung($d['x'], $w, $d['jenis']),
    'WP' => Wp::hitung($d['x'], $w, $d['jenis']),
    default => Topsis::hitung($d['x'], $w, $d['jenis']),
};
$samaRata = array_fill_keys(array_keys($d['bobot']), 1 / count($d['bobot']));
$tigaBesar = function (array $p): array {
    $t = array_keys(array_filter($p, fn ($r) => $r <= 3));
    sort($t);
    return $t;
};

// Uji kestabilan: tiap bobot diubah ±10%, ±20%, ±30% lalu dinormalkan lagi
$dasar = $stabil = [];
foreach ($metode as $m) {
    $awal = $m === 'TOPSIS' ? $samaRata : $d['bobot'];
    $dasar[$m] = $hitung($m, $awal)['peringkat'];
    $rho = [];
    $bertahan = $juaraTetap = $geser = 0;
    foreach (array_keys($awal) as $k) {
        foreach ([-0.3, -0.2, -0.1, 0.1, 0.2, 0.3] as $ubah) {
            $w = $awal;
            $w[$k] *= 1 + $ubah;
            $total = array_sum($w);
            $p = $hitung($m, array_map(fn ($v) => $v / $total, $w))['peringkat'];
            $rho[] = $spearman($dasar[$m], $p);
            $bertahan += $tigaBesar($p) === $tigaBesar($dasar[$m]);
            $juaraTetap += array_keys($p, 1) === array_keys($dasar[$m], 1);
            $geser += count(array_diff_assoc($p, $dasar[$m]));
        }
    }
    $s = count($rho);
    $stabil[$m] = ['rho' => array_sum($rho) / $s, 'min' => min($rho), 'tiga' => 100 * $bertahan / $s,
        'juara' => 100 * $juaraTetap / $s, 'geser' => $geser / $s, 'skenario' => $s];
}

$urut = $stabil;
uasort($urut, fn ($p, $q) => [$q['rho'], $p['geser']] <=> [$p['rho'], $q['geser']]);
$terstabil = array_keys(array_filter($urut, fn ($v) => abs($v['rho'] - reset($urut)['rho']) < 0.001));

$norm = $hitung('SAW', $d['bobot'])['normalisasi'];
// Usulan yang posisinya berbeda antara dua metode, selisih terbesar di atas
$berbeda = function (string $a, string $b) use ($dasar): array {
    $hasil = [];
    foreach ($dasar[$a] as $i => $r) {
        if ($r !== $dasar[$b][$i]) {
            $hasil[$i] = $dasar[$b][$i] - $r; // positif = lebih unggul di metode $a
        }
    }
    uasort($hasil, fn ($p, $q) => abs($q) <=> abs($p));
    return $hasil;
};
?>
<section class="panel panel-tabel">
  <div class="panel-judul rapat"><h2>Korelasi Spearman</h2><span>Makin dekat ke 1, makin mirip urutannya</span></div>
  <div class="gulir"><table>
    <thead><tr><th></th><?php foreach ($metode as $m): ?><th><?= $m ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($metode as $a): ?>
      <tr><th scope="row"><?= $a ?></th><?php foreach ($metode as $b): ?><td><?= number_format($spearman($dasar[$a], $dasar[$b]), 4) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<section class="panel panel-tabel">
  <div class="panel-judul rapat"><h2>Kestabilan terhadap perubahan bobot</h2><span><?= $stabil['SAW']['skenario'] ?> skenario: tiap bobot diubah ±10%, ±20%, ±30%</span></div>
  <div class="gulir"><table>
    <thead><tr><th>Metode</th><th>Rata-rata Spearman</th><th>Terendah</th><th>Peringkat 1 tetap</th><th>3 besar tetap</th><th>Rata-rata usulan bergeser</th></tr></thead>
    <tbody>
    <?php foreach ($stabil as $m => $s): ?>
      <tr><th scope="row"><?= $m ?></th><td><?= number_format($s['rho'], 4) ?></td><td><?= number_format($s['min'], 4) ?></td>
        <td><?= number_format($s['juara']) ?>%</td><td><?= number_format($s['tiga']) ?>%</td><td><?= number_format($s['geser'], 2) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<?php foreach ([
    ['Apakah TOPSIS menghasilkan ranking yang sama dengan SAW?', 'TOPSIS', [['TOPSIS', 'SAW'], ['AHP-TOPSIS', 'SAW']]],
    ['Mengapa WP menghasilkan urutan berbeda?', 'WP', [['WP', 'SAW']]],
] as [$tanya, $utama, $pasangan]): $selisih = $berbeda($utama, 'SAW'); ?>
<section class="panel panel-tabel">
  <div class="panel-judul rapat"><h2><?= $tanya ?></h2></div>
  <div class="gulir"><table>
    <thead><tr><th>Pasangan</th><th>Hasil</th><th>Posisi berbeda</th><th>Spearman</th><th>Selisih terbesar</th></tr></thead>
    <tbody>
    <?php foreach ($pasangan as [$a, $b]): $p = $berbeda($a, $b); ?>
      <tr><th scope="row"><?= "$a vs $b" ?></th><td><?= $p ? 'Tidak sama' : 'Sama' ?></td><td><?= count($p) ?> dari <?= $n ?></td>
        <td><?= number_format($spearman($dasar[$a], $dasar[$b]), 4) ?></td><td><?= $p ? abs(reset($p)) : 0 ?> peringkat</td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($selisih): ?>
  <div class="gulir"><table>
    <thead><tr><th>Usulan</th><th><?= $utama ?></th><th>SAW</th><th>Selisih</th><?php if ($utama === 'WP'): ?><th>Kriteria terlemah</th><th>Nilai ternormalisasi</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($selisih as $i => $v): asort($norm[$i]); $k = array_key_first($norm[$i]); ?>
      <tr><th scope="row"><?= e($d['nama'][$i]) ?></th><td><?= $dasar[$utama][$i] ?></td><td><?= $dasar['SAW'][$i] ?></td><td><?= sprintf('%+d', $v) ?></td>
        <?php if ($utama === 'WP'): ?><td><?= e($d['kode'][$k]) ?></td><td><?= number_format($norm[$i][$k], 2) ?></td><?php endif; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<section class="panel">
  <h2>Metode mana yang paling stabil terhadap perubahan bobot?</h2>
  <div class="nilai-besar"><?= implode(' dan ', $terstabil) ?></div>
  <div class="label">Rata-rata Spearman tertinggi: <?= number_format(reset($urut)['rho'], 4) ?></div>
  <h3>Rata-rata usulan bergeser per skenario (makin kecil makin stabil)</h3>
  <div class="chart chart-batang" id="chart-stabil"></div>
</section>
<?php
$item = [];
foreach ($stabil as $m => $v) {
    $item[] = ['id' => $m, 'nama' => $m, 'nilai' => $v['geser']];
}
$skrip = '<script>UI.chartBatang("#chart-stabil", { item: ' . js($item) . ', format: (v) => v.toFixed(2) });</script>';