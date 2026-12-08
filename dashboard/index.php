<?php
require_once dirname(__DIR__) . '/config/koneksi.php';

$pageTitle = 'Dashboard Infrastruktur SPKLU — ChargePattern';
$activePage = 'dashboard-index';
$useCharts = true;

$kpi = $conn->query("
    SELECT COUNT(*) AS total_stations,
           COUNT(DISTINCT province_name) AS total_provinces,
           COUNT(DISTINCT regency_city_clean) AS total_cities,
           COALESCE(SUM(n_chargerboxes), 0) AS sum_boxes,
           COALESCE(SUM(total_chargers), 0) AS sum_chargers,
           COALESCE(SUM(total_connectors), 0) AS sum_connectors,
           COALESCE(AVG(station_power_kW), 0) AS avg_power,
           COALESCE(AVG(stations_within_5km), 0) AS avg_neighbors_5km
    FROM stations
")->fetch_assoc();

// Top 10 Provinsi
$provData = [];
$resP = $conn->query("SELECT province_name, COUNT(*) AS cnt FROM stations GROUP BY province_name ORDER BY cnt DESC LIMIT 10");
while ($resP && ($r = $resP->fetch_assoc())) $provData[] = $r;

// Power Tier
$tierData = [];
$resT = $conn->query("SELECT station_power_tier, COUNT(*) AS cnt FROM stations GROUP BY station_power_tier ORDER BY cnt DESC");
while ($resT && ($r = $resT->fetch_assoc())) $tierData[] = $r;

// Provider Type
$providerData = [];
$resPr = $conn->query("SELECT provider_type, COUNT(*) AS cnt FROM stations GROUP BY provider_type ORDER BY cnt DESC");
while ($resPr && ($r = $resPr->fetch_assoc())) $providerData[] = $r;

// Location Group
$locGroupData = [];
$resLg = $conn->query("SELECT location_group, COUNT(*) AS cnt FROM stations GROUP BY location_group ORDER BY cnt DESC");
while ($resLg && ($r = $resLg->fetch_assoc())) $locGroupData[] = $r;

// Kepadatan 5km buckets
$densityBuckets = $conn->query("
    SELECT
        SUM(CASE WHEN stations_within_5km = 0 THEN 1 ELSE 0 END) AS d0,
        SUM(CASE WHEN stations_within_5km BETWEEN 1 AND 5 THEN 1 ELSE 0 END) AS d1_5,
        SUM(CASE WHEN stations_within_5km BETWEEN 6 AND 20 THEN 1 ELSE 0 END) AS d6_20,
        SUM(CASE WHEN stations_within_5km > 20 THEN 1 ELSE 0 END) AS d20p
    FROM stations
")->fetch_assoc();

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Analitik Infrastruktur SPKLU</span>
            <h1>Dashboard Infrastruktur SPKLU Indonesia</h1>
            <p>Gambaran menyeluruh mengenai persebaran wilayah, distribusi kapasitas daya, jumlah charger &amp; konektor, tipe penyedia, dan kepadatan SPKLU sekitar.</p>
        </div>
        <a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>" class="btn btn-primary">Buka Analisis Apriori &rarr;</a>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="kpi-grid kpi-grid-5">
            <div class="kpi-card">
                <div class="kpi-label">Total SPKLU</div>
                <div class="kpi-value"><?= cp_format_num($kpi['total_stations']) ?></div>
                <div class="kpi-sub"><?= (int)$kpi['total_provinces'] ?> provinsi, <?= (int)$kpi['total_cities'] ?> kota/kab</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Charger</div>
                <div class="kpi-value"><?= cp_format_num($kpi['sum_chargers']) ?></div>
                <div class="kpi-sub"><?= cp_format_num($kpi['sum_boxes']) ?> charger box</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Konektor</div>
                <div class="kpi-value"><?= cp_format_num($kpi['sum_connectors']) ?></div>
                <div class="kpi-sub">Rasio <?= $kpi['sum_chargers'] > 0 ? number_format($kpi['sum_connectors'] / $kpi['sum_chargers'], 2) : '0' ?> port/charger</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Rata-rata Daya</div>
                <div class="kpi-value"><?= cp_format_num($kpi['avg_power'], 1) ?> <span style="font-size:15px;">kW</span></div>
                <div class="kpi-sub">Kapasitas per stasiun</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Rata-rata SPKLU 5 km</div>
                <div class="kpi-value"><?= cp_format_num($kpi['avg_neighbors_5km'], 1) ?></div>
                <div class="kpi-sub">Tetangga dalam radius 5 km</div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">10 Provinsi dengan SPKLU Terbanyak</h2>
                    <p class="card-subtitle">Konsentrasi infrastruktur SPKLU nasional</p>
                </div>
                <a href="<?= cp_e(cp_url('dashboard/persebaran.php')) ?>" class="btn btn-sm btn-outline">Detail Persebaran</a>
            </div>
            <div class="chart-box">
                <canvas id="dashProvChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Distribusi Kategori Daya Pengisian</h2>
                    <p class="card-subtitle">Klasifikasi berdasarkan <code>station_power_tier</code></p>
                </div>
                <a href="<?= cp_e(cp_url('dashboard/kapasitas.php')) ?>" class="btn btn-sm btn-outline">Detail Kapasitas</a>
            </div>
            <div class="chart-box">
                <canvas id="dashTierChart"></canvas>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-3">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tipe Penyedia / Operator</h2>
                    <p class="card-subtitle">Proporsi berdasarkan <code>provider_type</code></p>
                </div>
            </div>
            <div class="chart-box" style="height:270px;">
                <canvas id="dashProviderChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kelompok Lokasi SPKLU</h2>
                    <p class="card-subtitle">Kategori berdasarkan <code>location_group</code></p>
                </div>
            </div>
            <div class="chart-box" style="height:270px;">
                <canvas id="dashLocGroupChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kepadatan SPKLU Radius 5 km</h2>
                    <p class="card-subtitle">Jumlah stasiun tetangga dalam jarak 5 km</p>
                </div>
            </div>
            <div class="chart-box" style="height:270px;">
                <canvas id="dashDensityChart"></canvas>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof Chart === 'undefined') return;

  new Chart(document.getElementById('dashProvChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($provData, 'province_name'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Jumlah SPKLU',
        data: <?= json_encode(array_map('intval', array_column($provData, 'cnt'))) ?>,
        backgroundColor: '#059669',
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } }
    }
  });

  new Chart(document.getElementById('dashTierChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($tierData, 'station_power_tier'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode(array_map('intval', array_column($tierData, 'cnt'))) ?>,
        backgroundColor: ['#059669', '#0ea5e9', '#7c3aed', '#d97706', '#64748b']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
    }
  });

  new Chart(document.getElementById('dashProviderChart'), {
    type: 'pie',
    data: {
      labels: <?= json_encode(array_column($providerData, 'provider_type'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode(array_map('intval', array_column($providerData, 'cnt'))) ?>,
        backgroundColor: ['#064e3b', '#0ea5e9', '#f59e0b', '#6366f1', '#94a3b8']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 11 } } }
    }
  });

  new Chart(document.getElementById('dashLocGroupChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($locGroupData, 'location_group'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Stasiun',
        data: <?= json_encode(array_map('intval', array_column($locGroupData, 'cnt'))) ?>,
        backgroundColor: '#0ea5e9',
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } }
    }
  });

  new Chart(document.getElementById('dashDensityChart'), {
    type: 'bar',
    data: {
      labels: ['Terisolasi (0)', 'Rendah (1-5)', 'Sedang (6-20)', 'Tinggi (>20)'],
      datasets: [{
        label: 'Jumlah SPKLU',
        data: [
          <?= (int)$densityBuckets['d0'] ?>,
          <?= (int)$densityBuckets['d1_5'] ?>,
          <?= (int)$densityBuckets['d6_20'] ?>,
          <?= (int)$densityBuckets['d20p'] ?>
        ],
        backgroundColor: ['#94a3b8', '#f59e0b', '#0ea5e9', '#059669'],
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } }
    }
  });
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
