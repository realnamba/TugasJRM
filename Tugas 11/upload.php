<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Unggah Berkas Baru — ArsipKarya';
$activeMenu = 'unggah';
$storageStats = getStorageStats($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div>
        <span class="page-eyebrow">Tambah Koleksi</span>
        <h1>Unggah Aset Digital Baru</h1>
        <p class="page-subtitle">Mendukung format Gambar (JPG, PNG, WEBP), Video (MP4, WEBM), Audio (MP3, WAV), dan Dokumen (PDF).</p>
    </div>
    <div class="page-actions">
        <a href="list.php" class="btn btn-secondary">Kembali ke Katalog</a>
    </div>
</section>

<section class="form-card">
    <form action="upload_process.php" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="titleInput" class="form-label">Judul Aset *</label>
            <input
                type="text"
                id="titleInput"
                name="title"
                class="form-control"
                maxlength="180"
                required
                placeholder="Contoh: Panduan Identitas Visual 2026"
            >
        </div>

        <div class="form-group">
            <label for="descInput" class="form-label">Deskripsi Singkat</label>
            <textarea
                id="descInput"
                name="description"
                rows="3"
                class="form-textarea"
                placeholder="Tambahkan catatan konteks, sumber, atau keterangan penggunaan berkas..."
            ></textarea>
        </div>

        <div class="form-group">
            <label for="tagsInput" class="form-label">Tag / Kata Kunci</label>
            <input
                type="text"
                id="tagsInput"
                name="tags"
                class="form-control"
                maxlength="255"
                placeholder="Pisahkan dengan koma, contoh: desain, laporan, kampanye"
            >
            <span class="form-hint">Tag membantu pencarian cepat di halaman Katalog Aset.</span>
        </div>

        <div class="form-group">
            <label class="form-label">Pilih Berkas *</label>
            <div class="upload-dropzone" id="uploadDropzone">
                <input
                    type="file"
                    id="assetFileInput"
                    name="asset_file"
                    accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mp3,.wav,.pdf"
                    required
                >
                <strong>Klik untuk memilih berkas atau seret ke area ini</strong>
                <span class="form-hint">Maksimal ukuran berkas 100 MB (JPG, PNG, WEBP, MP4, WEBM, MP3, WAV, PDF)</span>
            </div>
            <div class="upload-preview-box" id="uploadPreviewBox"></div>
        </div>

        <div class="form-group">
            <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="is_favorite" value="1">
                <span>Tandai langsung sebagai item favorit</span>
            </label>
        </div>

        <div class="page-actions">
            <button type="submit" class="btn btn-primary">Simpan &amp; Unggah Berkas</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
