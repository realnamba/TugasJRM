<?php
declare(strict_types=1);

function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeText(?string $value, int $maxLength = 0): string
{
    $text = trim((string) $value);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
    if ($maxLength > 0 && mb_strlen($text, 'UTF-8') > $maxLength) {
        $text = mb_substr($text, 0, $maxLength, 'UTF-8');
    }
    return $text;
}

function sanitizeTags(?string $rawTags): string
{
    $parts = explode(',', (string) $rawTags);
    $clean = [];
    foreach ($parts as $part) {
        $tag = sanitizeText($part, 40);
        if ($tag !== '' && !in_array(mb_strtolower($tag, 'UTF-8'), array_map(static fn($t) => mb_strtolower($t, 'UTF-8'), $clean), true)) {
            $clean[] = $tag;
        }
    }
    return implode(', ', $clean);
}

function parseTags(?string $tagsString): array
{
    if ($tagsString === null || trim($tagsString) === '') {
        return [];
    }
    $parts = array_map('trim', explode(',', $tagsString));
    return array_values(array_filter($parts, static fn($tag) => $tag !== ''));
}

function formatFileSize(int|float $bytes): string
{
    if ($bytes <= 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $power = (int) floor(log((float) $bytes, 1024));
    $power = min($power, count($units) - 1);
    $value = $bytes / (1024 ** $power);
    $decimals = $power === 0 ? 0 : ($power === 1 ? 1 : 2);
    return number_format($value, $decimals, ',', '.') . ' ' . $units[$power];
}

function formatDateIndo(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $day = date('d', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? date('M', $timestamp);
    $year = date('Y', $timestamp);
    return "{$day} {$month} {$year}";
}

function getAllowedFormats(): array
{
    return [
        'image' => [
            'extensions' => ['jpg', 'jpeg', 'png', 'webp'],
            'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        ],
        'video' => [
            'extensions' => ['mp4', 'webm'],
            'mimes' => ['video/mp4', 'video/webm'],
        ],
        'audio' => [
            'extensions' => ['mp3', 'wav'],
            'mimes' => ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
        ],
        'document' => [
            'extensions' => ['pdf'],
            'mimes' => ['application/pdf'],
        ],
    ];
}

function detectCategoryByExtension(string $extension): ?string
{
    $ext = strtolower($extension);
    foreach (getAllowedFormats() as $category => $rules) {
        if (in_array($ext, $rules['extensions'], true)) {
            return $category;
        }
    }
    return null;
}

function validateUploadedFile(array $file, int $maxSizeBytes = 104857600): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Format pengiriman berkas tidak valid.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran berkas melebihi batas konfigurasi server.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran berkas melebihi batas formulir.',
            UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada berkas yang dipilih.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis berkas ke penyimpanan.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh ekstensi server.',
        ];
        return ['ok' => false, 'error' => $messages[$file['error']] ?? 'Terjadi kesalahan saat mengunggah berkas.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Berkas kosong atau tidak terbaca.'];
    }
    if ($size > $maxSizeBytes) {
        return ['ok' => false, 'error' => 'Ukuran berkas maksimal adalah ' . formatFileSize($maxSizeBytes) . '.'];
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $category = detectCategoryByExtension($extension);

    if ($category === null) {
        return ['ok' => false, 'error' => 'Format berkas tidak didukung. Gunakan JPG, PNG, WEBP, MP4, WEBM, MP3, WAV, atau PDF.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo !== false ? (string) finfo_file($finfo, (string) $file['tmp_name']) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = getAllowedFormats()[$category]['mimes'];
    if (!in_array($mimeType, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Tipe konten berkas tidak sesuai dengan ekstensinya.'];
    }

    return [
        'ok' => true,
        'error' => null,
        'category' => $category,
        'extension' => $extension,
        'mime' => $mimeType,
        'size' => $size,
        'original_name' => sanitizeText(basename($originalName), 200),
    ];
}

function generateSafeFilename(string $extension): string
{
    return bin2hex(random_bytes(16)) . '.' . strtolower($extension);
}

function getCategoryLabel(string $category): string
{
    return match ($category) {
        'image' => 'Gambar',
        'video' => 'Video',
        'audio' => 'Audio',
        'document' => 'Dokumen',
        default => 'Berkas',
    };
}

function getCategoryBadgeClass(string $category): string
{
    return match ($category) {
        'image' => 'badge-image',
        'video' => 'badge-video',
        'audio' => 'badge-audio',
        'document' => 'badge-document',
        default => 'badge-document',
    };
}

function getStorageStats(?PDO $pdo, int $quotaBytes = 536870912): array
{
    $stats = [
        'total_assets' => 0,
        'total_size' => 0,
        'total_favorites' => 0,
        'quota_bytes' => $quotaBytes,
        'quota_percent' => 0,
        'categories' => [
            'image' => 0,
            'video' => 0,
            'audio' => 0,
            'document' => 0,
        ],
    ];

    if (!$pdo instanceof PDO) {
        return $stats;
    }

    try {
        $summary = $pdo->query(
            'SELECT COUNT(*) AS total_assets, COALESCE(SUM(file_size), 0) AS total_size, COALESCE(SUM(is_favorite), 0) AS total_favorites FROM assets'
        )->fetch();

        if ($summary) {
            $stats['total_assets'] = (int) $summary['total_assets'];
            $stats['total_size'] = (int) $summary['total_size'];
            $stats['total_favorites'] = (int) $summary['total_favorites'];
            $stats['quota_percent'] = $quotaBytes > 0
                ? min(100, (int) round(($stats['total_size'] / $quotaBytes) * 100))
                : 0;
        }

        $catRows = $pdo->query('SELECT category, COUNT(*) AS total FROM assets GROUP BY category')->fetchAll();
        foreach ($catRows as $row) {
            $cat = (string) ($row['category'] ?? '');
            if (array_key_exists($cat, $stats['categories'])) {
                $stats['categories'][$cat] = (int) $row['total'];
            }
        }
    } catch (PDOException $e) {
        return $stats;
    }

    return $stats;
}

function setFlash(string $type, string $message): void
{
    ensureSession();
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    ensureSession();
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return is_array($flash) ? $flash : null;
}
