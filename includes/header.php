<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'ChargePattern — Platform SPKLU & Analitik Infrastruktur EV';
$activePage = $activePage ?? 'beranda';
$useLeaflet = $useLeaflet ?? false;
$useCharts = $useCharts ?? false;
$favCount = isset($conn) ? cp_fav_count($conn) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= cp_e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <?php if ($useLeaflet): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= cp_e(cp_url('assets/css/style.css')) ?>">
    <script>
        window.CP_BASE_URL = <?= json_encode(BASE_URL, JSON_UNESCAPED_SLASHES) ?>;
    </script>
</head>
<body class="<?= strpos($activePage, 'dashboard') === 0 ? 'page-dashboard' : 'page-public' ?>">
<?php include __DIR__ . '/navbar.php'; ?>
<main class="main-wrapper">
