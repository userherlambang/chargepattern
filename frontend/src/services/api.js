const getApiUrl = () => {
  if (typeof window !== 'undefined' && window.__CP_CONFIG__?.apiUrl) {
    return window.__CP_CONFIG__.apiUrl;
  }
  return '/daming/proses/api.php';
};

const getAssistantUrl = () => {
  if (typeof window !== 'undefined' && window.__CP_CONFIG__?.assistantUrl) {
    return window.__CP_CONFIG__.assistantUrl;
  }
  return '/daming/proses/assistant.php';
};

export const getBaseUrl = () => {
  if (typeof window !== 'undefined' && window.__CP_CONFIG__?.baseUrl !== undefined) {
    return window.__CP_CONFIG__.baseUrl;
  }
  return '/daming';
};

async function fetchJson(url, options = {}) {
  const res = await fetch(url, {
    credentials: 'same-origin',
    ...options
  });
  if (!res.ok) {
    throw new Error(`HTTP ${res.status}`);
  }
  const data = await res.json();
  if (!data || data.ok === false) {
    throw new Error(data?.error || 'Permintaan API gagal');
  }
  return data;
}

export const cpApi = {
  getOverview: () => fetchJson(`${getApiUrl()}?action=overview`),
  getFilterOptions: () => fetchJson(`${getApiUrl()}?action=filters`),
  getCities: (province = '') =>
    fetchJson(`${getApiUrl()}?action=cities&province=${encodeURIComponent(province)}`),
  getStations: (params = {}) => {
    const qs = new URLSearchParams({ action: 'stations', ...params });
    return fetchJson(`${getApiUrl()}?${qs.toString()}`);
  },
  getStationDetail: (id) =>
    fetchJson(`${getApiUrl()}?action=station_detail&id=${encodeURIComponent(id)}`),
  getApriori: () => fetchJson(`${getApiUrl()}?action=apriori`),
  runApriori: (payload) =>
    fetchJson(`${getApiUrl()}?action=apriori`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }),
  getRecommendations: () => fetchJson(`${getApiUrl()}?action=recommendations`),
  getFavorites: () => fetchJson(`${getApiUrl()}?action=favorites`),
  toggleFavorite: (stationId) =>
    fetchJson(`${getApiUrl()}?action=favorites`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ subaction: 'toggle', station_id: stationId })
    }),
  saveFavoriteNote: (stationId, catatan) =>
    fetchJson(`${getApiUrl()}?action=favorites`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ subaction: 'note', station_id: stationId, catatan })
    }),
  askAssistant: async (message, history = []) => {
    const res = await fetch(getAssistantUrl(), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message, history })
    });
    const data = await res.json().catch(() => null);
    if (!data) {
      throw new Error(`Respon server tidak valid (HTTP ${res.status})`);
    }
    if (!data.ok) {
      throw new Error(data.error || 'Gagal menghubungi ChargePattern Assistant.');
    }
    return data;
  }
};
