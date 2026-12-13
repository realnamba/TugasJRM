<?php
session_start();

$text_to_speak = "";
$audio_base64  = "";
$message       = "";
$status        = "";

if (!isset($_SESSION['user_presets'])) {
    $_SESSION['user_presets'] = [
        "Selamat datang di sistem Jaringan Cerdas Multimedia.",
        "Kecerdasan buatan mampu mengubah teks menjadi suara secara otomatis.",
        "PHP mengolah data biner audio dan mengirimkannya ke antarmuka web."
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        if (!empty(trim($_POST['preset_input']))) {
            $_SESSION['user_presets'][] = trim($_POST['preset_input']);
            $status = "success";
            $message = "Preset baru berhasil ditambahkan.";
        }
    } elseif ($action === 'edit') {
        $idx = (int)$_POST['preset_index'];
        if (isset($_SESSION['user_presets'][$idx]) && !empty(trim($_POST['preset_input']))) {
            $_SESSION['user_presets'][$idx] = trim($_POST['preset_input']);
            $status = "success";
            $message = "Preset berhasil diperbarui.";
        }
    } elseif ($action === 'delete') {
        $idx = (int)$_POST['preset_index'];
        if (isset($_SESSION['user_presets'][$idx])) {
            unset($_SESSION['user_presets'][$idx]);
            $_SESSION['user_presets'] = array_values($_SESSION['user_presets']);
            $status = "success";
            $message = "Preset berhasil dihapus.";
        }
    } else {
        if (!empty($_POST['custom_text'])) {
            $text_to_speak = trim($_POST['custom_text']);
        } elseif (!empty($_POST['flashcard_text'])) {
            $text_to_speak = trim($_POST['flashcard_text']);
        }

        if (!empty($text_to_speak)) {
            $language = "id";
            $encoded_text = urlencode($text_to_speak);
            $tts_url = "https://translate.google.com/translate_tts?ie=UTF-8&q={$encoded_text}&tl={$language}&client=tw-ob";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $tts_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');

            $audio_binary = curl_exec($ch);
            $http_code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200 && !empty($audio_binary)) {
                $audio_base64 = 'data:audio/mp3;base64,' . base64_encode($audio_binary);
                $status  = "success";
                $message = "Audio berhasil disintesis.";
            } else {
                $status  = "error";
                $message = "Gagal mengambil data suara dari server TTS.";
            }
        } else {
            $status  = "warning";
            $message = "Silakan masukkan teks atau pilih preset terlebih dahulu.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI TTS Engine — Studio Suara</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Lora:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F6F4EF;
            color: #1C1917;
        }
        .font-serif-display {
            font-family: 'Lora', Georgia, serif;
        }
        .font-mono-code {
            font-family: 'JetBrains Mono', monospace;
        }
        /* Subtle matte scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #EFECE6; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb { background: #C7C1B6; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #A8A093; }
    </style>
</head>
<body class="min-h-screen flex flex-col antialiased selection:bg-[#1B4332] selection:text-white">

    <!-- Top Masthead -->
    <header class="bg-white border-b border-[#E4E0D8] sticky top-0 z-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-[#1B4332] text-[#F6F4EF] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                    </svg>
                </div>
                <div>
                    <h1 class="font-serif-display text-xl font-semibold tracking-tight text-[#1C1917] leading-none">
                        AI TTS Engine
                    </h1>
                    <p class="text-xs text-[#78716C] mt-1">
                        Sintesis teks menjadi suara berbahasa Indonesia
                    </p>
                </div>
            </div>

            <div class="hidden sm:flex items-center gap-2 text-xs font-medium text-[#57534E] bg-[#F6F4EF] border border-[#E4E0D8] px-3 py-1.5 rounded-md">
                <span class="w-2 h-2 rounded-full bg-[#2D6A4F]"></span>
                <span>Bahasa: ID</span>
                <span class="text-[#D6D0C4]">|</span>
                <span class="font-mono-code"><?php echo count($_SESSION['user_presets']); ?> Preset</span>
            </div>
        </div>
    </header>

    <!-- Main Split Workspace -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

            <!-- SIDEBAR KIRI: Koleksi Preset & Editor -->
            <aside class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6 order-2 lg:order-1">

                <!-- Panel Buat / Edit Preset -->
                <section class="bg-white border border-[#E4E0D8] rounded-xl p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">
                            Manajemen Preset
                        </h2>
                        <span class="text-[11px] font-mono-code text-[#78716C] bg-[#F6F4EF] px-2 py-0.5 rounded border border-[#E4E0D8]">
                            Simpan Cepat
                        </span>
                    </div>

                    <form action="" method="POST" class="flex flex-col gap-3">
                        <input type="hidden" name="action" id="preset-action" value="add">
                        <input type="hidden" name="preset_index" id="preset-index" value="-1">

                        <textarea
                            name="preset_input"
                            id="preset-input"
                            rows="2"
                            placeholder="Ketik kalimat preset baru..."
                            required
                            class="w-full bg-[#FAF8F4] border border-[#D6D0C4] rounded-lg px-3.5 py-2.5 text-sm text-[#1C1917] placeholder-[#A8A093] focus:outline-none focus:border-[#1B4332] focus:bg-white transition-colors resize-none"
                        ></textarea>

                        <div class="flex items-center gap-2">
                            <button
                                type="submit"
                                id="preset-submit-btn"
                                class="flex-1 bg-[#EDE9E0] hover:bg-[#E2DDD1] text-[#1C1917] border border-[#D6D0C4] font-semibold py-2.5 px-4 rounded-lg transition-colors text-sm cursor-pointer"
                            >
                                Simpan Preset
                            </button>
                            <button
                                type="button"
                                id="preset-cancel-btn"
                                onclick="cancelEdit()"
                                class="hidden px-4 py-2.5 bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#991B1B] border border-[#FECACA] rounded-lg transition-colors text-sm font-medium cursor-pointer"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Panel Koleksi Preset -->
                <section class="bg-white border border-[#E4E0D8] rounded-xl p-5 shadow-sm">
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-[#EFECE6]">
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">
                                Koleksi Preset
                            </h2>
                            <p class="text-xs text-[#78716C] mt-0.5">Klik kartu untuk langsung menyuarakan</p>
                        </div>
                        <span class="font-mono-code text-xs font-medium text-[#1B4332] bg-[#EAF2EE] px-2.5 py-1 rounded-md">
                            <?php echo count($_SESSION['user_presets']); ?>
                        </span>
                    </div>

                    <div class="flex flex-col gap-3 max-h-[460px] overflow-y-auto pr-1">
                        <?php
                        $total_presets = count($_SESSION['user_presets']);
                        for ($i = $total_presets - 1; $i >= 0; $i--):
                            $preset_text = $_SESSION['user_presets'][$i];
                        ?>
                            <div class="group bg-[#FAF8F4] hover:bg-white border border-[#E4E0D8] hover:border-[#1B4332]/50 rounded-lg p-3.5 transition-colors">
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <span class="font-mono-code text-[11px] font-medium text-[#1B4332] bg-[#EAF2EE] px-2 py-0.5 rounded">
                                        Item #<?php echo $i + 1; ?>
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            onclick="editPreset(<?php echo $i; ?>, this.dataset.text)"
                                            data-text="<?php echo htmlspecialchars($preset_text, ENT_QUOTES); ?>"
                                            title="Edit preset"
                                            class="p-1.5 text-[#57534E] hover:text-[#1B4332] hover:bg-[#EAF2EE] rounded-md transition-colors cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </button>

                                        <form action="" method="POST" class="m-0" onsubmit="return confirm('Apakah Anda yakin ingin menghapus preset ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="preset_index" value="<?php echo $i; ?>">
                                            <button
                                                type="submit"
                                                title="Hapus preset"
                                                class="p-1.5 text-[#57534E] hover:text-[#B91C1C] hover:bg-[#FEE2E2] rounded-md transition-colors cursor-pointer"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <form action="" method="POST" class="m-0">
                                    <input type="hidden" name="flashcard_text" value="<?php echo htmlspecialchars($preset_text); ?>">
                                    <button type="submit" class="w-full text-left cursor-pointer group/btn">
                                        <span class="text-sm leading-relaxed block line-clamp-3 text-[#44403C] group-hover/btn:text-[#1C1917]">
                                            "<?php echo htmlspecialchars($preset_text); ?>"
                                        </span>
                                        <span class="inline-flex items-center gap-1 mt-2 text-xs font-medium text-[#1B4332] opacity-80 group-hover/btn:opacity-100">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"></path>
                                            </svg>
                                            Putar Preset
                                        </span>
                                    </button>
                                </form>
                            </div>
                        <?php endfor; ?>
                    </div>
                </section>

            </aside>

            <!-- MAIN STAGE KANAN: Composer Teks & Output Audio -->
            <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6 order-1 lg:order-2">

                <!-- Area Input Teks -->
                <section class="bg-white border border-[#E4E0D8] rounded-xl p-6 sm:p-7 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">
                                Area Input Teks
                            </h2>
                            <p class="text-sm text-[#78716C] mt-0.5">
                                Masukkan naskah atau kalimat yang ingin diubah menjadi audio MP3.
                            </p>
                        </div>
                        <span id="char-count" class="font-mono-code text-xs text-[#57534E] bg-[#F6F4EF] px-3 py-1 rounded-md border border-[#E4E0D8]">
                            0 karakter
                        </span>
                    </div>

                    <form action="" method="POST" class="flex flex-col gap-4">
                        <textarea
                            name="custom_text"
                            id="custom_text"
                            rows="6"
                            placeholder="Ketik teks yang ingin disuarakan di sini..."
                            class="w-full bg-[#FAF8F4] border border-[#D6D0C4] rounded-lg px-4 py-3.5 text-base leading-relaxed text-[#1C1917] placeholder-[#A8A093] focus:outline-none focus:border-[#1B4332] focus:bg-white transition-colors resize-y"
                            onkeyup="document.getElementById('char-count').innerText = this.value.length + ' karakter'"
                        ><?php echo htmlspecialchars($text_to_speak); ?></textarea>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                            <p class="text-xs text-[#78716C]">
                                Mesin suara akan memproses teks secara otomatis ke format <span class="font-mono-code text-[#44403C]">.mp3</span>.
                            </p>
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center gap-2 bg-[#1B4332] hover:bg-[#143326] text-white font-semibold py-3 px-6 rounded-lg transition-colors text-sm cursor-pointer shrink-0"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"></path>
                                </svg>
                                Generasi Suara
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Area Output Sistem -->
                <?php if (!empty($message)): ?>
                    <section class="bg-white border border-[#E4E0D8] rounded-xl p-6 sm:p-7 shadow-sm">
                        <div class="flex items-center justify-between gap-3 mb-5 pb-4 border-b border-[#EFECE6]">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-[#57534E]">
                                Output Sistem
                            </h2>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md text-xs font-medium border <?php
                                echo $status === 'success'
                                    ? 'bg-[#ECFDF5] text-[#166534] border-[#BBF7D0]'
                                    : ($status === 'warning'
                                        ? 'bg-[#FFFBEB] text-[#92400E] border-[#FDE68A]'
                                        : 'bg-[#FEF2F2] text-[#991B1B] border-[#FECACA]');
                            ?>">
                                <span class="w-2 h-2 rounded-full <?php
                                    echo $status === 'success'
                                        ? 'bg-[#16A34A]'
                                        : ($status === 'warning' ? 'bg-[#D97706]' : 'bg-[#DC2626]');
                                ?>"></span>
                                <?php echo $message; ?>
                            </div>
                        </div>

                        <?php if (!empty($audio_base64)): ?>
                            <div class="bg-[#FAF8F4] border border-[#E4E0D8] border-l-4 border-l-[#1B4332] rounded-r-lg p-4 mb-5">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-[#78716C] mb-1">
                                    Teks yang Disintesis
                                </span>
                                <p class="font-serif-display text-base text-[#1C1917] leading-relaxed italic">
                                    "<?php echo htmlspecialchars($text_to_speak); ?>"
                                </p>
                            </div>

                            <div class="bg-[#F6F4EF] border border-[#E4E0D8] rounded-lg p-4 mb-5">
                                <audio controls autoplay class="w-full h-11 outline-none">
                                    <source src="<?php echo $audio_base64; ?>" type="audio/mp3">
                                </audio>
                            </div>

                            <div class="flex justify-end">
                                <a
                                    href="<?php echo $audio_base64; ?>"
                                    download="hasil_tts.mp3"
                                    class="inline-flex items-center justify-center gap-2 bg-white hover:bg-[#FAF8F4] text-[#1C1917] text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors border border-[#D6D0C4] hover:border-[#1B4332]"
                                >
                                    <svg class="w-4 h-4 text-[#1B4332]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Unduh File .MP3
                                </a>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

            </div>

        </div>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const textarea = document.getElementById('custom_text');
            if (textarea && textarea.value.length > 0) {
                document.getElementById('char-count').innerText = textarea.value.length + ' karakter';
            }
        });

        function editPreset(index, text) {
            document.getElementById('preset-action').value = 'edit';
            document.getElementById('preset-index').value = index;
            document.getElementById('preset-input').value = text;
            const submitBtn = document.getElementById('preset-submit-btn');
            submitBtn.innerText = 'Update Preset';
            submitBtn.classList.remove('bg-[#EDE9E0]', 'hover:bg-[#E2DDD1]', 'text-[#1C1917]', 'border-[#D6D0C4]');
            submitBtn.classList.add('bg-[#1B4332]', 'hover:bg-[#143326]', 'text-white', 'border-[#1B4332]');
            document.getElementById('preset-cancel-btn').classList.remove('hidden');
            document.getElementById('preset-input').focus();
        }

        function cancelEdit() {
            document.getElementById('preset-action').value = 'add';
            document.getElementById('preset-index').value = '-1';
            document.getElementById('preset-input').value = '';
            const submitBtn = document.getElementById('preset-submit-btn');
            submitBtn.innerText = 'Simpan Preset';
            submitBtn.classList.remove('bg-[#1B4332]', 'hover:bg-[#143326]', 'text-white', 'border-[#1B4332]');
            submitBtn.classList.add('bg-[#EDE9E0]', 'hover:bg-[#E2DDD1]', 'text-[#1C1917]', 'border-[#D6D0C4]');
            document.getElementById('preset-cancel-btn').classList.add('hidden');
        }
    </script>
</body>
</html>
