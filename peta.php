<?php
require_once __DIR__ . '/proses/pencarian.php';

$pageTitle = 'Peta SPKLU Indonesia — ChargePattern';
$activePage = 'peta';
$useLeaflet = true;

$filterOpts = cp_get_filter_options($conn);
$initProv = trim((string)($_GET['province'] ?? ''));
$initTier = trim((string)($_GET['power_tier'] ?? ''));
$initProvider = trim((string)($_GET['provider'] ?? ''));
$initQ = trim((string)($_GET['q'] ?? ''));

include __DIR__ . '/includes/header.php';
?>

<section class="page-header">
    <div class="container page-header-row">
        <div>
            <span class="page-eyebrow">Peta Interaktif Indonesia</span>
            <h1>Peta Persebaran Lokasi SPKLU</h1>
            <p>Klik marker untuk melihat ringkasan stasiun, kapasitas daya, operator, jumlah charger &amp; konektor, serta tautan navigasi langsung ke Google Maps.</p>
        </div>
        <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="btn btn-outline">Buka Tampilan Daftar</a>
    </div>
</section>

<section class="section-sm">
    <div class="container map-layout">
        <aside class="card" style="height:100%;">
            <h2 class="card-title" style="margin-bottom:12px;">Filter Peta SPKLU</h2>

            <div class="form-group">
                <label class="form-label" for="mapSearch">Cari Nama / Kota</label>
                <input type="text" id="mapSearch" class="form-control" value="<?= cp_e($initQ) ?>" placeholder="cth: Rest Area, Denpasar...">
            </div>

            <div class="form-group">
                <label class="form-label" for="mapProv">Provinsi</label>
                <select id="mapProv" class="form-control">
                    <option value="">Semua Provinsi</option>
                    <?php foreach ($filterOpts['provinces'] as $p): ?>
                    <option value="<?= cp_e($p) ?>" <?= $initProv === $p ? 'selected' : '' ?>><?= cp_e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="mapTier">Kategori Daya</label>
                <select id="mapTier" class="form-control">
                    <option value="">Semua Kategori Daya</option>
                    <?php foreach ($filterOpts['power_tiers'] as $t): ?>
                    <option value="<?= cp_e($t) ?>" <?= $initTier === $t ? 'selected' : '' ?>><?= cp_e($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="mapProvider">Tipe Penyedia</label>
                <select id="mapProvider" class="form-control">
                    <option value="">Semua Penyedia</option>
                    <?php foreach ($filterOpts['providers'] as $pr): ?>
                    <option value="<?= cp_e($pr) ?>" <?= $initProvider === $pr ? 'selected' : '' ?>><?= cp_e($pr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;gap:8px;margin-bottom:16px;">
                <button type="button" id="applyMapFilter" class="btn btn-primary" style="flex:1;">Terapkan</button>
                <button type="button" id="resetMapFilter" class="btn btn-outline">Reset</button>
            </div>

            <div style="padding:12px;background:var(--surface-muted);border-radius:10px;margin-bottom:14px;">
                <div style="font-size:12px;color:var(--text-light);font-weight:600;">Marker Ditampilkan</div>
                <div id="mapCountText" style="font-size:20px;font-weight:800;">Memuat...</div>
            </div>

            <div style="font-size:12.5px;font-weight:700;color:var(--text-muted);margin-bottom:6px;">Legenda Warna Daya</div>
            <div class="map-legend" style="flex-direction:column;gap:6px;">
                <span><span class="legend-dot" style="background:#7c3aed;"></span>DC Ultra-Rapid (&ge;100 kW)</span>
                <span><span class="legend-dot" style="background:#0ea5e9;"></span>DC Rapid (50-99 kW)</span>
                <span><span class="legend-dot" style="background:#059669;"></span>DC Fast (25-49 kW)</span>
                <span><span class="legend-dot" style="background:#d97706;"></span>AC / Standard (&le;24 kW)</span>
            </div>

            <div id="selectedStationPanel" style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);display:none;">
                <div style="font-size:11.5px;font-weight:700;color:var(--primary);text-transform:uppercase;">Stasiun Dipilih</div>
                <h3 id="selName" style="margin:4px 0;font-size:15.5px;"></h3>
                <p id="selAddr" style="margin:0 0 10px;font-size:12.5px;color:var(--text-muted);"></p>
                <div id="selMeta" style="font-size:12.5px;margin-bottom:12px;"></div>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <a id="selDetailLink" href="#" class="btn btn-sm btn-dark">Detail Stasiun</a>
                    <a id="selMapsLink" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Navigasi Maps</a>
                </div>
            </div>
        </aside>

        <div>
            <div id="spkluFullMap"></div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const map = L.map('spkluFullMap').setView([-2.4, 117.5], 5);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
  }).addTo(map);

  const clusterGroup = L.markerClusterGroup({
    chunkedLoading: true,
    maxClusterRadius: 48
  });
  map.addLayer(clusterGroup);

  function tierColor(tier) {
    const t = (tier || '').toLowerCase();
    if (t.includes('ultra-rapid')) return '#7c3aed';
    if (t.includes('rapid')) return '#0ea5e9';
    if (t.includes('fast')) return '#059669';
    return '#d97706';
  }

  function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = s || '';
    return div.innerHTML;
  }

  function showSelected(m) {
    const panel = document.getElementById('selectedStationPanel');
    panel.style.display = 'block';
    document.getElementById('selName').textContent = m.name;
    document.getElementById('selAddr').textContent = (m.addr ? m.addr + ' — ' : '') + m.city + ', ' + m.prov;
    document.getElementById('selMeta').innerHTML =
      '<strong>Operator:</strong> ' + escapeHtml(m.brand || m.prov_type) + '<br>' +
      '<strong>Daya:</strong> ' + m.kw + ' kW (' + escapeHtml(m.tier) + ')<br>' +
      '<strong>Charger:</strong> ' + m.chargers + ' unit &bull; <strong>Konektor:</strong> ' + m.connectors + ' port';
    document.getElementById('selDetailLink').href = '<?= cp_e(cp_url('detail-stasiun.php?id=')) ?>' + m.id;
    document.getElementById('selMapsLink').href = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(m.lat + ',' + m.lng);
  }

  function loadMarkers() {
    const params = new URLSearchParams({
      format: 'map',
      q: document.getElementById('mapSearch').value.trim(),
      province: document.getElementById('mapProv').value,
      power_tier: document.getElementById('mapTier').value,
      provider: document.getElementById('mapProvider').value
    });

    document.getElementById('mapCountText').textContent = 'Memuat...';
    fetch('<?= cp_e(cp_url('proses/pencarian.php')) ?>?' + params.toString())
      .then(function (r) { return r.json(); })
      .then(function (res) {
        clusterGroup.clearLayers();
        if (!res || !res.markers) return;
        document.getElementById('mapCountText').textContent = res.count.toLocaleString('id-ID') + ' lokasi';

        const bounds = [];
        res.markers.forEach(function (m) {
          const color = tierColor(m.tier);
          const marker = L.circleMarker([m.lat, m.lng], {
            radius: 7,
            fillColor: color,
            color: '#ffffff',
            weight: 1.5,
            fillOpacity: 0.92
          });

          const mapsUrl = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(m.lat + ',' + m.lng);
          const detailUrl = '<?= cp_e(cp_url('detail-stasiun.php?id=')) ?>' + m.id;
          const opLabel = m.brand ? (m.brand + ' (' + m.prov_type + ')') : m.prov_type;

          marker.bindPopup(
            '<div style="min-width:220px;font-family:inherit;">' +
            '<strong style="font-size:14px;">' + escapeHtml(m.name) + '</strong><br>' +
            '<span style="font-size:12px;color:#475569;">' + escapeHtml(m.addr || (m.city + ', ' + m.prov)) + '</span><br>' +
            '<div style="margin:8px 0;padding:6px 8px;background:#f1f5f9;border-radius:6px;font-size:12px;">' +
              '<strong>Operator:</strong> ' + escapeHtml(opLabel) + '<br>' +
              '<strong>Daya:</strong> ' + m.kw + ' kW (' + escapeHtml(m.tier) + ')<br>' +
              '<strong>Charger:</strong> ' + m.chargers + ' &bull; <strong>Konektor:</strong> ' + m.connectors +
            '</div>' +
            '<div style="display:flex;gap:6px;flex-wrap:wrap;">' +
              '<a href="' + detailUrl + '" style="background:#0f172a;color:#fff;padding:5px 9px;border-radius:6px;font-size:12px;font-weight:600;">Detail</a>' +
              '<a href="' + mapsUrl + '" target="_blank" rel="noopener" style="background:#059669;color:#fff;padding:5px 9px;border-radius:6px;font-size:12px;font-weight:600;">Navigasi Maps</a>' +
            '</div>' +
            '</div>'
          );

          marker.on('click', function () {
            showSelected(m);
          });

          clusterGroup.addLayer(marker);
          bounds.push([m.lat, m.lng]);
        });

        if (bounds.length > 0 && (params.get('province') || params.get('q'))) {
          map.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
        } else if (bounds.length > 0 && !params.get('province') && !params.get('q')) {
          map.setView([-2.4, 117.5], 5);
        }
      });
  }

  document.getElementById('applyMapFilter').addEventListener('click', loadMarkers);
  document.getElementById('mapSearch').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') loadMarkers();
  });
  document.getElementById('resetMapFilter').addEventListener('click', function () {
    document.getElementById('mapSearch').value = '';
    document.getElementById('mapProv').value = '';
    document.getElementById('mapTier').value = '';
    document.getElementById('mapProvider').value = '';
    document.getElementById('selectedStationPanel').style.display = 'none';
    loadMarkers();
  });

  loadMarkers();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
