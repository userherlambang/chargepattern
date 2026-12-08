<?php
require_once dirname(__DIR__) . '/config/koneksi.php';

$pageTitle = 'Persebaran Provinsi & Kepadatan SPKLU — ChargePattern';
$activePage = 'dashboard-persebaran';
$useCharts = true;

$provinces = [];
$res = $conn->query("
    SELECT province_name,
           COUNT(*) AS total_stations,
           COUNT(DISTINCT regency_city_clean) AS total_cities,
           SUM(total_chargers) AS sum_chargers,
           SUM(total_connectors) AS sum_connectors,
           AVG(station_power_kW) AS avg_power_kw,
           AVG(stations_within_5km) AS avg_5km,
           AVG(nearest_road_km) AS avg_nearest_km
    FROM stations
    GROUP BY province_name
    ORDER BY total_stations DESC
");
while ($res && ($r = $res->fetch_assoc())) {
    $provinces[] = $r;
}

$top15 = array_slice($provinces, 0, 15);

$topCities = [];
$resC = $conn->query("
    SELECT regency_city_clean, province_name, COUNT(*) AS cnt,
           SUM(total_connectors) AS connectors, AVG(stations_within_5km) AS avg_5km
    FROM stations
    GROUP BY regency_city_clean, province_name
    ORDER BY cnt DESC
    LIMIT 12
");
while ($resC && ($r = $resC->fetch_assoc())) {
    $topCities[] = $r;
}

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <span class="page-eyebrow">Analitik Geografis</span>
        <h1>Persebaran Provinsi &amp; Kepadatan SPKLU</h1>
        <p>Analisis distribusi stasiun pengisian listrik di seluruh provinsi dan kabupaten/kota Indonesia beserta indikator kepadatan lokal.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Top 15 Provinsi Berdasarkan Jumlah SPKLU</h2>
                    <p class="card-subtitle">Perbandingan jumlah stasiun dan total konektor</p>
                </div>
            </div>
            <div class="chart-box chart-box-tall">
                <canvas id="provCompareChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">12 Kota / Kabupaten Terpadat</h2>
                    <p class="card-subtitle">Jumlah SPKLU dan rata-rata tetangga dalam radius 5 km</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kota / Kabupaten</th>
                            <th>Provinsi</th>
                            <th>SPKLU</th>
                            <th>Konektor</th>
                            <th>Avg 5km</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topCities as $c): ?>
                        <tr>
                            <td><strong><?= cp_e($c['regency_city_clean']) ?></strong></td>
                            <td><?= cp_e($c['province_name']) ?></td>
                            <td class="mono"><?= cp_format_num($c['cnt']) ?></td>
                            <td class="mono"><?= cp_format_num($c['connectors']) ?></td>
                            <td class="mono"><?= cp_format_num($c['avg_5km'], 1) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tabel Lengkap Persebaran per Provinsi (<?= count($provinces) ?> Provinsi)</h2>
                    <p class="card-subtitle">Klik nama provinsi untuk langsung mencari stasiun di wilayah tersebut</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Provinsi</th>
                            <th>Jumlah SPKLU</th>
                            <th>Kota/Kab Tercakup</th>
                            <th>Total Charger</th>
                            <th>Total Konektor</th>
                            <th>Rata-rata Daya</th>
                            <th>Avg SPKLU 5 km</th>
                            <th>Avg Jarak Terdekat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($provinces as $i => $p): ?>
                        <tr>
                            <td class="mono"><?= $i + 1 ?></td>
                            <td>
                                <a href="<?= cp_e(cp_url('cari-charging.php?province=' . urlencode($p['province_name']))) ?>" style="font-weight:700;color:var(--primary-dark);">
                                    <?= cp_e($p['province_name']) ?>
                                </a>
                            </td>
                            <td class="mono"><strong><?= cp_format_num($p['total_stations']) ?></strong></td>
                            <td class="mono"><?= cp_format_num($p['total_cities']) ?></td>
                            <td class="mono"><?= cp_format_num($p['sum_chargers']) ?></td>
                            <td class="mono"><?= cp_format_num($p['sum_connectors']) ?></td>
                            <td class="mono"><?= cp_format_num($p['avg_power_kw'], 1) ?> kW</td>
                            <td class="mono"><?= cp_format_num($p['avg_5km'], 1) ?></td>
                            <td class="mono"><?= cp_format_num($p['avg_nearest_km'], 2) ?> km</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;
  new Chart(document.getElementById('provCompareChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($top15, 'province_name'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        {
          label: 'Jumlah SPKLU',
          data: <?= json_encode(array_map('intval', array_column($top15, 'total_stations'))) ?>,
          backgroundColor: '#059669',
          borderRadius: 5
        },
        {
          label: 'Total Konektor',
          data: <?= json_encode(array_map('intval', array_column($top15, 'sum_connectors'))) ?>,
          backgroundColor: '#0ea5e9',
          borderRadius: 5
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { x: { ticks: { maxRotation: 40, minRotation: 25 } } }
    }
  });
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
