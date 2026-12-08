<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/proses/apriori_engine.php';

$pageTitle = 'Analisis Apriori Infrastruktur SPKLU — ChargePattern';
$activePage = 'dashboard-apriori';
$useCharts = true;

$runMessage = '';
$runError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'run_apriori') {
    $minSup = max(0.02, min(0.50, ((float)($_POST['min_support'] ?? 8)) / 100.0));
    $minConf = max(0.20, min(0.99, ((float)($_POST['min_confidence'] ?? 50)) / 100.0));
    $minLift = max(1.00, min(5.00, (float)($_POST['min_lift'] ?? 1.05)));
    $maxLen = max(2, min(4, (int)($_POST['max_len'] ?? 4)));

    $resRun = cp_run_apriori($conn, $minSup, $minConf, $minLift, $maxLen, true);
    if (!empty($resRun['ok'])) {
        $runMessage = sprintf(
            'Model Apriori berhasil dijalankan pada %s stasiun: ditemukan %s frequent itemsets dan %s association rules.',
            cp_format_num($resRun['total_transactions']),
            cp_format_num($resRun['frequent_itemsets_count']),
            cp_format_num($resRun['rules_count'])
        );
    } else {
        $runError = $resRun['error'] ?? 'Gagal menjalankan Apriori.';
    }
}

$meta = $conn->query("SELECT * FROM apriori_meta WHERE id = 1")->fetch_assoc();
$curSupPct = $meta ? round((float)$meta['min_support'] * 100, 1) : 8.0;
$curConfPct = $meta ? round((float)$meta['min_confidence'] * 100, 1) : 50.0;
$curLift = $meta ? round((float)$meta['min_lift'], 2) : 1.05;

// Ambil semua rules terurut Lift DESC
$allRules = [];
$resRules = $conn->query("SELECT * FROM apriori_rules ORDER BY lift DESC, confidence DESC, support DESC");
while ($resRules && ($r = $resRules->fetch_assoc())) {
    $allRules[] = $r;
}
$top10Rules = array_slice($allRules, 0, 10);

// Ambil Frequent Itemsets
$lenFilter = isset($_GET['k']) ? (int)$_GET['k'] : 0;
$itemsets = [];
if ($lenFilter >= 1 && $lenFilter <= 4) {
    $stmtI = $conn->prepare("SELECT * FROM apriori_frequent_itemsets WHERE item_count = ? ORDER BY support DESC LIMIT 120");
    $stmtI->bind_param('i', $lenFilter);
    $stmtI->execute();
    $resI = $stmtI->get_result();
    while ($r = $resI->fetch_assoc()) $itemsets[] = $r;
    $stmtI->close();
} else {
    $resI = $conn->query("SELECT * FROM apriori_frequent_itemsets ORDER BY item_count DESC, support DESC LIMIT 120");
    while ($resI && ($r = $resI->fetch_assoc())) $itemsets[] = $r;
}

$totalItemsets = (int)$conn->query("SELECT COUNT(*) AS c FROM apriori_frequent_itemsets")->fetch_assoc()['c'];
$totalRules = count($allRules);
$maxLiftVal = !empty($allRules) ? (float)$allRules[0]['lift'] : 0.0;

$csvItemExists = file_exists(dirname(__DIR__) . '/database/apriori_frequent_itemsets.csv');
$csvRuleExists = file_exists(dirname(__DIR__) . '/database/apriori_association_rules.csv');

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Data Mining &amp; Association Rules</span>
            <h1>Analisis Pola Infrastruktur dengan Algoritma Apriori</h1>
            <p>Menemukan kombinasi atribut SPKLU yang sering muncul bersamaan (<em>Frequent Itemsets</em>) serta aturan asosiasi berdasarkan Support, Confidence, dan Lift.</p>
        </div>
        <a href="<?= cp_e(cp_url('dashboard/rekomendasi.php')) ?>" class="btn btn-primary">Lihat Rekomendasi Infrastruktur &rarr;</a>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="alert alert-info" style="margin-bottom:18px;">
            <div>
                <strong>Makna &amp; Batasan Model Apriori:</strong> Algoritma Apriori menggali pola ko-okurensi antaratribut stasiun (daya, lokasi, penyedia, jumlah charger/konektor, wilayah, kepadatan 5 km). Nilai <strong>Lift &gt; 1</strong> menunjukkan asosiasi positif relatif terhadap asumsi independensi, <strong>bukan hubungan sebab-akibat</strong> dan <strong>bukan prediksi status ketersediaan konektor</strong>.
            </div>
        </div>

        <?php if ($runMessage): ?>
        <div class="alert alert-emerald" style="margin-bottom:16px;"><div><?= cp_e($runMessage) ?></div></div>
        <?php endif; ?>
        <?php if ($runError): ?>
        <div class="alert alert-warn" style="margin-bottom:16px;"><div><?= cp_e($runError) ?></div></div>
        <?php endif; ?>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">Transaksi (Stasiun)</div>
                <div class="kpi-value"><?= cp_format_num($meta['total_transactions'] ?? 0) ?></div>
                <div class="kpi-sub">Setiap stasiun = 1 transaksi atribut</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Frequent Itemsets</div>
                <div class="kpi-value"><?= cp_format_num($totalItemsets) ?></div>
                <div class="kpi-sub">Minimum Support: <?= $curSupPct ?>%</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Association Rules</div>
                <div class="kpi-value"><?= cp_format_num($totalRules) ?></div>
                <div class="kpi-sub">Min Conf: <?= $curConfPct ?>% | Min Lift: <?= $curLift ?></div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Lift Tertinggi</div>
                <div class="kpi-value"><?= number_format($maxLiftVal, 2) ?></div>
                <div class="kpi-sub">Asosiasi positif terkuat</div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Parameter Model Apriori &amp; Ekspor Hasil</h2>
                    <p class="card-subtitle">Sesuaikan ambang batas Support, Confidence, dan Lift untuk menghitung ulang aturan langsung dari database MySQL</p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <?php if ($csvItemExists): ?>
                    <a href="<?= cp_e(cp_url('database/apriori_frequent_itemsets.csv')) ?>" download class="btn btn-sm btn-outline">Unduh Frequent Itemsets (.csv)</a>
                    <?php endif; ?>
                    <?php if ($csvRuleExists): ?>
                    <a href="<?= cp_e(cp_url('database/apriori_association_rules.csv')) ?>" download class="btn btn-sm btn-outline">Unduh Association Rules (.csv)</a>
                    <?php endif; ?>
                </div>
            </div>

            <form method="post" action="" class="apriori-form-grid">
                <input type="hidden" name="action" value="run_apriori">
                <div>
                    <label class="form-label" for="min_support">Min Support (%)</label>
                    <input type="number" step="0.5" min="2" max="50" id="min_support" name="min_support" class="form-control" value="<?= cp_e($curSupPct) ?>">
                </div>
                <div>
                    <label class="form-label" for="min_confidence">Min Confidence (%)</label>
                    <input type="number" step="1" min="20" max="99" id="min_confidence" name="min_confidence" class="form-control" value="<?= cp_e($curConfPct) ?>">
                </div>
                <div>
                    <label class="form-label" for="min_lift">Min Lift</label>
                    <input type="number" step="0.05" min="1.00" max="5.00" id="min_lift" name="min_lift" class="form-control" value="<?= cp_e($curLift) ?>">
                </div>
                <div>
                    <label class="form-label" for="max_len">Panjang Maks Itemset</label>
                    <select id="max_len" name="max_len" class="form-control">
                        <option value="3">3 item</option>
                        <option value="4" selected>4 item</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Jalankan Ulang Apriori</button>
                </div>
            </form>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Top 10 Association Rules Berdasarkan Lift</h2>
                    <p class="card-subtitle">Aturan dengan kekuatan asosiasi relatif tertinggi (Lift &gt; 1)</p>
                </div>
            </div>
            <div class="chart-box chart-box-tall">
                <canvas id="topLiftChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Scatter Plot: Support vs Confidence</h2>
                    <p class="card-subtitle">Membandingkan frekuensi pola (Support) dan tingkat keyakinan (Confidence); ukuran titik = Lift</p>
                </div>
            </div>
            <div class="chart-box chart-box-tall">
                <canvas id="scatterSupConfChart"></canvas>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tabel Association Rules (<?= count($allRules) ?> Aturan)</h2>
                    <p class="card-subtitle">Antecedents &rarr; Consequents beserta Support, Confidence, Lift, dan Leverage</p>
                </div>
                <input type="text" id="ruleSearchInput" class="form-control" style="max-width:300px;" placeholder="Filter aturan (cth: Daya, Lokasi, Jawa)...">
            </div>

            <div class="table-wrap" style="max-height:480px;overflow-y:auto;">
                <table class="data-table" id="rulesTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Antecedents (Jika)</th>
                            <th>Consequents (Maka)</th>
                            <th>Support</th>
                            <th>Confidence</th>
                            <th>Lift</th>
                            <th>Leverage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allRules)): ?>
                        <tr><td colspan="7" style="text-align:center;padding:24px;">Tidak ada aturan yang memenuhi parameter saat ini. Coba turunkan Minimum Support atau Confidence.</td></tr>
                        <?php else: ?>
                        <?php foreach ($allRules as $idx => $r): ?>
                        <tr>
                            <td class="mono"><?= $idx + 1 ?></td>
                            <td><span class="rule-chip"><?= cp_e($r['antecedents']) ?></span></td>
                            <td><span class="rule-chip rule-chip-con"><?= cp_e($r['consequents']) ?></span></td>
                            <td class="mono"><?= number_format((float)$r['support'] * 100, 2) ?>%</td>
                            <td class="mono"><strong><?= number_format((float)$r['confidence'] * 100, 2) ?>%</strong></td>
                            <td class="mono"><strong style="color:var(--primary-dark);"><?= number_format((float)$r['lift'], 3) ?></strong></td>
                            <td class="mono"><?= number_format((float)$r['leverage'], 4) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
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
                    <h2 class="card-title">Frequent Itemsets (Kombinasi Atribut Sering Muncul)</h2>
                    <p class="card-subtitle">Menampilkan itemset yang memenuhi minimum support <?= $curSupPct ?>%</p>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <a href="?k=0" class="btn btn-sm <?= $lenFilter === 0 ? 'btn-dark' : 'btn-outline' ?>">Semua</a>
                    <a href="?k=1" class="btn btn-sm <?= $lenFilter === 1 ? 'btn-dark' : 'btn-outline' ?>">1-Item</a>
                    <a href="?k=2" class="btn btn-sm <?= $lenFilter === 2 ? 'btn-dark' : 'btn-outline' ?>">2-Item</a>
                    <a href="?k=3" class="btn btn-sm <?= $lenFilter === 3 ? 'btn-dark' : 'btn-outline' ?>">3-Item</a>
                    <a href="?k=4" class="btn btn-sm <?= $lenFilter === 4 ? 'btn-dark' : 'btn-outline' ?>">4-Item</a>
                </div>
            </div>

            <div class="table-wrap" style="max-height:420px;overflow-y:auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kombinasi Item (Itemset)</th>
                            <th>Jumlah Item (k)</th>
                            <th>Jumlah Stasiun</th>
                            <th>Support (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itemsets as $i => $it): ?>
                        <tr>
                            <td class="mono"><?= $i + 1 ?></td>
                            <td><strong><?= cp_e($it['itemset']) ?></strong></td>
                            <td class="mono"><?= (int)$it['item_count'] ?></td>
                            <td class="mono"><?= cp_format_num($it['support_count']) ?></td>
                            <td class="mono"><?= number_format((float)$it['support'] * 100, 2) ?>%</td>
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
  // Filter tabel association rules
  const searchInput = document.getElementById('ruleSearchInput');
  const rulesTable = document.getElementById('rulesTable');
  if (searchInput && rulesTable) {
    searchInput.addEventListener('input', function () {
      const q = searchInput.value.toLowerCase().trim();
      rulesTable.querySelectorAll('tbody tr').forEach(function (tr) {
        const text = tr.textContent.toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
      });
    });
  }

  if (typeof Chart === 'undefined') return;

  // Chart 1: Top 10 Association Rules by Lift
  const top10 = <?= json_encode(array_map(function ($r) {
      return [
          'label' => $r['antecedents'] . ' -> ' . $r['consequents'],
          'lift' => round((float)$r['lift'], 3),
          'conf' => round((float)$r['confidence'] * 100, 1),
          'sup' => round((float)$r['support'] * 100, 1)
      ];
  }, $top10Rules), JSON_UNESCAPED_UNICODE) ?>;

  if (top10.length > 0) {
    new Chart(document.getElementById('topLiftChart'), {
      type: 'bar',
      data: {
        labels: top10.map(function (x) {
          return x.label.length > 52 ? x.label.slice(0, 49) + '...' : x.label;
        }),
        datasets: [{
          label: 'Nilai Lift',
          data: top10.map(function (x) { return x.lift; }),
          backgroundColor: '#059669',
          borderRadius: 6
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        scales: { x: { beginAtZero: true } },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              title: function (items) {
                const idx = items[0].dataIndex;
                return top10[idx].label;
              },
              label: function (ctx) {
                const d = top10[ctx.dataIndex];
                return 'Lift: ' + d.lift + ' | Conf: ' + d.conf + '% | Sup: ' + d.sup + '%';
              }
            }
          }
        }
      }
    });
  }

  // Chart 2: Scatter Plot Support vs Confidence
  const scatterPoints = <?= json_encode(array_map(function ($r) {
      return [
          'x' => round((float)$r['support'] * 100, 2),
          'y' => round((float)$r['confidence'] * 100, 2),
          'r' => max(4, min(14, round((float)$r['lift'] * 4.5, 1))),
          'lift' => round((float)$r['lift'], 3),
          'rule' => $r['antecedents'] . ' -> ' . $r['consequents']
      ];
  }, array_slice($allRules, 0, 200)), JSON_UNESCAPED_UNICODE) ?>;

  if (scatterPoints.length > 0) {
    new Chart(document.getElementById('scatterSupConfChart'), {
      type: 'bubble',
      data: {
        datasets: [{
          label: 'Association Rules',
          data: scatterPoints,
          backgroundColor: 'rgba(14, 165, 233, 0.55)',
          borderColor: '#0369a1',
          borderWidth: 1.5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: { title: { display: true, text: 'Support (%)' } },
          y: { title: { display: true, text: 'Confidence (%)' }, min: 0, max: 105 }
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (ctx) {
                const p = ctx.raw;
                return [
                  p.rule,
                  'Support: ' + p.x + '% | Confidence: ' + p.y + '% | Lift: ' + p.lift
                ];
              }
            }
          }
        }
      }
    });
  }
});
</script>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
