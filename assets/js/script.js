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

  // ChargePattern Assistant (PHP Multi-Page Widget)
  const aiBox = document.getElementById('cpAiBox');
  const aiToggle = document.getElementById('cpAiToggle');
  const aiClose = document.getElementById('cpAiClose');
  const aiForm = document.getElementById('cpAiForm');
  const aiInput = document.getElementById('cpAiInput');
  const aiSend = document.getElementById('cpAiSend');
  const aiMsgs = document.getElementById('cpAiMsgs');
  const aiChips = document.getElementById('cpAiChips');
  const aiHistory = [];

  if (aiBox && aiToggle && aiForm && aiMsgs) {
    const toggleAi = function (forceOpen) {
      const open = typeof forceOpen === 'boolean' ? forceOpen : !aiBox.classList.contains('open');
      aiBox.classList.toggle('open', open);
      aiBox.setAttribute('aria-hidden', open ? 'false' : 'true');
      if (open && aiInput) aiInput.focus();
    };

    aiToggle.addEventListener('click', function () { toggleAi(); });
    if (aiClose) aiClose.addEventListener('click', function () { toggleAi(false); });

    const appendMsg = function (text, cls) {
      const div = document.createElement('div');
      div.className = 'cp-ai-msg ' + cls;
      div.textContent = text;
      aiMsgs.appendChild(div);
      aiMsgs.scrollTop = aiMsgs.scrollHeight;
      return div;
    };

    const sendAi = function (text) {
      const q = (text || '').trim();
      if (!q) return;
      if (aiChips) aiChips.style.display = 'none';
      appendMsg(q, 'user');
      aiInput.value = '';
      aiInput.disabled = true;
      aiSend.disabled = true;
      const loadingEl = appendMsg('Menyiapkan jawaban...', 'bot');

      const base = (window.CP_BASE_URL || '').replace(/\/+$/, '');
      fetch(base + '/proses/assistant.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: q, history: aiHistory.slice(-6) })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          loadingEl.remove();
          if (!data || !data.ok) {
            appendMsg((data && data.error) || 'Layanan AI gagal merespons.', 'err');
            return;
          }
          appendMsg(data.reply, 'bot');
          aiHistory.push({ role: 'user', text: q }, { role: 'model', text: data.reply });
        })
        .catch(function () {
          loadingEl.remove();
          appendMsg('Gagal terhubung ke server ChargePattern Assistant.', 'err');
        })
        .finally(function () {
          aiInput.disabled = false;
          aiSend.disabled = false;
          aiInput.focus();
        });
    };

    aiForm.addEventListener('submit', function (e) {
      e.preventDefault();
      sendAi(aiInput.value);
    });

    if (aiChips) {
      aiChips.addEventListener('click', function (e) {
        const chip = e.target.closest('.cp-ai-chip');
        if (chip) sendAi(chip.getAttribute('data-q'));
      });
    }
  }
})();
