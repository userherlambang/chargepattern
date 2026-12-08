</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <div class="brand-logo footer-logo">
                <span class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>ChargePattern</strong>
                    <small>EV Charging Station &amp; Infrastructure Analytics</small>
                </span>
            </div>
            <p class="footer-desc">
                Platform pencarian stasiun pengisian kendaraan listrik (SPKLU) Indonesia sekaligus analitik pola karakteristik infrastruktur berbasis algoritma Apriori.
            </p>
        </div>

        <div class="footer-col">
            <h4>Pencarian Pengendara</h4>
            <ul>
                <li><a href="<?= cp_e(cp_url('cari-charging.php')) ?>">Cari Charging Station</a></li>
                <li><a href="<?= cp_e(cp_url('peta.php')) ?>">Peta Interaktif SPKLU</a></li>
                <li><a href="<?= cp_e(cp_url('favorit.php')) ?>">Lokasi Favorit Saya</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Analitik Infrastruktur</h4>
            <ul>
                <li><a href="<?= cp_e(cp_url('dashboard/index.php')) ?>">Dashboard Ringkasan</a></li>
                <li><a href="<?= cp_e(cp_url('dashboard/persebaran.php')) ?>">Persebaran &amp; Kepadatan</a></li>
                <li><a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>">Analisis Apriori</a></li>
                <li><a href="<?= cp_e(cp_url('dashboard/rekomendasi.php')) ?>">Rekomendasi Infrastruktur</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Catatan Data</h4>
            <p class="footer-note">
                Dataset menyediakan informasi statis stasiun, daya, jumlah charger &amp; konektor, serta kepadatan lokal. Status ketersediaan konektor real-time memerlukan integrasi OCPP/API operator.
            </p>
            <a href="<?= cp_e(cp_url('tentang.php')) ?>" class="footer-link-more">Pelajari Metodologi &rarr;</a>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> ChargePattern — EV Charging Station &amp; Infrastructure Analytics</span>
            <span>Sumber Data: Dataset SPKLU Indonesia</span>
        </div>
    </div>
</footer>

<div id="cpToast" class="cp-toast" role="status" aria-live="polite"></div>

<?php if ($useLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
<?php endif; ?>
<?php if ($useCharts): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin=""></script>
<?php endif; ?>
<script src="<?= cp_e(cp_url('assets/js/script.js')) ?>"></script>
</body>
</html>
