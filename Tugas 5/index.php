<?php
session_start();

if (!isset($_SESSION['score'])) {$_SESSION['score'] = 0;
    $_SESSION['streak'] = 0;
}

$daftar_target = [
    'cat'                   => 'Kucing',
    'dog'                   => 'Anjing',
    'banana'                => 'Pisang',
    'sports car'            => 'Mobil Balap',
    'coffee mug'            => 'Cangkir Kopi',
    'laptop'                => 'Laptop',
    'acoustic guitar'       => 'Gitar',
    'cellular telephone'    => 'Handphone',
    'water bottle'          => 'Botol Minum',
    'house'                 => 'Rumah',
    'pizza'                 => 'Piza'
];

// Logika Ganti Misi Acak
if (isset($_GET['reset']) or !isset($_SESSION['target_key'])) {
    $random_key = array_rand($daftar_target);
    $_SESSION['target_key'] =$random_key;
    $_SESSION['target_label'] = $daftar_target[$random_key];
    
    if (isset($_GET['reset'])) {$_SESSION['streak'] = 0; 
        header("Location: index.php");
        exit();
    }
}

$target_key =$_SESSION['target_key'];
$target_label =$_SESSION['target_label'];

$smessage = "";
$status = "";

// Logika Evaluasi Jawaban AI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ai_label'])) {$detected_label = strtolower(trim($_POST['ai_label']));$confidence = isset($_POST['ai_confidence']) ?$_POST['ai_confidence'] : '0';

    if (!empty($detected_label)) {
        if (strpos($detected_label, $target_key) !== false or strpos($detected_label, explode(' ', $target_key)[0]) !== false) {$status = "success";
            $smessage = "BERHASIL! AI mendeteksi '" . strtoupper($detected_label) . "' dengan keyakinan " . $confidence . "%.";
            
            $_SESSION['score'] += 10;
            $_SESSION['streak'] += 1;

            $random_key = array_rand($daftar_target);
            $_SESSION['target_key'] =$random_key;
            $_SESSION['target_label'] = $daftar_target[$random_key];
        } else {
            $status = "danger";
            $smessage = "SALAH! Gambar terdeteksi sebagai '" . strtoupper($detected_label) . "'. Target Anda adalah '" . strtoupper($target_label) . "'.";
            $_SESSION['streak'] = 0; } } else {$status = "warning";
        $smessage = "AI tidak menemukan objek yang dikenali pada gambar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Vision Challenge — Studio</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs"></script>
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/mobilenet"></script>

    <style>
        :root {
            --bg-paper: #F6F4EF;
            --surface: #FFFFFF;
            --surface-muted: #EFECE5;
            --border-stone: #E2DDD3;
            --ink-primary: #1C1917;
            --ink-secondary: #57534E;
            --accent-forest: #1B4332;
            --accent-forest-hover: #143326;
            --accent-terracotta: #B45309;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-paper);
            color: var(--ink-primary);
            background-image: radial-gradient(#DED8CC 1px, transparent 1px);
            background-size: 24px 24px;
        }

        .font-display {
            font-family: 'Fraunces', Georgia, serif;
        }

        .card-elevated {
            background-color: var(--surface);
            border: 1px solid var(--border-stone);
            box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 10px 28px -6px rgba(28, 25, 23, 0.06);
        }

        .spinner {
            width: 32px;
            height: 32px;
            border: 3px solid #E2DDD3;
            border-top-color: #1B4332;
            border-radius: 9999px;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="min-h-screen antialiased selection:bg-[#1B4332] selection:text-white">

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 md:py-10">

        <!-- Top Navigation & Score Bar -->
        <header class="card-elevated rounded-2xl px-5 py-4 md:px-7 md:py-5 mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-[#1B4332] text-[#F6F4EF] flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <div>
                    <h1 class="font-display text-2xl md:text-3xl font-bold tracking-tight text-[#1C1917] leading-none">
                        AI Vision Challenge
                    </h1>
                    <p class="text-sm text-[#57534E] mt-1">
                        Uji kemampuan AI dalam mengenali objek secara langsung
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 bg-[#EFECE5] border border-[#E2DDD3] rounded-xl px-4 py-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">Skor</span>
                    <span class="text-lg font-bold text-[#1B4332] tabular-nums"><?php echo $_SESSION['score']; ?></span>
                </div>

                <div class="flex items-center gap-2 bg-[#EFECE5] border border-[#E2DDD3] rounded-xl px-4 py-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">Streak</span>
                    <span class="text-lg font-bold text-[#B45309] tabular-nums"><?php echo $_SESSION['streak']; ?></span>
                </div>

                <a href="index.php?reset=1"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-[#1C1917] bg-white border border-[#D6D0C4] hover:bg-[#EFECE5] transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#57534E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Ganti Misi Acak
                </a>
            </div>
        </header>

        <!-- Asymmetric Two-Column Workspace -->
        <main class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- Left Column: Mission Brief & Evaluation Result (5 cols) -->
            <section class="lg:col-span-5 flex flex-col gap-6">

                <!-- Mission Target Card -->
                <div class="card-elevated rounded-2xl p-6 md:p-7">
                    <div class="flex items-center justify-between mb-5">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-[#1B4332] bg-[#E8F0EC] px-3 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#1B4332]"></span>
                            Misi Saat Ini
                        </span>
                        <span class="text-xs font-medium text-[#57534E]">+10 Poin / Benar</span>
                    </div>

                    <div class="bg-[#F6F4EF] border border-[#E2DDD3] rounded-xl p-6 text-center mb-5">
                        <p class="text-xs font-medium uppercase tracking-widest text-[#57534E] mb-2">
                            Temukan &amp; Unggah Foto
                        </p>
                        <h2 class="font-display text-4xl md:text-5xl font-bold text-[#1C1917] tracking-tight mb-4">
                            <?php echo strtoupper($target_label); ?>
                        </h2>
                        <div class="inline-flex items-center gap-2 bg-white border border-[#E2DDD3] px-3.5 py-1.5 rounded-lg text-sm">
                            <span class="text-[#57534E]">Keyword AI:</span>
                            <span class="font-semibold text-[#1C1917]"><?php echo $target_key; ?></span>
                        </div>
                    </div>

                    <div class="space-y-2.5 text-sm text-[#57534E]">
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#EFECE5] text-[#1C1917] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                            <p>Pilih foto objek yang sesuai dengan misi target di atas.</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#EFECE5] text-[#1C1917] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                            <p>Model MobileNet akan memprediksi isi gambar di browser Anda.</p>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-[#EFECE5] text-[#1C1917] text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                            <p>Tekan <strong class="text-[#1C1917]">Verifikasi Jawaban</strong> untuk mengirim hasil deteksi.</p>
                        </div>
                    </div>
                </div>

                <!-- Evaluation Result Card -->
                <?php if (!empty($smessage)): ?>
                <?php
                    if ($status === 'success') {
                        $alert_classes = 'bg-[#EDF5F0] border-[#B7D6C4] text-[#143326]';
                        $badge_text = 'Berhasil';
                        $badge_classes = 'bg-[#1B4332] text-white';
                    } elseif ($status === 'danger') {
                        $alert_classes = 'bg-[#FDF2F2] border-[#E8C4C4] text-[#7F1D1D]';
                        $badge_text = 'Kurang Tepat';
                        $badge_classes = 'bg-[#991B1B] text-white';
                    } else {
                        $alert_classes = 'bg-[#FEF9EC] border-[#E8D8A6] text-[#78350F]';
                        $badge_text = 'Perhatian';
                        $badge_classes = 'bg-[#B45309] text-white';
                    }
                ?>
                <div class="rounded-2xl border p-5 <?php echo $alert_classes; ?>">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-xs font-bold uppercase tracking-wider">Hasil Evaluasi AI</span>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full <?php echo $badge_classes; ?>">
                            <?php echo $badge_text; ?>
                        </span>
                    </div>
                    <p class="text-sm font-medium leading-relaxed">
                        <?php echo $smessage; ?>
                    </p>
                </div>
                <?php endif; ?>

            </section>

            <!-- Right Column: Upload, Preview & AI Predictions (7 cols) -->
            <section class="lg:col-span-7">
                <div class="card-elevated rounded-2xl p-6 md:p-7">
                    <form id="game_form" action="" method="POST" class="flex flex-col gap-6">

                        <!-- Step 1: File Input -->
                        <div>
                            <div class="flex items-center justify-between mb-2.5">
                                <label for="image_input" class="text-sm font-bold uppercase tracking-wider text-[#1C1917]">
                                    1. Unggah Foto Objek
                                </label>
                                <span class="text-xs text-[#57534E]">Format: JPG, PNG, WebP</span>
                            </div>
                            <input type="file" id="image_input" accept="image/*" onchange="processImage(event)" required
                                   class="block w-full text-sm text-[#57534E] bg-[#F6F4EF] border border-[#D6D0C4] rounded-xl p-2 cursor-pointer
                                          file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold
                                          file:bg-[#1B4332] file:text-white hover:file:bg-[#143326] file:cursor-pointer file:transition-colors">
                        </div>

                        <!-- Image Preview Stage -->
                        <div class="relative bg-[#F6F4EF] border border-dashed border-[#CFC8BA] rounded-2xl min-h-[280px] md:min-h-[320px] flex items-center justify-center p-4 overflow-hidden">
                            <div id="placeholder_text" class="text-center max-w-xs">
                                <div class="w-12 h-12 rounded-full bg-[#EFECE5] text-[#57534E] flex items-center justify-center mx-auto mb-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-semibold text-[#1C1917]">Preview gambar muncul di sini</p>
                                <p class="text-xs text-[#57534E] mt-1">Pilih gambar untuk memulai analisis objek</p>
                            </div>

                            <img id="preview" src="#" alt="Preview" class="hidden max-h-[300px] max-w-full object-contain rounded-xl shadow-sm z-10">

                            <!-- Loading Overlay -->
                            <div id="loading_overlay" class="hidden absolute inset-0 bg-[#F6F4EF]/90 backdrop-blur-sm z-20 flex-col items-center justify-center gap-3">
                                <div class="spinner"></div>
                                <div class="text-center">
                                    <p class="text-base font-bold text-[#1C1917]">Memproses AI...</p>
                                    <p class="text-xs text-[#57534E]">Jangan tutup halaman</p>
                                </div>
                            </div>
                        </div>

                        <!-- Top 3 Predictions -->
                        <div id="live_predictions" class="hidden bg-[#F6F4EF] border border-[#E2DDD3] rounded-xl p-4">
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#1C1917]">Top 3 AI Predictions</span>
                                <span class="text-xs text-[#57534E]">MobileNet</span>
                            </div>
                            <div class="flex flex-col gap-2.5" id="prediction_list">
                                <!-- JS Injection -->
                            </div>
                        </div>

                        <!-- Hidden Inputs -->
                        <input type="hidden" name="ai_label" id="ai_label">
                        <input type="hidden" name="ai_confidence" id="ai_confidence">

                        <!-- Submit Button -->
                        <button type="submit" id="submit_btn" disabled
                                class="w-full py-3.5 px-6 rounded-xl bg-[#1B4332] hover:bg-[#143326] text-white font-semibold text-base transition-colors
                                       disabled:bg-[#E2DDD3] disabled:text-[#78716C] disabled:cursor-not-allowed">
                            2. Verifikasi Jawaban
                        </button>
                    </form>
                </div>
            </section>

        </main>
    </div>

    <script>
        let model = null;

        async function loadModel() {
            model = await mobilenet.load();
            console.log("Model AI MobileNet Siap!");
        }
        loadModel();

        async function processImage(event) {
            const file = event.target.files[0];
            if (!file) return;

            const preview = document.getElementById('preview');
            const placeholder = document.getElementById('placeholder_text');
            const loading = document.getElementById('loading_overlay');
            const submitBtn = document.getElementById('submit_btn');
            const livePreds = document.getElementById('live_predictions');
            const predList = document.getElementById('prediction_list');

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            livePreds.classList.add('hidden');

            if (!model) {
                alert("Model AI masih dimuat, klik OK dan tunggu beberapa detik.");
                return;
            }

            loading.classList.remove('hidden');
            loading.classList.add('flex');
            submitBtn.disabled = true;

            preview.onload = async () => {
                const predictions = await model.classify(preview);
                loading.classList.remove('flex');
                loading.classList.add('hidden');

                if (predictions.length > 0) {
                    const topPrediction = predictions[0];
                    document.getElementById('ai_label').value = topPrediction.className;
                    document.getElementById('ai_confidence').value = Math.round(topPrediction.probability * 100);

                    predList.innerHTML = '';
                    predictions.forEach((p, index) => {
                        const prob = Math.round(p.probability * 100);
                        const isTop = index === 0;
                        const rowBg = isTop ? 'bg-white border-[#1B4332]/40' : 'bg-white/70 border-[#E2DDD3]';
                        const barColor = isTop ? 'bg-[#1B4332]' : 'bg-[#A8A29E]';
                        const textColor = isTop ? 'text-[#1B4332]' : 'text-[#57534E]';

                        predList.innerHTML += `
                            <div class="border ${rowBg} rounded-lg px-3.5 py-2.5">
                                <div class="flex items-center justify-between gap-3 mb-1.5">
                                    <span class="text-sm font-semibold text-[#1C1917] truncate capitalize" title="${p.className}">
                                        ${index + 1}. ${p.className.split(',')[0]}
                                    </span>
                                    <span class="text-xs font-bold ${textColor} tabular-nums shrink-0">${prob}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-[#EFECE5] rounded-full overflow-hidden">
                                    <div class="h-full ${barColor} rounded-full" style="width: ${prob}%"></div>
                                </div>
                            </div>
                        `;
                    });

                    livePreds.classList.remove('hidden');
                    submitBtn.disabled = false;
                }
            };
        }
    </script>
</body>
</html>