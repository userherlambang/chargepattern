<?php
/**
 * Proses Pencarian & Filter SPKLU (digunakan oleh cari-charging.php dan API peta JSON)
 */

require_once dirname(__DIR__) . '/config/koneksi.php';

function cp_build_station_filters(array $params): array {
    $where = ["1=1"];
    $types = '';
    $binds = [];

    $q = trim((string)($params['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = "(location_name LIKE ? OR address LIKE ? OR regency_city_clean LIKE ? OR province_name LIKE ? OR operator_brand LIKE ?)";
        $types .= 'sssss';
        array_push($binds, $like, $like, $like, $like, $like);
    }

    $province = trim((string)($params['province'] ?? ''));
    if ($province !== '') {
        $where[] = "province_name = ?";
        $types .= 's';
        $binds[] = $province;
    }

    $city = trim((string)($params['city'] ?? ''));
    if ($city !== '') {
        $where[] = "regency_city_clean = ?";
        $types .= 's';
        $binds[] = $city;
    }

    $powerTier = trim((string)($params['power_tier'] ?? ''));
    if ($powerTier !== '') {
        $where[] = "station_power_tier = ?";
        $types .= 's';
        $binds[] = $powerTier;
    }

    $provider = trim((string)($params['provider'] ?? ''));
    if ($provider !== '') {
        $where[] = "provider_type = ?";
        $types .= 's';
        $binds[] = $provider;
    }

    $locGroup = trim((string)($params['location_group'] ?? ''));
    if ($locGroup !== '') {
        $where[] = "location_group = ?";
        $types .= 's';
        $binds[] = $locGroup;
    }

    $minPower = isset($params['min_kw']) && $params['min_kw'] !== '' ? (float)$params['min_kw'] : 0;
    if ($minPower > 0) {
        $where[] = "station_power_kW >= ?";
        $types .= 'd';
        $binds[] = $minPower;
    }

    return [
        'where_sql' => implode(' AND ', $where),
        'types' => $types,
        'binds' => $binds,
    ];
}

function cp_search_stations(mysqli $conn, array $params, int $limit = 18, int $offset = 0): array {
    $f = cp_build_station_filters($params);
    $sort = (string)($params['sort'] ?? 'power_desc');

    $orderMap = [
        'power_desc' => 'station_power_kW DESC, total_connectors DESC, location_name ASC',
        'connectors_desc' => 'total_connectors DESC, total_chargers DESC, location_name ASC',
        'chargers_desc' => 'total_chargers DESC, total_connectors DESC, location_name ASC',
        'density_desc' => 'stations_within_5km DESC, station_power_kW DESC',
        'name_asc' => 'location_name ASC',
    ];
    $orderSql = $orderMap[$sort] ?? $orderMap['power_desc'];

    // Count total
    $sqlCount = "SELECT COUNT(*) AS total FROM stations WHERE " . $f['where_sql'];
    $stmtCount = $conn->prepare($sqlCount);
    if ($f['types'] !== '') {
        $stmtCount->bind_param($f['types'], ...$f['binds']);
    }
    $stmtCount->execute();
    $total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
    $stmtCount->close();

    // Fetch rows
    $sqlRows = "SELECT station_id, location_name, address, provider_type, operator_brand,
                       location_type, location_group, province_name, regency_city_clean,
                       latitude, longitude, station_power_kW, station_power_tier,
                       n_chargerboxes, total_chargers, total_connectors, max_box_power_kW,
                       status_active, stations_within_1km, stations_within_5km
                FROM stations
                WHERE " . $f['where_sql'] . "
                ORDER BY $orderSql
                LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sqlRows);
    $types = $f['types'] . 'ii';
    $binds = array_merge($f['binds'], [$limit, $offset]);
    $stmt->bind_param($types, ...$binds);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();

    return ['total' => $total, 'rows' => $rows];
}

function cp_get_filter_options(mysqli $conn): array {
    $opts = ['provinces' => [], 'cities' => [], 'power_tiers' => [], 'providers' => [], 'location_groups' => []];

    $r1 = $conn->query("SELECT DISTINCT province_name FROM stations WHERE province_name <> '' ORDER BY province_name");
    while ($r1 && ($row = $r1->fetch_assoc())) $opts['provinces'][] = $row['province_name'];

    $r2 = $conn->query("SELECT DISTINCT regency_city_clean FROM stations WHERE regency_city_clean <> '' ORDER BY regency_city_clean");
    while ($r2 && ($row = $r2->fetch_assoc())) $opts['cities'][] = $row['regency_city_clean'];

    $r3 = $conn->query("SELECT DISTINCT station_power_tier FROM stations WHERE station_power_tier <> '' ORDER BY station_power_tier");
    while ($r3 && ($row = $r3->fetch_assoc())) $opts['power_tiers'][] = $row['station_power_tier'];

    $r4 = $conn->query("SELECT DISTINCT provider_type FROM stations WHERE provider_type <> '' ORDER BY provider_type");
    while ($r4 && ($row = $r4->fetch_assoc())) $opts['providers'][] = $row['provider_type'];

    $r5 = $conn->query("SELECT DISTINCT location_group FROM stations WHERE location_group <> '' ORDER BY location_group");
    while ($r5 && ($row = $r5->fetch_assoc())) $opts['location_groups'][] = $row['location_group'];

    return $opts;
}

// Endpoint AJAX/JSON jika dipanggil langsung: proses/pencarian.php?format=json
$isDirectSearch = (
    (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '') === __FILE__
    || str_replace('\\', '/', (string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === str_replace('\\', '/', __FILE__)
);
if ($isDirectSearch) {
    header('Content-Type: application/json; charset=utf-8');
    $format = $_GET['format'] ?? 'json';

    if ($format === 'cities') {
        $prov = trim((string)($_GET['province'] ?? ''));
        $cities = [];
        if ($prov !== '') {
            $stmt = $conn->prepare("SELECT DISTINCT regency_city_clean FROM stations WHERE province_name = ? AND regency_city_clean <> '' ORDER BY regency_city_clean");
            $stmt->bind_param('s', $prov);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) $cities[] = $r['regency_city_clean'];
            $stmt->close();
        } else {
            $res = $conn->query("SELECT DISTINCT regency_city_clean FROM stations WHERE regency_city_clean <> '' ORDER BY regency_city_clean");
            while ($res && ($r = $res->fetch_assoc())) $cities[] = $r['regency_city_clean'];
        }
        echo json_encode(['ok' => true, 'cities' => $cities], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($format === 'map') {
        $f = cp_build_station_filters($_GET);
        $sql = "SELECT station_id, location_name, address, provider_type, operator_brand,
                       location_group, province_name, regency_city_clean,
                       latitude, longitude, station_power_kW, station_power_tier,
                       total_chargers, total_connectors
                FROM stations
                WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND " . $f['where_sql'];
        $stmt = $conn->prepare($sql);
        if ($f['types'] !== '') {
            $stmt->bind_param($f['types'], ...$f['binds']);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $markers = [];
        while ($row = $res->fetch_assoc()) {
            $markers[] = [
                'id' => (int)$row['station_id'],
                'name' => $row['location_name'],
                'addr' => $row['address'],
                'prov' => $row['province_name'],
                'city' => $row['regency_city_clean'],
                'prov_type' => $row['provider_type'],
                'brand' => $row['operator_brand'],
                'loc_group' => $row['location_group'],
                'lat' => (float)$row['latitude'],
                'lng' => (float)$row['longitude'],
                'kw' => (float)$row['station_power_kW'],
                'tier' => $row['station_power_tier'],
                'chargers' => (int)$row['total_chargers'],
                'connectors' => (int)$row['total_connectors'],
            ];
        }
        $stmt->close();
        echo json_encode(['ok' => true, 'count' => count($markers), 'markers' => $markers], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $data = cp_search_stations($conn, $_GET, $limit, $offset);
    echo json_encode(['ok' => true, 'total' => $data['total'], 'rows' => $data['rows']], JSON_UNESCAPED_UNICODE);
}
