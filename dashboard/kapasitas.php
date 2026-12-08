<?php
require_once dirname(__DIR__) . '/config/koneksi.php';

$pageTitle = 'Distribusi Kapasitas Daya SPKLU — ChargePattern';
$activePage = 'dashboard-kapasitas';
$useCharts = true;

$tierRows = [];
$resT = $conn->query("
    SELECT station_power_tier,
           COUNT(*) AS cnt,
           AVG(station_power_kW) AS avg_kw,
           MIN(station_power_kW) AS min_kw,
           MAX(station_power_kW) AS max_kw,
           SUM(total_chargers) AS chargers,
           SUM(total_connectors) AS connectors
    FROM stations
    GROUP BY station_power_tier
    ORDER BY avg_kw DESC
");
while ($resT && ($r = $resT->fetch_assoc())) $tierRows[] = $r;

$sourceRows = [];
$resS = $conn->query("
    SELECT type_charge_source, COUNT(*) AS cnt, AVG(station_power_kW) AS avg_kw
    FROM stations
    GROUP BY type_charge_source
    ORDER BY cnt DESC
");
while ($resS && ($r = $resS->fetch_assoc())) $sourceRows[] = $r;

// Kapasitas daya per Location Group
$locPowerRows = [];
$resLp = $conn->query("
    SELECT location_group,
           COUNT(*) AS cnt,
           AVG(station_power_kW) AS avg_kw,
           SUM(CASE WHEN station_power_kW >= 100 THEN 1 ELSE 0 END) AS ultra_cnt,
           SUM(CASE WHEN station_power_kW >= 50 AND station_power_kW < 100 THEN 1 ELSE 0 END) AS rapid_cnt
    FROM stations
    GROUP BY location_group
    ORDER BY avg_kw DESC
");
while ($resLp && ($r = $resLp->fetch_assoc())) $locPowerRows[] = $r;

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <span class="page-eyebrow">Analitik Kapasitas Daya</span>
        <h1>Distribusi Kapasitas Daya Pengisian (kW)</h1>
        <p>Pemetaan kategori daya (AC Slow hingga DC Ultra-Rapid) serta perbandingan rata-rata kapasitas daya antar kelompok lokasi.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Distribusi Kategori Daya (Power Tier)</h2>
                    <p class="card-subtitle">Jumlah stasiun per tier kapasitas</p>
                </div>
            </div>
            <div class="chart-box">
                <canvas id="capTierChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Rata-rata Daya (kW) per Kelompok Lokasi</h2>
                    <p class="card-subtitle">Koridor tol/rest area cenderung memiliki kapasitas daya lebih tinggi</p>
                </div>
            </div>
            <div class="chart-box">
                <canvas id="capLocGroupChart"></canvas>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ringkasan per Kategori Daya</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kategori Daya</th>
                            <th>SPKLU</th>
                            <th>Rentang kW</th>
                            <th>Avg kW</th>
                            <th>Charger</th>
                            <th>Konektor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tierRows as $t): ?>
                        <tr>
                            <td><span class="badge <?= cp_power_badge_class($t['station_power_tier']) ?>"><?= cp_e($t['station_power_tier']) ?></span></td>
                            <td class="mono"><strong><?= cp_format_num($t['cnt']) ?></strong></td>
                            <td class="mono"><?= cp_format_num($t['min_kw'], 0) ?>–<?= cp_format_num($t['max_kw'], 0) ?></td>
                            <td class="mono"><?= cp_format_num($t['avg_kw'], 1) ?></td>
                            <td class="mono"><?= cp_format_num($t['chargers']) ?></td>
                            <td class="mono"><?= cp_format_num($t['connectors']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ringkasan per Kelompok Lokasi &amp; Tipe Sumber</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kelompok Lokasi</th>
                            <th>Total SPKLU</th>
                            <th>Avg Daya</th>
                            <th>Rapid (50-99)</th>
                            <th>Ultra (&ge;100)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($locPowerRows as $lp): ?>
                        <tr>
                            <td><strong><?= cp_e($lp['location_group']) ?></strong></td>
                            <td class="mono"><?= cp_format_num($lp['cnt']) ?></td>
                            <td class="mono"><?= cp_format_num($lp['avg_kw'], 1) ?> kW</td>
                            <td class="mono"><?= cp_format_num($lp['rapid_cnt']) ?></td>
                            <td class="mono"><?= cp_format_num($lp['ultra_cnt']) ?></td>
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

  new Chart(document.getElementById('capTierChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($tierRows, 'station_power_tier'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Jumlah SPKLU',
        data: <?= json_encode(array_map('intval', array_column($tierRows, 'cnt'))) ?>,
        backgroundColor: ['#7c3aed', '#0ea5e9', '#059669', '#d97706', '#64748b'],
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } }
    }
  });

  new Chart(document.getElementById('capLocGroupChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($locPowerRows, 'location_group'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Rata-rata Daya (kW)',
        data: <?= json_encode(array_map(fn($x) => round((float)$x, 1), array_column($locPowerRows, 'avg_kw'))) ?>,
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
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
