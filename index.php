<?php
require_once __DIR__ . '/config/koneksi.php';

// Pastikan token user cookie sudah di-set sebelum output HTML
cp_get_user_token();

$distCss = cp_url('dist/assets/chargepattern.css');
$distJs = cp_url('dist/assets/chargepattern.js');
$apiUrl = cp_url('proses/api.php');
$assistantUrl = cp_url('proses/assistant.php');
$modelUrl = cp_url('dist/models/tesla-model-x.fbx');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChargePattern – Smart Electric Vehicle Charging Intelligence Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= cp_e($distCss) ?>">
    <script>
        window.__CP_CONFIG__ = <?= json_encode([
            'baseUrl' => BASE_URL,
            'apiUrl' => $apiUrl,
            'assistantUrl' => $assistantUrl,
            'modelUrl' => $modelUrl,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
</head>
<body class="bg-[#030712] text-slate-100 antialiased selection:bg-cyan-400/30 selection:text-cyan-100">
    <div id="root"></div>
    <script type="module" src="<?= cp_e($distJs) ?>"></script>
</body>
</html>
