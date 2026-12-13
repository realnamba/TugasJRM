<?php
include 'koneksi.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS assets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    file_size INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$message = "";
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT file_name FROM assets WHERE id = ?");
    $stmt->execute([$id]);
    $asset = $stmt->fetch();

    if ($asset) {
        $filePath = 'uploads/' . $asset['file_name'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $pdo->prepare("DELETE FROM assets WHERE id = ?")->execute([$id]);
        $message = "<div class='alert success'>Aset berhasil dihapus dari sistem.</div>";
    }
}

// Proses Upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['media_file'])) {
    $title = trim($_POST['title']);
    $file = $_FILES['media_file'];

    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];

    $allowedImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowedAudio = ['mp3', 'wav', 'ogg'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileError === 0) {
        if (in_array($fileExt, array_merge($allowedImage, $allowedAudio))) {
            if ($fileSize <= 5 * 1024 * 1024) { // 5MB
                $newFileName = uniqid('media_', true) . '.' . $fileExt;
                $uploadDir = 'uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileDestination = $uploadDir . $newFileName;
                if (move_uploaded_file($fileTmpName, $fileDestination)) {
                    $stmt = $pdo->prepare("INSERT INTO assets (title, file_name, file_type, file_size) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$title, $newFileName, $fileExt, $fileSize]);
                    $message = "<div class='alert success'>Berhasil! Aset baru telah ditambahkan.</div>";
                } else {
                    $message = "<div class='alert error'>Gagal memindahkan file ke server.</div>";
                }
            } else {
                $message = "<div class='alert error'>Ups! Ukuran file melebihi batas maksimal 5MB.</div>";
            }
        } else {
            $message = "<div class='alert error'>Format tidak valid. Pastikan file berupa Gambar atau Audio.</div>";
        }
    } else {
        $message = "<div class='alert error'>Terjadi kesalahan saat memproses file.</div>";
    }
}

$stmt = $pdo->query("SELECT * FROM assets ORDER BY id DESC");
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kalkulasi Data untuk Tracker
$totalAssets = count($assets);
$totalSize = array_sum(array_column($assets, 'file_size'));
$totalSizeMB = number_format($totalSize / (1024 * 1024), 2);
$imgCount = 0;
$audioCount = 0;

foreach($assets as $a) {
    if (in_array(strtolower($a['file_type']), ['jpg','jpeg','png','gif','webp'])) $imgCount++;
    if (in_array(strtolower($a['file_type']), ['mp3','wav','ogg'])) $audioCount++;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Aset</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-page: #f4f3ef;
            --bg-card: #ffffff;
            --bg-subtle: #eceae4;
            --bg-input: #faf9f7;
            --border: #dfddd6;
            --border-strong: #c8c5bc;
            --text-main: #1c1b18;
            --text-secondary: #5c5a54;
            --text-muted: #8a877f;
            --accent: #2c4c3e;
            --accent-hover: #213a2f;
            --accent-soft: #e6ede9;
            --danger: #a63a3a;
            --danger-soft: #f9ecec;
            --success: #256046;
            --success-soft: #e8f3ed;
            --radius: 12px;
            --radius-sm: 8px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Instrument Sans', 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            background-color: var(--bg-page);
            color: var(--text-main);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Split Shell Layout */
        .app-shell {
            max-width: 1360px;
            margin: 0 auto;
            padding: 28px 24px 56px;
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 28px;
            align-items: start;
        }

        /* Left Sticky Sidebar */
        .sidebar {
            position: sticky;
            top: 24px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .brand-box {
            padding: 4px 2px 10px;
            border-bottom: 1px solid var(--border);
        }
        .brand-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--accent);
            margin-bottom: 4px;
        }
        .brand-box h1 {
            margin: 0;
            font-size: 1.45rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-main);
        }
        .brand-box p {
            margin: 4px 0 0;
            font-size: 0.86rem;
            color: var(--text-secondary);
        }

        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px;
        }
        .panel-title {
            margin: 0 0 16px;
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .panel-tag {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--text-secondary);
            background: var(--bg-subtle);
            padding: 3px 8px;
            border-radius: 6px;
        }

        /* Form */
        .form-group { margin-bottom: 15px; }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        input[type="text"] {
            width: 100%;
            padding: 11px 13px;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.9rem;
            transition: border-color 0.15s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--bg-card);
        }

        .file-box {
            position: relative;
            border: 1.5px dashed var(--border-strong);
            border-radius: var(--radius-sm);
            background: var(--bg-input);
            padding: 18px 14px;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
        }
        .file-box:hover, .file-box.dragover {
            border-color: var(--accent);
            background: var(--accent-soft);
        }
        .file-box input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .file-box-title {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--text-main);
        }
        .file-box-sub {
            font-size: 0.76rem;
            color: var(--text-muted);
            margin-top: 3px;
        }
        .file-chosen {
            margin-top: 8px;
            display: none;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--accent);
            background: var(--accent-soft);
            padding: 4px 10px;
            border-radius: 6px;
            word-break: break-all;
        }
        .file-chosen.active { display: inline-block; }

        .btn-submit {
            width: 100%;
            padding: 12px 16px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--accent);
            color: #ffffff;
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-submit:hover { background: var(--accent-hover); }

        /* Validation Checklist */
        .rules-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .rules-list li {
            font-size: 0.81rem;
            line-height: 1.45;
            color: var(--text-secondary);
            padding-left: 14px;
            position: relative;
        }
        .rules-list li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 7px;
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: var(--accent);
        }
        .rules-list strong { color: var(--text-main); }

        /* Right Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 20px;
            min-width: 0;
        }

        /* Alerts (compatible with PHP $message) */
        .alert {
            padding: 13px 16px;
            border-radius: var(--radius-sm);
            font-size: 0.88rem;
            font-weight: 600;
            border: 1px solid transparent;
        }
        .alert.success {
            background: var(--success-soft);
            color: var(--success);
            border-color: #c3dfd0;
        }
        .alert.error {
            background: var(--danger-soft);
            color: var(--danger);
            border-color: #ebc9c9;
        }

        /* Compact Horizontal Summary Strip */
        .summary-strip {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            display: grid;
            grid-template-columns: repeat(3, 1fr);
        }
        .summary-item {
            padding: 18px 22px;
            border-right: 1px solid var(--border);
        }
        .summary-item:last-child { border-right: none; }
        .summary-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-muted);
            margin-bottom: 6px;
        }
        .summary-value {
            font-size: 1.65rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.1;
        }
        .summary-value small {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .summary-sub {
            font-size: 0.78rem;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        .format-split {
            display: flex;
            gap: 16px;
            align-items: baseline;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-main);
        }
        .format-split span {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-secondary);
        }

        /* Repository Header & Filter Bar */
        .repo-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .repo-header h2 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 700;
        }
        .repo-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            flex: 1 1 auto;
            justify-content: flex-end;
        }
        .search-input {
            width: 240px;
            max-width: 100%;
        }
        .filter-group {
            display: inline-flex;
            background: var(--bg-subtle);
            padding: 3px;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border);
        }
        .filter-btn {
            border: none;
            background: transparent;
            color: var(--text-secondary);
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .filter-btn.active {
            background: var(--bg-card);
            color: var(--text-main);
            box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        }

        /* Media Card Grid */
        .asset-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 16px;
        }
        .asset-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: border-color 0.15s, transform 0.15s;
        }
        .asset-card:hover {
            border-color: var(--border-strong);
            transform: translateY(-2px);
        }
        .asset-media {
            height: 164px;
            background: var(--bg-subtle);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 0;
        }
        .asset-media img.preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .asset-media.audio-box {
            padding: 16px;
            flex-direction: column;
            gap: 10px;
            background: #efede7;
        }
        .audio-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-secondary);
        }
        .asset-media audio {
            width: 100%;
            height: 36px;
        }
        .asset-body {
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }
        .asset-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.35;
            word-break: break-word;
        }
        .asset-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.78rem;
            color: var(--text-secondary);
        }
        .badge {
            background: var(--bg-subtle);
            color: var(--text-main);
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .asset-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px solid var(--border);
            margin-top: auto;
        }
        .asset-actions a {
            text-decoration: none;
            text-align: center;
            padding: 7px 10px;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: 7px;
            transition: background 0.15s, color 0.15s;
        }
        .btn-open {
            background: var(--bg-subtle);
            color: var(--text-main);
        }
        .btn-open:hover {
            background: var(--border);
        }
        .btn-delete {
            background: var(--danger-soft);
            color: var(--danger);
        }
        .btn-delete:hover {
            background: var(--danger);
            color: #ffffff;
        }

        .empty-box {
            background: var(--bg-card);
            border: 1px dashed var(--border-strong);
            border-radius: var(--radius);
            padding: 56px 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 0.92rem;
        }

        @media (max-width: 960px) {
            .app-shell {
                grid-template-columns: 1fr;
            }
            .sidebar {
                position: static;
            }
        }
        @media (max-width: 640px) {
            .summary-strip {
                grid-template-columns: 1fr;
            }
            .summary-item {
                border-right: none;
                border-bottom: 1px solid var(--border);
            }
            .summary-item:last-child { border-bottom: none; }
            .repo-controls { justify-content: flex-start; }
            .search-input { width: 100%; }
        }
    </style>
</head>
<body>

<div class="app-shell">
    <!-- LEFT SIDEBAR: BRAND, UPLOAD & GUIDELINES -->
    <aside class="sidebar">
        <div class="brand-box">
            <div class="brand-eyebrow">Asset Manager</div>
            <h1>Manajemen Aset</h1>
            <p>Unggah, kelola, dan pratinjau file media Anda.</p>
        </div>

        <section class="panel">
            <h2 class="panel-title">
                Unggah Aset Baru
                <span class="panel-tag">Maks 5 MB</span>
            </h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="assetTitle">Judul / Nama Aset</label>
                    <input type="text" id="assetTitle" name="title" required placeholder="Cth: Background Musik Menu Utama">
                </div>
                <div class="form-group">
                    <label for="mediaFile">Pilih File</label>
                    <div class="file-box" id="dropzone">
                        <input type="file" id="mediaFile" name="media_file" required accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg">
                        <div class="file-box-title">Pilih atau seret file ke sini</div>
                        <div class="file-box-sub">JPG, PNG, GIF, WebP, MP3, WAV, OGG</div>
                        <div class="file-chosen" id="fileSelectedLabel"></div>
                    </div>
                </div>
                <button type="submit" class="btn-submit">Simpan ke Server</button>
            </form>
        </section>

        <section class="panel">
            <h2 class="panel-title">Panduan Validasi</h2>
            <ul class="rules-list">
                <li><strong>Gambar:</strong> Mendukung ekstensi JPG, PNG, GIF, dan WebP.</li>
                <li><strong>Audio:</strong> Mendukung ekstensi MP3, WAV, dan OGG.</li>
                <li><strong>Ukuran:</strong> Maksimal <strong>5 MB</strong> untuk menjaga performa memori.</li>
                <li><strong>Penamaan:</strong> Sistem membuat ID unik (contoh: <i>media_64x9...</i>) untuk mencegah duplikasi nama file.</li>
            </ul>
        </section>
    </aside>

    <!-- RIGHT MAIN WORKSPACE -->
    <main class="main-content">
        <?= $message ?>

        <!-- COMPACT SUMMARY STRIP -->
        <section class="summary-strip" aria-label="Ringkasan Aset">
            <div class="summary-item">
                <div class="summary-label">Total Aset</div>
                <div class="summary-value"><?= $totalAssets ?></div>
                <div class="summary-sub">Item tersimpan di database</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Kapasitas Digunakan</div>
                <div class="summary-value"><?= $totalSizeMB ?> <small>MB</small></div>
                <div class="summary-sub">Dari total beban server</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Distribusi Format</div>
                <div class="format-split">
                    <div><?= $imgCount ?> <span>Gambar</span></div>
                    <div><?= $audioCount ?> <span>Audio</span></div>
                </div>
                <div class="summary-sub">Rincian tipe multimedia</div>
            </div>
        </section>

        <!-- REPOSITORY HEADER & CONTROLS -->
        <section class="repo-header">
            <h2>Repositori Aset</h2>
            <div class="repo-controls">
                <input type="text" id="searchInput" class="search-input" placeholder="Cari judul aset..." onkeyup="filterAssets()">
                <div class="filter-group" role="group" aria-label="Filter tipe media">
                    <button type="button" class="filter-btn active" onclick="setTypeFilter('all', this)">Semua</button>
                    <button type="button" class="filter-btn" onclick="setTypeFilter('image', this)">Gambar</button>
                    <button type="button" class="filter-btn" onclick="setTypeFilter('audio', this)">Audio</button>
                </div>
            </div>
        </section>

        <!-- ASSET GALLERY GRID -->
        <?php if (empty($assets)): ?>
            <div class="empty-box">
                Belum ada aset. Mulai unggah file pertama Anda melalui panel di sebelah kiri.
            </div>
        <?php else: ?>
            <section class="asset-grid" id="assetGrid">
                <?php foreach ($assets as $asset): ?>
                    <?php
                    $ext = strtolower($asset['file_type']);
                    $filePath = 'uploads/' . htmlspecialchars($asset['file_name']);
                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                    $isAudio = in_array($ext, ['mp3', 'wav', 'ogg']);
                    $mediaCategory = $isImage ? 'image' : ($isAudio ? 'audio' : 'other');
                    ?>
                    <article class="asset-card" data-category="<?= $mediaCategory ?>" data-title="<?= htmlspecialchars(strtolower($asset['title'])); ?>">
                        <?php if ($isImage): ?>
                            <div class="asset-media">
                                <img src="<?= $filePath ?>" class="preview" alt="<?= htmlspecialchars($asset['title']); ?>">
                            </div>
                        <?php elseif ($isAudio): ?>
                            <div class="asset-media audio-box">
                                <span class="audio-label">Audio <?= strtoupper($asset['file_type']); ?></span>
                                <audio controls><source src="<?= $filePath ?>" type="audio/<?= $ext ?>"></audio>
                            </div>
                        <?php endif; ?>

                        <div class="asset-body">
                            <div class="asset-title"><?= htmlspecialchars($asset['title']); ?></div>
                            <div class="asset-meta">
                                <span class="badge"><?= strtoupper($asset['file_type']); ?></span>
                                <span><?= number_format($asset['file_size'] / 1024, 2); ?> KB</span>
                            </div>
                            <div class="asset-actions">
                                <a href="<?= $filePath; ?>" target="_blank" class="btn-open">Buka</a>
                                <a href="?delete=<?= $asset['id'] ?>" class="btn-delete" onclick="return confirm('Hapus permanen aset ini?')">Hapus</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</div>

<script>
let activeTypeFilter = 'all';

function setTypeFilter(type, btn) {
    activeTypeFilter = type;
    document.querySelectorAll('.filter-btn').forEach(el => el.classList.remove('active'));
    btn.classList.add('active');
    filterAssets();
}

function filterAssets() {
    const query = document.getElementById("searchInput").value.toLowerCase();
    const cards = document.querySelectorAll("#assetGrid .asset-card");

    cards.forEach(card => {
        const title = card.getAttribute("data-title") || "";
        const category = card.getAttribute("data-category") || "all";
        const matchesSearch = title.indexOf(query) > -1;
        const matchesType = activeTypeFilter === 'all' || category === activeTypeFilter;
        card.style.display = (matchesSearch && matchesType) ? "" : "none";
    });
}

const fileInput = document.getElementById('mediaFile');
const dropzone = document.getElementById('dropzone');
const fileLabel = document.getElementById('fileSelectedLabel');

if (fileInput && dropzone && fileLabel) {
    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            const f = fileInput.files[0];
            const sizeMB = (f.size / (1024 * 1024)).toFixed(2);
            fileLabel.textContent = `${f.name} (${sizeMB} MB)`;
            fileLabel.classList.add('active');
        } else {
            fileLabel.classList.remove('active');
        }
    });

    dropzone.addEventListener('dragover', () => dropzone.classList.add('dragover'));
    dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
    dropzone.addEventListener('drop', () => dropzone.classList.remove('dragover'));
}
</script>

</body>
</html>