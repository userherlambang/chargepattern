import React, { useState, useEffect, useRef, useCallback } from 'react';
import L from 'leaflet';
import { motion } from 'framer-motion';
import {
  Search,
  MapPin,
  Navigation,
  Bookmark,
  Zap,
  SlidersHorizontal,
  Info,
  RotateCcw,
  ChevronLeft,
  ChevronRight,
  Layers,
  AlertTriangle
} from 'lucide-react';
import { cpApi, getBaseUrl } from '../services/api';

function tierColor(tier = '') {
  const t = tier.toLowerCase();
  if (t.includes('ultra-rapid')) return '#a855f7'; // Violet
  if (t.includes('rapid')) return '#38bdf8';       // Electric Blue
  if (t.includes('fast')) return '#22d3ee';        // Cyan
  return '#f59e0b';                                // Amber AC
}

function tierBadgeClass(tier = '') {
  const t = tier.toLowerCase();
  if (t.includes('ultra-rapid')) return 'bg-purple-500/15 text-purple-200 border-purple-400/35';
  if (t.includes('rapid')) return 'bg-sky-500/15 text-sky-200 border-sky-400/35';
  if (t.includes('fast')) return 'bg-cyan-500/15 text-cyan-200 border-cyan-400/35';
  return 'bg-amber-500/15 text-amber-200 border-amber-400/35';
}

export default function ExploreStationsSection({ filterOptions, onSelectStation, onToggleFavorite, favMap }) {
  const [filters, setFilters] = useState({
    q: '',
    province: '',
    city: '',
    power_tier: '',
    provider: '',
    sort: 'power_desc'
  });
  const [cities, setCities] = useState([]);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [stations, setStations] = useState([]);
  const [total, setTotal] = useState(0);
  const [markers, setMarkers] = useState([]);
  const [selectedMapStation, setSelectedMapStation] = useState(null);
  const [mapError, setMapError] = useState('');
  const [mapStyle, setMapStyle] = useState('carto-dark'); // 'carto-dark' | 'osm-dark' | 'osm-light'

  const mapContainerRef = useRef(null);
  const mapInstanceRef = useRef(null);
  const layerGroupRef = useRef(null);
  const tileLayerRef = useRef(null);
  const lastMarkerKeyRef = useRef('');

  const perPage = 8;

  // Cascade cities when province changes
  useEffect(() => {
    let active = true;
    cpApi
      .getCities(filters.province)
      .then((res) => {
        if (active) setCities(res.cities || []);
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, [filters.province]);

  // Fetch stations + map markers (with pencarian.php fallback)
  const fetchStations = useCallback(
    async (targetPage = page, currentFilters = filters, forceMap = false) => {
      setLoading(true);
      setMapError('');
      const markerKey = JSON.stringify({
        q: currentFilters.q,
        province: currentFilters.province,
        city: currentFilters.city,
        power_tier: currentFilters.power_tier,
        provider: currentFilters.provider
      });
      const needMap = forceMap || markerKey !== lastMarkerKeyRef.current;

      try {
        const res = await cpApi.getStations({
          ...currentFilters,
          limit: perPage,
          offset: (targetPage - 1) * perPage,
          include_map: needMap ? '1' : '0'
        });
        setStations(res.rows || []);
        setTotal(res.total || 0);
        if (needMap && Array.isArray(res.markers)) {
          setMarkers(res.markers);
          lastMarkerKeyRef.current = markerKey;
        }
      } catch (err) {
        console.error('Gagal memuat data stasiun:', err);
        setMapError('Gagal memuat API stasiun utama. Mencoba jalur cadangan...');
        try {
          const qs = new URLSearchParams({
            format: 'map',
            q: currentFilters.q,
            province: currentFilters.province,
            city: currentFilters.city,
            power_tier: currentFilters.power_tier,
            provider: currentFilters.provider
          });
          const fallbackResp = await fetch(`${getBaseUrl()}/proses/pencarian.php?${qs.toString()}`);
          const fb = await fallbackResp.json();
          if (fb && fb.ok) {
            setMarkers(fb.markers || []);
            setMapError('');
          } else {
            setMapError('Tidak dapat terhubung ke API peta SPKLU. Pastikan MySQL & Apache aktif.');
          }
        } catch {
          setMapError('Tidak dapat terhubung ke API peta SPKLU. Pastikan MySQL & Apache aktif.');
        }
      } finally {
        setLoading(false);
      }
    },
    [page, filters]
  );

  useEffect(() => {
    fetchStations(page, filters);
  }, [page, filters, fetchStations]);

  // Initialize Leaflet Map once with preferCanvas & ResizeObserver
  useEffect(() => {
    if (!mapContainerRef.current || mapInstanceRef.current) return;

    const map = L.map(mapContainerRef.current, {
      center: [-2.4, 117.5],
      zoom: 5,
      zoomControl: true,
      preferCanvas: true
    });

    const group = L.layerGroup().addTo(map);
    mapInstanceRef.current = map;
    layerGroupRef.current = group;

    const ro = new ResizeObserver(() => {
      map.invalidateSize();
    });
    ro.observe(mapContainerRef.current);

    const io = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting) {
          setTimeout(() => map.invalidateSize(), 120);
        }
      },
      { threshold: 0.05 }
    );
    io.observe(mapContainerRef.current);

    setTimeout(() => map.invalidateSize(), 350);

    return () => {
      ro.disconnect();
      io.disconnect();
      map.remove();
      mapInstanceRef.current = null;
      layerGroupRef.current = null;
      tileLayerRef.current = null;
    };
  }, []);

  // Manage Tile Layer with automatic fallback if CartoDB fails
  useEffect(() => {
    const map = mapInstanceRef.current;
    if (!map) return;

    if (tileLayerRef.current) {
      map.removeLayer(tileLayerRef.current);
      tileLayerRef.current = null;
    }

    let tileErrors = 0;
    const isCarto = mapStyle === 'carto-dark';
    const url = isCarto
      ? 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'
      : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    const layer = L.tileLayer(url, {
      attribution: isCarto ? '&copy; OpenStreetMap &copy; CARTO' : '&copy; OpenStreetMap contributors',
      subdomains: isCarto ? 'abcd' : 'abc',
      maxZoom: 19
    });

    if (isCarto) {
      layer.on('tileerror', () => {
        tileErrors++;
        if (tileErrors >= 3) {
          setMapStyle('osm-dark');
        }
      });
    }

    layer.addTo(map);
    tileLayerRef.current = layer;
  }, [mapStyle]);

  // Render markers whenever markers list updates
  useEffect(() => {
    const map = mapInstanceRef.current;
    const group = layerGroupRef.current;
    if (!map || !group) return;

    group.clearLayers();
    const bounds = [];

    markers.forEach((m) => {
      if (!Number.isFinite(Number(m.lat)) || !Number.isFinite(Number(m.lng))) return;
      const lat = Number(m.lat);
      const lng = Number(m.lng);
      const color = tierColor(m.tier);
      const circle = L.circleMarker([lat, lng], {
        radius: m.kw >= 100 ? 6.5 : 5,
        fillColor: color,
        color: '#030712',
        weight: 1.2,
        fillOpacity: 0.92
      });

      const mapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${m.lat},${m.lng}`)}`;
      const opText = m.brand ? `${m.brand} (${m.prov_type})` : m.prov_type;

      const popupEl = document.createElement('div');
      popupEl.className = 'text-xs space-y-1.5 min-w-[210px]';
      popupEl.innerHTML = `
        <div class="font-bold text-sm text-white leading-snug"></div>
        <div class="text-slate-300"></div>
        <div class="p-2 rounded-lg bg-slate-900/90 border border-sky-400/20 space-y-0.5 text-[11px]">
          <div><span class="text-slate-400">Operator:</span> <strong class="text-slate-100"></strong></div>
          <div><span class="text-slate-400">Daya:</span> <strong class="text-cyan-300"></strong></div>
          <div><span class="text-slate-400">Perangkat:</span> <strong class="text-white"></strong></div>
        </div>
        <div class="flex gap-2 pt-1">
          <button type="button" class="cp-popup-detail px-2.5 py-1 rounded-lg bg-sky-500 text-slate-950 font-bold text-[11px]">Detail</button>
          <a href="${mapsUrl}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-slate-800 text-cyan-300 border border-cyan-400/30 font-semibold text-[11px]">Google Maps</a>
        </div>
      `;
      popupEl.children[0].textContent = m.name;
      popupEl.children[1].textContent = `${m.city}, ${m.prov}`;
      const infoRows = popupEl.children[2].querySelectorAll('strong');
      infoRows[0].textContent = opText;
      infoRows[1].textContent = `${m.kw} kW (${m.tier})`;
      infoRows[2].textContent = `${m.chargers} Charger • ${m.connectors} Konektor`;

      popupEl.querySelector('.cp-popup-detail').addEventListener('click', () => {
        onSelectStation(m.id);
      });

      circle.bindPopup(popupEl);
      circle.on('click', () => {
        setSelectedMapStation(m);
      });

      circle.addTo(group);
      bounds.push([lat, lng]);
    });

    if (bounds.length > 0 && (filters.province || filters.city || filters.q)) {
      map.fitBounds(bounds, { padding: [36, 36], maxZoom: 12 });
    } else if (bounds.length > 0 && !filters.province && !filters.city && !filters.q) {
      map.setView([-2.4, 117.5], 5);
    }
  }, [markers, filters.province, filters.city, filters.q, onSelectStation]);

  const handleFilterChange = (key, value) => {
    setPage(1);
    setFilters((prev) => ({
      ...prev,
      [key]: value,
      ...(key === 'province' ? { city: '' } : {})
    }));
  };

  const resetFilters = () => {
    setPage(1);
    setSelectedMapStation(null);
    setFilters({
      q: '',
      province: '',
      city: '',
      power_tier: '',
      provider: '',
      sort: 'power_desc'
    });
  };

  const totalPages = Math.max(1, Math.ceil(total / perPage));

  return (
    <section id="explore" className="py-24 sm:py-28 relative">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        {/* Heading */}
        <div className="flex flex-wrap items-end justify-between gap-4 mb-10">
          <div className="max-w-2xl">
            <div className="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-widest text-cyan-300 mb-3">
              <MapPin className="w-4 h-4" />
              <span>Explore Charging Stations</span>
            </div>
            <h2 className="font-display text-3xl sm:text-4xl font-bold text-white tracking-tight">
              Peta Interaktif &amp; Pencarian Lokasi SPKLU
            </h2>
            <p className="text-slate-400 mt-2 text-base">
              Cari stasiun berdasarkan nama, provinsi, kota, daya pengisian, atau penyedia. Klik marker di peta untuk pratinjau cepat dan rute Google Maps.
            </p>
          </div>
          <div className="glass-card rounded-2xl px-4 py-2.5 text-xs text-slate-300 flex items-center gap-2.5">
            <Info className="w-4 h-4 text-cyan-300 shrink-0" />
            <span>Status real-time konektor tidak tersedia di dataset statis.</span>
          </div>
        </div>

        {/* Search & Filter Control Bar */}
        <div className="glass-panel rounded-3xl p-5 mb-6">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div className="lg:col-span-2 relative">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={filters.q}
                onChange={(e) => handleFilterChange('q', e.target.value)}
                placeholder="Cari nama SPKLU, alamat, kota..."
                className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-950/75 border border-slate-700/70 text-sm text-white placeholder:text-slate-500 focus:outline-none focus:border-cyan-400"
              />
            </div>

            <select
              value={filters.province}
              onChange={(e) => handleFilterChange('province', e.target.value)}
              className="px-3.5 py-2.5 rounded-xl bg-slate-950/75 border border-slate-700/70 text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
            >
              <option value="">Semua Provinsi</option>
              {(filterOptions?.provinces || []).map((p) => (
                <option key={p} value={p}>{p}</option>
              ))}
            </select>

            <select
              value={filters.city}
              onChange={(e) => handleFilterChange('city', e.target.value)}
              className="px-3.5 py-2.5 rounded-xl bg-slate-950/75 border border-slate-700/70 text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
            >
              <option value="">Semua Kota / Kab</option>
              {cities.map((c) => (
                <option key={c} value={c}>{c}</option>
              ))}
            </select>

            <select
              value={filters.power_tier}
              onChange={(e) => handleFilterChange('power_tier', e.target.value)}
              className="px-3.5 py-2.5 rounded-xl bg-slate-950/75 border border-slate-700/70 text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
            >
              <option value="">Semua Kategori Daya</option>
              {(filterOptions?.power_tiers || []).map((t) => (
                <option key={t} value={t}>{t}</option>
              ))}
            </select>

            <div className="flex gap-2">
              <select
                value={filters.provider}
                onChange={(e) => handleFilterChange('provider', e.target.value)}
                className="w-full px-3 py-2.5 rounded-xl bg-slate-950/75 border border-slate-700/70 text-sm text-slate-100 focus:outline-none focus:border-cyan-400"
              >
                <option value="">Semua Penyedia</option>
                {(filterOptions?.providers || []).map((pr) => (
                  <option key={pr} value={pr}>{pr}</option>
                ))}
              </select>
              <button
                type="button"
                onClick={resetFilters}
                title="Reset filter"
                className="px-3 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-300 hover:text-white transition-colors shrink-0"
              >
                <RotateCcw className="w-4 h-4" />
              </button>
            </div>
          </div>

          <div className="mt-4 pt-3.5 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
            <div className="flex flex-wrap items-center gap-4">
              <span>
                Ditemukan <strong className="text-white font-mono">{total.toLocaleString('id-ID')}</strong> SPKLU
                ({markers.length.toLocaleString('id-ID')} marker di peta)
              </span>
              <div className="flex flex-wrap items-center gap-3">
                <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded-full bg-purple-500" />Ultra-Rapid (&ge;100kW)</span>
                <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded-full bg-sky-400" />Rapid (50-99kW)</span>
                <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded-full bg-cyan-400" />Fast (25-49kW)</span>
                <span className="inline-flex items-center gap-1.5"><span className="w-2.5 h-2.5 rounded-full bg-amber-500" />AC (&le;24kW)</span>
              </div>
            </div>

            <div className="flex items-center gap-2">
              <SlidersHorizontal className="w-3.5 h-3.5 text-sky-400" />
              <select
                value={filters.sort}
                onChange={(e) => handleFilterChange('sort', e.target.value)}
                className="bg-transparent text-slate-200 font-semibold focus:outline-none cursor-pointer"
              >
                <option value="power_desc" className="bg-slate-900">Urutkan: Daya Tertinggi</option>
                <option value="connectors_desc" className="bg-slate-900">Urutkan: Konektor Terbanyak</option>
                <option value="chargers_desc" className="bg-slate-900">Urutkan: Charger Terbanyak</option>
                <option value="density_desc" className="bg-slate-900">Urutkan: Area Terpadat (5km)</option>
                <option value="name_asc" className="bg-slate-900">Urutkan: Nama A–Z</option>
              </select>
            </div>
          </div>
        </div>

        {/* Map + Selected Marker Preview */}
        {mapError && (
          <div className="mb-4 glass-panel rounded-2xl p-4 border border-amber-400/35 bg-amber-500/10 flex flex-wrap items-center justify-between gap-3 text-xs text-amber-100">
            <div className="flex items-center gap-2">
              <AlertTriangle className="w-4 h-4 text-amber-300 shrink-0" />
              <span>{mapError}</span>
            </div>
            <button
              type="button"
              onClick={() => fetchStations(page, filters, true)}
              className="px-3 py-1.5 rounded-xl bg-amber-400 text-slate-950 font-bold"
            >
              Muat Ulang Peta
            </button>
          </div>
        )}

        <div className="grid lg:grid-cols-12 gap-6 mb-8">
          <div className="lg:col-span-8 glass-panel rounded-3xl p-3 overflow-hidden relative">
            <div className="absolute top-5 right-5 z-[400] flex items-center gap-1.5 bg-slate-950/85 backdrop-blur-md border border-sky-400/30 rounded-xl p-1">
              <Layers className="w-3.5 h-3.5 text-cyan-300 ml-1.5" />
              {[
                { id: 'carto-dark', label: 'Dark' },
                { id: 'osm-dark', label: 'OSM Dark' },
                { id: 'osm-light', label: 'OSM Terang' }
              ].map((st) => (
                <button
                  key={st.id}
                  type="button"
                  onClick={() => setMapStyle(st.id)}
                  className={`px-2 py-1 rounded-lg text-[11px] font-semibold transition-colors ${
                    mapStyle === st.id
                      ? 'bg-sky-500 text-slate-950 font-bold'
                      : 'text-slate-300 hover:text-white'
                  }`}
                >
                  {st.label}
                </button>
              ))}
            </div>
            <div
              ref={mapContainerRef}
              className={`w-full h-[460px] rounded-2xl overflow-hidden z-10 ${
                mapStyle === 'osm-dark' ? 'cp-osm-dark' : ''
              }`}
            />
          </div>

          <div className="lg:col-span-4 glass-panel rounded-3xl p-6 flex flex-col justify-between">
            {selectedMapStation ? (
              <div className="space-y-4">
                <div className="flex items-start justify-between gap-2">
                  <span className={`px-2.5 py-1 rounded-full text-[11px] font-bold border ${tierBadgeClass(selectedMapStation.tier)}`}>
                    {selectedMapStation.kw} kW • {selectedMapStation.tier}
                  </span>
                  <button
                    type="button"
                    onClick={() => onToggleFavorite(selectedMapStation.id)}
                    className={`p-2 rounded-xl border transition-colors ${
                      favMap[selectedMapStation.id]
                        ? 'bg-cyan-400/20 border-cyan-300 text-cyan-200'
                        : 'bg-slate-900/70 border-slate-700 text-slate-400 hover:text-white'
                    }`}
                  >
                    <Bookmark className="w-4 h-4" />
                  </button>
                </div>

                <div>
                  <h3 className="font-display text-xl font-bold text-white leading-snug">
                    {selectedMapStation.name}
                  </h3>
                  <p className="text-xs text-slate-400 mt-1.5 leading-relaxed">
                    {selectedMapStation.addr || 'Alamat tidak tercantum'} — {selectedMapStation.city}, {selectedMapStation.prov}
                  </p>
                </div>

                <div className="grid grid-cols-2 gap-3 pt-2">
                  <div className="rounded-xl bg-slate-900/70 border border-slate-800 p-3">
                    <div className="text-[11px] text-slate-400">Unit Charger</div>
                    <div className="font-mono text-lg font-bold text-white">{selectedMapStation.chargers}</div>
                  </div>
                  <div className="rounded-xl bg-slate-900/70 border border-slate-800 p-3">
                    <div className="text-[11px] text-slate-400">Total Konektor</div>
                    <div className="font-mono text-lg font-bold text-cyan-300">{selectedMapStation.connectors}</div>
                  </div>
                </div>

                <div className="text-xs text-slate-300 space-y-1">
                  <div><span className="text-slate-500">Operator:</span> {selectedMapStation.brand || selectedMapStation.prov_type}</div>
                  <div><span className="text-slate-500">Kelompok Lokasi:</span> {selectedMapStation.loc_group}</div>
                  <div><span className="text-slate-500">SPKLU dalam 5 km:</span> {selectedMapStation.within_5km} lokasi</div>
                </div>

                <div className="flex flex-wrap gap-2.5 pt-2">
                  <button
                    type="button"
                    onClick={() => onSelectStation(selectedMapStation.id)}
                    className="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold text-xs"
                  >
                    Detail Lengkap
                  </button>
                  <a
                    href={`https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${selectedMapStation.lat},${selectedMapStation.lng}`)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 border border-sky-400/30 text-cyan-200 font-semibold text-xs"
                  >
                    <Navigation className="w-3.5 h-3.5" />
                    <span>Google Maps</span>
                  </a>
                </div>
              </div>
            ) : (
              <div className="h-full flex flex-col items-center justify-center text-center py-10 space-y-3">
                <div className="w-12 h-12 rounded-2xl bg-sky-500/10 border border-sky-400/25 flex items-center justify-center">
                  <MapPin className="w-6 h-6 text-cyan-300" />
                </div>
                <h3 className="font-display text-lg font-bold text-white">Pilih Titik di Peta</h3>
                <p className="text-xs text-slate-400 max-w-xs leading-relaxed">
                  Klik salah satu marker pada peta Indonesia untuk melihat ringkasan daya, jumlah charger &amp; konektor, serta tautan navigasi.
                </p>
              </div>
            )}

            <div className="mt-6 pt-4 border-t border-slate-800/80 text-[11px] text-slate-500">
              Menampilkan marker berdasarkan koordinat latitude &amp; longitude dari <code>spklu_stations.csv</code>.
            </div>
          </div>
        </div>

        {/* Station Cards List */}
        {loading ? (
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {Array.from({ length: 8 }).map((_, i) => (
              <div key={i} className="glass-card rounded-2xl h-56 animate-pulse" />
            ))}
          </div>
        ) : stations.length === 0 ? (
          <div className="glass-panel rounded-3xl p-12 text-center">
            <h3 className="font-display text-xl font-bold text-white mb-2">Tidak Ada SPKLU Ditemukan</h3>
            <p className="text-sm text-slate-400 mb-5">Coba ubah kata kunci atau reset filter provinsi dan kategori daya.</p>
            <button
              type="button"
              onClick={resetFilters}
              className="px-5 py-2.5 rounded-xl bg-sky-500 text-slate-950 font-bold text-sm"
            >
              Reset Filter
            </button>
          </div>
        ) : (
          <>
            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {stations.map((st) => {
                const isFav = !!favMap[st.station_id];
                const hasCoords = st.latitude !== null && st.longitude !== null;
                return (
                  <motion.article
                    key={st.station_id}
                    whileHover={{ y: -4 }}
                    transition={{ type: 'spring', stiffness: 320, damping: 24 }}
                    className="glass-card rounded-2xl p-5 flex flex-col justify-between gap-4"
                  >
                    <div>
                      <div className="flex items-start justify-between gap-2 mb-2.5">
                        <span className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${tierBadgeClass(st.station_power_tier)}`}>
                          {st.station_power_kW} kW
                        </span>
                        <button
                          type="button"
                          onClick={() => onToggleFavorite(st.station_id)}
                          aria-label="Simpan Favorit"
                          className={`p-1.5 rounded-lg border transition-colors ${
                            isFav
                              ? 'bg-cyan-400/20 border-cyan-300/60 text-cyan-200'
                              : 'bg-slate-900/60 border-slate-700/70 text-slate-400 hover:text-white'
                          }`}
                        >
                          <Bookmark className="w-3.5 h-3.5" />
                        </button>
                      </div>

                      <h3 className="font-display font-bold text-sm text-white line-clamp-2 leading-snug mb-1">
                        {st.location_name}
                      </h3>
                      <p className="text-xs text-slate-400 line-clamp-2">
                        {st.regency_city_clean}, {st.province_name}
                      </p>
                    </div>

                    <div className="space-y-3">
                      <div className="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-slate-950/65 border border-slate-800/80 text-center">
                        <div>
                          <div className="text-[10px] text-slate-400 uppercase">Charger</div>
                          <div className="font-mono text-sm font-bold text-white">{st.total_chargers}</div>
                        </div>
                        <div>
                          <div className="text-[10px] text-slate-400 uppercase">Konektor</div>
                          <div className="font-mono text-sm font-bold text-cyan-300">{st.total_connectors}</div>
                        </div>
                      </div>

                      <div className="flex items-center gap-2">
                        <button
                          type="button"
                          onClick={() => onSelectStation(st.station_id)}
                          className="flex-1 py-2 px-3 rounded-xl bg-white/10 hover:bg-sky-500 hover:text-slate-950 text-white text-xs font-semibold transition-colors"
                        >
                          Detail
                        </button>
                        {hasCoords && (
                          <a
                            href={`https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${st.latitude},${st.longitude}`)}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="py-2 px-3 rounded-xl bg-slate-900/80 hover:bg-slate-800 border border-slate-700 text-cyan-300 text-xs font-semibold inline-flex items-center gap-1"
                            title="Buka di Google Maps"
                          >
                            <Navigation className="w-3.5 h-3.5" />
                            <span>Rute</span>
                          </a>
                        )}
                      </div>
                    </div>
                  </motion.article>
                );
              })}
            </div>

            {/* Pagination */}
            {totalPages > 1 && (
              <div className="mt-8 flex items-center justify-center gap-2">
                <button
                  type="button"
                  disabled={page <= 1}
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                  className="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl glass-card text-xs font-semibold text-slate-200 disabled:opacity-40"
                >
                  <ChevronLeft className="w-4 h-4" />
                  <span>Prev</span>
                </button>
                <span className="px-4 py-2 text-xs font-mono text-slate-300">
                  Halaman {page} / {totalPages}
                </span>
                <button
                  type="button"
                  disabled={page >= totalPages}
                  onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                  className="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl glass-card text-xs font-semibold text-slate-200 disabled:opacity-40"
                >
                  <span>Next</span>
                  <ChevronRight className="w-4 h-4" />
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </section>
  );
}
