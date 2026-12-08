<?php
$isDash = strpos($activePage, 'dashboard') === 0;
?>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= cp_e(cp_url('index.php')) ?>" class="brand-logo">
            <span class="brand-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>ChargePattern</strong>
                <small>EV Station &amp; Apriori Analytics</small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-links" id="navLinks">
            <a href="<?= cp_e(cp_url('index.php')) ?>" class="nav-link <?= $activePage === 'beranda' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= cp_e(cp_url('cari-charging.php')) ?>" class="nav-link <?= $activePage === 'cari' ? 'active' : '' ?>">Cari SPKLU</a>
            <a href="<?= cp_e(cp_url('peta.php')) ?>" class="nav-link <?= $activePage === 'peta' ? 'active' : '' ?>">Peta SPKLU</a>
            <a href="<?= cp_e(cp_url('favorit.php')) ?>" class="nav-link <?= $activePage === 'favorit' ? 'active' : '' ?>">
                Favorit <span class="nav-badge" id="navFavBadge"><?= (int)$favCount ?></span>
            </a>
            <a href="<?= cp_e(cp_url('dashboard/index.php')) ?>" class="nav-link <?= $isDash && $activePage !== 'dashboard-apriori' && $activePage !== 'dashboard-rekomendasi' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>" class="nav-link <?= $activePage === 'dashboard-apriori' ? 'active' : '' ?>">Analisis Apriori</a>
            <a href="<?= cp_e(cp_url('dashboard/rekomendasi.php')) ?>" class="nav-link <?= $activePage === 'dashboard-rekomendasi' ? 'active' : '' ?>">Rekomendasi</a>
            <a href="<?= cp_e(cp_url('tentang.php')) ?>" class="nav-link <?= $activePage === 'tentang' ? 'active' : '' ?>">Tentang</a>
        </nav>
    </div>

    <?php if ($isDash): ?>
    <div class="subnav-bar">
        <div class="container subnav-scroll">
            <a href="<?= cp_e(cp_url('dashboard/index.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-index' ? 'active' : '' ?>">Ringkasan Infrastruktur</a>
            <a href="<?= cp_e(cp_url('dashboard/persebaran.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-persebaran' ? 'active' : '' ?>">Persebaran Provinsi</a>
            <a href="<?= cp_e(cp_url('dashboard/kapasitas.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-kapasitas' ? 'active' : '' ?>">Distribusi Daya</a>
            <a href="<?= cp_e(cp_url('dashboard/konektor.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-konektor' ? 'active' : '' ?>">Charger &amp; Konektor</a>
            <a href="<?= cp_e(cp_url('dashboard/apriori.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-apriori' ? 'active' : '' ?>">Analisis Apriori</a>
            <a href="<?= cp_e(cp_url('dashboard/rekomendasi.php')) ?>" class="subnav-pill <?= $activePage === 'dashboard-rekomendasi' ? 'active' : '' ?>">Rekomendasi Infrastruktur</a>
        </div>
    </div>
    <?php endif; ?>
</header>
