<?php
require __DIR__ . '/includes/fungsi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekToken();
    lupakan();          // hapus token & cookie "tetap masuk"
    $_SESSION = [];     // akhiri session
    setcookie(session_name(), '', time() - 3600, '/');
    session_destroy();
}
header('Location: login.php');