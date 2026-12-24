<?php
// Sesuaikan kalau user/password MySQL XAMPP-mu berbeda
function db(): PDO
{
    static $db = null;
    return $db ??= new PDO('mysql:host=127.0.0.1;port=3306;dbname=spk_kelurahan;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}