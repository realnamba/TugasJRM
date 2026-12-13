<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Beranda — ArsipKarya';
$activeMenu = 'beranda';
$storageStats = getStorageStats($pdo);
$recentAssets = [];

if ($pdo instanceof PDO) {
    try {
        $stmt = $pdo->query('SELECT * FROM assets ORDER BY created_at DESC, id DESC LIMIT 8');
        $recentAssets = $stmt->fetchAll();
    } catch (PDOException $e) {
        $recentAssets = [];
    }
}

$maxCatCount = max(1, ...array_values($storageStats['categories']));
$remainingBytes = max(0, $storageStats['quota_bytes'] - $storageStats['total_size']);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow">Ringkasan Ruang Kerja</span>
        <h1>Kelola dan Organisasi Aset Digital Anda</h1>
        <p class="page-subtitle">Pantau kapasitas penyimpanan, distribusi format berkas, dan unggahan terbaru dalam satu tampilan.</p>
    </div>
    <div class="page-actions">
        <a href="list.php" class="btn btn-secondary">Jelajahi Katalog</a>
        <a href="upload.php" class="btn btn-primary">+ Unggah Berkas</a>
    </div>
</section>

<?php if (!$pdo instanceof PDO): ?>
    <div class="alert alert-error">
        Koneksi ke database MySQL belum aktif. Pastikan layanan MySQL berjalan dan impor <code>schema.sql</code>, lalu periksa melalui <a href="tes_koneksi.php"><strong>halaman tes koneksi</strong></a>.
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Statistik Penyimpanan">
    <article class="stat-card">
        <span class="stat-label">Total Aset Tersimpan</span>
        <strong class="stat-value"><?= (int) $storageStats['total_assets'] ?></strong>
        <span class="stat-note">Berkas terindeks di katalog</span>
    </article>
    <article class="stat-card">
        <span class="stat-label">Kapasitas Terpakai</span>
        <strong class="stat-value"><?= e(formatFileSize($storageStats['total_size'])) ?></strong>
        <span class="stat-note">Dari batas <?= e(formatFileSize($storageStats['quota_bytes'])) ?></span>
    </article>
    <article class="stat-card">
        <span class="stat-label">Item Favorit</span>
        <strong class="stat-value"><?= (int) $storageStats['total_favorites'] ?></strong>
        <span class="stat-note">Aset bertanda prioritas</span>
    </article>
    <article class="stat-card">
        <span class="stat-label">Ruang Tersisa</span>
        <strong class="stat-value"><?= e(formatFileSize($remainingBytes)) ?></strong>
        <span class="stat-note">Tersedia untuk unggahan baru</span>
    </article>
</section>

<section class="panel-card" aria-label="Distribusi Kategori Berkas">
    <div class="panel-header">
        <div>
            <h2>Distribusi Jumlah Berkas per Kategori</h2>
            <span class="panel-subtitle">Perbandingan aset gambar, video, audio, dan dokumen</span>
        </div>
        <a href="list.php" class="section-link">Lihat semua kategori &rarr;</a>
    </div>
    <div class="chart-bars">
        <?php
        $chartItems = [
            'image' => ['label' => 'Gambar', 'class' => 'bar-image'],
            'video' => ['label' => 'Video', 'class' => 'bar-video'],
            'audio' => ['label' => 'Audio', 'class' => 'bar-audio'],
            'document' => ['label' => 'Dokumen', 'class' => 'bar-document'],
        ];
        foreach ($chartItems as $catKey => $meta):
            $count = (int) ($storageStats['categories'][$catKey] ?? 0);
            $heightPercent = $count > 0 ? max(12, (int) round(($count / $maxCatCount) * 100)) : 6;
        ?>
            <div class="chart-item">
                <div class="chart-bar-track">
                    <div class="chart-bar-fill <?= e($meta['class']) ?>" style="height: <?= $heightPercent ?>%;"></div>
                </div>
                <div class="chart-item-meta">
                    <span><?= e($meta['label']) ?></span>
                    <strong><?= $count ?> berkas</strong>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section aria-label="Aktivitas dan Unggahan Terbaru">
    <div class="section-heading">
        <h2>Aktivitas &amp; Unggahan Terbaru</h2>
        <a href="list.php" class="section-link">Buka Katalog Lengkap &rarr;</a>
    </div>

    <?php if (empty($recentAssets)): ?>
        <div class="empty-state">
            <h3>Belum Ada Aset yang Diunggah</h3>
            <p>Mulai simpan gambar, video, audio, atau dokumen PDF pertama Anda ke dalam ruang kerja ArsipKarya.</p>
            <a href="upload.php" class="btn btn-primary">Unggah Berkas Pertama</a>
        </div>
    <?php else: ?>
        <div class="asset-grid">
            <?php foreach ($recentAssets as $asset):
                $fileUrl = 'uploads/' . rawurlencode((string) $asset['file_name']);
                $category = (string) $asset['category'];
                $catLabel = getCategoryLabel($category);
                $badgeClass = getCategoryBadgeClass($category);
                $tags = parseTags($asset['tags'] ?? '');
                $isFav = (int) $asset['is_favorite'] === 1;
            ?>
                <article class="asset-card">
                    <div
                        class="asset-thumb js-preview-trigger"
                        data-title="<?= e($asset['title']) ?>"
                        data-category="<?= e($category) ?>"
                        data-category-label="<?= e($catLabel) ?>"
                        data-badge-class="<?= e($badgeClass) ?>"
                        data-file-url="<?= e($fileUrl) ?>"
                        data-desc="<?= e($asset['description'] ?? '') ?>"
                        data-size="<?= e(formatFileSize((int) $asset['file_size'])) ?>"
                        data-date="<?= e(formatDateIndo((string) $asset['created_at'])) ?>"
                        data-original="<?= e($asset['original_name']) ?>"
                        data-tags="<?= e($asset['tags'] ?? '') ?>"
                        data-edit-url="edit.php?id=<?= (int) $asset['id'] ?>"
                    >
                        <?php if ($category === 'image'): ?>
                            <img src="<?= e($fileUrl) ?>" alt="<?= e($asset['title']) ?>" loading="lazy">
                        <?php elseif ($category === 'video'): ?>
                            <video src="<?= e($fileUrl) ?>" muted preload="metadata"></video>
                        <?php else: ?>
                            <div class="asset-thumb-placeholder">
                                <div class="asset-thumb-icon"><?= $category === 'audio' ? 'MP3/WAV' : 'PDF' ?></div>
                                <span><?= e($catLabel) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="asset-thumb-top">
                            <span class="badge <?= e($badgeClass) ?>"><?= e($catLabel) ?></span>
                            <button
                                type="button"
                                class="fav-btn js-fav-toggle <?= $isFav ? 'is-favorite' : '' ?>"
                                data-id="<?= (int) $asset['id'] ?>"
                                aria-label="Tandai favorit"
                                aria-pressed="<?= $isFav ? 'true' : 'false' ?>"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5l2.7 5.5 6 .9-4.3 4.2 1 6-5.4-2.8-5.4 2.8 1-6-4.3-4.2 6-.9L12 3.5z"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="asset-body">
                        <h3 class="asset-title"><?= e($asset['title']) ?></h3>
                        <div class="asset-meta">
                            <span><?= e(formatFileSize((int) $asset['file_size'])) ?></span>
                            <span><?= e(formatDateIndo((string) $asset['created_at'])) ?></span>
                        </div>
                        <?php if (!empty($tags)): ?>
                            <div class="tag-list">
                                <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                                    <span class="tag-chip"><?= e($tag) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="asset-actions">
                            <button
                                type="button"
                                class="btn btn-secondary js-preview-trigger"
                                data-title="<?= e($asset['title']) ?>"
                                data-category="<?= e($category) ?>"
                                data-category-label="<?= e($catLabel) ?>"
                                data-badge-class="<?= e($badgeClass) ?>"
                                data-file-url="<?= e($fileUrl) ?>"
                                data-desc="<?= e($asset['description'] ?? '') ?>"
                                data-size="<?= e(formatFileSize((int) $asset['file_size'])) ?>"
                                data-date="<?= e(formatDateIndo((string) $asset['created_at'])) ?>"
                                data-original="<?= e($asset['original_name']) ?>"
                                data-tags="<?= e($asset['tags'] ?? '') ?>"
                                data-edit-url="edit.php?id=<?= (int) $asset['id'] ?>"
                            >Lihat</button>
                            <a href="edit.php?id=<?= (int) $asset['id'] ?>" class="btn btn-secondary">Edit</a>
                            <button
                                type="button"
                                class="btn btn-icon-danger js-delete-trigger"
                                data-id="<?= (int) $asset['id'] ?>"
                                data-title="<?= e($asset['title']) ?>"
                                data-redirect="index.php"
                                aria-label="Hapus aset"
                            >Hapus</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
