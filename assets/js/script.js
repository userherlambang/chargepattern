/**
 * ChargePattern Client-Side Interactivity
 */
(function () {
  // Mobile nav toggle
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', function () {
      const open = navLinks.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Toast helper
  const toastEl = document.getElementById('cpToast');
  let toastTimer = null;
  window.cpShowToast = function (msg) {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      toastEl.classList.remove('show');
    }, 2600);
  };

  // Global Favorite Toggle handler (delegated)
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('.js-fav-toggle');
    if (!btn) return;
    e.preventDefault();

    const stationId = btn.getAttribute('data-station-id');
    if (!stationId) return;

    const base = (window.CP_BASE_URL || '').replace(/\/+$/, '');
    const endpoint = base + '/proses/favorit.php';

    btn.disabled = true;
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('station_id', stationId);

    fetch(endpoint, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin'
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (!data || !data.ok) {
          window.cpShowToast('Gagal memperbarui favorit.');
          return;
        }
        const isFav = !!data.favorited;
        document.querySelectorAll('.js-fav-toggle[data-station-id="' + stationId + '"]').forEach(function (el) {
          el.classList.toggle('is-fav', isFav);
          const label = el.querySelector('.fav-label');
          if (label) {
            label.textContent = isFav ? 'Tersimpan di Favorit' : 'Simpan Favorit';
          }
        });

        const badge = document.getElementById('navFavBadge');
        if (badge && typeof data.total_favorit !== 'undefined') {
          badge.textContent = data.total_favorit;
        }

        window.cpShowToast(isFav ? 'SPKLU ditambahkan ke Favorit.' : 'SPKLU dihapus dari Favorit.');

        // Jika berada di halaman favorit dan user menghapus item, reload atau hilangkan kartu
        if (!isFav && btn.getAttribute('data-remove-card') === '1') {
          const card = btn.closest('.station-card');
          if (card) {
            card.style.opacity = '0.4';
            setTimeout(function () {
              window.location.reload();
            }, 220);
          }
        }
      })
      .catch(function () {
        window.cpShowToast('Terjadi kesalahan jaringan.');
      })
      .finally(function () {
        btn.disabled = false;
      });
  });
})();
