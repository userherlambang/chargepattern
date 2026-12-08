<?php
require_once __DIR__ . '/config/koneksi.php';

$pageTitle = 'Tentang ChargePattern & Metodologi Apriori';
$activePage = 'tentang';

$stats = $conn->query("
    SELECT COUNT(*) AS n_stations,
           COUNT(DISTINCT province_name) AS n_prov,
           COUNT(DISTINCT regency_city_clean) AS n_city,
           SUM(total_chargers) AS sum_chargers,
           SUM(total_connectors) AS sum_connectors
    FROM stations
")->fetch_assoc();

$meta = $conn->query("SELECT * FROM apriori_meta WHERE id = 1")->fetch_assoc();

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <span class="page-eyebrow">Dokumentasi &amp; Metodologi</span>
        <h1>Tentang ChargePattern</h1>
        <p>Latar belakang platform, tujuan pengembangan, informasi dataset SPKLU, serta penjelasan algoritma Apriori.</p>
    </div>
</section>

<section class="section-sm">
    <div class="container grid-2">
        <div class="card">
            <h2 class="card-title">Latar Belakang &amp; Tujuan Website</h2>
            <p style="color:var(--text-muted);font-size:14.5px;">
                <strong>ChargePattern</strong> dirancang sebagai platform pencarian Stasiun Pengisian Kendaraan Listrik Umum (SPKLU) sekaligus media analisis karakteristik infrastruktur kendaraan listrik di Indonesia.
            </p>
            <ol style="padding-left:18px;color:var(--text-muted);font-size:14.5px;line-height:1.7;">
                <li>Memberikan informasi lokasi, daya, operator, serta jumlah charger &amp; konektor SPKLU kepada pengguna kendaraan listrik.</li>
                <li>Menyajikan statistik persebaran wilayah, kapasitas daya, tipe penyedia, dan kepadatan lokal.</li>
                <li>Menampilkan pola hubungan antaratribut SPKLU melalui algoritma <strong>Apriori</strong>.</li>
                <li>Menyediakan <em>insight</em> infrastruktur yang terukur bagi pengelola, peneliti, dan calon investor.</li>
            </ol>
        </div>

        <div class="card">
            <h2 class="card-title">Informasi Dataset SPKLU</h2>
            <p style="color:var(--text-muted);font-size:14.5px;">
                Sumber data utama berasal dari file <code>spklu_stations.csv</code> yang telah diimpor ke database MySQL (<code>chargepattern</code>):
            </p>
            <div class="table-wrap">
                <table class="data-table">
                    <tbody>
                        <tr><th>Total Stasiun Unik</th><td class="mono"><strong><?= cp_format_num($stats['n_stations']) ?></strong> stasiun</td></tr>
                        <tr><th>Cakupan Wilayah</th><td class="mono"><?= cp_format_num($stats['n_prov']) ?> provinsi / <?= cp_format_num($stats['n_city']) ?> kota-kab</td></tr>
                        <tr><th>Total Unit Charger</th><td class="mono"><?= cp_format_num($stats['sum_chargers']) ?> unit</td></tr>
                        <tr><th>Total Konektor</th><td class="mono"><?= cp_format_num($stats['sum_connectors']) ?> port</td></tr>
                        <?php if ($meta): ?>
                        <tr><th>Parameter Model Apriori</th><td class="mono">MinSup <?= ($meta['min_support'] * 100) ?>% | MinConf <?= ($meta['min_confidence'] * 100) ?>% | MinLift <?= $meta['min_lift'] ?></td></tr>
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
            <h2 class="card-title" style="margin-bottom:12px;">Penjelasan Algoritma Apriori</h2>
            <p style="color:var(--text-muted);font-size:14.5px;">
                Algoritma <strong>Apriori</strong> merupakan metode <em>association rule mining</em> untuk menemukan kombinasi atribut yang sering muncul bersamaan (<em>Frequent Itemsets</em>) dan aturan asosiasi (<em>Association Rules</em>) berbentuk <code>Antecedent &rarr; Consequent</code>.
            </p>
            <div class="grid-3" style="margin-top:14px;">
                <div style="padding:16px;border-radius:12px;background:var(--surface-muted);">
                    <h3 style="margin:0 0 6px;font-size:15px;">1. Support</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Proporsi stasiun yang memiliki kombinasi atribut tertentu dibandingkan seluruh dataset:<br>
                        <code class="mono">Support(A &cup; B) = Count(A &cup; B) / N</code>
                    </p>
                </div>
                <div style="padding:16px;border-radius:12px;background:var(--surface-muted);">
                    <h3 style="margin:0 0 6px;font-size:15px;">2. Confidence</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Tingkat keyakinan kemunculan <em>consequent</em> jika <em>antecedent</em> sudah muncul pada stasiun:<br>
                        <code class="mono">Conf(A &rarr; B) = Support(A &cup; B) / Support(A)</code>
                    </p>
                </div>
                <div style="padding:16px;border-radius:12px;background:var(--surface-muted);">
                    <h3 style="margin:0 0 6px;font-size:15px;">3. Lift</h3>
                    <p style="margin:0;font-size:13.5px;color:var(--text-muted);">
                        Kekuatan asosiasi relatif terhadap asumsi independensi:<br>
                        <code class="mono">Lift(A &rarr; B) = Conf(A &rarr; B) / Support(B)</code>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <div class="card">
            <h2 class="card-title" style="margin-bottom:14px;">Catatan Penting Mengenai Data</h2>
            <div style="display:grid;gap:12px;">
                <div class="alert alert-warn">
                    <div>
                        <strong>1. Status Konektor:</strong> Dataset SPKLU berisi informasi stasiun, daya, jumlah charger/konektor, dan kepadatan lokasi. Dataset <strong>tidak</strong> menyediakan status konektor kosong, digunakan, atau offline secara <em>real-time</em>. Informasi tersebut memerlukan integrasi API operator, perangkat IoT/OCPP, atau pembaruan manual yang terkelola.
                    </div>
                </div>
                <div class="alert alert-info">
                    <div>
                        <strong>2. Makna Apriori:</strong> Apriori menemukan pola kemunculan bersama dan aturan asosiasi antar-atribut. <strong>Lift di atas 1</strong> menunjukkan asosiasi positif relatif terhadap asumsi independensi, tetapi <strong>tidak membuktikan hubungan sebab-akibat</strong> dan tidak memprediksi ketersediaan konektor.
                    </div>
                </div>
                <div class="alert alert-emerald">
                    <div>
                        <strong>3. Jumlah Charger dan Konektor:</strong> Website menampilkan kolom <code>total_chargers</code> (jumlah unit charger) dan <code>total_connectors</code> (jumlah konektor/port) secara terpisah sesuai dataset karena satu unit charger dapat memiliki lebih dari satu konektor.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
