<?php
require_once dirname(__DIR__) . '/config/koneksi.php';

$pageTitle = 'Analitik Charger & Konektor SPKLU — ChargePattern';
$activePage = 'dashboard-konektor';
$useCharts = true;

$totals = $conn->query("
    SELECT SUM(n_chargerboxes) AS sum_boxes,
           SUM(total_chargers) AS sum_chargers,
           SUM(total_connectors) AS sum_connectors,
           SUM(CASE WHEN total_chargers <> total_connectors THEN 1 ELSE 0 END) AS diff_count,
           COUNT(*) AS total_stations
    FROM stations
")->fetch_assoc();

$byProvider = [];
$resP = $conn->query("
    SELECT provider_type,
           COUNT(*) AS stations,
           SUM(n_chargerboxes) AS boxes,
           SUM(total_chargers) AS chargers,
           SUM(total_connectors) AS connectors
    FROM stations
    GROUP BY provider_type
    ORDER BY connectors DESC
");
while ($resP && ($r = $resP->fetch_assoc())) $byProvider[] = $r;

$byLoc = [];
$resL = $conn->query("
    SELECT location_group,
           COUNT(*) AS stations,
           SUM(total_chargers) AS chargers,
           SUM(total_connectors) AS connectors,
           AVG(total_connectors) AS avg_conn
    FROM stations
    GROUP BY location_group
    ORDER BY connectors DESC
");
while ($resL && ($r = $resL->fetch_assoc())) $byLoc[] = $r;

$topConnStations = [];
$resTop = $conn->query("
    SELECT station_id, location_name, province_name, regency_city_clean,
           n_chargerboxes, total_chargers, total_connectors, station_power_kW
    FROM stations
    ORDER BY total_connectors DESC, total_chargers DESC
    LIMIT 10
");
while ($resTop && ($r = $resTop->fetch_assoc())) $topConnStations[] = $r;

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <span class="page-eyebrow">Analitik Perangkat Pengisian</span>
        <h1>Perbandingan Jumlah Charger &amp; Konektor</h1>
        <p>Pemisahan metrik <code>n_chargerboxes</code>, <code>total_chargers</code>, dan <code>total_connectors</code> sesuai struktur dataset SPKLU.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="alert alert-emerald" style="margin-bottom:18px;">
            <div>
                <strong>Catatan Integritas Data:</strong> Terdapat <strong><?= cp_format_num($totals['diff_count']) ?></strong> dari <?= cp_format_num($totals['total_stations']) ?> stasiun yang memiliki nilai <code>total_chargers</code> berbeda dengan <code>total_connectors</code>. Karena itu, keduanya selalu ditampilkan terpisah.
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Total Charger Box</div>
                <div class="kpi-value"><?= cp_format_num($totals['sum_boxes']) ?></div>
                <div class="kpi-sub">Kolom <code>n_chargerboxes</code></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Unit Charger</div>
                <div class="kpi-value"><?= cp_format_num($totals['sum_chargers']) ?></div>
                <div class="kpi-sub">Kolom <code>total_chargers</code></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Total Konektor</div>
                <div class="kpi-value"><?= cp_format_num($totals['sum_connectors']) ?></div>
                <div class="kpi-sub">Kolom <code>total_connectors</code></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Rasio Konektor / Charger</div>
                <div class="kpi-value"><?= $totals['sum_chargers'] > 0 ? number_format($totals['sum_connectors'] / $totals['sum_chargers'], 2) : '0' ?></div>
                <div class="kpi-sub">Rata-rata port per unit charger</div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Charger vs Konektor per Tipe Penyedia</h2>
            </div>
            <div class="chart-box">
                <canvas id="connProvChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Charger vs Konektor per Kelompok Lokasi</h2>
            </div>
            <div class="chart-box">
                <canvas id="connLocChart"></canvas>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">10 Stasiun dengan Jumlah Konektor Terbanyak</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nama Stasiun</th>
                            <th>Kota / Provinsi</th>
                            <th>Daya (kW)</th>
                            <th>Charger Box</th>
                            <th>Total Charger</th>
                            <th>Total Konektor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topConnStations as $s): ?>
                        <tr>
                            <td>
                                <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . (int)$s['station_id'])) ?>" style="font-weight:700;color:var(--primary-dark);">
                                    <?= cp_e($s['location_name']) ?>
                                </a>
                            </td>
                            <td><?= cp_e($s['regency_city_clean']) ?>, <?= cp_e($s['province_name']) ?></td>
                            <td class="mono"><?= cp_format_num($s['station_power_kW'], 0) ?> kW</td>
                            <td class="mono"><?= (int)$s['n_chargerboxes'] ?></td>
                            <td class="mono"><?= (int)$s['total_chargers'] ?></td>
                            <td class="mono"><strong><?= (int)$s['total_connectors'] ?></strong></td>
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

  new Chart(document.getElementById('connProvChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($byProvider, 'provider_type'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        {
          label: 'Total Charger',
          data: <?= json_encode(array_map('intval', array_column($byProvider, 'chargers'))) ?>,
          backgroundColor: '#0ea5e9',
          borderRadius: 5
        },
        {
          label: 'Total Konektor',
          data: <?= json_encode(array_map('intval', array_column($byProvider, 'connectors'))) ?>,
          backgroundColor: '#059669',
          borderRadius: 5
        }
      ]
    },
    options: { responsive: true, maintainAspectRatio: false }
  });

  new Chart(document.getElementById('connLocChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($byLoc, 'location_group'), JSON_UNESCAPED_UNICODE) ?>,
      datasets: [
        {
          label: 'Total Charger',
          data: <?= json_encode(array_map('intval', array_column($byLoc, 'chargers'))) ?>,
          backgroundColor: '#0ea5e9',
          borderRadius: 5
        },
        {
          label: 'Total Konektor',
          data: <?= json_encode(array_map('intval', array_column($byLoc, 'connectors'))) ?>,
          backgroundColor: '#059669',
          borderRadius: 5
        }
      ]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false
    }
  });
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
