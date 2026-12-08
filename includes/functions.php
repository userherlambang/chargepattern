<?php
/**
 * Fungsi Helper Umum ChargePattern
 */

function cp_e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function cp_operator_label(array $station): string {
    $brand = trim((string)($station['operator_brand'] ?? ''));
    $provider = trim((string)($station['provider_type'] ?? ''));
    if ($brand !== '') {
        return $brand . ($provider !== '' ? " ($provider)" : '');
    }
    return $provider !== '' ? $provider : 'Tidak diketahui';
}

function cp_operator_short(array $station): string {
    $brand = trim((string)($station['operator_brand'] ?? ''));
    if ($brand !== '') {
        return $brand;
    }
    $provider = trim((string)($station['provider_type'] ?? ''));
    return $provider !== '' ? $provider : 'Lainnya';
}

function cp_power_badge_class(string $tier): string {
    $t = strtolower($tier);
    if (strpos($t, 'ultra-rapid') !== false || strpos($t, 'ultrafast') !== false) {
        return 'badge-power-ultra';
    }
    if (strpos($t, 'rapid') !== false || strpos($t, 'fast') !== false && strpos($t, '50') !== false) {
        return 'badge-power-rapid';
    }
    if (strpos($t, 'fast') !== false || strpos($t, '25-49') !== false) {
        return 'badge-power-fast';
    }
    return 'badge-power-ac';
}

function cp_power_color_hex(string $tier): string {
    $t = strtolower($tier);
    if (strpos($t, 'ultra-rapid') !== false) {
        return '#7c3aed'; // Violet
    }
    if (strpos($t, 'rapid') !== false) {
        return '#0ea5e9'; // Sky Blue
    }
    if (strpos($t, 'fast') !== false) {
        return '#059669'; // Emerald
    }
    return '#d97706'; // Amber (AC)
}

function cp_maps_url($lat, $lng, string $name = ''): string {
    if ($lat === null || $lng === null || $lat === '' || $lng === '') {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($name);
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
}

function cp_fav_count(mysqli $conn): int {
    $token = cp_get_user_token();
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM favorit WHERE user_token = ?");
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $res = $stmt->get_result();
    $cnt = $res ? (int)$res->fetch_assoc()['cnt'] : 0;
    $stmt->close();
    return $cnt;
}

function cp_fav_ids(mysqli $conn): array {
    $token = cp_get_user_token();
    $stmt = $conn->prepare("SELECT station_id FROM favorit WHERE user_token = ?");
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $res = $stmt->get_result();
    $ids = [];
    while ($res && ($row = $res->fetch_assoc())) {
        $ids[(int)$row['station_id']] = true;
    }
    $stmt->close();
    return $ids;
}

function cp_url(string $path = ''): string {
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($path, '/');
    return ($base === '' ? '' : $base) . '/' . $path;
}

function cp_format_num($n, int $dec = 0): string {
    return number_format((float)$n, $dec, ',', '.');
}
