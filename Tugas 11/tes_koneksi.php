<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Status Koneksi Database — ArsipKarya';
$isConnected = $pdo instanceof PDO;
$tableExists = false;
$totalRows = 0;

if ($isConnected) {
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'assets'");
        $tableExists = $stmt !== false && $stmt->rowCount() > 0;
        if ($tableExists) {
            $countStmt = $pdo->query('SELECT COUNT(*) AS total FROM assets');
            $totalRows = (int) ($countStmt->fetch()['total'] ?? 0);
        }
    } catch (PDOException $e) {
        $dbConnectionError = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="status-page-body">
    <main class="status-card">
        <div class="status-badge <?= $isConnected ? 'status-ok' : 'status-err' ?>">
            <?= $isConnected ? 'Terhubung' : 'Gagal Terhubung' ?>
        </div>
        <h1>Pengecekan Koneksi Database</h1>
        <p class="status-desc">
            Ringkasan status koneksi server MySQL dan kesiapan tabel aplikasi <strong>ArsipKarya</strong>.
        </p>

        <div class="status-list">
            <div class="status-row">
                <span>Koneksi PDO MySQL</span>
                <strong><?= $isConnected ? 'Aktif' : 'Terputus' ?></strong>
            </div>
            <div class="status-row">
                <span>Database Target</span>
                <strong>arsip_karya</strong>
            </div>
            <div class="status-row">
                <span>Tabel <code>assets</code></span>
                <strong><?= $tableExists ? 'Tersedia' : 'Belum Dibuat' ?></strong>
            </div>
            <div class="status-row">
                <span>Jumlah Data Tersimpan</span>
                <strong><?= $totalRows ?> berkas</strong>
            </div>
            <div class="status-row">
                <span>Direktori <code>/uploads</code></span>
                <strong><?= is_dir(__DIR__ . '/uploads') && is_writable(__DIR__ . '/uploads') ? 'Siap Tulis' : 'Periksa Izin Folder' ?></strong>
            </div>
        </div>

        <?php if (!$isConnected && isset($dbConnectionError)): ?>
            <div class="alert alert-error">
                Detail kesalahan: <?= e($dbConnectionError) ?>
            </div>
        <?php elseif ($isConnected && !$tableExists): ?>
            <div class="alert alert-warning">
                Database terhubung, namun tabel <code>assets</code> belum ditemukan. Silakan impor file <code>schema.sql</code> terlebih dahulu.
            </div>
        <?php endif; ?>

        <div class="status-actions">
            <a href="index.php" class="btn btn-primary">Buka Beranda</a>
            <a href="demo.html" class="btn btn-secondary">Lihat Pratinjau Demo</a>
        </div>
    </main>
</body>
</html>
