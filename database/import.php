<?php
/**
 * Importer Dataset spklu_stations.csv & Pembangun Tabel ChargePattern
 * Dapat dipanggil otomatis oleh config/koneksi.php saat database masih kosong,
 * atau dijalankan langsung melalui browser untuk impor ulang / rebuild Apriori.
 */

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'proses' . DIRECTORY_SEPARATOR . 'apriori_engine.php';

function cp_ensure_tables(mysqli $conn): void {
    $sqlFile = __DIR__ . DIRECTORY_SEPARATOR . 'chargepattern.sql';
    if (!file_exists($sqlFile)) {
        return;
    }
    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        return;
    }
    // Hapus komentar baris SQL lalu jalankan statement CREATE TABLE IF NOT EXISTS satu per satu
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if ($stmt === '' || stripos($stmt, 'CREATE DATABASE') === 0 || stripos($stmt, 'USE ') === 0) {
            continue;
        }
        $conn->query($stmt);
    }
}

function cp_import_stations_csv(mysqli $conn, string $csvPath): array {
    if (!file_exists($csvPath)) {
        return ['ok' => false, 'error' => 'File spklu_stations.csv tidak ditemukan di: ' . $csvPath];
    }

    @set_time_limit(300);
    $fp = fopen($csvPath, 'r');
    if (!$fp) {
        return ['ok' => false, 'error' => 'Gagal membuka file CSV.'];
    }

    $header = fgetcsv($fp);
    if (!$header) {
        fclose($fp);
        return ['ok' => false, 'error' => 'Header CSV kosong atau tidak valid.'];
    }
    // Bersihkan UTF-8 BOM jika ada
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
    $colIndex = array_flip($header);

    $getVal = static function (array $row, string $col, $default = '') use ($colIndex) {
        if (!isset($colIndex[$col])) {
            return $default;
        }
        $idx = $colIndex[$col];
        return isset($row[$idx]) ? trim((string)$row[$idx]) : $default;
    };

    $conn->begin_transaction();
    try {
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $conn->query("DELETE FROM stations");
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        $escStr = static fn(string $v): string => "'" . $conn->real_escape_string($v) . "'";
        $escNullInt = static fn($v): string => ($v === null ? 'NULL' : (string)(int)$v);
        $escNullFloat = static fn($v): string => ($v === null ? 'NULL' : number_format((float)$v, 7, '.', ''));

        $insertPrefix = "INSERT INTO stations (
            station_id, location_name, address, provider_type, operator_brand,
            location_type, location_group, province_name, bps_province_code,
            regency_city_raw, regency_city_clean, admin_level, bps_regency_code,
            latitude, longitude, station_power_kW, station_power_tier, type_charge_source,
            n_chargerboxes, total_chargers, total_connectors, max_box_power_kW, box_types,
            status_active, colocation_cluster_id, colocation_cluster_size, quality_flags,
            merged_from_station_ids, n_merged, nearest_road_km, nearest_road_station_id,
            nearest_road_station_name, stations_within_1km, stations_within_1km_names,
            stations_within_1km_ids, stations_within_3km, stations_within_3km_names,
            stations_within_3km_ids, stations_within_5km, stations_within_5km_names,
            stations_within_5km_ids, local_density_1km, local_density_3km, local_density_5km
        ) VALUES ";

        $batch = [];
        $imported = 0;
        while (($row = fgetcsv($fp)) !== false) {
            if (count($row) < 10) {
                continue;
            }
            $stationId = (int)$getVal($row, 'station_id', 0);
            if ($stationId <= 0) {
                continue;
            }

            $latRaw = $getVal($row, 'latitude');
            $lngRaw = $getVal($row, 'longitude');
            $latitude = ($latRaw === '') ? null : (float)$latRaw;
            $longitude = ($lngRaw === '') ? null : (float)$lngRaw;

            $clusterIdRaw = $getVal($row, 'colocation_cluster_id');
            $clusterId = ($clusterIdRaw === '') ? null : (int)$clusterIdRaw;
            $nearestIdRaw = $getVal($row, 'nearest_road_station_id');
            $nearestId = ($nearestIdRaw === '') ? null : (int)$nearestIdRaw;

            $vals = [
                (string)$stationId,
                $escStr($getVal($row, 'location_name')),
                $escStr($getVal($row, 'address')),
                $escStr($getVal($row, 'provider_type')),
                $escStr($getVal($row, 'operator_brand')),
                $escStr($getVal($row, 'location_type')),
                $escStr($getVal($row, 'location_group')),
                $escStr($getVal($row, 'province_name')),
                $escStr($getVal($row, 'bps_province_code')),
                $escStr($getVal($row, 'regency_city_raw')),
                $escStr($getVal($row, 'regency_city_clean')),
                $escStr($getVal($row, 'admin_level')),
                $escStr($getVal($row, 'bps_regency_code')),
                $escNullFloat($latitude),
                $escNullFloat($longitude),
                number_format((float)$getVal($row, 'station_power_kW', 0), 2, '.', ''),
                $escStr($getVal($row, 'station_power_tier')),
                $escStr($getVal($row, 'type_charge_source')),
                (string)(int)$getVal($row, 'n_chargerboxes', 0),
                (string)(int)$getVal($row, 'total_chargers', 0),
                (string)(int)$getVal($row, 'total_connectors', 0),
                number_format((float)$getVal($row, 'max_box_power_kW', 0), 2, '.', ''),
                $escStr($getVal($row, 'box_types')),
                (string)(int)$getVal($row, 'status_active', 1),
                $escNullInt($clusterId),
                (string)(int)$getVal($row, 'colocation_cluster_size', 1),
                $escStr($getVal($row, 'quality_flags')),
                $escStr($getVal($row, 'merged_from_station_ids')),
                (string)(int)$getVal($row, 'n_merged', 1),
                number_format((float)$getVal($row, 'nearest_road_km', 0), 2, '.', ''),
                $escNullInt($nearestId),
                $escStr($getVal($row, 'nearest_road_station_name')),
                (string)(int)$getVal($row, 'stations_within_1km', 0),
                $escStr($getVal($row, 'stations_within_1km_names')),
                $escStr($getVal($row, 'stations_within_1km_ids')),
                (string)(int)$getVal($row, 'stations_within_3km', 0),
                $escStr($getVal($row, 'stations_within_3km_names')),
                $escStr($getVal($row, 'stations_within_3km_ids')),
                (string)(int)$getVal($row, 'stations_within_5km', 0),
                $escStr($getVal($row, 'stations_within_5km_names')),
                $escStr($getVal($row, 'stations_within_5km_ids')),
                number_format((float)$getVal($row, 'local_density_1km', 0), 2, '.', ''),
                number_format((float)$getVal($row, 'local_density_3km', 0), 2, '.', ''),
                number_format((float)$getVal($row, 'local_density_5km', 0), 2, '.', ''),
            ];
            $batch[] = '(' . implode(',', $vals) . ')';
            $imported++;

            if (count($batch) >= 100) {
                if (!$conn->query($insertPrefix . implode(',', $batch))) {
                    throw new RuntimeException('Batch insert stations gagal: ' . $conn->error);
                }
                $batch = [];
            }
        }

        if (!empty($batch)) {
            if (!$conn->query($insertPrefix . implode(',', $batch))) {
                throw new RuntimeException('Batch insert stations terakhir gagal: ' . $conn->error);
            }
        }

        $conn->commit();
        fclose($fp);

        return ['ok' => true, 'imported' => $imported];
    } catch (Throwable $e) {
        $conn->rollback();
        fclose($fp);
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

function cp_bootstrap_database(mysqli $conn, bool $forceRebuild = false): array {
    cp_ensure_tables($conn);

    $res = $conn->query("SELECT COUNT(*) AS cnt FROM stations");
    $countStations = $res ? (int)$res->fetch_assoc()['cnt'] : 0;

    $importRes = ['ok' => true, 'imported' => $countStations, 'skipped' => true];
    if ($forceRebuild || $countStations === 0) {
        $csvPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'spklu_stations.csv';
        $importRes = cp_import_stations_csv($conn, $csvPath);
        if (!$importRes['ok']) {
            return $importRes;
        }
    }

    $resRules = $conn->query("SELECT COUNT(*) AS cnt FROM apriori_rules");
    $countRules = $resRules ? (int)$resRules->fetch_assoc()['cnt'] : 0;
    $aprioriRes = ['ok' => true, 'skipped' => true];

    if ($forceRebuild || $countRules === 0) {
        $aprioriRes = cp_run_apriori($conn, 0.08, 0.50, 1.05, 4, true);
    }

    return [
        'ok' => true,
        'import' => $importRes,
        'apriori' => $aprioriRes,
    ];
}

// Jika file ini diakses langsung via browser (database/import.php)
$isDirectImport = (PHP_SAPI !== 'cli') && (
    (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '') === __FILE__
    || str_replace('\\', '/', (string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === str_replace('\\', '/', __FILE__)
);
if ($isDirectImport) {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'koneksi.php';
    $force = isset($_GET['rebuild']) && $_GET['rebuild'] === '1';
    $result = cp_bootstrap_database($conn, $force);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
