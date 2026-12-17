<?php
/**
 * Endpoint Backend PHP untuk ChargePattern Assistant (Google Gemini API Bridge)
 * Menyediakan konteks dataset SPKLU & hasil Apriori langsung dari MySQL.
 */

require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/ai.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function cp_ai_json(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cp_ai_is_configured(): bool {
    $key = defined('CP_GEMINI_API_KEY') ? trim((string)CP_GEMINI_API_KEY) : '';
    return $key !== '' && $key !== 'PASTE_YOUR_GEMINI_API_KEY_HERE';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    cp_ai_json([
        'ok' => true,
        'configured' => cp_ai_is_configured(),
        'assistant' => 'ChargePattern Assistant',
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    cp_ai_json(['ok' => false, 'error' => 'Metode tidak didukung. Gunakan POST.'], 405);
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '{}', true);
if (!is_array($body)) {
    $body = $_POST;
}

$userMessage = trim((string)($body['message'] ?? ''));
if ($userMessage === '') {
    cp_ai_json(['ok' => false, 'error' => 'Pertanyaan tidak boleh kosong.'], 400);
}
if (strlen($userMessage) > 700) {
    $userMessage = substr($userMessage, 0, 700);
}

if (!cp_ai_is_configured()) {
    cp_ai_json([
        'ok' => false,
        'code' => 'NO_API_KEY',
        'error' => 'Layanan AI belum aktif karena Gemini API Key belum diisi pada konfigurasi server (config/ai.php).',
    ], 200);
}

/**
 * Mengumpulkan ringkasan fakta real dari database MySQL untuk grounding jawaban AI.
 */
function cp_ai_build_context(mysqli $conn, string $queryText): string {
    $kpi = $conn->query("
        SELECT COUNT(*) AS total_stations,
               COUNT(DISTINCT NULLIF(province_name, '')) AS total_provinces,
               COUNT(DISTINCT NULLIF(regency_city_clean, '')) AS total_cities,
               COALESCE(SUM(total_chargers), 0) AS sum_chargers,
               COALESCE(SUM(total_connectors), 0) AS sum_connectors,
               ROUND(COALESCE(AVG(station_power_kW), 0), 1) AS avg_kw,
               ROUND(COALESCE(MAX(station_power_kW), 0), 0) AS max_kw
        FROM stations
    ")->fetch_assoc() ?: [];

    $topProvLines = [];
    $resP = $conn->query("SELECT province_name, COUNT(*) AS cnt, SUM(total_connectors) AS conns FROM stations WHERE province_name <> '' GROUP BY province_name ORDER BY cnt DESC LIMIT 6");
    while ($resP && ($r = $resP->fetch_assoc())) {
        $topProvLines[] = "{$r['province_name']}: {$r['cnt']} SPKLU ({$r['conns']} konektor)";
    }

    $tierLines = [];
    $resT = $conn->query("SELECT station_power_tier, COUNT(*) AS cnt FROM stations WHERE station_power_tier <> '' GROUP BY station_power_tier ORDER BY cnt DESC");
    while ($resT && ($r = $resT->fetch_assoc())) {
        $tierLines[] = "{$r['station_power_tier']}: {$r['cnt']} SPKLU";
    }

    $meta = $conn->query("SELECT * FROM apriori_meta WHERE id = 1")->fetch_assoc();
    $cntItems = (int)($conn->query("SELECT COUNT(*) AS c FROM apriori_frequent_itemsets")->fetch_assoc()['c'] ?? 0);
    $cntRules = (int)($conn->query("SELECT COUNT(*) AS c FROM apriori_rules")->fetch_assoc()['c'] ?? 0);

    $ruleLines = [];
    $resR = $conn->query("SELECT antecedents, consequents, support, confidence, lift FROM apriori_rules ORDER BY lift DESC, confidence DESC LIMIT 6");
    while ($resR && ($r = $resR->fetch_assoc())) {
        $sup = number_format((float)$r['support'] * 100, 1);
        $conf = number_format((float)$r['confidence'] * 100, 1);
        $lift = number_format((float)$r['lift'], 2);
        $ruleLines[] = "[{$r['antecedents']}] -> [{$r['consequents']}] (Seberapa sering muncul/Support: {$sup}%, Seberapa sering pola terjadi/Confidence: {$conf}%, Kekuatan hubungan/Lift: {$lift})";
    }

    // Pencarian kontekstual ringan berdasarkan kata kunci lokasi di pertanyaan user
    $stopWords = [
        'spklu', 'charging', 'station', 'listrik', 'mobil', 'kendaraan', 'dimana', 'mana',
        'berapa', 'jumlah', 'yang', 'ada', 'cari', 'terdekat', 'apa', 'arti', 'apriori',
        'support', 'confidence', 'lift', 'bagaimana', 'cara', 'fitur', 'website', 'data',
        'dataset', 'status', 'konektor', 'charger', 'daya', 'besar', 'paling', 'banyak',
        'provinsi', 'kota', 'kabupaten', 'tentang', 'bisa', 'tolong', 'jelaskan', 'contoh',
        'untuk', 'dari', 'dengan', 'atau', 'dan', 'ini', 'itu', 'saya', 'kamu', 'apakah'
    ];
    $clean = preg_replace('/[^a-z0-9\s]/i', ' ', strtolower($queryText));
    $tokens = array_values(array_filter(explode(' ', trim((string)$clean)), static function ($w) use ($stopWords) {
        return strlen($w) >= 3 && !in_array($w, $stopWords, true);
    }));

    $lookupSection = '';
    if (!empty($tokens)) {
        $kw = '%' . $tokens[0] . '%';
        $stmtCnt = $conn->prepare("SELECT COUNT(*) AS cnt FROM stations WHERE province_name LIKE ? OR regency_city_clean LIKE ? OR location_name LIKE ? OR address LIKE ?");
        if ($stmtCnt) {
            $stmtCnt->bind_param('ssss', $kw, $kw, $kw, $kw);
            $stmtCnt->execute();
            $matchCount = (int)($stmtCnt->get_result()->fetch_assoc()['cnt'] ?? 0);
            $stmtCnt->close();

            if ($matchCount > 0) {
                $stmtList = $conn->prepare("SELECT location_name, regency_city_clean, province_name, station_power_kW, total_chargers, total_connectors FROM stations WHERE province_name LIKE ? OR regency_city_clean LIKE ? OR location_name LIKE ? OR address LIKE ? ORDER BY station_power_kW DESC LIMIT 5");
                $stmtList->bind_param('ssss', $kw, $kw, $kw, $kw);
                $stmtList->execute();
                $resL = $stmtList->get_result();
                $samples = [];
                while ($row = $resL->fetch_assoc()) {
                    $samples[] = "{$row['location_name']} ({$row['regency_city_clean']}, {$row['province_name']} | {$row['station_power_kW']} kW | {$row['total_chargers']} charger, {$row['total_connectors']} konektor)";
                }
                $stmtList->close();
                $lookupSection = "\nHASIL PENCARIAN KATA KUNCI '{$tokens[0]}': Ditemukan {$matchCount} SPKLU. Contoh teratas: " . implode('; ', $samples);
            } else {
                $lookupSection = "\nHASIL PENCARIAN KATA KUNCI '{$tokens[0]}': Tidak ditemukan kecocokan langsung di database.";
            }
        }
    }

    $ctx = "DATA NYATA CHARGEPATTERN (MYSQL):\n";
    $ctx .= "- Total SPKLU: " . ($kpi['total_stations'] ?? 0) . " lokasi di " . ($kpi['total_provinces'] ?? 0) . " provinsi dan " . ($kpi['total_cities'] ?? 0) . " kota/kabupaten.\n";
    $ctx .= "- Total Unit Charger: " . ($kpi['sum_chargers'] ?? 0) . " | Total Konektor: " . ($kpi['sum_connectors'] ?? 0) . " (keduanya terpisah, satu charger bisa punya >1 konektor).\n";
    $ctx .= "- Daya rata-rata: " . ($kpi['avg_kw'] ?? 0) . " kW | Daya maksimum: " . ($kpi['max_kw'] ?? 0) . " kW.\n";
    $ctx .= "- Top 6 Provinsi: " . implode(', ', $topProvLines) . ".\n";
    $ctx .= "- Distribusi Daya: " . implode(', ', $tierLines) . ".\n";
    $ctx .= "- Catatan Penting: Dataset bersifat statis; TIDAK menyediakan status konektor kosong, sedang dipakai, atau offline secara real-time.\n";
    if ($meta) {
        $ctx .= "- Analisis Pola SPKLU (Apriori): {$cntItems} kombinasi sering muncul (Frequent Itemsets) & {$cntRules} hubungan antar karakteristik (Association Rules) dari {$meta['total_transactions']} stasiun ";
        $ctx .= "(Min Support " . ($meta['min_support'] * 100) . "%, Min Confidence " . ($meta['min_confidence'] * 100) . "%, Min Lift {$meta['min_lift']}).\n";
    }
    if (!empty($ruleLines)) {
        $ctx .= "- Contoh Hubungan Terkuat (bukan sebab-akibat):\n  * " . implode("\n  * ", $ruleLines) . "\n";
    }
    $ctx .= $lookupSection;

    return $ctx;
}

$contextData = cp_ai_build_context($conn, $userMessage);

$systemInstruction = <<<PROMPT
Kamu adalah "ChargePattern Assistant", asisten AI resmi untuk website ChargePattern (Platform Informasi SPKLU Indonesia & Analisis Pola Infrastruktur EV).

ATURAN WAJIB:
1. Jawab dalam Bahasa Indonesia yang ramah, sederhana, jelas, dan mudah dipahami pengguna umum.
2. Jawaban harus SINGKAT dan PADAT: maksimal 3-5 kalimat atau 3-4 poin singkat agar nyaman dibaca di chat widget.
3. Gunakan HANYA data nyata pada konteks yang disediakan. JANGAN mengarang nama SPKLU, jumlah stasiun, atau status ketersediaan real-time.
4. Jika ditanya tentang status konektor kosong/dipakai/real-time, jelaskan dengan jujur bahwa dataset ChargePattern belum menyediakan status real-time (memerlukan integrasi API operator atau OCPP).
5. Jika ditanya tentang Support, Confidence, atau Lift:
   - Seberapa Sering Kombinasi Muncul (Support): persentase SPKLU yang punya gabungan dua ciri sekaligus.
   - Seberapa Sering Pola Terjadi (Confidence): peluang ciri kedua ikut muncul saat ciri pertama sudah ada.
   - Kekuatan Hubungan Pola (Lift): seberapa kuat hubungan keduanya dibanding kebetulan (nilai > 1 berarti sering muncul bersama).
   Berikan 1 contoh sederhana dari data nyata di konteks, dan tegaskan bahwa itu pola kemunculan bersama, BUKAN hubungan sebab-akibat.
6. Kamu juga dapat membantu pengguna memakai fitur website: kolom pencarian & filter Provinsi/Kota/Daya di bagian Explore SPKLU, klik marker di peta OpenStreetMap + tombol Google Maps, simpan Favorit, serta bagian Analisis Pola SPKLU & Rekomendasi.

{$contextData}
PROMPT;

// Susun riwayat percakapan singkat (maks 6 pesan terakhir)
$contents = [];
$history = $body['history'] ?? [];
if (is_array($history)) {
    $recent = array_slice($history, -6);
    foreach ($recent as $msg) {
        if (!is_array($msg)) continue;
        $role = ($msg['role'] ?? '') === 'model' ? 'model' : 'user';
        $text = trim((string)($msg['text'] ?? ''));
        if ($text !== '') {
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => mb_substr($text, 0, 500)]],
            ];
        }
    }
}
$contents[] = [
    'role' => 'user',
    'parts' => [['text' => $userMessage]],
];

$payload = [
    'systemInstruction' => [
        'parts' => [['text' => $systemInstruction]],
    ],
    'contents' => $contents,
    'generationConfig' => [
        'temperature' => 0.35,
        'maxOutputTokens' => 380,
    ],
];

$jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);

function cp_ai_call_gemini(string $model, string $jsonBody): array {
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode(CP_GEMINI_API_KEY);
    $responseRaw = false;
    $httpStatus = 0;
    $transportError = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $responseRaw = curl_exec($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($responseRaw === false) {
            $transportError = 'Koneksi ke server AI gagal: ' . curl_error($ch);
        }
        curl_close($ch);
    } else {
        $opts = [
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $jsonBody,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ];
        $ctx = stream_context_create($opts);
        $responseRaw = @file_get_contents($endpoint, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpStatus = (int)$m[1];
        }
        if ($responseRaw === false) {
            $transportError = 'Server hosting tidak mendukung koneksi keluar ke Gemini API.';
        }
    }

    return [
        'raw' => $responseRaw,
        'status' => $httpStatus,
        'transport_error' => $transportError,
    ];
}

$modelsToTry = array_values(array_unique([
    CP_GEMINI_MODEL,
    'gemini-3.5-flash-lite',
    'gemini-flash-lite-latest',
]));

$callResult = ['raw' => false, 'status' => 0, 'transport_error' => ''];
$decoded = null;
foreach ($modelsToTry as $tryModel) {
    $callResult = cp_ai_call_gemini($tryModel, $jsonBody);
    if ($callResult['raw'] === false) {
        break;
    }
    $decoded = json_decode($callResult['raw'], true);
    if ($callResult['status'] !== 404) {
        break;
    }
}

$responseRaw = $callResult['raw'];
$httpStatus = $callResult['status'];
$transportError = $callResult['transport_error'];

if ($responseRaw === false) {
    cp_ai_json([
        'ok' => false,
        'error' => $transportError !== '' ? $transportError : 'Gagal menghubungi layanan Gemini AI.',
    ], 502);
}

if ($httpStatus >= 400 || !is_array($decoded)) {
    // Jangan pernah mengekspos API key atau detail sensitif pada pesan error
    $apiErrMsg = is_array($decoded) ? (string)($decoded['error']['message'] ?? '') : '';
    $safeMsg = 'Layanan AI sedang mengalami kendala.';
    if (stripos($apiErrMsg, 'API_KEY') !== false || stripos($apiErrMsg, 'API key') !== false || $httpStatus === 400 || $httpStatus === 403) {
        $safeMsg = 'API Key Gemini tidak valid atau belum memiliki akses pada Google AI Studio.';
    } elseif ($httpStatus === 404) {
        $safeMsg = 'Model Gemini yang dipilih tidak tersedia di Google AI Studio.';
    } elseif ($httpStatus === 429) {
        $safeMsg = 'Batas permintaan layanan AI tercapai sementara. Silakan coba lagi sebentar lagi.';
    }
    cp_ai_json(['ok' => false, 'error' => $safeMsg], 200);
}

$replyText = '';
if (!empty($decoded['candidates'][0]['content']['parts'])) {
    foreach ($decoded['candidates'][0]['content']['parts'] as $part) {
        if (isset($part['text'])) {
            $replyText .= $part['text'];
        }
    }
}
$replyText = trim($replyText);

if ($replyText === '') {
    cp_ai_json(['ok' => false, 'error' => 'Asisten AI tidak mengembalikan jawaban. Silakan coba ulangi pertanyaan Anda.'], 200);
}

cp_ai_json([
    'ok' => true,
    'reply' => $replyText,
]);
