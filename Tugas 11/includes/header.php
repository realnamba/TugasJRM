<?php
declare(strict_types=1);

ensureSession();

$pageTitle = $pageTitle ?? 'ArsipKarya — Ruang Penyimpanan Aset Digital';
$activeMenu = $activeMenu ?? 'beranda';
$storageStats = $storageStats ?? [
    'total_assets' => 0,
    'total_size' => 0,
    'total_favorites' => 0,
    'quota_bytes' => 536870912,
    'quota_percent' => 0,
    'categories' => ['image' => 0, 'video' => 0, 'audio' => 0, 'document' => 0],
];
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-header">
            <a href="index.php" class="brand-link">
                <span class="brand-mark" aria-hidden="true">AK</span>
                <span class="brand-text">
                    <strong>ArsipKarya</strong>
                    <small>Ruang Penyimpanan Aset</small>
                </span>
            </a>
            <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Tutup navigasi">✕</button>
        </div>

        <nav class="sidebar-nav" aria-label="Navigasi Utama">
            <a href="index.php" class="nav-item <?= $activeMenu === 'beranda' ? 'is-active' : '' ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1v-9.5z"/></svg>
                </span>
                <span>Beranda</span>
            </a>
            <a href="list.php" class="nav-item <?= $activeMenu === 'katalog' ? 'is-active' : '' ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="7" height="7" rx="1.5"/><rect x="14" y="4" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                </span>
                <span>Katalog Aset</span>
            </a>
            <a href="upload.php" class="nav-item <?= $activeMenu === 'unggah' ? 'is-active' : '' ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 16V4m0 0l-4 4m4-4l4 4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
                </span>
                <span>Unggah Baru</span>
            </a>
            <a href="list.php?favorit=1" class="nav-item <?= $activeMenu === 'favorit' ? 'is-active' : '' ?>">
                <span class="nav-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5l2.7 5.5 6 .9-4.3 4.2 1 6-5.4-2.8-5.4 2.8 1-6-4.3-4.2 6-.9L12 3.5z"/></svg>
                </span>
                <span>Favorit</span>
                <span class="nav-pill" id="sidebarFavCount"><?= (int) $storageStats['total_favorites'] ?></span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="storage-widget">
                <div class="storage-widget-head">
                    <span>Kapasitas Penyimpanan</span>
                    <strong><?= (int) $storageStats['quota_percent'] ?>%</strong>
                </div>
                <div class="storage-bar">
                    <div class="storage-bar-fill" style="width: <?= (int) $storageStats['quota_percent'] ?>%;"></div>
                </div>
                <div class="storage-widget-meta">
                    <span><?= e(formatFileSize($storageStats['total_size'])) ?> terpakai</span>
                    <span>dari <?= e(formatFileSize($storageStats['quota_bytes'])) ?></span>
                </div>
            </div>
            <a href="tes_koneksi.php" class="sidebar-status-link">Status Koneksi Server</a>
        </div>
    </aside>

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="content-wrapper">
        <header class="mobile-topbar">
            <button type="button" class="menu-toggle-btn" id="sidebarToggleBtn" aria-label="Buka menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="mobile-brand">ArsipKarya</span>
            <a href="upload.php" class="btn btn-primary btn-sm">Unggah</a>
        </header>

        <main class="main-content">
            <?php if ($flash !== null): ?>
                <div class="alert <?= $flash['type'] === 'error' ? 'alert-error' : 'alert-success' ?>" role="alert">
                    <?= e((string) $flash['message']) ?>
                </div>
            <?php endif; ?>
