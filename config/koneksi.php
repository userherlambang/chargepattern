<?php
/**
 * Konfigurasi & Koneksi Database ChargePattern (MySQLi)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "sql307.infinityfree.com";
$user = "if0_43642433";
$pass = "Ym00sJFptpvP";
$db   = "if0_43642433_chargepattern";

$conn = new mysqli($host, $user, $pass, $db);

// Tentukan base URL relatif terhadap document root agar berfungsi baik di /daming maupun root
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: '');
$basePath = '';
if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
    $basePath = substr($appRoot, strlen($docRoot));
}
$basePath = '/' . trim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
define('BASE_URL', $basePath);

mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli(CP_DB_HOST, CP_DB_USER, CP_DB_PASS);
if ($conn->connect_errno) {
    $dbError = $conn->connect_error;
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Koneksi Database Diperlukan — ChargePattern</title>
        <style>
            body { font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; padding:24px; }
            .card { max-width:540px; background:#fff; border-radius:16px; padding:32px; box-shadow:0 10px 30px rgba(15,23,42,.08); border:1px solid #e2e8f0; }
            h1 { margin:0 0 12px; font-size:22px; color:#065f46; }
            p { line-height:1.6; color:#475569; margin:0 0 16px; }
            code { background:#f1f5f9; padding:2px 6px; border-radius:6px; font-size:13px; color:#0f172a; }
            .err { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px; border-radius:10px; font-size:13px; }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>Database MySQL Belum Aktif</h1>
            <p>ChargePattern membutuhkan layanan <strong>MySQL (XAMPP)</strong> untuk memuat dataset <code>spklu_stations.csv</code> dan menjalankan analitik Apriori.</p>
            <p>Silakan buka <strong>XAMPP Control Panel</strong>, klik <strong>Start</strong> pada modul <strong>MySQL</strong>, lalu muat ulang halaman ini. Database <code>chargepattern</code> akan dibuat dan diimpor secara otomatis.</p>
            <div class="err">Detail teknis: <?= htmlspecialchars($dbError) ?></div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$conn->set_charset('utf8mb4');

// Buat database jika belum ada
$conn->query("CREATE DATABASE IF NOT EXISTS `" . CP_DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db(CP_DB_NAME);

// Auto-bootstrap schema, dataset CSV, dan hasil Apriori jika tabel belum ada / masih kosong
$tblCheck = $conn->query("SHOW TABLES LIKE 'stations'");
$needsBootstrap = (!$tblCheck || $tblCheck->num_rows === 0);
if (!$needsBootstrap) {
    $cntCheck = $conn->query("SELECT COUNT(*) AS cnt FROM stations");
    if (!$cntCheck || (int)$cntCheck->fetch_assoc()['cnt'] === 0) {
        $needsBootstrap = true;
    } else {
        $ruleCheck = $conn->query("SELECT COUNT(*) AS cnt FROM apriori_rules");
        if (!$ruleCheck || (int)$ruleCheck->fetch_assoc()['cnt'] === 0) {
            $needsBootstrap = true;
        }
    }
}

if ($needsBootstrap) {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'import.php';
    cp_bootstrap_database($conn, false);
}

/**
 * Mengambil atau membuat token pengguna untuk fitur Favorit yang persisten per browser.
 */
function cp_get_user_token(): string {
    if (!empty($_COOKIE['cp_user_token']) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE['cp_user_token'])) {
        $_SESSION['cp_user_token'] = $_COOKIE['cp_user_token'];
        return $_COOKIE['cp_user_token'];
    }
    if (!empty($_SESSION['cp_user_token']) && preg_match('/^[a-f0-9]{32}$/', $_SESSION['cp_user_token'])) {
        return $_SESSION['cp_user_token'];
    }
    $token = bin2hex(random_bytes(16));
    $_SESSION['cp_user_token'] = $token;
    if (!headers_sent()) {
        setcookie('cp_user_token', $token, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'samesite' => 'Lax',
        ]);
    }
    return $token;
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'functions.php';

