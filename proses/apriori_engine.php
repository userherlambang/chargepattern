<?php
/**
 * Engine Algoritma Apriori untuk Dataset SPKLU ChargePattern
 * Mengolah data stasiun dari MySQL menjadi Frequent Itemsets dan Association Rules.
 */

function cp_map_region($provinceName) {
    $p = strtolower(trim((string)$provinceName));
    $jawa = [
        'dki jakarta', 'jawa barat', 'banten', 'jawa tengah',
        'daerah istimewa yogyakarta', 'di yogyakarta', 'jawa timur'
    ];
    if (in_array($p, $jawa, true)) {
        return 'Wilayah: Jawa';
    }
    $sumatera = [
        'aceh', 'sumatera utara', 'sumatera barat', 'riau', 'kepulauan riau',
        'jambi', 'sumatera selatan', 'bengkulu', 'lampung', 'kepulauan bangka belitung'
    ];
    if (in_array($p, $sumatera, true)) {
        return 'Wilayah: Sumatera';
    }
    $baliNusra = ['bali', 'nusa tenggara barat', 'nusa tenggara timur'];
    if (in_array($p, $baliNusra, true)) {
        return 'Wilayah: Bali & Nusra';
    }
    $kalimantan = [
        'kalimantan barat', 'kalimantan tengah', 'kalimantan selatan',
        'kalimantan timur', 'kalimantan utara'
    ];
    if (in_array($p, $kalimantan, true)) {
        return 'Wilayah: Kalimantan';
    }
    $sulawesi = [
        'sulawesi utara', 'sulawesi tengah', 'sulawesi selatan',
        'sulawesi tenggara', 'gorontalo', 'sulawesi barat'
    ];
    if (in_array($p, $sulawesi, true)) {
        return 'Wilayah: Sulawesi';
    }
    return 'Wilayah: Maluku & Papua';
}

function cp_build_station_transaction(array $row) {
    $items = [];

    // 1. Power Tier
    $tier = trim((string)($row['station_power_tier'] ?? ''));
    if ($tier !== '') {
        $items[] = 'Daya: ' . $tier;
    }

    // 2. Provider Type
    $provider = trim((string)($row['provider_type'] ?? ''));
    if ($provider !== '') {
        $items[] = 'Penyedia: ' . $provider;
    }

    // 3. Location Group
    $locGroup = trim((string)($row['location_group'] ?? ''));
    if ($locGroup !== '' && strtolower($locGroup) !== 'other / unclassified') {
        $items[] = 'Lokasi: ' . $locGroup;
    } elseif ($locGroup !== '') {
        $items[] = 'Lokasi: Lainnya/Unclassified';
    }

    // 4. Admin Level (Kota vs Kabupaten)
    $admin = trim((string)($row['admin_level'] ?? ''));
    if ($admin !== '') {
        $items[] = 'Admin: ' . $admin;
    }

    // 5. Skala Charger (total_chargers)
    $chargers = (int)($row['total_chargers'] ?? 0);
    if ($chargers <= 1) {
        $items[] = 'Charger: Tunggal (1)';
    } elseif ($chargers <= 4) {
        $items[] = 'Charger: Sedang (2-4)';
    } else {
        $items[] = 'Charger: Banyak (>=5)';
    }

    // 6. Skala Konektor (total_connectors)
    $connectors = (int)($row['total_connectors'] ?? 0);
    if ($connectors <= 2) {
        $items[] = 'Konektor: 1-2';
    } elseif ($connectors <= 5) {
        $items[] = 'Konektor: 3-5';
    } else {
        $items[] = 'Konektor: >=6';
    }

    // 7. Kepadatan Sekitar 5km
    $within5 = (int)($row['stations_within_5km'] ?? 0);
    if ($within5 === 0) {
        $items[] = 'Kepadatan 5km: Terisolasi (0)';
    } elseif ($within5 <= 5) {
        $items[] = 'Kepadatan 5km: Rendah (1-5)';
    } elseif ($within5 <= 20) {
        $items[] = 'Kepadatan 5km: Sedang (6-20)';
    } else {
        $items[] = 'Kepadatan 5km: Tinggi (>20)';
    }

    // 8. Wilayah Pulau
    $items[] = cp_map_region($row['province_name'] ?? '');

    $items = array_values(array_unique($items));
    sort($items, SORT_STRING);
    return $items;
}

/**
 * Menjalankan Apriori dan menyimpan hasil ke tabel MySQL + ekspor CSV opsional.
 */
function cp_run_apriori(mysqli $conn, float $minSupport = 0.08, float $minConfidence = 0.50, float $minLift = 1.05, int $maxLen = 4, bool $exportCsv = true): array {
    $res = $conn->query("
        SELECT station_id, provider_type, location_group, province_name, admin_level,
               station_power_tier, total_chargers, total_connectors, stations_within_5km
        FROM stations
    ");
    if (!$res) {
        return ['ok' => false, 'error' => $conn->error];
    }

    $transactions = [];
    $itemCounts = [];
    while ($row = $res->fetch_assoc()) {
        $tx = cp_build_station_transaction($row);
        $transactions[] = array_flip($tx);
        foreach ($tx as $item) {
            $itemCounts[$item] = ($itemCounts[$item] ?? 0) + 1;
        }
    }
    $res->free();

    $totalTx = count($transactions);
    if ($totalTx === 0) {
        return ['ok' => false, 'error' => 'Tabel stations kosong.'];
    }

    $minCount = (int)ceil($minSupport * $totalTx);

    // L1: Frequent 1-itemsets
    $frequentByKey = []; // key ("itemA||itemB") => ['items' => [...], 'count' => int, 'support' => float]
    $levelSets = [];     // list of sorted item arrays at current k

    ksort($itemCounts, SORT_STRING);
    foreach ($itemCounts as $item => $cnt) {
        if ($cnt >= $minCount) {
            $arr = [$item];
            $key = $item;
            $frequentByKey[$key] = [
                'items' => $arr,
                'count' => $cnt,
                'support' => $cnt / $totalTx,
            ];
            $levelSets[] = $arr;
        }
    }

    // Iterative Apriori k = 2..maxLen
    for ($k = 2; $k <= $maxLen && count($levelSets) >= 2; $k++) {
        $prevLookup = [];
        foreach ($levelSets as $s) {
            $prevLookup[implode('||', $s)] = true;
        }

        // Candidate generation (join L_{k-1} with itself where first k-2 items match)
        $candidates = [];
        $nPrev = count($levelSets);
        for ($i = 0; $i < $nPrev; $i++) {
            for ($j = $i + 1; $j < $nPrev; $j++) {
                $a = $levelSets[$i];
                $b = $levelSets[$j];
                $samePrefix = true;
                for ($p = 0; $p < $k - 2; $p++) {
                    if ($a[$p] !== $b[$p]) {
                        $samePrefix = false;
                        break;
                    }
                }
                if (!$samePrefix) {
                    continue;
                }
                $cand = $a;
                $cand[] = $b[$k - 2];
                sort($cand, SORT_STRING);

                // Downward closure pruning: all (k-1) subsets must be in L_{k-1}
                $allSubsetsFrequent = true;
                for ($skip = 0; $skip < $k; $skip++) {
                    $sub = [];
                    for ($idx = 0; $idx < $k; $idx++) {
                        if ($idx !== $skip) {
                            $sub[] = $cand[$idx];
                        }
                    }
                    if (!isset($prevLookup[implode('||', $sub)])) {
                        $allSubsetsFrequent = false;
                        break;
                    }
                }
                if ($allSubsetsFrequent) {
                    $candidates[implode('||', $cand)] = $cand;
                }
            }
        }

        if (empty($candidates)) {
            break;
        }

        // Count candidate support across transactions
        $candCounts = array_fill_keys(array_keys($candidates), 0);
        foreach ($transactions as $txSet) {
            foreach ($candidates as $cKey => $cItems) {
                $hasAll = true;
                foreach ($cItems as $it) {
                    if (!isset($txSet[$it])) {
                        $hasAll = false;
                        break;
                    }
                }
                if ($hasAll) {
                    $candCounts[$cKey]++;
                }
            }
        }

        $nextLevel = [];
        foreach ($candCounts as $cKey => $cnt) {
            if ($cnt >= $minCount) {
                $frequentByKey[$cKey] = [
                    'items' => $candidates[$cKey],
                    'count' => $cnt,
                    'support' => $cnt / $totalTx,
                ];
                $nextLevel[] = $candidates[$cKey];
            }
        }
        $levelSets = $nextLevel;
    }

    // Generate Association Rules from frequent itemsets of size >= 2
    $rules = [];
    foreach ($frequentByKey as $key => $entry) {
        $items = $entry['items'];
        $m = count($items);
        if ($m < 2) {
            continue;
        }
        $itemSupport = $entry['support'];
        $maxMask = (1 << $m) - 1;

        for ($mask = 1; $mask < $maxMask; $mask++) {
            $ant = [];
            $con = [];
            for ($bit = 0; $bit < $m; $bit++) {
                if ($mask & (1 << $bit)) {
                    $ant[] = $items[$bit];
                } else {
                    $con[] = $items[$bit];
                }
            }
            $antKey = implode('||', $ant);
            $conKey = implode('||', $con);
            if (!isset($frequentByKey[$antKey]) || !isset($frequentByKey[$conKey])) {
                continue;
            }
            $antSup = $frequentByKey[$antKey]['support'];
            $conSup = $frequentByKey[$conKey]['support'];
            if ($antSup <= 0 || $conSup <= 0) {
                continue;
            }

            $conf = $itemSupport / $antSup;
            $lift = $conf / $conSup;
            if ($conf + 1e-9 >= $minConfidence && $lift + 1e-9 >= $minLift) {
                $leverage = $itemSupport - ($antSup * $conSup);
                $conviction = ($conf >= 0.99999) ? 999.0 : ((1.0 - $conSup) / (1.0 - $conf));
                $rules[] = [
                    'antecedents' => implode(' + ', $ant),
                    'consequents' => implode(' + ', $con),
                    'antecedent_support' => $antSup,
                    'consequent_support' => $conSup,
                    'support' => $itemSupport,
                    'confidence' => $conf,
                    'lift' => $lift,
                    'leverage' => $leverage,
                    'conviction' => $conviction,
                ];
            }
        }
    }

    // Sort rules by lift DESC, confidence DESC, support DESC
    usort($rules, function ($a, $b) {
        if (abs($b['lift'] - $a['lift']) > 1e-6) {
            return $b['lift'] <=> $a['lift'];
        }
        if (abs($b['confidence'] - $a['confidence']) > 1e-6) {
            return $b['confidence'] <=> $a['confidence'];
        }
        return $b['support'] <=> $a['support'];
    });

    // Store into MySQL (batched multi-row inserts for fast shared-hosting performance)
    $conn->begin_transaction();
    try {
        $conn->query("DELETE FROM apriori_frequent_itemsets");
        $conn->query("DELETE FROM apriori_rules");

        $escStr = static fn(string $v): string => "'" . $conn->real_escape_string($v) . "'";

        $itemBatch = [];
        $itemPrefix = "INSERT INTO apriori_frequent_itemsets (itemset, items_json, item_count, support_count, support) VALUES ";
        foreach ($frequentByKey as $entry) {
            $label = implode(' + ', $entry['items']);
            $json = json_encode($entry['items'], JSON_UNESCAPED_UNICODE) ?: '[]';
            $len = count($entry['items']);
            $cnt = (int)$entry['count'];
            $sup = number_format((float)$entry['support'], 5, '.', '');
            $itemBatch[] = '(' . $escStr($label) . ',' . $escStr($json) . ',' . $len . ',' . $cnt . ',' . $sup . ')';
            if (count($itemBatch) >= 100) {
                if (!$conn->query($itemPrefix . implode(',', $itemBatch))) {
                    throw new RuntimeException('Batch insert itemsets gagal: ' . $conn->error);
                }
                $itemBatch = [];
            }
        }
        if (!empty($itemBatch)) {
            if (!$conn->query($itemPrefix . implode(',', $itemBatch))) {
                throw new RuntimeException('Batch insert itemsets gagal: ' . $conn->error);
            }
        }

        $ruleBatch = [];
        $rulePrefix = "INSERT INTO apriori_rules (antecedents, consequents, antecedent_support, consequent_support, support, confidence, lift, leverage, conviction) VALUES ";
        foreach ($rules as $r) {
            $ruleBatch[] = '(' . implode(',', [
                $escStr($r['antecedents']),
                $escStr($r['consequents']),
                number_format((float)$r['antecedent_support'], 5, '.', ''),
                number_format((float)$r['consequent_support'], 5, '.', ''),
                number_format((float)$r['support'], 5, '.', ''),
                number_format((float)$r['confidence'], 5, '.', ''),
                number_format((float)$r['lift'], 5, '.', ''),
                number_format((float)$r['leverage'], 5, '.', ''),
                number_format((float)$r['conviction'], 5, '.', ''),
            ]) . ')';
            if (count($ruleBatch) >= 100) {
                if (!$conn->query($rulePrefix . implode(',', $ruleBatch))) {
                    throw new RuntimeException('Batch insert rules gagal: ' . $conn->error);
                }
                $ruleBatch = [];
            }
        }
        if (!empty($ruleBatch)) {
            if (!$conn->query($rulePrefix . implode(',', $ruleBatch))) {
                throw new RuntimeException('Batch insert rules gagal: ' . $conn->error);
            }
        }

        $stmtMeta = $conn->prepare("
            REPLACE INTO apriori_meta (id, total_transactions, min_support, min_confidence, min_lift, generated_at)
            VALUES (1, ?, ?, ?, ?, NOW())
        ");
        $stmtMeta->bind_param('iddd', $totalTx, $minSupport, $minConfidence, $minLift);
        $stmtMeta->execute();
        $stmtMeta->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'error' => $e->getMessage()];
    }

    // Export CSV snapshots for transparency / Colab parity
    if ($exportCsv) {
        $dbDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
        if (is_dir($dbDir) && is_writable($dbDir)) {
            $fp1 = @fopen($dbDir . DIRECTORY_SEPARATOR . 'apriori_frequent_itemsets.csv', 'w');
            if ($fp1) {
                fputcsv($fp1, ['itemset', 'item_count', 'support_count', 'support']);
                foreach ($frequentByKey as $entry) {
                    fputcsv($fp1, [
                        implode(' + ', $entry['items']),
                        count($entry['items']),
                        $entry['count'],
                        round($entry['support'], 5),
                    ]);
                }
                fclose($fp1);
            }
            $fp2 = @fopen($dbDir . DIRECTORY_SEPARATOR . 'apriori_association_rules.csv', 'w');
            if ($fp2) {
                fputcsv($fp2, ['antecedents', 'consequents', 'antecedent_support', 'consequent_support', 'support', 'confidence', 'lift', 'leverage', 'conviction']);
                foreach ($rules as $r) {
                    fputcsv($fp2, [
                        $r['antecedents'],
                        $r['consequents'],
                        round($r['antecedent_support'], 5),
                        round($r['consequent_support'], 5),
                        round($r['support'], 5),
                        round($r['confidence'], 5),
                        round($r['lift'], 5),
                        round($r['leverage'], 5),
                        round($r['conviction'], 5),
                    ]);
                }
                fclose($fp2);
            }
        }
    }

    return [
        'ok' => true,
        'total_transactions' => $totalTx,
        'frequent_itemsets_count' => count($frequentByKey),
        'rules_count' => count($rules),
    ];
}
