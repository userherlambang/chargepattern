<?php
/**
 * Konfigurasi Google Gemini API (Google AI Studio) untuk ChargePattern Assistant.
 * PENTING: Jangan menaruh API key asli di repository GitHub publik.
 * Gunakan file lokal config/ai.local.php (diabaikan oleh .gitignore) atau environment variable GEMINI_API_KEY.
 */

$localAiConfig = __DIR__ . '/ai.local.php';
if (file_exists($localAiConfig)) {
    require_once $localAiConfig;
}

$envKey = getenv('GEMINI_API_KEY');
if ($envKey === false || trim((string)$envKey) === '') {
    $envKey = $_ENV['GEMINI_API_KEY'] ?? $_SERVER['GEMINI_API_KEY'] ?? '';
}

if (!defined('CP_GEMINI_API_KEY')) {
    define('CP_GEMINI_API_KEY', trim((string)$envKey) !== '' ? trim((string)$envKey) : 'PASTE_YOUR_GEMINI_API_KEY_HERE');
}

if (!defined('CP_GEMINI_MODEL')) {
    define('CP_GEMINI_MODEL', 'gemini-3.5-flash-lite');
}
