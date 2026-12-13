<?php
$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetUrl = trim($_POST['url'] ?? '');

    if (!preg_match("~^(?:f|ht)tps?://~i", $targetUrl)) {
        $targetUrl = "https://" . $targetUrl;
    }

    $parsedUrl = parse_url($targetUrl);
    $domain = $parsedUrl['host'] ?? '';

    if ($domain) {
        // --- DETEKSI JARINGAN ---
        $ip = gethostbyname($domain);

        $startTime = microtime(true);
        $port = ($parsedUrl['scheme'] === 'https') ? 443 : 80;
        $connection = @fsockopen($domain, $port, $errno, $errstr, 2);
        $latency = 0;

        if ($connection) {
            $latency = round((microtime(true) - $startTime) * 1000, 2); // dalam milidetik (ms)
            fclose($connection);
        } else {
            $latency = -1; // Timeout / Gagal terhubung
        }

        // --- DETEKSI HARDWARE & SERVER ---
        $ch = curl_init($targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_NOBODY, true); 
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $headersResponse = curl_exec($ch);
        $curlInfo = curl_getinfo($ch);
        curl_close($ch);

        $serverHeader = $curlInfo['primary_ip'] ?? $ip;
        $httpCode = $curlInfo['http_code'] ?? 0;

        preg_match('/Server: (.*)/i', $headersResponse, $matches);
        $serverSoftware = $matches[1] ?? 'Unknown / Hidden';

        // LOGIKA "AI" / RULE-BASED ESTIMATOR HARDWARE & JARINGAN ---
        $aiScore = 100;
        $predictedHardware = "Standard Cloud Instance (2 vCPU, 4GB RAM)";
        $networkQuality = "Excellent";

        if ($latency > 300 || $latency == -1) {
            $aiScore -= 40;
            $networkQuality = "Poor / High Congestion";
        } elseif ($latency > 150) {
            $aiScore -= 20;
            $networkQuality = "Moderate / Average";
        }

        if (stripos($serverSoftware, 'cloudflare') !== false) {
            $predictedHardware = "Edge CDN Network (Distributed Proxy)";
        } elseif (stripos($serverSoftware, 'nginx') !== false && $latency < 50) {
            $predictedHardware = "High-Performance Dedicated Server (SSD, Optimized RAM)";
        } elseif ($httpCode >= 400) {
            $aiScore -= 30;
            $predictedHardware = "Server Down / Restricted Access";
        }

        $result = [
            'domain' => $domain,
            'ip' => $ip,
            'latency' => $latency,
            'http_code' => $httpCode,
            'server_software' => trim($serverSoftware),
            'ai_score' => $aiScore,
            'network_quality' => $networkQuality,
            'predicted_hardware' => $predictedHardware
        ];
    } else {
        $error = "Domain tidak valid. Silakan masukkan URL yang benar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Web Network & Server Scanner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Instrument Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        canvas: '#F5F4F0',
                        surface: '#FFFFFF',
                        subtle: '#ECEAE4',
                        ink: '#1C1B18',
                        muted: '#66635B',
                        line: '#DFDDD5',
                        accent: {
                            DEFAULT: '#1F4E5F',
                            hover: '#173C49',
                            soft: '#EBF2F4',
                        },
                        ok: {
                            text: '#1D5B3A',
                            bg: '#EAF4EE',
                            border: '#C5E1D0',
                        },
                        warn: {
                            text: '#854D0E',
                            bg: '#FEF6E6',
                            border: '#F3DFB1',
                        },
                        bad: {
                            text: '#8C2323',
                            bg: '#FCEEEE',
                            border: '#F2CACA',
                        }
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-canvas text-ink font-sans min-h-screen antialiased selection:bg-accent/15 selection:text-accent">
    <!-- Top Header Bar -->
    <header class="border-b border-line bg-surface">
        <div class="max-w-5xl mx-auto px-5 sm:px-8 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-accent text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-ink leading-tight">AI Network &amp; Server Scanner</h1>
                    <p class="text-xs text-muted">Praktikum Jaringan Cerdas Multimedia &mdash; Deteksi Jaringan &amp; Hardware Server Target via PHP</p>
                </div>
            </div>
            <div class="inline-flex items-center gap-2 self-start sm:self-auto px-3 py-1 rounded-full bg-subtle border border-line text-xs font-medium text-muted">
                <span class="w-2 h-2 rounded-full bg-ok-text"></span>
                <span>PHP Diagnostic Engine</span>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-5 sm:px-8 py-8 space-y-6">
        <!-- Target Scanner Bar -->
        <section class="bg-surface border border-line rounded-2xl p-5 sm:p-6 shadow-sm">
            <div class="mb-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-muted">Target Endpoint</h2>
                <p class="text-sm text-muted mt-0.5">Masukkan nama domain atau URL untuk mengukur latensi TCP, status HTTP, dan estimasi infrastruktur server.</p>
            </div>

            <form method="POST" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-3.5 flex items-center text-muted pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z" />
                        </svg>
                    </span>
                    <input type="text" name="url" value="<?= htmlspecialchars($_POST['url'] ?? '') ?>"
                        placeholder="Contoh: github.com atau google.com" required
                        class="w-full bg-canvas border border-line rounded-xl pl-10 pr-4 py-3 text-sm font-mono text-ink placeholder:text-muted/70 focus:outline-none focus:bg-surface focus:border-accent focus:ring-2 focus:ring-accent/15 transition">
                </div>
                <button type="submit"
                    class="bg-accent hover:bg-accent-hover text-white px-6 py-3 rounded-xl text-sm font-semibold transition cursor-pointer inline-flex items-center justify-center gap-2 shrink-0">
                    <span>Scan Target</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                    </svg>
                </button>
            </form>
        </section>

        <?php if ($error): ?>
        <div class="bg-bad-bg border border-bad-border text-bad-text px-5 py-4 rounded-xl flex items-start gap-3">
            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
            </svg>
            <div class="text-sm font-medium">
                <?= $error ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Hasil Analisis -->
        <?php if ($result): ?>
        <?php
            $score = (int) $result['ai_score'];
            $scoreColor = $score >= 80 ? 'text-ok-text' : ($score >= 60 ? 'text-warn-text' : 'text-bad-text');
            $scoreBar = $score >= 80 ? 'bg-ok-text' : ($score >= 60 ? 'bg-warn-text' : 'bg-bad-text');
            $qualityBadge = $score >= 80 ? 'bg-ok-bg text-ok-text border-ok-border' : ($score >= 60 ? 'bg-warn-bg text-warn-text border-warn-border' : 'bg-bad-bg text-bad-text border-bad-border');
            $httpOk = ($result['http_code'] >= 200 && $result['http_code'] < 400);
            $httpBadge = $httpOk ? 'bg-ok-bg text-ok-text border-ok-border' : 'bg-bad-bg text-bad-text border-bad-border';
        ?>
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left / Main Column -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Target Summary Banner -->
                <div class="bg-surface border border-line rounded-2xl p-6 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 border-b border-line">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-muted">Hasil Analisis Target</span>
                            <h2 class="text-2xl font-bold text-ink mt-1 break-all">
                                <?= htmlspecialchars($result['domain']) ?>
                            </h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-lg border text-xs font-mono font-medium bg-canvas border-line text-ink">
                                IP: <?= htmlspecialchars($result['ip']) ?>
                            </span>
                            <span class="px-3 py-1 rounded-lg border text-xs font-mono font-semibold <?= $httpBadge ?>">
                                HTTP <?= $result['http_code'] ?>
                            </span>
                        </div>
                    </div>

                    <!-- Metrics Row -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5">
                        <div class="bg-canvas border border-line rounded-xl p-4">
                            <span class="text-xs font-medium text-muted">Latensi Jaringan</span>
                            <p class="text-2xl font-bold font-mono text-ink mt-1">
                                <?= $result['latency'] === -1 ? 'Timeout' : $result['latency'] . ' ms' ?>
                            </p>
                            <p class="text-xs text-muted mt-1">Waktu respons koneksi soket TCP</p>
                        </div>

                        <div class="bg-canvas border border-line rounded-xl p-4">
                            <span class="text-xs font-medium text-muted">Kualitas Jaringan (AI)</span>
                            <div class="mt-2">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md border text-sm font-semibold <?= $qualityBadge ?>">
                                    <?= $result['network_quality'] ?>
                                </span>
                            </div>
                            <p class="text-xs text-muted mt-2">Evaluasi stabilitas jalur koneksi</p>
                        </div>
                    </div>
                </div>

                <!-- Hardware & Server Estimation Card -->
                <div class="bg-surface border border-line rounded-2xl p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-ink">Estimasi Server &amp; Hardware (Rule-Based AI)</h3>
                        <span class="text-xs font-medium text-muted px-2.5 py-1 rounded-md bg-canvas border border-line">Header Inspection</span>
                    </div>

                    <dl class="divide-y divide-line border border-line rounded-xl bg-canvas">
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <dt class="text-sm font-medium text-muted">Web Server Signature</dt>
                            <dd class="text-sm font-mono font-semibold text-ink break-all">
                                <?= htmlspecialchars($result['server_software']) ?>
                            </dd>
                        </div>
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <dt class="text-sm font-medium text-muted">Prediksi Kapasitas Hardware</dt>
                            <dd class="text-sm font-semibold text-accent text-left sm:text-right">
                                <?= $result['predicted_hardware'] ?>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Right / Health Score Column -->
            <aside class="lg:col-span-4">
                <div class="bg-surface border border-line rounded-2xl p-6 shadow-sm h-full flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-muted">Skor Kesehatan</span>
                        <div class="mt-4 flex items-baseline gap-2">
                            <span class="text-5xl font-bold font-mono tracking-tight <?= $scoreColor ?>">
                                <?= $result['ai_score'] ?>
                            </span>
                            <span class="text-lg font-mono text-muted">/ 100</span>
                        </div>

                        <!-- Progress Bar -->
                        <div class="w-full h-2.5 bg-subtle rounded-full overflow-hidden mt-4 border border-line">
                            <div class="h-full <?= $scoreBar ?> rounded-full transition-all" style="width: <?= max(0, min(100, $score)) ?>%"></div>
                        </div>
                    </div>

                    <div class="mt-6 pt-5 border-t border-line space-y-2.5 text-xs text-muted">
                        <div class="flex items-center justify-between">
                            <span>Domain</span>
                            <span class="font-mono text-ink font-medium truncate max-w-[160px]"><?= htmlspecialchars($result['domain']) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>IP Server</span>
                            <span class="font-mono text-ink font-medium"><?= htmlspecialchars($result['ip']) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>HTTP Status</span>
                            <span class="font-mono text-ink font-medium"><?= $result['http_code'] ?></span>
                        </div>
                    </div>
                </div>
            </aside>
        </section>
        <?php else: ?>
        <!-- Initial Empty State -->
        <section class="bg-surface border border-dashed border-line rounded-2xl p-10 text-center">
            <div class="w-12 h-12 rounded-xl bg-accent-soft text-accent mx-auto flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                </svg>
            </div>
            <h3 class="text-base font-semibold text-ink">Siap Memindai Target</h3>
            <p class="text-sm text-muted max-w-md mx-auto mt-1">
                Masukkan alamat domain pada kolom di atas lalu tekan <strong class="text-ink font-medium">Scan Target</strong> untuk melihat hasil deteksi jaringan dan estimasi hardware server.
            </p>
        </section>
        <?php endif; ?>
    </main>
</body>

</html>