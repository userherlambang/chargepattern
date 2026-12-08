import React, { useEffect, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { X, Navigation, Bookmark, MapPin, Zap, AlertCircle, ExternalLink } from 'lucide-react';
import { cpApi, getBaseUrl } from '../services/api';

export default function StationDetailModal({ stationId, onClose, onSelectStation, onToggleFavorite, favMap }) {
  const [loading, setLoading] = useState(false);
  const [station, setStation] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    if (!stationId) {
      setStation(null);
      return;
    }
    let active = true;
    setLoading(true);
    setError('');
    cpApi
      .getStationDetail(stationId)
      .then((res) => {
        if (active) setStation(res.station);
      })
      .catch((err) => {
        if (active) setError(err.message || 'Gagal memuat detail stasiun');
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [stationId]);

  return (
    <AnimatePresence>
      {stationId && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          className="fixed inset-0 z-[70] bg-slate-950/75 backdrop-blur-md flex items-center justify-center p-4"
          onClick={onClose}
        >
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 18 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 18 }}
            transition={{ duration: 0.2 }}
            onClick={(e) => e.stopPropagation()}
            className="glass-panel w-full max-w-2xl max-h-[88vh] overflow-y-auto rounded-3xl p-6 sm:p-7"
          >
            <div className="flex items-start justify-between gap-4 mb-5">
              <div>
                <span className="text-[11px] font-mono uppercase tracking-wider text-cyan-300">
                  Detail Stasiun SPKLU #{stationId}
                </span>
                <h3 className="font-display text-2xl font-bold text-white mt-1">
                  {loading ? 'Memuat Detail...' : station?.location_name || 'Detail SPKLU'}
                </h3>
              </div>
              <button
                type="button"
                onClick={onClose}
                className="p-2 rounded-xl bg-slate-900/80 border border-slate-700 text-slate-300 hover:text-white"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {loading ? (
              <div className="space-y-3 py-8">
                <div className="h-12 rounded-2xl bg-slate-800/60 animate-pulse" />
                <div className="h-28 rounded-2xl bg-slate-800/60 animate-pulse" />
                <div className="h-28 rounded-2xl bg-slate-800/60 animate-pulse" />
              </div>
            ) : error ? (
              <div className="p-4 rounded-2xl bg-red-500/10 border border-red-400/30 text-sm text-red-200">
                {error}
              </div>
            ) : station ? (
              <div className="space-y-5">
                <p className="text-sm text-slate-300 flex items-start gap-2">
                  <MapPin className="w-4 h-4 text-sky-400 shrink-0 mt-0.5" />
                  <span>
                    {station.address || 'Alamat tidak tercantum'} &bull;{' '}
                    <strong className="text-white">{station.regency_city_clean}, {station.province_name}</strong>
                  </span>
                </p>

                {/* Non-realtime disclaimer */}
                <div className="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-400/25 text-xs text-amber-100 flex items-start gap-2.5">
                  <AlertCircle className="w-4 h-4 text-amber-300 shrink-0 mt-0.5" />
                  <span>
                    Status tercatat di dataset: <strong>{Number(station.status_active) === 1 ? 'Aktif' : 'Non-aktif'}</strong>. Dataset tidak menyediakan status konektor kosong, digunakan, atau offline secara real-time.
                  </span>
                </div>

                {/* Power, Chargers, Connectors separated clearly */}
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                  <div className="glass-card rounded-2xl p-3.5">
                    <div className="text-[11px] text-slate-400">Daya Stasiun</div>
                    <div className="font-mono text-xl font-bold text-cyan-300 mt-0.5">{station.station_power_kW} kW</div>
                    <div className="text-[10px] text-slate-400 mt-0.5">{station.station_power_tier}</div>
                  </div>
                  <div className="glass-card rounded-2xl p-3.5">
                    <div className="text-[11px] text-slate-400">Unit Charger</div>
                    <div className="font-mono text-xl font-bold text-white mt-0.5">{station.total_chargers}</div>
                    <div className="text-[10px] text-slate-400 mt-0.5">Box: {station.n_chargerboxes}</div>
                  </div>
                  <div className="glass-card rounded-2xl p-3.5">
                    <div className="text-[11px] text-slate-400">Total Konektor</div>
                    <div className="font-mono text-xl font-bold text-sky-300 mt-0.5">{station.total_connectors}</div>
                    <div className="text-[10px] text-slate-400 mt-0.5">Terpisah dari charger</div>
                  </div>
                  <div className="glass-card rounded-2xl p-3.5">
                    <div className="text-[11px] text-slate-400">SPKLU 5 km</div>
                    <div className="font-mono text-xl font-bold text-white mt-0.5">{station.stations_within_5km}</div>
                    <div className="text-[10px] text-slate-400 mt-0.5">1km: {station.stations_within_1km} • 3km: {station.stations_within_3km}</div>
                  </div>
                </div>

                <div className="rounded-2xl bg-slate-950/75 border border-slate-800 p-4 grid sm:grid-cols-2 gap-3 text-xs">
                  <div><span className="text-slate-400">Penyedia:</span> <strong className="text-white">{station.provider_type}</strong></div>
                  <div><span className="text-slate-400">Brand Operator:</span> <strong className="text-white">{station.operator_brand || 'Jaringan Utama'}</strong></div>
                  <div><span className="text-slate-400">Tipe Lokasi:</span> <strong className="text-white">{station.location_type}</strong></div>
                  <div><span className="text-slate-400">Kelompok:</span> <strong className="text-white">{station.location_group}</strong></div>
                  <div><span className="text-slate-400">Koordinat:</span> <strong className="font-mono text-cyan-300">{station.latitude}, {station.longitude}</strong></div>
                  <div><span className="text-slate-400">Jarak SPKLU Terdekat:</span> <strong className="font-mono text-white">{station.nearest_road_km} km</strong></div>
                </div>

                {/* Nearby 1km clickable */}
                {station.nearby_1km?.length > 0 && (
                  <div>
                    <h4 className="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">
                      SPKLU Terdekat dalam 1 km ({station.stations_within_1km})
                    </h4>
                    <div className="flex flex-wrap gap-1.5">
                      {station.nearby_1km.map((nb) => (
                        <button
                          key={nb.id}
                          type="button"
                          onClick={() => onSelectStation(nb.id)}
                          className="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-sky-500/20 border border-slate-700 hover:border-cyan-400/40 text-xs text-slate-200 transition-colors"
                        >
                          {nb.name}
                        </button>
                      ))}
                    </div>
                  </div>
                )}

                <div className="flex flex-wrap items-center gap-3 pt-2">
                  <button
                    type="button"
                    onClick={() => onToggleFavorite(station.station_id)}
                    className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border text-xs font-bold transition-colors ${
                      favMap[station.station_id]
                        ? 'bg-cyan-400/20 border-cyan-300 text-cyan-200'
                        : 'bg-slate-900 border-slate-700 text-slate-200 hover:border-cyan-400'
                    }`}
                  >
                    <Bookmark className="w-4 h-4" />
                    <span>{favMap[station.station_id] ? 'Tersimpan di Favorit' : 'Simpan Favorit'}</span>
                  </button>

                  {station.latitude !== null && station.longitude !== null && (
                    <a
                      href={`https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${station.latitude},${station.longitude}`)}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 text-xs font-bold"
                    >
                      <Navigation className="w-4 h-4" />
                      <span>Navigasi Google Maps</span>
                    </a>
                  )}

                  <a
                    href={`${getBaseUrl()}/detail-stasiun.php?id=${station.station_id}`}
                    className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-semibold text-slate-200 ml-auto"
                  >
                    <Zap className="w-3.5 h-3.5 text-sky-400" />
                    <span>Halaman Penuh</span>
                    <ExternalLink className="w-3.5 h-3.5" />
                  </a>
                </div>
              </div>
            ) : null}
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
