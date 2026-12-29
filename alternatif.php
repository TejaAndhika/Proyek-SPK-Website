<?php
require __DIR__ . '/includes/fungsi.php';

$kriteria = db()->query('SELECT * FROM kriteria ORDER BY id')->fetchAll();
$jenis = db()->query('SELECT id, nama FROM jenis_pembangunan ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekToken();
    $id = (int) ($_POST['id'] ?? 0);

    if (isset($_POST['hapus'])) {
        db()->prepare('DELETE FROM alternatif WHERE id = ?')->execute([$id]);
        dataBerubah();
        alihkan('alternatif.php', 'sukses', 'Usulan dihapus.');
    }

    $nama = trim($_POST['nama'] ?? '');
    $rw = (int) ($_POST['rw'] ?? 0);
    $j = (int) ($_POST['jenis_id'] ?? 0);
    if ($nama === '' || $rw < 1 || $rw > 255 || !isset($jenis[$j])) {
        alihkan('alternatif.php', 'gagal', 'Nama, RW, dan jenis wajib diisi dengan benar.');
    }
    $nilai = [];
    foreach ($kriteria as $k) {
        $v = str_replace(',', '.', trim($_POST['nilai'][$k['id']] ?? ''));
        $skala = str_contains((string) $k['satuan'], '1-5');
        if (!is_numeric($v) || $v <= 0 || ($skala && ($v < 1 || $v > 5))) {
            alihkan('alternatif.php', 'gagal', "Nilai {$k['nama']} tidak valid.");
        }
        $nilai[$k['id']] = $v;
    }

    db()->beginTransaction();
    if ($id) {
        db()->prepare('UPDATE alternatif SET nama = ?, rw = ?, jenis_id = ? WHERE id = ?')->execute([$nama, $rw, $j, $id]);
    } else {
        db()->prepare('INSERT INTO alternatif (nama, rw, jenis_id) VALUES (?, ?, ?)')->execute([$nama, $rw, $j]);
        $id = (int) db()->lastInsertId();
    }
    $simpan = db()->prepare('REPLACE INTO nilai (alternatif_id, kriteria_id, nilai) VALUES (?, ?, ?)');
    foreach ($nilai as $k => $v) {
        $simpan->execute([$id, $k, $v]);
    }
    dataBerubah();
    db()->commit();
    alihkan('alternatif.php', 'sukses', 'Usulan tersimpan.');
}

$semua = db()->query('SELECT * FROM alternatif ORDER BY id')->fetchAll();
$nilai = [];
foreach (db()->query('SELECT * FROM nilai') as $n) {
    $nilai[$n['alternatif_id']][$n['kriteria_id']] = (float) $n['nilai'];
}
$ubah = array_column($semua, null, 'id')[(int) ($_GET['ubah'] ?? 0)] ?? null;
$saring = (int) ($_GET['jenis'] ?? 0);
$tampil = array_filter($semua, fn ($a) => !$saring || $a['jenis_id'] == $saring);

$judul = 'Data Alternatif';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala">
  <div><h1>Data alternatif</h1><p>Usulan proyek beserta nilainya di tiap kriteria.</p></div>
  <button class="tombol" type="button" data-buka="#form-usulan">Tambah usulan</button>
</header>

<form method="post" class="panel form" id="form-usulan" <?= $ubah ? '' : 'hidden' ?>>
  <h2><?= $ubah ? 'Ubah' : 'Tambah' ?> usulan</h2>
  <input type="hidden" name="token" value="<?= token() ?>">
  <input type="hidden" name="id" value="<?= e($ubah['id'] ?? '') ?>">
  <div class="form-isi">
    <label class="bidang">Nama usulan<input name="nama" maxlength="150" value="<?= e($ubah['nama'] ?? '') ?>" required></label>
    <label class="bidang">RW<input type="number" name="rw" min="1" max="255" value="<?= e($ubah['rw'] ?? '') ?>" required></label>
    <label class="bidang">Jenis pembangunan
      <select name="jenis_id" required>
        <option value="">Pilih jenis</option>
        <?php foreach ($jenis as $id => $n): ?>
          <option value="<?= $id ?>" <?= ($ubah['jenis_id'] ?? 0) == $id ? 'selected' : '' ?>><?= e($n) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="form-isi">
    <?php foreach ($kriteria as $k): ?>
      <label class="bidang"><?= e($k['nama']) ?> (<?= e($k['satuan']) ?>)
        <input name="nilai[<?= $k['id'] ?>]" inputmode="decimal" value="<?= e($nilai[$ubah['id'] ?? 0][$k['id']] ?? '') ?>" required>
      </label>
    <?php endforeach; ?>
  </div>
  <div class="aksi"><button class="tombol" type="submit">Simpan</button><a class="tombol tombol-tepi" href="alternatif.php">Batal</a></div>
</form>

<form class="saring">
  <button name="jenis" value="" aria-pressed="<?= $saring ? 'false' : 'true' ?>">Semua</button>
  <?php foreach ($jenis as $id => $n): ?>
    <button name="jenis" value="<?= $id ?>" aria-pressed="<?= $saring === $id ? 'true' : 'false' ?>"><?= e($n) ?></button>
  <?php endforeach; ?>
</form>

<section class="panel panel-tabel">
  <div class="gulir">
    <table>
      <thead><tr><th>Usulan</th><th>RW</th><th>Jenis</th><?php foreach ($kriteria as $k): ?><th><?= e($k['kode']) ?></th><?php endforeach; ?><th></th></tr></thead>
      <tbody>
      <?php foreach ($tampil as $a): ?>
        <tr>
          <th scope="row"><?= e($a['nama']) ?></th>
          <td><?= e($a['rw']) ?></td>
          <td><?= e($jenis[$a['jenis_id']]) ?></td>
          <?php foreach ($kriteria as $k): ?><td><?= e($nilai[$a['id']][$k['id']] ?? '–') ?></td><?php endforeach; ?>
          <td>
            <div class="aksi" data-aksi="biasa">
              <a class="tombol tombol-tepi" href="?ubah=<?= $a['id'] ?>">Ubah</a>
              <button class="tombol tombol-tepi" type="button" data-tanya-hapus>Hapus</button>
            </div>
            <form method="post" class="aksi" data-aksi="hapus" hidden>
              <input type="hidden" name="token" value="<?= token() ?>">
              <input type="hidden" name="id" value="<?= $a['id'] ?>">
              <span class="galat">Hapus?</span>
              <button class="tombol tombol-bahaya" name="hapus" value="1">Ya</button>
              <button class="tombol tombol-tepi" type="button" data-batal-hapus>Batal</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$tampil): ?><tr><td class="kosong" colspan="<?= 4 + count($kriteria) ?>">Belum ada usulan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<div class="kanan"><a class="tombol" href="ahp.php">Lanjut ke pembobotan</a></div>
<?php require __DIR__ . '/includes/footer.php';