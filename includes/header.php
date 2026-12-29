<?php
function aktif(string $berkas): string
{
    return basename($_SERVER['SCRIPT_NAME']) === $berkas ? ' aria-current="page"' : '';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | SPK Kelurahan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Stack+Sans+Headline:wght@400;500;600&family=Stack+Sans+Text:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="rangka">
    <aside class="sisi">
      <div class="nama-aplikasi">SPK Kelurahan</div>
      <form method="post" action="logout.php">
        <input type="hidden" name="token" value="<?= token() ?>">
        <p><?= e($_SESSION['nama'] ?? '') ?></p>
        <button class="tombol tombol-tepi" type="submit">Keluar</button>
      </form>
      <nav class="menu" aria-label="Menu">
        <div class="menu-kelompok">
          <a href="index.php"<?= aktif('index.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 8.5L9 3l6 5.5V15H3z"/></svg></span>Dashboard
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Data</div>
          <a href="kriteria.php"<?= aktif('kriteria.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 5h12M3 9h12M3 13h7"/></svg></span>Data Kriteria
          </a>
          <a href="alternatif.php"<?= aktif('alternatif.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 4h5v5H3zM10 4h5v5h-5zM3 11h5v4H3zM10 11h5v4h-5z"/></svg></span>Data Alternatif
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Bobot</div>
          <a href="ahp.php"<?= aktif('ahp.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 3v12M4 15h10M3 6h12M3 6l-1 4h4zM15 6l-3 4h5z"/></svg></span>Pembobotan AHP
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Perhitungan</div>
          <a href="saw.php"<?= aktif('saw.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 4v10M4 9h10"/></svg></span>SAW
          </a>
          <a href="wp.php"<?= aktif('wp.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 5l8 8M13 5l-8 8"/></svg></span>WP
          </a>
          <a href="topsis.php"<?= aktif('topsis.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 9m-6 0a6 6 0 1 0 12 0a6 6 0 1 0-12 0M9 9m-2 0a2 2 0 1 0 4 0a2 2 0 1 0-4 0"/></svg></span>TOPSIS
          </a>
          <a href="ahp-topsis.php"<?= aktif('ahp-topsis.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M9 2.5l6 3.5v6l-6 3.5L3 12V6zM9 9l6-3M9 9v6.5M9 9L3 6"/></svg></span>AHP-TOPSIS
          </a>
        </div>
        <div class="menu-kelompok">
          <div class="menu-label">Hasil</div>
          <a href="perbandingan.php"<?= aktif('perbandingan.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 15V9M9 15V4M14 15v-8"/></svg></span>Perbandingan Hasil
          </a>
          <a href="kesimpulan.php"<?= aktif('kesimpulan.php') ?>>
            <span class="menu-ikon"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 9.5l3.5 3.5L14 5.5"/></svg></span>Kesimpulan
          </a>
        </div>
      </nav>
    </aside>

    <main class="utama">
<?php foreach (['sukses' => '', 'gagal' => ' peringatan'] as $jenis => $kelas): ?>
  <?php if (isset($_SESSION[$jenis])): ?>
    <p class="status<?= $kelas ?>" role="status"><?= e($_SESSION[$jenis]) ?></p>
    <?php unset($_SESSION[$jenis]); ?>
  <?php endif; ?>
<?php endforeach; ?>