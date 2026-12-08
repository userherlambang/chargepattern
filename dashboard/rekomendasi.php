<?php
require_once dirname(__DIR__) . '/config/koneksi.php';

$pageTitle = 'Rekomendasi Infrastruktur SPKLU — ChargePattern';
$activePage = 'dashboard-rekomendasi';

// Ambil aturan Apriori asli dari database
$rules = [];
$res = $conn->query("SELECT * FROM apriori_rules ORDER BY lift DESC, confidence DESC, support DESC");
while ($res && ($r = $res->fetch_assoc())) {
    $rules[] = $r;
}

/**
 * Mengelompokkan dan menerjemahkan aturan Apriori menjadi insight non-kausal.
 * Setiap insight terhubung langsung dengan baris aturan aktual dari model Apriori.
 */
function cp_categorize_rule(array $rule): string {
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
}

function cp_translate_rule_insight(array $rule): string {
    $ant = $rule['antecedents'];
    $con = $rule['consequents'];
    $conf = number_format((float)$rule['confidence'] * 100, 1);
    $sup = number_format((float)$rule['support'] * 100, 1);
    $lift = number_format((float)$rule['lift'], 2);

    return "Pada {$sup}% dari seluruh SPKLU di dataset, kombinasi atribut \"{$ant}\" muncul bersamaan dengan \"{$con}\". "
         . "Ketika stasiun memiliki karakteristik \"{$ant}\", sebesar {$conf}% di antaranya juga tercatat memiliki \"{$con}\" "
         . "(Lift {$lift} &gt; 1, menunjukkan asosiasi positif relatif terhadap asumsi independensi, bukan hubungan sebab-akibat).";
}

$groupedInsights = [
    'Kapasitas Daya & Karakteristik Lokasi' => [],
    'Kepadatan Lokal & Sebaran Wilayah' => [],
    'Skala Perangkat (Charger & Konektor)' => [],
    'Profil Penyedia & Karakteristik Umum' => [],
];

// Pilih aturan paling representatif & tidak duplikat di tiap kategori (maks 4 per kategori)
$seenPairs = [];
foreach ($rules as $rule) {
    $cat = cp_categorize_rule($rule);
    if (count($groupedInsights[$cat]) >= 4) {
        continue;
    }
    // Hindari pasangan simetris yang terlalu mirip pada kategori yang sama
    $items = array_merge(explode(' + ', $rule['antecedents']), explode(' + ', $rule['consequents']));
    sort($items);
    $sig = $cat . '::' . implode('|', $items);
    if (isset($seenPairs[$sig])) {
        continue;
    }
    $seenPairs[$sig] = true;
    $groupedInsights[$cat][] = $rule;
}

include dirname(__DIR__) . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Insight Berbasis Model Apriori</span>
            <h1>Rekomendasi &amp; Pemahaman Infrastruktur SPKLU</h1>
            <p>Terjemahan aturan asosiasi yang benar-benar dihasilkan model Apriori untuk membantu pengelola, peneliti, dan calon investor memahami pola karakteristik SPKLU.</p>
        </div>
        <a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>" class="btn btn-outline">Eksplorasi Semua Aturan &rarr;</a>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="alert alert-warn" style="margin-bottom:22px;">
            <span>&#9432;</span>
            <div>
                <strong>Prinsip Interpretasi:</strong> Seluruh poin di halaman ini diturunkan langsung dari tabel <code>apriori_rules</code> hasil pengolahan <code>spklu_stations.csv</code>. Setiap pernyataan menggambarkan <strong>pola kemunculan bersama (asosiasi)</strong>, <strong>bukan hubungan sebab-akibat</strong> dan bukan prediksi status konektor real-time.
            </div>
        </div>

        <?php if (empty($rules)): ?>
        <div class="card" style="text-align:center;padding:42px;">
            <h2>Belum Ada Aturan Apriori Tersedia</h2>
            <p style="color:var(--text-muted);">Silakan jalankan model Apriori terlebih dahulu pada halaman Analisis Apriori.</p>
            <a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>" class="btn btn-primary">Buka Analisis Apriori</a>
        </div>
        <?php else: ?>
        <div style="display:grid;gap:24px;">
            <?php foreach ($groupedInsights as $category => $catRules):
                if (empty($catRules)) continue;
            ?>
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title"><?= cp_e($category) ?></h2>
                        <p class="card-subtitle">Insight asosiasi terkuat yang ditemukan algoritma Apriori pada tema ini</p>
                    </div>
                </div>

                <div class="grid-2">
                    <?php foreach ($catRules as $r): ?>
                    <article style="border:1px solid var(--border);border-radius:12px;padding:16px;background:var(--bg);display:flex;flex-direction:column;justify-content:space-between;gap:12px;">
                        <div>
                            <div class="rule-flow" style="margin-bottom:10px;">
                                <span class="rule-chip"><?= cp_e($r['antecedents']) ?></span>
                                <span style="font-weight:800;color:var(--primary);">&rarr;</span>
                                <span class="rule-chip rule-chip-con"><?= cp_e($r['consequents']) ?></span>
                            </div>
                            <p style="margin:0;font-size:13.5px;color:var(--text-muted);line-height:1.6;">
                                <?= cp_translate_rule_insight($r) ?>
                            </p>
                        </div>

                        <div style="display:flex;flex-wrap:wrap;gap:12px;padding-top:10px;border-top:1px solid var(--border);font-size:12.5px;">
                            <span>Support: <strong class="mono"><?= number_format((float)$r['support'] * 100, 1) ?>%</strong></span>
                            <span>Confidence: <strong class="mono"><?= number_format((float)$r['confidence'] * 100, 1) ?>%</strong></span>
                            <span>Lift: <strong class="mono" style="color:var(--primary-dark);"><?= number_format((float)$r['lift'], 2) ?></strong></span>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card" style="margin-top:24px;">
            <h2 class="card-title" style="margin-bottom:10px;">Implikasi Praktis Bagi Pemangku Kepentingan</h2>
            <div class="grid-3">
                <div style="padding:14px;background:var(--surface-muted);border-radius:10px;">
                    <h3 style="margin:0 0 6px;font-size:15px;">Pengelola &amp; Operator</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Dapat menggunakan pola asosiasi antara tipe lokasi, daya, dan skala konektor sebagai referensi evaluasi konfigurasi stasiun pada kategori lokasi serupa.
                    </p>
                </div>
                <div style="padding:14px;background:var(--surface-muted);border-radius:10px;">
                    <h3 style="margin:0 0 6px;font-size:15px;">Calon Investor</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Dapat membandingkan karakteristik yang sering muncul bersamaan pada wilayah padat vs wilayah berjarak jarang sebelum melakukan studi kelayakan lanjutan.
                    </p>
                </div>
                <div style="padding:14px;background:var(--surface-muted);border-radius:10px;">
                    <h3 style="margin:0 0 6px;font-size:15px;">Peneliti</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Dapat mengeksplorasi sensitivitas ambang <em>Support</em>, <em>Confidence</em>, dan <em>Lift</em> secara langsung di halaman Analisis Apriori maupun mengunduh file CSV hasil model.
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
