<?php
require __DIR__ . '/includes/fungsi.php';

if (isset($_SESSION['pengguna_id'])) {
    header('Location: index.php');
    exit;
}

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekToken();
    $q = db()->prepare('SELECT * FROM pengguna WHERE username = ?');
    $q->execute([trim($_POST['username'] ?? '')]);
    $u = $q->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        masuk($u);
        if (isset($_POST['ingat'])) {
            ingat((int) $u['id']);
        }
        header('Location: index.php');
        exit;
    }
    $galat = 'Username atau password salah.';
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | SPK Kelurahan</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <main class="utama" style="max-width:420px;margin:10vh auto">
    <form method="post" class="panel form">
      <h2>Masuk ke SPK Kelurahan</h2>
      <input type="hidden" name="token" value="<?= token() ?>">
      <label class="bidang">Username<input name="username" autocomplete="username" required autofocus></label>
      <label class="bidang">Password<input type="password" name="password" autocomplete="current-password" required></label>
      <label><input type="checkbox" name="ingat"> Tetap masuk (simpan cookies 30 hari)</label>
      <div class="galat" role="alert"><?= e($galat) ?></div>
      <div class="aksi"><button class="tombol" type="submit">Masuk</button></div>
    </form>
  </main>
</body>
</html>