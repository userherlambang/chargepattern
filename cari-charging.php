<?php
require_once __DIR__ . '/proses/pencarian.php';

$pageTitle = 'Cari Charging Station (SPKLU) — ChargePattern';
$activePage = 'cari';

$params = [
    'q' => trim((string)($_GET['q'] ?? '')),
    'province' => trim((string)($_GET['province'] ?? '')),
    'city' => trim((string)($_GET['city'] ?? '')),
    'power_tier' => trim((string)($_GET['power_tier'] ?? '')),
    'provider' => trim((string)($_GET['provider'] ?? '')),
    'location_group' => trim((string)($_GET['location_group'] ?? '')),
    'min_kw' => trim((string)($_GET['min_kw'] ?? '')),
    'sort' => trim((string)($_GET['sort'] ?? 'power_desc')),
];

$perPage = 18;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$filterOpts = cp_get_filter_options($conn);

// Jika provinsi dipilih, saring pilihan kota agar sesuai provinsi
$cityOptions = $filterOpts['cities'];
if ($params['province'] !== '') {
    $cityOptions = [];
    $stmtC = $conn->prepare("SELECT DISTINCT regency_city_clean FROM stations WHERE province_name = ? AND regency_city_clean <> '' ORDER BY regency_city_clean");
    $stmtC->bind_param('s', $params['province']);
    $stmtC->execute();
    $resC = $stmtC->get_result();
    while ($rc = $resC->fetch_assoc()) $cityOptions[] = $rc['regency_city_clean'];
    $stmtC->close();
}

$searchResult = cp_search_stations($conn, $params, $perPage, $offset);
$totalRows = $searchResult['total'];
$stations = $searchResult['rows'];
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$favIds = cp_fav_ids($conn);

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Pencarian Pengendara EV</span>
            <h1>Cari Charging Station (SPKLU)</h1>
            <p>Temukan lokasi SPKLU berdasarkan nama stasiun, alamat, provinsi/kota, kapasitas daya pengisian, dan penyedia layanan.</p>
        </div>
        <a href="<?= cp_e(cp_url('peta.php?' . http_build_query(array_filter($params)))) ?>" class="btn btn-outline">
            Tampilkan Hasil di Peta &rarr;
        </a>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-sidebar">
        <aside class="filter-panel">
            <h2 class="card-title" style="margin-bottom:14px;">Filter Pencarian</h2>
            <form method="get" action="<?= cp_e(cp_url('cari-charging.php')) ?>" id="searchFilterForm">
                <div class="form-group">
                    <label class="form-label" for="q">Kata Kunci (Nama / Alamat / Kota)</label>
                    <input type="text" id="q" name="q" class="form-control" value="<?= cp_e($params['q']) ?>" placeholder="cth: Rest Area, Sudirman, Voltron">
                </div>

                <div class="form-group">
                    <label class="form-label" for="province">Provinsi</label>
                    <select id="province" name="province" class="form-control">
                        <option value="">Semua Provinsi</option>
                        <?php foreach ($filterOpts['provinces'] as $prov): ?>
                        <option value="<?= cp_e($prov) ?>" <?= $params['province'] === $prov ? 'selected' : '' ?>><?= cp_e($prov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="city">Kabupaten / Kota</label>
                    <select id="city" name="city" class="form-control">
                        <option value="">Semua Kabupaten/Kota</option>
                        <?php foreach ($cityOptions as $city): ?>
                        <option value="<?= cp_e($city) ?>" <?= $params['city'] === $city ? 'selected' : '' ?>><?= cp_e($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="power_tier">Kategori Daya Pengisian</label>
                    <select id="power_tier" name="power_tier" class="form-control">
                        <option value="">Semua Kategori Daya</option>
                        <?php foreach ($filterOpts['power_tiers'] as $tier): ?>
                        <option value="<?= cp_e($tier) ?>" <?= $params['power_tier'] === $tier ? 'selected' : '' ?>><?= cp_e($tier) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="min_kw">Daya Minimum (kW)</label>
                    <select id="min_kw" name="min_kw" class="form-control">
                        <option value="">Bebas</option>
                        <option value="22" <?= $params['min_kw'] === '22' ? 'selected' : '' ?>>&ge; 22 kW</option>
                        <option value="50" <?= $params['min_kw'] === '50' ? 'selected' : '' ?>>&ge; 50 kW (Rapid)</option>
                        <option value="100" <?= $params['min_kw'] === '100' ? 'selected' : '' ?>>&ge; 100 kW (Ultra-Rapid)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="provider">Tipe Penyedia / Operator</label>
                    <select id="provider" name="provider" class="form-control">
                        <option value="">Semua Penyedia</option>
                        <?php foreach ($filterOpts['providers'] as $provType): ?>
                        <option value="<?= cp_e($provType) ?>" <?= $params['provider'] === $provType ? 'selected' : '' ?>><?= cp_e($provType) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="location_group">Kelompok Lokasi</label>
                    <select id="location_group" name="location_group" class="form-control">
                        <option value="">Semua Kelompok Lokasi</option>
                        <?php foreach ($filterOpts['location_groups'] as $lg): ?>
                        <option value="<?= cp_e($lg) ?>" <?= $params['location_group'] === $lg ? 'selected' : '' ?>><?= cp_e($lg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="sort">Urutkan Berdasarkan</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="power_desc" <?= $params['sort'] === 'power_desc' ? 'selected' : '' ?>>Daya Tertinggi (kW)</option>
                        <option value="connectors_desc" <?= $params['sort'] === 'connectors_desc' ? 'selected' : '' ?>>Konektor Terbanyak</option>
                        <option value="chargers_desc" <?= $params['sort'] === 'chargers_desc' ? 'selected' : '' ?>>Charger Terbanyak</option>
                        <option value="density_desc" <?= $params['sort'] === 'density_desc' ? 'selected' : '' ?>>Area Paling Padat (5 km)</option>
                        <option value="name_asc" <?= $params['sort'] === 'name_asc' ? 'selected' : '' ?>>Nama Stasiun (A-Z)</option>
                    </select>
                </div>

                <div style="display:flex;gap:8px;margin-top:16px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Terapkan Filter</button>
                    <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-outline">Reset</a>
                </div>
            </form>
        </aside>

        <div>
            <div class="alert alert-warn" style="margin-bottom:16px;">
                <span>&#9432;</span>
                <div>
                    <strong>Informasi Status &amp; Perangkat:</strong> Jumlah <em>charger</em> dan <em>konektor</em> ditampilkan terpisah sesuai data stasiun. Dataset tidak menyediakan status konektor kosong, digunakan, atau offline secara <em>real-time</em>.
                </div>
            </div>

            <div class="card-header" style="margin-bottom:14px;">
                <div>
                    <h2 class="card-title">Ditemukan <?= cp_format_num($totalRows) ?> SPKLU</h2>
                    <p class="card-subtitle">Menampilkan halaman <?= $page ?> dari <?= $totalPages ?></p>
                </div>
            </div>

            <?php if (empty($stations)): ?>
            <div class="card" style="text-align:center;padding:42px 24px;">
                <h3 style="margin:0 0 8px;">Tidak ada SPKLU yang sesuai filter</h3>
                <p style="color:var(--text-muted);margin:0 0 18px;">Coba perluas wilayah provinsi/kota atau ubah kata kunci pencarian Anda.</p>
                <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-primary">Reset Semua Filter</a>
            </div>
            <?php else: ?>
            <div class="station-list">
                <?php foreach ($stations as $st):
                    $sid = (int)$st['station_id'];
                    $isFav = isset($favIds[$sid]);
                ?>
                <article class="station-card">
                    <div>
                        <div class="station-card-top">
                            <h3 class="station-name">
                                <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . $sid)) ?>"><?= cp_e($st['location_name']) ?></a>
                            </h3>
                            <span class="badge <?= cp_power_badge_class($st['station_power_tier']) ?>"><?= cp_format_num($st['station_power_kW'], 0) ?> kW</span>
                        </div>
                        <p class="station-address">
                            <?= cp_e($st['address'] !== '' ? $st['address'] : 'Alamat tidak tercantum') ?><br>
                            <strong><?= cp_e($st['regency_city_clean']) ?>, <?= cp_e($st['province_name']) ?></strong>
                        </p>
                        <div class="station-meta-row">
                            <span class="badge badge-neutral"><?= cp_e(cp_operator_short($st)) ?></span>
                            <span class="badge badge-neutral"><?= cp_e($st['location_group']) ?></span>
                            <span class="badge badge-neutral"><?= cp_e($st['station_power_tier']) ?></span>
                        </div>
                    </div>

                    <div class="station-specs">
                        <div class="spec-item">
                            <small>Daya Stasiun</small>
                            <strong><?= cp_format_num($st['station_power_kW'], 0) ?> kW</strong>
                        </div>
                        <div class="spec-item">
                            <small>Jml Charger</small>
                            <strong><?= (int)$st['total_chargers'] ?></strong>
                        </div>
                        <div class="spec-item">
                            <small>Jml Konektor</small>
                            <strong><?= (int)$st['total_connectors'] ?></strong>
                        </div>
                    </div>

                    <div class="station-card-actions">
                        <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . $sid)) ?>" class="btn btn-sm btn-dark">Detail Stasiun</a>
                        <a href="<?= cp_e(cp_maps_url($st['latitude'], $st['longitude'], $st['location_name'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Petunjuk Arah</a>
                        <button type="button" class="btn btn-sm btn-fav js-fav-toggle <?= $isFav ? 'is-fav' : '' ?>" data-station-id="<?= $sid ?>">
                            &#9733; <span class="fav-label"><?= $isFav ? 'Tersimpan di Favorit' : 'Simpan Favorit' ?></span>
                        </button>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1):
                $baseQuery = array_filter($params, static fn($v) => $v !== '');
                $startPage = max(1, $page - 3);
                $endPage = min($totalPages, $page + 3);
            ?>
            <nav class="pagination" aria-label="Navigasi halaman">
                <?php if ($page > 1): ?>
                <a class="page-btn" href="?<?= cp_e(http_build_query(array_merge($baseQuery, ['page' => $page - 1]))) ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>

                <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                <a class="page-btn <?= $p === $page ? 'active' : '' ?>" href="?<?= cp_e(http_build_query(array_merge($baseQuery, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                <a class="page-btn" href="?<?= cp_e(http_build_query(array_merge($baseQuery, ['page' => $page + 1]))) ?>">Berikutnya &raquo;</a>
                <?php endif; ?>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const provEl = document.getElementById('province');
  const cityEl = document.getElementById('city');
  if (provEl && cityEl) {
    provEl.addEventListener('change', function () {
      const prov = provEl.value;
      fetch('<?= cp_e(cp_url('proses/pencarian.php?format=cities&province=')) ?>' + encodeURIComponent(prov))
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.cities) return;
          cityEl.innerHTML = '<option value="">Semua Kabupaten/Kota</option>';
          res.cities.forEach(function (c) {
            const opt = document.createElement('option');
            opt.value = c;
            opt.textContent = c;
            cityEl.appendChild(opt);
          });
        });
    });
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
