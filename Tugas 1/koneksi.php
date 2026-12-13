<?php
$host = 'localhost';
$dbname = 'jcm_db1';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    //buat database otomatis
    $pdo->exec("CREATE DATABASE IF NOT EXISTS $dbname");
    $pdo->exec("USE $dbname");
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>