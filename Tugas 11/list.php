<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

$search = sanitizeText($_GET['q'] ?? '', 120);
$selectedCategory = sanitizeText($_GET['kategori'] ?? 'all', 20);
$onlyFavorite = isset($_GET['favorit']) && $_GET['favorit'] === '1';

$allowedCategories = ['all', 'image', 'video', 'audio', 'document'];
if (!in_array($selectedCategory, $allowedCategories, true)) {
    $selectedCategory = 'all';
}

$pageTitle = $onlyFavorite ? 'Aset Favorit — ArsipKarya' : 'Katalog Aset — ArsipKarya';
$activeMenu = $onlyFavorite ? 'favorit' : 'katalog';
$storageStats = getStorageStats($pdo);
$assets = [];

if ($pdo instanceof PDO) {
    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = '(title LIKE :search_title OR tags LIKE :search_tags OR original_name LIKE :search_file)';
        $likeValue = '%' . $search . '%';
        $params[':search_title'] = $likeValue;
        $params[':search_tags'] = $likeValue;
        $params[':search_file'] = $likeValue;
    }

    if ($selectedCategory !== 'all') {
        $conditions[] = 'category = :category';
        $params[':category'] = $selectedCategory;
    }

    if ($onlyFavorite) {
        $conditions[] = 'is_favorite = 1';
    }

    $sql = 'SELECT * FROM assets';
    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $assets = $stmt->fetchAll();
    } catch (PDOException $e) {
        $assets = [];
    }
}

$redirectQuery = $_SERVER['QUERY_STRING'] ?? '';
$currentRedirect = 'list.php' . ($redirectQuery !== '' ? '?' . $redirectQuery : '');

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow"><?= $onlyFavorite ? 'Koleksi Terpilih' : 'Pustaka Berkas' ?></span>
        <h1><?= $onlyFavorite ? 'Daftar Aset Favorit' : 'Katalog Lengkap Aset Digital' ?></h1>
        <p class="page-subtitle">Cari berdasarkan judul atau tag, saring menurut format media, dan kelola pratinjau langsung.</p>
    </div>
    <div class="page-actions">
        <a href="upload.php" class="btn btn-primary">+ Unggah Berkas</a>
    </div>
</section>

<section class="filter-toolbar" aria-label="Pencarian dan Filter">
    <div class="filter-tabs">
        <a href="list.php<?= $search !== '' ? '?q=' . rawurlencode($search) : '' ?>" class="tab-pill <?= !$onlyFavorite ? 'is-active' : '' ?>">
            Semua Aset (<?= (int) $storageStats['total_assets'] ?>)
        </a>
        <a href="list.php?favorit=1<?= $search !== '' ? '&q=' . rawurlencode($search) : '' ?>" class="tab-pill <?= $onlyFavorite ? 'is-active' : '' ?>">
            Favorit (<?= (int) $storageStats['total_favorites'] ?>)
        </a>
    </div>

    <form action="list.php" method="GET" class="filter-form">
        <?php if ($onlyFavorite): ?>
            <input type="hidden" name="favorit" value="1">
        <?php endif; ?>
        <input
            type="search"
            name="q"
            class="form-control"
            placeholder="Cari judul aset, tag, atau nama berkas..."
            value="<?= e($search) ?>"
        >
        <select name="kategori" class="form-select" aria-label="Filter kategori">
            <option value="all" <?= $selectedCategory === 'all' ? 'selected' : '' ?>>Semua Format</option>
            <option value="image" <?= $selectedCategory === 'image' ? 'selected' : '' ?>>Gambar (JPG, PNG, WEBP)</option>
            <option value="video" <?= $selectedCategory === 'video' ? 'selected' : '' ?>>Video (MP4, WEBM)</option>
            <option value="audio" <?= $selectedCategory === 'audio' ? 'selected' : '' ?>>Audio (MP3, WAV)</option>
            <option value="document" <?= $selectedCategory === 'document' ? 'selected' : '' ?>>Dokumen (PDF)</option>
        </select>
        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
    </form>
</section>

<?php if (empty($assets)): ?>
    <div class="empty-state">
        <h3>Tidak Ada Aset yang Cocok</h3>
        <p>Coba ubah kata kunci pencarian atau pilih kategori media lain untuk melihat berkas yang tersimpan.</p>
        <a href="<?= $onlyFavorite ? 'list.php?favorit=1' : 'list.php' ?>" class="btn btn-secondary">Atur Ulang Filter</a>
    </div>
<?php else: ?>
    <div class="asset-grid">
        <?php foreach ($assets as $asset):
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
                            data-redirect="<?= e($currentRedirect) ?>"
                            aria-label="Hapus aset"
                        >Hapus</button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
