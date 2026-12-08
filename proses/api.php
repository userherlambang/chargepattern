<?php
/**
 * Unified JSON API Endpoint untuk ChargePattern React Frontend
 * Mempertahankan seluruh backend PHP + MySQLi dan engine Apriori yang sudah berjalan.
 */

require_once dirname(__DIR__) . '/config/koneksi.php';
require_once __DIR__ . '/pencarian.php';
require_once __DIR__ . '/apriori_engine.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

$action = $_GET['action'] ?? $_POST['action'] ?? 'overview';

function cp_json_response(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'overview') {
    $kpi = $conn->query("
        SELECT COUNT(*) AS total_stations,
               COUNT(DISTINCT NULLIF(province_name, '')) AS total_provinces,
               COUNT(DISTINCT NULLIF(regency_city_clean, '')) AS total_cities,
               COUNT(DISTINCT NULLIF(provider_type, '')) AS total_provider_types,
               COUNT(DISTINCT NULLIF(operator_brand, '')) AS total_operator_brands,
               COALESCE(SUM(n_chargerboxes), 0) AS sum_boxes,
               COALESCE(SUM(total_chargers), 0) AS sum_chargers,
               COALESCE(SUM(total_connectors), 0) AS sum_connectors,
               COALESCE(AVG(station_power_kW), 0) AS avg_power_kw,
               COALESCE(MAX(station_power_kW), 0) AS max_power_kw,
               COALESCE(AVG(stations_within_5km), 0) AS avg_neighbors_5km
        FROM stations
    ")->fetch_assoc();

    // Hitung jumlah entitas operator/provider unik gabungan (brand non-kosong + provider_type jika brand kosong)
    $opDistinctRow = $conn->query("
        SELECT COUNT(DISTINCT CASE
            WHEN TRIM(COALESCE(operator_brand, '')) <> '' THEN TRIM(operator_brand)
            ELSE TRIM(COALESCE(provider_type, ''))
        END) AS distinct_operators
        FROM stations
    ")->fetch_assoc();

    $provinces = [];
    $resP = $conn->query("
        SELECT province_name,
               COUNT(*) AS stations,
               COUNT(DISTINCT regency_city_clean) AS cities,
               SUM(total_chargers) AS chargers,
               SUM(total_connectors) AS connectors,
               ROUND(AVG(station_power_kW), 1) AS avg_kw,
               ROUND(AVG(stations_within_5km), 1) AS avg_5km
        FROM stations
        WHERE province_name <> ''
        GROUP BY province_name
        ORDER BY stations DESC
    ");
    while ($resP && ($r = $resP->fetch_assoc())) {
        $provinces[] = [
            'province_name' => $r['province_name'],
            'stations' => (int)$r['stations'],
            'cities' => (int)$r['cities'],
            'chargers' => (int)$r['chargers'],
            'connectors' => (int)$r['connectors'],
            'avg_kw' => (float)$r['avg_kw'],
            'avg_5km' => (float)$r['avg_5km'],
        ];
    }

    $powerTiers = [];
    $resT = $conn->query("
        SELECT station_power_tier, COUNT(*) AS cnt,
               SUM(total_chargers) AS chargers, SUM(total_connectors) AS connectors,
               ROUND(AVG(station_power_kW), 1) AS avg_kw
        FROM stations
        GROUP BY station_power_tier
        ORDER BY cnt DESC
    ");
    while ($resT && ($r = $resT->fetch_assoc())) {
        $powerTiers[] = [
            'tier' => $r['station_power_tier'],
            'count' => (int)$r['cnt'],
            'chargers' => (int)$r['chargers'],
            'connectors' => (int)$r['connectors'],
            'avg_kw' => (float)$r['avg_kw'],
        ];
    }

    $providers = [];
    $resPr = $conn->query("
        SELECT provider_type, COUNT(*) AS cnt,
               SUM(total_chargers) AS chargers, SUM(total_connectors) AS connectors,
               ROUND(AVG(station_power_kW), 1) AS avg_kw
        FROM stations
        GROUP BY provider_type
        ORDER BY cnt DESC
    ");
    while ($resPr && ($r = $resPr->fetch_assoc())) {
        $providers[] = [
            'provider_type' => $r['provider_type'],
            'count' => (int)$r['cnt'],
            'chargers' => (int)$r['chargers'],
            'connectors' => (int)$r['connectors'],
            'avg_kw' => (float)$r['avg_kw'],
        ];
    }

    $locGroups = [];
    $resLg = $conn->query("
        SELECT location_group, COUNT(*) AS cnt,
               ROUND(AVG(station_power_kW), 1) AS avg_kw,
               SUM(total_connectors) AS connectors
        FROM stations
        GROUP BY location_group
        ORDER BY cnt DESC
    ");
    while ($resLg && ($r = $resLg->fetch_assoc())) {
        $locGroups[] = [
            'location_group' => $r['location_group'],
            'count' => (int)$r['cnt'],
            'avg_kw' => (float)$r['avg_kw'],
            'connectors' => (int)$r['connectors'],
        ];
    }

    $densityRow = $conn->query("
        SELECT
            SUM(CASE WHEN stations_within_5km = 0 THEN 1 ELSE 0 END) AS isolated,
            SUM(CASE WHEN stations_within_5km BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS low_density,
            SUM(CASE WHEN stations_within_5km BETWEEN 6 AND 20 THEN 1 ELSE 0 END) AS mid_density,
            SUM(CASE WHEN stations_within_5km > 20 THEN 1 ELSE 0 END) AS high_density
        FROM stations
    ")->fetch_assoc();

    $aprioriMeta = $conn->query("SELECT * FROM apriori_meta WHERE id = 1")->fetch_assoc();
    $itemsetsCount = (int)$conn->query("SELECT COUNT(*) AS c FROM apriori_frequent_itemsets")->fetch_assoc()['c'];
    $rulesCount = (int)$conn->query("SELECT COUNT(*) AS c FROM apriori_rules")->fetch_assoc()['c'];

    cp_json_response([
        'ok' => true,
        'kpi' => [
            'total_stations' => (int)$kpi['total_stations'],
            'total_provinces' => (int)$kpi['total_provinces'],
            'total_cities' => (int)$kpi['total_cities'],
            'total_provider_types' => (int)$kpi['total_provider_types'],
            'total_operator_brands' => (int)$kpi['total_operator_brands'],
            'distinct_operators' => (int)($opDistinctRow['distinct_operators'] ?? 0),
            'sum_boxes' => (int)$kpi['sum_boxes'],
            'sum_chargers' => (int)$kpi['sum_chargers'],
            'sum_connectors' => (int)$kpi['sum_connectors'],
            'avg_power_kw' => round((float)$kpi['avg_power_kw'], 1),
            'max_power_kw' => round((float)$kpi['max_power_kw'], 0),
            'avg_neighbors_5km' => round((float)$kpi['avg_neighbors_5km'], 1),
            'frequent_itemsets_count' => $itemsetsCount,
            'rules_count' => $rulesCount,
        ],
        'provinces' => $provinces,
        'power_tiers' => $powerTiers,
        'providers' => $providers,
        'location_groups' => $locGroups,
        'density_buckets' => [
            ['label' => 'Terisolasi (0)', 'count' => (int)$densityRow['isolated']],
            ['label' => 'Rendah (1-5)', 'count' => (int)$densityRow['low_density']],
            ['label' => 'Sedang (6-20)', 'count' => (int)$densityRow['mid_density']],
            ['label' => 'Tinggi (>20)', 'count' => (int)$densityRow['high_density']],
        ],
        'apriori_meta' => $aprioriMeta,
    ]);
}

if ($action === 'filters') {
    $opts = cp_get_filter_options($conn);
    cp_json_response(['ok' => true, 'options' => $opts]);
}

if ($action === 'cities') {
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
    cp_json_response(['ok' => true, 'cities' => $cities]);
}

if ($action === 'stations') {
    $limit = min(60, max(1, (int)($_GET['limit'] ?? 12)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $includeMap = ($_GET['include_map'] ?? '1') === '1';

    $data = cp_search_stations($conn, $_GET, $limit, $offset);
    $favIds = cp_fav_ids($conn);

    foreach ($data['rows'] as &$row) {
        $sid = (int)$row['station_id'];
        $row['station_id'] = $sid;
        $row['latitude'] = $row['latitude'] !== null ? (float)$row['latitude'] : null;
        $row['longitude'] = $row['longitude'] !== null ? (float)$row['longitude'] : null;
        $row['station_power_kW'] = (float)$row['station_power_kW'];
        $row['n_chargerboxes'] = (int)$row['n_chargerboxes'];
        $row['total_chargers'] = (int)$row['total_chargers'];
        $row['total_connectors'] = (int)$row['total_connectors'];
        $row['stations_within_1km'] = (int)$row['stations_within_1km'];
        $row['stations_within_5km'] = (int)$row['stations_within_5km'];
        $row['is_favorite'] = isset($favIds[$sid]);
    }
    unset($row);

    $markers = [];
    if ($includeMap) {
        $f = cp_build_station_filters($_GET);
        $sqlMap = "SELECT station_id, location_name, address, provider_type, operator_brand,
                          location_group, province_name, regency_city_clean,
                          latitude, longitude, station_power_kW, station_power_tier,
                          total_chargers, total_connectors, stations_within_5km
                   FROM stations
                   WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND " . $f['where_sql'];
        $stmtM = $conn->prepare($sqlMap);
        if ($f['types'] !== '') {
            $stmtM->bind_param($f['types'], ...$f['binds']);
        }
        $stmtM->execute();
        $resM = $stmtM->get_result();
        while ($m = $resM->fetch_assoc()) {
            $sid = (int)$m['station_id'];
            $markers[] = [
                'id' => $sid,
                'name' => $m['location_name'],
                'addr' => $m['address'],
                'prov' => $m['province_name'],
                'city' => $m['regency_city_clean'],
                'prov_type' => $m['provider_type'],
                'brand' => $m['operator_brand'],
                'loc_group' => $m['location_group'],
                'lat' => (float)$m['latitude'],
                'lng' => (float)$m['longitude'],
                'kw' => (float)$m['station_power_kW'],
                'tier' => $m['station_power_tier'],
                'chargers' => (int)$m['total_chargers'],
                'connectors' => (int)$m['total_connectors'],
                'within_5km' => (int)$m['stations_within_5km'],
                'is_favorite' => isset($favIds[$sid]),
            ];
        }
        $stmtM->close();
    }

    cp_json_response([
        'ok' => true,
        'total' => $data['total'],
        'rows' => $data['rows'],
        'markers' => $markers,
    ]);
}

if ($action === 'station_detail') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        cp_json_response(['ok' => false, 'error' => 'ID stasiun tidak valid'], 400);
    }
    $stmt = $conn->prepare("SELECT * FROM stations WHERE station_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $station = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$station) {
        cp_json_response(['ok' => false, 'error' => 'Stasiun tidak ditemukan'], 404);
    }

    $favIds = cp_fav_ids($conn);
    $station['station_id'] = (int)$station['station_id'];
    $station['latitude'] = $station['latitude'] !== null ? (float)$station['latitude'] : null;
    $station['longitude'] = $station['longitude'] !== null ? (float)$station['longitude'] : null;
    $station['station_power_kW'] = (float)$station['station_power_kW'];
    $station['max_box_power_kW'] = (float)$station['max_box_power_kW'];
    $station['n_chargerboxes'] = (int)$station['n_chargerboxes'];
    $station['total_chargers'] = (int)$station['total_chargers'];
    $station['total_connectors'] = (int)$station['total_connectors'];
    $station['stations_within_1km'] = (int)$station['stations_within_1km'];
    $station['stations_within_3km'] = (int)$station['stations_within_3km'];
    $station['stations_within_5km'] = (int)$station['stations_within_5km'];
    $station['nearest_road_km'] = (float)$station['nearest_road_km'];
    $station['is_favorite'] = isset($favIds[$id]);

    $parseNearby = static function (?string $namesStr, ?string $idsStr, int $lim = 12): array {
        if (!$namesStr || !$idsStr) return [];
        $names = explode('|', $namesStr);
        $ids = explode('|', $idsStr);
        $out = [];
        $cnt = min(count($names), count($ids), $lim);
        for ($i = 0; $i < $cnt; $i++) {
            $nid = (int)trim($ids[$i]);
            $nname = trim($names[$i]);
            if ($nid > 0 && $nname !== '') {
                $out[] = ['id' => $nid, 'name' => $nname];
            }
        }
        return $out;
    };

    $station['nearby_1km'] = $parseNearby($station['stations_within_1km_names'], $station['stations_within_1km_ids'], 10);
    $station['nearby_3km'] = $parseNearby($station['stations_within_3km_names'], $station['stations_within_3km_ids'], 14);

    cp_json_response(['ok' => true, 'station' => $station]);
}

if ($action === 'apriori') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $minSup = max(0.02, min(0.50, ((float)($payload['min_support'] ?? 8)) / 100.0));
        $minConf = max(0.20, min(0.99, ((float)($payload['min_confidence'] ?? 50)) / 100.0));
        $minLift = max(1.00, min(5.00, (float)($payload['min_lift'] ?? 1.05)));
        $maxLen = max(2, min(4, (int)($payload['max_len'] ?? 4)));

        $resRun = cp_run_apriori($conn, $minSup, $minConf, $minLift, $maxLen, true);
        if (empty($resRun['ok'])) {
            cp_json_response(['ok' => false, 'error' => $resRun['error'] ?? 'Gagal menjalankan Apriori'], 500);
        }
    }

    $meta = $conn->query("SELECT * FROM apriori_meta WHERE id = 1")->fetch_assoc();

    $itemsets = [];
    $resI = $conn->query("SELECT id, itemset, items_json, item_count, support_count, support FROM apriori_frequent_itemsets ORDER BY item_count ASC, support DESC");
    while ($resI && ($r = $resI->fetch_assoc())) {
        $itemsets[] = [
            'id' => (int)$r['id'],
            'itemset' => $r['itemset'],
            'items' => json_decode($r['items_json'], true) ?: [],
            'item_count' => (int)$r['item_count'],
            'support_count' => (int)$r['support_count'],
            'support' => (float)$r['support'],
        ];
    }

    $rules = [];
    $resR = $conn->query("SELECT * FROM apriori_rules ORDER BY lift DESC, confidence DESC, support DESC");
    while ($resR && ($r = $resR->fetch_assoc())) {
        $rules[] = [
            'id' => (int)$r['id'],
            'antecedents' => $r['antecedents'],
            'consequents' => $r['consequents'],
            'antecedent_support' => (float)$r['antecedent_support'],
            'consequent_support' => (float)$r['consequent_support'],
            'support' => (float)$r['support'],
            'confidence' => (float)$r['confidence'],
            'lift' => (float)$r['lift'],
            'leverage' => (float)$r['leverage'],
            'conviction' => (float)$r['conviction'],
        ];
    }

    // Ringkasan panjang frequent itemsets
    $lenCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
    foreach ($itemsets as $it) {
        $k = $it['item_count'];
        $lenCounts[$k] = ($lenCounts[$k] ?? 0) + 1;
    }

    // Bangun data network hubungan antar-item dari Top Rules & 2-itemsets
    $nodeMap = [];
    $edgeMap = [];
    foreach (array_slice($rules, 0, 200) as $r) {
        $ants = array_map('trim', explode(' + ', $r['antecedents']));
        $cons = array_map('trim', explode(' + ', $r['consequents']));
        foreach ($ants as $a) {
            if (!isset($nodeMap[$a])) $nodeMap[$a] = ['id' => $a, 'degree' => 0, 'max_lift' => 0];
            $nodeMap[$a]['degree']++;
            $nodeMap[$a]['max_lift'] = max($nodeMap[$a]['max_lift'], $r['lift']);
        }
        foreach ($cons as $c) {
            if (!isset($nodeMap[$c])) $nodeMap[$c] = ['id' => $c, 'degree' => 0, 'max_lift' => 0];
            $nodeMap[$c]['degree']++;
            $nodeMap[$c]['max_lift'] = max($nodeMap[$c]['max_lift'], $r['lift']);
        }
        foreach ($ants as $a) {
            foreach ($cons as $c) {
                if ($a === $c) continue;
                $eKey = $a . '->' . $c;
                if (!isset($edgeMap[$eKey]) || $r['lift'] > $edgeMap[$eKey]['lift']) {
                    $edgeMap[$eKey] = [
                        'source' => $a,
                        'target' => $c,
                        'lift' => $r['lift'],
                        'confidence' => $r['confidence'],
                        'support' => $r['support'],
                    ];
                }
            }
        }
    }

    // Ambil max 14 node terhubung terkuat agar graph terbaca rapi
    usort($nodeMap, static fn($a, $b) => $b['degree'] <=> $a['degree']);
    $topNodes = array_slice($nodeMap, 0, 14);
    $validNodes = array_flip(array_column($topNodes, 'id'));
    $topEdges = array_values(array_filter($edgeMap, static fn($e) => isset($validNodes[$e['source']], $validNodes[$e['target']])));
    usort($topEdges, static fn($a, $b) => $b['lift'] <=> $a['lift']);
    $topEdges = array_slice($topEdges, 0, 28);

    cp_json_response([
        'ok' => true,
        'meta' => $meta ? [
            'total_transactions' => (int)$meta['total_transactions'],
            'min_support' => (float)$meta['min_support'],
            'min_confidence' => (float)$meta['min_confidence'],
            'min_lift' => (float)$meta['min_lift'],
            'generated_at' => $meta['generated_at'],
        ] : null,
        'summary' => [
            'total_itemsets' => count($itemsets),
            'total_rules' => count($rules),
            'max_lift' => !empty($rules) ? $rules[0]['lift'] : 0,
            'avg_confidence' => !empty($rules) ? round(array_sum(array_column($rules, 'confidence')) / count($rules), 4) : 0,
            'length_distribution' => array_map(static fn($k, $v) => ['length' => $k . '-Itemset', 'count' => $v], array_keys($lenCounts), $lenCounts),
        ],
        'frequent_itemsets' => $itemsets,
        'rules' => $rules,
        'network' => [
            'nodes' => array_values($topNodes),
            'edges' => $topEdges,
        ],
    ]);
}

if ($action === 'recommendations') {
    // 1. Rekomendasi / Temuan Lokasi Berbasis Data (Agregator SQL langsung dari tabel stations)
    $highPowerProvs = [];
    $resHp = $conn->query("
        SELECT province_name, COUNT(*) AS total_stations,
               SUM(CASE WHEN station_power_kW >= 100 THEN 1 ELSE 0 END) AS ultra_count,
               ROUND(AVG(station_power_kW), 1) AS avg_kw,
               SUM(total_connectors) AS total_connectors
        FROM stations
        GROUP BY province_name
        HAVING total_stations >= 10
        ORDER BY avg_kw DESC
        LIMIT 5
    ");
    while ($resHp && ($r = $resHp->fetch_assoc())) {
        $highPowerProvs[] = [
            'province' => $r['province_name'],
            'total_stations' => (int)$r['total_stations'],
            'ultra_count' => (int)$r['ultra_count'],
            'avg_kw' => (float)$r['avg_kw'],
            'total_connectors' => (int)$r['total_connectors'],
        ];
    }

    $underservedProvs = [];
    $resUs = $conn->query("
        SELECT province_name, COUNT(*) AS total_stations,
               ROUND(AVG(stations_within_5km), 2) AS avg_5km,
               ROUND(AVG(nearest_road_km), 2) AS avg_nearest_km,
               ROUND(AVG(station_power_kW), 1) AS avg_kw
        FROM stations
        GROUP BY province_name
        ORDER BY total_stations ASC, avg_nearest_km DESC
        LIMIT 5
    ");
    while ($resUs && ($r = $resUs->fetch_assoc())) {
        $underservedProvs[] = [
            'province' => $r['province_name'],
            'total_stations' => (int)$r['total_stations'],
            'avg_5km' => (float)$r['avg_5km'],
            'avg_nearest_km' => (float)$r['avg_nearest_km'],
            'avg_kw' => (float)$r['avg_kw'],
        ];
    }

    $corridorStats = [];
    $resCor = $conn->query("
        SELECT location_group, COUNT(*) AS total_stations,
               ROUND(AVG(station_power_kW), 1) AS avg_kw,
               ROUND(AVG(total_connectors), 1) AS avg_connectors,
               ROUND(AVG(stations_within_5km), 1) AS avg_5km
        FROM stations
        GROUP BY location_group
        ORDER BY avg_kw DESC
    ");
    while ($resCor && ($r = $resCor->fetch_assoc())) {
        $corridorStats[] = [
            'location_group' => $r['location_group'],
            'total_stations' => (int)$r['total_stations'],
            'avg_kw' => (float)$r['avg_kw'],
            'avg_connectors' => (float)$r['avg_connectors'],
            'avg_5km' => (float)$r['avg_5km'],
        ];
    }

    // 2. Insight Pola Association Rule Mining (langsung dari apriori_rules)
    $rules = [];
    $resRules = $conn->query("SELECT * FROM apriori_rules ORDER BY lift DESC, confidence DESC, support DESC");
    while ($resRules && ($r = $resRules->fetch_assoc())) {
        $rules[] = $r;
    }

    $categorize = static function (array $rule): string {
        $combined = $rule['antecedents'] . ' ' . $rule['consequents'];
        if (strpos($combined, 'Daya:') !== false && (strpos($combined, 'Lokasi:') !== false || strpos($combined, 'Kepadatan') !== false)) {
            return 'Kapasitas Daya & Karakteristik Lokasi';
        }
        if (strpos($combined, 'Charger:') !== false || strpos($combined, 'Konektor:') !== false) {
            return 'Skala Perangkat (Charger & Konektor)';
        }
        if (strpos($combined, 'Kepadatan') !== false || strpos($combined, 'Wilayah:') !== false || strpos($combined, 'Admin:') !== false) {
            return 'Kepadatan Lokal & Sebaran Wilayah';
        }
        return 'Profil Penyedia & Karakteristik Umum';
    };

    $aprioriInsights = [];
    $seen = [];
    $catCounts = [];
    foreach ($rules as $r) {
        $cat = $categorize($r);
        if (($catCounts[$cat] ?? 0) >= 3) continue;
        $items = array_merge(explode(' + ', $r['antecedents']), explode(' + ', $r['consequents']));
        sort($items);
        $sig = $cat . '::' . implode('|', $items);
        if (isset($seen[$sig])) continue;
        $seen[$sig] = true;
        $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;

        $supPct = round((float)$r['support'] * 100, 1);
        $confPct = round((float)$r['confidence'] * 100, 1);
        $liftVal = round((float)$r['lift'], 2);

        $aprioriInsights[] = [
            'category' => $cat,
            'antecedents' => $r['antecedents'],
            'consequents' => $r['consequents'],
            'support' => (float)$r['support'],
            'confidence' => (float)$r['confidence'],
            'lift' => (float)$r['lift'],
            'narrative' => "Sebanyak {$supPct}% dari total SPKLU mencatat kemunculan bersama \"{$r['antecedents']}\" dengan \"{$r['consequents']}\". Pada stasiun berciri \"{$r['antecedents']}\", {$confPct}% di antaranya juga memiliki \"{$r['consequents']}\" (Lift {$liftVal} > 1, asosiasi positif non-kausal).",
        ];
    }

    cp_json_response([
        'ok' => true,
        'data_recommendations' => [
            'high_power_provinces' => $highPowerProvs,
            'low_coverage_provinces' => $underservedProvs,
            'location_group_profiles' => $corridorStats,
        ],
        'apriori_insights' => $aprioriInsights,
    ]);
}

if ($action === 'favorites') {
    $token = cp_get_user_token();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $payload = json_decode(file_get_contents('php://input') ?: '{}', true) ?: $_POST;
        $sub = $payload['subaction'] ?? 'toggle';
        $sid = (int)($payload['station_id'] ?? 0);
        if ($sid <= 0) {
            cp_json_response(['ok' => false, 'error' => 'ID stasiun tidak valid'], 400);
        }
        if ($sub === 'toggle') {
            $stmtChk = $conn->prepare("SELECT id FROM favorit WHERE user_token = ? AND station_id = ?");
            $stmtChk->bind_param('si', $token, $sid);
            $stmtChk->execute();
            $exists = $stmtChk->get_result()->fetch_assoc();
            $stmtChk->close();
            if ($exists) {
                $stmtDel = $conn->prepare("DELETE FROM favorit WHERE user_token = ? AND station_id = ?");
                $stmtDel->bind_param('si', $token, $sid);
                $stmtDel->execute();
                $stmtDel->close();
                $favorited = false;
            } else {
                $stmtIns = $conn->prepare("INSERT IGNORE INTO favorit (user_token, station_id) VALUES (?, ?)");
                $stmtIns->bind_param('si', $token, $sid);
                $stmtIns->execute();
                $stmtIns->close();
                $favorited = true;
            }
            cp_json_response(['ok' => true, 'favorited' => $favorited, 'total_favorit' => cp_fav_count($conn)]);
        } elseif ($sub === 'note') {
            $note = trim((string)($payload['catatan'] ?? ''));
            $stmtUpd = $conn->prepare("UPDATE favorit SET catatan = ? WHERE user_token = ? AND station_id = ?");
            $stmtUpd->bind_param('ssi', $note, $token, $sid);
            $stmtUpd->execute();
            $stmtUpd->close();
            cp_json_response(['ok' => true]);
        }
    }

    $stmt = $conn->prepare("
        SELECT s.station_id, s.location_name, s.address, s.province_name, s.regency_city_clean,
               s.provider_type, s.operator_brand, s.station_power_kW, s.station_power_tier,
               s.total_chargers, s.total_connectors, s.latitude, s.longitude,
               f.catatan, f.created_at AS fav_created_at
        FROM favorit f
        INNER JOIN stations s ON s.station_id = f.station_id
        WHERE f.user_token = ?
        ORDER BY f.created_at DESC
    ");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $res = $stmt->get_result();
    $items = [];
    while ($r = $res->fetch_assoc()) {
        $r['station_id'] = (int)$r['station_id'];
        $r['station_power_kW'] = (float)$r['station_power_kW'];
        $r['total_chargers'] = (int)$r['total_chargers'];
        $r['total_connectors'] = (int)$r['total_connectors'];
        $r['latitude'] = $r['latitude'] !== null ? (float)$r['latitude'] : null;
        $r['longitude'] = $r['longitude'] !== null ? (float)$r['longitude'] : null;
        $items[] = $r;
    }
    $stmt->close();
    cp_json_response(['ok' => true, 'favorites' => $items, 'total' => count($items)]);
}

cp_json_response(['ok' => false, 'error' => 'Aksi API tidak dikenal'], 400);
