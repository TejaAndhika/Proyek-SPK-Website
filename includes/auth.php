<?php
// Session + cookie "tetap masuk". Dipanggil otomatis oleh fungsi.php.
const COOKIE_INGAT = 'spk_ingat';
const LAMA_INGAT = 60 * 60 * 24 * 30; // 30 hari

session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function kirimCookie(string $isi, int $kedaluwarsa): void
{
    setcookie(COOKIE_INGAT, $isi, ['expires' => $kedaluwarsa, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
}

function masuk(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['pengguna_id'] = (int) $u['id'];
    $_SESSION['nama'] = $u['nama'];
    $_SESSION['peran'] = $u['peran'];
}

/** Cookie berisi selector:token. Database hanya menyimpan hash token. */
function ingat(int $penggunaId): void
{
    $selector = bin2hex(random_bytes(12));
    $token = bin2hex(random_bytes(32));
    $sampai = time() + LAMA_INGAT;
    db()->prepare('INSERT INTO token_ingat VALUES (?, ?, ?, ?)')
        ->execute([$selector, hash('sha256', $token), $penggunaId, date('Y-m-d H:i:s', $sampai)]);
    kirimCookie("$selector:$token", $sampai);
}

function lupakan(): void
{
    [$selector] = explode(':', (string) ($_COOKIE[COOKIE_INGAT] ?? ''));
    if ($selector !== '') {
        db()->prepare('DELETE FROM token_ingat WHERE selector = ?')->execute([$selector]);
        kirimCookie('', time() - 3600);
    }
}

function masukDariCookie(): void
{
    [$selector, $token] = array_pad(explode(':', (string) ($_COOKIE[COOKIE_INGAT] ?? ''), 2), 2, '');
    if ($selector === '') {
        return;
    }
    $q = db()->prepare('SELECT u.*, t.token_hash, t.berlaku FROM token_ingat t
        JOIN pengguna u ON u.id = t.pengguna_id WHERE t.selector = ?');
    $q->execute([$selector]);
    $u = $q->fetch();
    if ($u && strtotime($u['berlaku']) > time() && hash_equals($u['token_hash'], hash('sha256', $token))) {
        masuk($u);
    } else {
        lupakan();
    }
}

/** Kunci semua halaman, dan batasi Lurah hanya untuk melihat hasil */
function jagaHalaman(): void
{
    $halaman = basename($_SERVER['SCRIPT_NAME']);
    if (!isset($_SESSION['pengguna_id'])) {
        masukDariCookie();
    }
    if ($halaman === 'login.php') {
        return;
    }
    if (!isset($_SESSION['pengguna_id'])) {
        header('Location: login.php');
        exit;
    }
    if ($_SESSION['peran'] !== 'admin' && in_array($halaman, ['kriteria.php', 'alternatif.php', 'ahp.php', 'hitung.php'], true)) {
        alihkan('index.php', 'gagal', 'Halaman itu hanya untuk Admin.');
    }
}