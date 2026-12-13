<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/helpers.php';

ensureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload.php');
    exit;
}

if (!$pdo instanceof PDO) {
    setFlash('error', 'Koneksi database tidak tersedia. Periksa pengaturan MySQL terlebih dahulu.');
    header('Location: upload.php');
    exit;
}

$title = sanitizeText($_POST['title'] ?? '', 180);
$description = sanitizeText($_POST['description'] ?? '', 2000);
$tags = sanitizeTags($_POST['tags'] ?? '');
$isFavorite = isset($_POST['is_favorite']) && $_POST['is_favorite'] === '1' ? 1 : 0;

if ($title === '') {
    setFlash('error', 'Judul aset wajib diisi.');
    header('Location: upload.php');
    exit;
}

if (!isset($_FILES['asset_file'])) {
    setFlash('error', 'Silakan pilih berkas yang akan diunggah.');
    header('Location: upload.php');
    exit;
}

$validation = validateUploadedFile($_FILES['asset_file']);
if (!$validation['ok']) {
    setFlash('error', (string) $validation['error']);
    header('Location: upload.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    setFlash('error', 'Folder penyimpanan uploads tidak dapat dibuat.');
    header('Location: upload.php');
    exit;
}

$safeFilename = generateSafeFilename((string) $validation['extension']);
$destination = $uploadDir . '/' . $safeFilename;

if (!move_uploaded_file((string) $_FILES['asset_file']['tmp_name'], $destination)) {
    setFlash('error', 'Gagal memindahkan berkas ke folder penyimpanan.');
    header('Location: upload.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO assets (title, description, tags, category, file_name, original_name, mime_type, file_size, is_favorite)
         VALUES (:title, :description, :tags, :category, :file_name, :original_name, :mime_type, :file_size, :is_favorite)'
    );
    $stmt->execute([
        ':title' => $title,
        ':description' => $description !== '' ? $description : null,
        ':tags' => $tags !== '' ? $tags : null,
        ':category' => $validation['category'],
        ':file_name' => $safeFilename,
        ':original_name' => $validation['original_name'],
        ':mime_type' => $validation['mime'],
        ':file_size' => $validation['size'],
        ':is_favorite' => $isFavorite,
    ]);

    setFlash('success', 'Aset "' . $title . '" berhasil diunggah ke katalog.');
    header('Location: list.php');
    exit;
} catch (PDOException $e) {
    if (is_file($destination)) {
        unlink($destination);
    }
    setFlash('error', 'Gagal menyimpan data aset ke database.');
    header('Location: upload.php');
    exit;
}
