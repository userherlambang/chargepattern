<?php
require_once __DIR__ . '/config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$station = null;

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM stations WHERE station_id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $station = $res->fetch_assoc();
    $stmt->close();
}

if (!$station) {
    $pageTitle = 'Stasiun Tidak Ditemukan — ChargePattern';
    $activePage = 'cari';
    include __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="card" style="text-align:center;padding:48px 24px;">
                <h1>Data SPKLU Tidak Ditemukan</h1>
                <p style="color:var(--text-muted);margin-bottom:20px;">Stasiun dengan ID tersebut tidak tersedia di database.</p>
                <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-primary">Kembali ke Pencarian SPKLU</a>
            </div>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $station['location_name'] . ' — Detail SPKLU ChargePattern';
$activePage = 'cari';
$useLeaflet = true;

$favIds = cp_fav_ids($conn);
$isFav = isset($favIds[(int)$station['station_id']]);

// Parse nearby station lists (pipe-separated names & ids)
function cp_parse_nearby(?string $namesStr, ?string $idsStr, int $limit = 15): array {
    if (!$namesStr || !$idsStr) return [];
    $names = explode('|', $namesStr);
    $ids = explode('|', $idsStr);
    $out = [];
    $cnt = min(count($names), count($ids), $limit);
    for ($i = 0; $i < $cnt; $i++) {
        $nid = (int)trim($ids[$i]);
        $nname = trim($names[$i]);
        if ($nid > 0 && $nname !== '') {
            $out[] = ['id' => $nid, 'name' => $nname];
        }
    }
    return $out;
}

$nearby1 = cp_parse_nearby($station['stations_within_1km_names'], $station['stations_within_1km_ids'], 12);
$nearby3 = cp_parse_nearby($station['stations_within_3km_names'], $station['stations_within_3km_ids'], 18);

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Detail Stasiun SPKLU #<?= (int)$station['station_id'] ?></span>
            <h1><?= cp_e($station['location_name']) ?></h1>
            <p><?= cp_e($station['address'] !== '' ? $station['address'] : 'Alamat tidak tercantum') ?> &bull; <?= cp_e($station['regency_city_clean']) ?>, <?= cp_e($station['province_name']) ?></p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            <button type="button" class="btn btn-fav js-fav-toggle <?= $isFav ? 'is-fav' : '' ?>" data-station-id="<?= (int)$station['station_id'] ?>">
                &#9733; <span class="fav-label"><?= $isFav ? 'Tersimpan di Favorit' : 'Simpan Favorit' ?></span>
            </button>
            <a href="<?= cp_e(cp_maps_url($station['latitude'], $station['longitude'], $station['location_name'])) ?>" target="_blank" rel="noopener" class="btn btn-primary">
                Petunjuk Arah (Google Maps) &rarr;
            </a>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="alert alert-warn" style="margin-bottom:20px;">
            <span>&#9432;</span>
            <div>
                <strong>Status Operasional vs Ketersediaan Real-Time:</strong> Kolom <code>status_active</code> pada dataset menunjukkan status aktif stasiun tercatat (<strong><?= (int)$station['status_active'] === 1 ? 'Aktif di Dataset' : 'Tidak Aktif' ?></strong>). Dataset tidak menyediakan status konektor kosong, sedang digunakan, atau offline secara <em>real-time</em> karena informasi tersebut memerlukan integrasi API operator / perangkat OCPP.
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Kapasitas Daya Stasiun</div>
                <div class="kpi-value"><?= cp_format_num($station['station_power_kW'], 0) ?> <span style="font-size:16px;">kW</span></div>
                <div class="kpi-sub">Tier: <strong><?= cp_e($station['station_power_tier']) ?></strong></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Jumlah Charger</div>
                <div class="kpi-value"><?= (int)$station['total_chargers'] ?> <span style="font-size:16px;">unit</span></div>
                <div class="kpi-sub">Charger box (<code>n_chargerboxes</code>): <?= (int)$station['n_chargerboxes'] ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Jumlah Konektor</div>
                <div class="kpi-value"><?= (int)$station['total_connectors'] ?> <span style="font-size:16px;">port</span></div>
                <div class="kpi-sub">Ditampilkan terpisah sesuai kolom <code>total_connectors</code></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">SPKLU Sekitar (5 km)</div>
                <div class="kpi-value"><?= (int)$station['stations_within_5km'] ?> <span style="font-size:16px;">lokasi</span></div>
                <div class="kpi-sub">Dalam 1 km: <?= (int)$station['stations_within_1km'] ?> | 3 km: <?= (int)$station['stations_within_3km'] ?></div>
            </div>
        </div>

        <div class="grid-2" style="margin-top:20px;">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Informasi Lengkap Stasiun</h2>
                    <span class="badge <?= (int)$station['status_active'] === 1 ? 'badge-success' : 'badge-warn' ?>">
                        <?= (int)$station['status_active'] === 1 ? 'Tercatat Aktif (Dataset)' : 'Non-aktif (Dataset)' ?>
                    </span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <th style="width:40%;">Nama Stasiun</th>
                                <td><strong><?= cp_e($station['location_name']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Alamat</th>
                                <td><?= cp_e($station['address'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th>Provinsi &amp; Kota/Kab</th>
                                <td><?= cp_e($station['regency_city_clean']) ?> (<?= cp_e($station['admin_level']) ?>), <?= cp_e($station['province_name']) ?></td>
                            </tr>
                            <tr>
                                <th>Tipe Penyedia</th>
                                <td><?= cp_e($station['provider_type'] ?: '-') ?></td>
                            </tr>
                            <tr>
                                <th>Merek Operator</th>
                                <td><?= cp_e($station['operator_brand'] ?: 'Mengikuti jaringan penyedia utama') ?></td>
                            </tr>
                            <tr>
                                <th>Tipe &amp; Kelompok Lokasi</th>
                                <td><?= cp_e($station['location_type']) ?> &mdash; <strong><?= cp_e($station['location_group']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Koordinat (Lat, Lng)</th>
                                <td class="mono"><?= cp_e($station['latitude']) ?>, <?= cp_e($station['longitude']) ?></td>
                            </tr>
                            <tr>
                                <th>Daya Maks. Box &amp; Tipe</th>
                                <td><?= cp_format_num($station['max_box_power_kW'], 0) ?> kW (Sumber: <code><?= cp_e($station['type_charge_source']) ?></code>, Box: <code><?= cp_e($station['box_types']) ?></code>)</td>
                            </tr>
                            <tr>
                                <th>Jarak ke SPKLU Terdekat</th>
                                <td>
                                    <strong class="mono"><?= cp_format_num($station['nearest_road_km'], 2) ?> km</strong>
                                    <?php if (!empty($station['nearest_road_station_id'])): ?>
                                    ke <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . (int)$station['nearest_road_station_id'])) ?>" style="color:var(--primary-dark);font-weight:600;text-decoration:underline;"><?= cp_e($station['nearest_road_station_name']) ?></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Kepadatan Lokal (Density)</th>
                                <td class="mono">1km: <?= $station['local_density_1km'] ?> | 3km: <?= $station['local_density_3km'] ?> | 5km: <?= $station['local_density_5km'] ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Lokasi pada Peta</h2>
                        <p class="card-subtitle">Lingkaran radius 1 km dan 3 km di sekitar stasiun</p>
                    </div>
                </div>
                <div id="detailStationMap" style="height:360px;border-radius:12px;border:1px solid var(--border);"></div>

                <div style="margin-top:16px;">
                    <h3 style="font-size:15px;margin:0 0 8px;">SPKLU Terdekat dalam Radius 1 km (<?= (int)$station['stations_within_1km'] ?>)</h3>
                    <?php if (empty($nearby1)): ?>
                    <p style="font-size:13px;color:var(--text-light);margin:0 0 12px;">Tidak ada SPKLU lain dalam radius 1 km.</p>
                    <?php else: ?>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;">
                        <?php foreach ($nearby1 as $nb): ?>
                        <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . $nb['id'])) ?>" class="badge badge-neutral" style="border:1px solid var(--border);">
                            <?= cp_e($nb['name']) ?> &rarr;
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($nearby3)): ?>
                    <h3 style="font-size:15px;margin:0 0 8px;">SPKLU dalam Radius 3 km (<?= (int)$station['stations_within_3km'] ?>)</h3>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        <?php foreach ($nearby3 as $nb): ?>
                        <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . $nb['id'])) ?>" class="badge badge-neutral" style="border:1px solid var(--border);">
                            <?= cp_e($nb['name']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const lat = <?= json_encode((float)$station['latitude']) ?>;
  const lng = <?= json_encode((float)$station['longitude']) ?>;
  if (typeof L !== 'undefined' && lat && lng) {
    const map = L.map('detailStationMap').setView([lat, lng], 14);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(map);

    L.circle([lat, lng], { radius: 1000, color: '#059669', fillColor: '#10b981', fillOpacity: 0.12, weight: 1.5 }).addTo(map);
    L.circle([lat, lng], { radius: 3000, color: '#0ea5e9', fillOpacity: 0.03, weight: 1, dashArray: '4 4' }).addTo(map);

    const popupTitle = <?= json_encode($station['location_name'] . ' — ' . cp_format_num($station['station_power_kW'], 0) . ' kW', JSON_UNESCAPED_UNICODE) ?>;
    L.marker([lat, lng]).addTo(map)
      .bindPopup('<strong>' + popupTitle.replace(/</g, '&lt;') + '</strong>')
      .openPopup();
  }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
