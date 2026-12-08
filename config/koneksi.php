<?php
/**
 * Konfigurasi & Koneksi Database ChargePattern (MySQLi)
 */

mysqli_report(MYSQLI_REPORT_OFF);

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

// Deteksi lingkungan lokal (XAMPP) vs hosting (InfinityFree)
$httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$isLocal = (
    PHP_SAPI === 'cli'
    || strpos($httpHost, 'localhost') !== false
    || strpos($httpHost, '127.0.0.1') !== false
);

if ($isLocal) {
    define('CP_DB_HOST', 'localhost');
    define('CP_DB_USER', 'root');
    define('CP_DB_PASS', '');
    define('CP_DB_NAME', 'chargepattern');
} else {
    define('CP_DB_HOST', 'sql307.infinityfree.com');
    define('CP_DB_USER', 'if0_43642433');
    define('CP_DB_PASS', 'Ym00sJFptpvP');
    define('CP_DB_NAME', 'if0_43642433_chargepattern');
}

// Tentukan BASE_URL relatif terhadap document root agar berfungsi baik di /daming maupun root
$appDir = str_replace('\\', '/', dirname(__DIR__));
$docRaw = str_replace('\\', '/', rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));
$appReal = str_replace('\\', '/', realpath($appDir) ?: $appDir);
$docReal = $docRaw !== '' ? str_replace('\\', '/', realpath($docRaw) ?: $docRaw) : '';

$basePath = '';
if ($docReal !== '' && stripos($appReal, $docReal) === 0) {
    $basePath = substr($appReal, strlen($docReal));
} elseif ($docRaw !== '' && stripos($appDir, $docRaw) === 0) {
    $basePath = substr($appDir, strlen($docRaw));
} elseif (!empty($_SERVER['SCRIPT_NAME']) && !empty($_SERVER['SCRIPT_FILENAME'])) {
    $scriptName = str_replace('\\', '/', (string)$_SERVER['SCRIPT_NAME']);
    $scriptFile = str_replace('\\', '/', (string)$_SERVER['SCRIPT_FILENAME']);
    if (stripos($scriptFile, $appDir) === 0) {
        $relSelf = substr($scriptFile, strlen($appDir));
        if ($relSelf !== '' && substr($scriptName, -strlen($relSelf)) === $relSelf) {
            $basePath = substr($scriptName, 0, -strlen($relSelf));
        }
    }
}
$basePath = '/' . trim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}
define('BASE_URL', $basePath);

// Koneksi langsung ke database target (tanpa CREATE DATABASE di shared hosting)
$conn = @new mysqli(CP_DB_HOST, CP_DB_USER, CP_DB_PASS, CP_DB_NAME);

// Pada lingkungan lokal XAMPP, buat database otomatis jika belum ada (errno 1049)
if ($conn->connect_errno === 1049 && $isLocal) {
    $tmpConn = @new mysqli(CP_DB_HOST, CP_DB_USER, CP_DB_PASS);
    if (!$tmpConn->connect_errno) {
        $tmpConn->set_charset('utf8mb4');
        $tmpConn->query("CREATE DATABASE IF NOT EXISTS `" . CP_DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $tmpConn->close();
        $conn = @new mysqli(CP_DB_HOST, CP_DB_USER, CP_DB_PASS, CP_DB_NAME);
    }
}

if ($conn->connect_errno) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Koneksi Database Bermasalah — ChargePattern</title>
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
            <h1>Koneksi Database Tidak Tersedia</h1>
            <p>Aplikasi <strong>ChargePattern</strong> belum dapat terhubung ke server database MySQL.</p>
            <p>Pastikan layanan MySQL aktif dan database <code>chargepattern</code> sudah dibuat serta dikonfigurasi pada panel hosting atau XAMPP Anda.</p>
            <div class="err">Kode kesalahan MySQL: <?= (int)$conn->connect_errno ?></div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$conn->set_charset('utf8mb4');

// Auto-bootstrap schema, dataset CSV, dan hasil Apriori hanya jika tabel belum ada atau masih kosong
$tblCheck = $conn->query("SHOW TABLES LIKE 'stations'");
$needsBootstrap = (!$tblCheck || $tblCheck->num_rows === 0);
if (!$needsBootstrap) {
    $cntCheck = $conn->query("SELECT COUNT(*) AS cnt FROM stations");
    $cntRow = $cntCheck ? $cntCheck->fetch_assoc() : null;
    if (!$cntRow || (int)$cntRow['cnt'] === 0) {
        $needsBootstrap = true;
    } else {
        $ruleCheck = $conn->query("SELECT COUNT(*) AS cnt FROM apriori_rules");
        $ruleRow = $ruleCheck ? $ruleCheck->fetch_assoc() : null;
        if (!$ruleRow || (int)$ruleRow['cnt'] === 0) {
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
