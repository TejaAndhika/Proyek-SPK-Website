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

/** Kalimat ringkas perbedaan urutan dua metode */
$banding = function (string $a, string $b) use ($dasar, $spearman, $d, $n): string {
    $selisih = [];
    foreach ($dasar[$a] as $i => $r) {
        if ($r !== $dasar[$b][$i]) {
            $selisih[$i] = abs($r - $dasar[$b][$i]);
        }
    }
    $rho = number_format($spearman($dasar[$a], $dasar[$b]), 4);
    if (!$selisih) {
        return "Urutan $a dan $b sama persis (Spearman $rho).";
    }
    arsort($selisih);
    $i = array_key_first($selisih);
    return "Urutan $a dan $b tidak sama: " . count($selisih) . " dari $n usulan berbeda posisi (Spearman $rho). "
        . "Selisih terbesar pada {$d['nama'][$i]}: peringkat {$dasar[$a][$i]} di $a dan {$dasar[$b][$i]} di $b.";
};

// Usulan yang posisinya paling berbeda antara WP dan SAW
$beda = [];
foreach ($dasar['WP'] as $i => $r) {
    $beda[$i] = abs($r - $dasar['SAW'][$i]);
}
arsort($beda);
$iBeda = array_key_first($beda);
$norm = $hitung('SAW', $d['bobot'])['normalisasi'][$iBeda];
asort($norm);
$kLemah = array_key_first($norm);

$urut = $stabil;
uasort($urut, fn ($p, $q) => [$q['rho'], $p['geser']] <=> [$p['rho'], $q['geser']]);
[$pertama, $kedua] = array_keys($urut);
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

<section class="panel">
  <h2>Analisis perbandingan metode</h2>
  <h3>Apakah TOPSIS menghasilkan ranking yang sama dengan SAW?</h3>
  <p><?= e($banding('TOPSIS', 'SAW')) ?></p>
  <p>TOPSIS di sini memakai bobot sama rata, sedangkan SAW memakai bobot AHP. Untuk melihat pengaruh metodenya saja, bandingkan dengan bobot yang sama: <?= e($banding('AHP-TOPSIS', 'SAW')) ?></p>

  <h3>Mengapa WP menghasilkan urutan berbeda?</h3>
  <p><?= e($banding('WP', 'SAW')) ?></p>
  <p>SAW menjumlahkan nilai berbobot, sehingga kelemahan di satu kriteria bisa ditutup kriteria lain. WP mengalikan nilai yang dipangkatkan, sehingga nilai yang rendah cenderung lebih menurunkan skor.
  <?php if ($beda[$iBeda] > 0): ?>
    Contohnya <?= e($d['nama'][$iBeda]) ?>, yang titik terlemahnya ada pada kriteria <?= e($d['kode'][$kLemah]) ?> (nilai ternormalisasi <?= number_format($norm[$kLemah], 2) ?>).
  <?php endif; ?></p>

  <h3>Metode mana yang paling stabil terhadap perubahan bobot?</h3>
  <p><?php if (abs($urut[$pertama]['rho'] - $urut[$kedua]['rho']) < 0.001): ?>
    <?= $pertama ?> dan <?= $kedua ?> hampir sama stabil (selisih rata-rata Spearman di bawah 0,001).
  <?php else: ?>
    <?= $pertama ?> paling stabil pada data ini, dengan rata-rata Spearman <?= number_format($urut[$pertama]['rho'], 4) ?> dan rata-rata <?= number_format($urut[$pertama]['geser'], 2) ?> usulan bergeser tiap skenario.
  <?php endif; ?>
  Kesimpulan ini hanya berlaku untuk data dan rentang perubahan yang diuji.</p>
</section>