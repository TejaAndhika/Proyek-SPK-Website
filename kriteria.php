<?php
require __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekToken();
    $id = (int) ($_POST['id'] ?? 0);

    if (isset($_POST['hapus'])) {
        db()->prepare('DELETE FROM kriteria WHERE id = ?')->execute([$id]);
        db()->exec('UPDATE kriteria SET bobot_ahp = NULL');
        dataBerubah();
        alihkan('kriteria.php', 'sukses', 'Kriteria dihapus. Periksa lagi bobot AHP.');
    }

    $nama = trim($_POST['nama'] ?? '');
    $satuan = trim($_POST['satuan'] ?? '');
    $jenis = $_POST['jenis'] ?? '';
    if ($nama === '' || !in_array($jenis, ['benefit', 'cost'], true)) {
        alihkan('kriteria.php', 'gagal', 'Nama dan jenis wajib diisi.');
    }
    if ($id) {
        db()->prepare('UPDATE kriteria SET nama = ?, satuan = ?, jenis = ? WHERE id = ?')->execute([$nama, $satuan, $jenis, $id]);
    } else {
        $nomor = 1 + (int) db()->query('SELECT MAX(CAST(SUBSTRING(kode, 2) AS UNSIGNED)) FROM kriteria')->fetchColumn();
        db()->prepare('INSERT INTO kriteria (kode, nama, satuan, jenis) VALUES (?, ?, ?, ?)')->execute(["C$nomor", $nama, $satuan, $jenis]);
        db()->exec('UPDATE kriteria SET bobot_ahp = NULL');
    }
    dataBerubah();
    alihkan('kriteria.php', 'sukses', 'Kriteria tersimpan.');
}

$kriteria = db()->query('SELECT * FROM kriteria ORDER BY id')->fetchAll();
$ubah = array_column($kriteria, null, 'id')[(int) ($_GET['ubah'] ?? 0)] ?? null;

$judul = 'Data Kriteria';
require __DIR__ . '/includes/header.php';
?>
<header class="kepala">
  <div><h1>Data kriteria</h1><p>Benefit: makin besar makin baik. Cost: makin kecil makin baik.</p></div>
  <button class="tombol" type="button" data-buka="#form-kriteria">Tambah kriteria</button>
</header>

<form method="post" class="panel form" id="form-kriteria" <?= $ubah ? '' : 'hidden' ?>>
  <h2><?= $ubah ? 'Ubah' : 'Tambah' ?> kriteria</h2>
  <input type="hidden" name="token" value="<?= token() ?>">
  <input type="hidden" name="id" value="<?= e($ubah['id'] ?? '') ?>">
  <div class="form-isi">
    <label class="bidang">Nama<input name="nama" maxlength="100" value="<?= e($ubah['nama'] ?? '') ?>" required></label>
    <label class="bidang">Satuan<input name="satuan" maxlength="30" value="<?= e($ubah['satuan'] ?? '') ?>"></label>
    <label class="bidang">Jenis
      <select name="jenis">
        <option value="benefit">Benefit</option>
        <option value="cost" <?= ($ubah['jenis'] ?? '') === 'cost' ? 'selected' : '' ?>>Cost</option>
      </select>
    </label>
  </div>
  <div class="aksi"><button class="tombol" type="submit">Simpan</button><a class="tombol tombol-tepi" href="kriteria.php">Batal</a></div>
</form>

<section class="panel panel-tabel">
  <table>
    <thead><tr><th>Kode</th><th>Nama</th><th>Satuan</th><th>Jenis</th><th>Bobot</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($kriteria as $k): ?>
      <tr>
        <th scope="row"><?= e($k['kode']) ?></th>
        <td><?= e($k['nama']) ?></td>
        <td><?= e($k['satuan']) ?></td>
        <td><?= e($k['jenis']) ?></td>
        <td><?= $k['bobot_ahp'] === null ? '–' : number_format($k['bobot_ahp'], 4) ?></td>
        <td>
          <div class="aksi" data-aksi="biasa">
            <a class="tombol tombol-tepi" href="?ubah=<?= $k['id'] ?>">Ubah</a>
            <button class="tombol tombol-tepi" type="button" data-tanya-hapus>Hapus</button>
          </div>
          <form method="post" class="aksi" data-aksi="hapus" hidden>
            <input type="hidden" name="token" value="<?= token() ?>">
            <input type="hidden" name="id" value="<?= $k['id'] ?>">
            <span class="galat">Hapus?</span>
            <button class="tombol tombol-bahaya" name="hapus" value="1">Ya</button>
            <button class="tombol tombol-tepi" type="button" data-batal-hapus>Batal</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</section>
<div class="kanan"><a class="tombol" href="alternatif.php">Lanjut ke data alternatif</a></div>
<?php require __DIR__ . '/includes/footer.php';