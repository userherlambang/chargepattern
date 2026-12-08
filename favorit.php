<?php
require_once __DIR__ . '/config/koneksi.php';

$pageTitle = 'Favorit SPKLU — ChargePattern';
$activePage = 'favorit';

$token = cp_get_user_token();
$stmt = $conn->prepare("
    SELECT s.*, f.catatan, f.created_at AS fav_created_at
    FROM favorit f
    INNER JOIN stations s ON s.station_id = f.station_id
    WHERE f.user_token = ?
    ORDER BY f.created_at DESC
");
$stmt->bind_param('s', $token);
$stmt->execute();
$res = $stmt->get_result();
$favStations = [];
while ($r = $res->fetch_assoc()) {
    $favStations[] = $r;
}
$stmt->close();

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Daftar Pilihan Pengguna</span>
            <h1>SPKLU Favorit Saya</h1>
            <p>Simpan lokasi SPKLU prioritas Anda untuk akses cepat ke detail daya, jumlah charger &amp; konektor, dan navigasi peta.</p>
        </div>
        <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-primary">+ Tambah SPKLU Lainnya</a>
    </div>
</section>

<section class="section-sm">
    <div class="container">
        <?php if (empty($favStations)): ?>
        <div class="card" style="text-align:center;padding:52px 24px;">
            <div style="font-size:40px;margin-bottom:10px;">&#9734;</div>
            <h2 style="margin:0 0 8px;">Belum Ada SPKLU Favorit</h2>
            <p style="color:var(--text-muted);max-width:460px;margin:0 auto 20px;">
                Anda belum menyimpan SPKLU pilihan. Jelajahi daftar atau peta SPKLU, lalu klik tombol <strong>Simpan Favorit</strong>.
            </p>
            <div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;">
                <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-primary">Cari SPKLU</a>
                <a href="<?= cp_e(cp_url('peta.php')) ?>" class="btn btn-outline">Buka Peta SPKLU</a>
            </div>
        </div>
        <?php else: ?>
        <div class="station-list">
            <?php foreach ($favStations as $st):
                $sid = (int)$st['station_id'];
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
                        <?= cp_e($st['address'] ?: 'Alamat tidak tercantum') ?><br>
                        <strong><?= cp_e($st['regency_city_clean']) ?>, <?= cp_e($st['province_name']) ?></strong>
                    </p>
                    <div class="station-meta-row">
                        <span class="badge badge-neutral"><?= cp_e(cp_operator_short($st)) ?></span>
                        <span class="badge badge-neutral"><?= cp_e($st['location_group']) ?></span>
                    </div>
                </div>

                <div class="station-specs">
                    <div class="spec-item">
                        <small>Daya</small>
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

                <form method="post" action="<?= cp_e(cp_url('proses/favorit.php')) ?>" style="display:flex;gap:6px;">
                    <input type="hidden" name="action" value="note">
                    <input type="hidden" name="station_id" value="<?= $sid ?>">
                    <input type="text" name="catatan" class="form-control" value="<?= cp_e($st['catatan'] ?? '') ?>" placeholder="Tambah catatan (cth: dekat kantor, rest area favorit)">
                    <button type="submit" class="btn btn-sm btn-outline">Simpan</button>
                </form>

                <div class="station-card-actions">
                    <a href="<?= cp_e(cp_url('detail-stasiun.php?id=' . $sid)) ?>" class="btn btn-sm btn-dark">Detail</a>
                    <a href="<?= cp_e(cp_maps_url($st['latitude'], $st['longitude'], $st['location_name'])) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Petunjuk Arah</a>
                    <button type="button" class="btn btn-sm btn-fav is-fav js-fav-toggle" data-station-id="<?= $sid ?>" data-remove-card="1">
                        &#9733; <span class="fav-label">Hapus Favorit</span>
                    </button>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
