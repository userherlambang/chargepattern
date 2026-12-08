import React, { useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { X, Bookmark, Trash2, Navigation, Save } from 'lucide-react';

export default function FavoritesModal({ open, onClose, favorites, onRemove, onSaveNote, onSelectStation }) {
  const [notes, setNotes] = useState({});

  const handleNoteChange = (id, val) => {
    setNotes((prev) => ({ ...prev, [id]: val }));
  };

  return (
    <AnimatePresence>
      {open && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          className="fixed inset-0 z-[65] bg-slate-950/75 backdrop-blur-sm flex justify-end"
          onClick={onClose}
        >
          <motion.aside
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ type: 'spring', stiffness: 320, damping: 32 }}
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-md h-full bg-[#060d1f] border-l border-sky-400/25 p-6 overflow-y-auto flex flex-col"
          >
            <div className="flex items-center justify-between pb-4 border-b border-slate-800">
              <div className="flex items-center gap-2.5">
                <Bookmark className="w-5 h-5 text-cyan-300" />
                <h3 className="font-display text-lg font-bold text-white">
                  SPKLU Favorit ({favorites.length})
                </h3>
              </div>
              <button
                type="button"
                onClick={onClose}
                className="p-2 rounded-xl bg-slate-900 border border-slate-700 text-slate-300 hover:text-white"
              >
                <X className="w-4 h-4" />
              </button>
            </div>

            <div className="flex-1 py-5 space-y-4">
              {favorites.length === 0 ? (
                <div className="text-center py-16 px-4">
                  <Bookmark className="w-10 h-10 text-slate-600 mx-auto mb-3" />
                  <p className="font-display font-semibold text-white mb-1">Belum Ada Favorit</p>
                  <p className="text-xs text-slate-400">
                    Klik ikon bookmark pada kartu atau peta SPKLU untuk menyimpannya ke daftar ini.
                  </p>
                </div>
              ) : (
                favorites.map((st) => {
                  const noteVal = notes[st.station_id] ?? (st.catatan || '');
                  return (
                    <div key={st.station_id} className="glass-card rounded-2xl p-4 space-y-3">
                      <div className="flex items-start justify-between gap-2">
                        <div>
                          <button
                            type="button"
                            onClick={() => {
                              onClose();
                              onSelectStation(st.station_id);
                            }}
                            className="font-display font-bold text-sm text-white hover:text-cyan-300 text-left"
                          >
                            {st.location_name}
                          </button>
                          <div className="text-xs text-slate-400 mt-0.5">
                            {st.regency_city_clean}, {st.province_name}
                          </div>
                        </div>
                        <span className="px-2 py-0.5 rounded-full bg-sky-500/15 border border-sky-400/30 text-[11px] font-mono text-cyan-200 shrink-0">
                          {st.station_power_kW} kW
                        </span>
                      </div>

                      <div className="text-[11px] text-slate-300 font-mono">
                        Charger: {st.total_chargers} • Konektor: {st.total_connectors}
                      </div>

                      <div className="flex gap-1.5">
                        <input
                          type="text"
                          value={noteVal}
                          onChange={(e) => handleNoteChange(st.station_id, e.target.value)}
                          placeholder="Catatan lokasi..."
                          className="flex-1 px-2.5 py-1.5 rounded-lg bg-slate-950/80 border border-slate-700 text-xs text-white focus:border-cyan-400 focus:outline-none"
                        />
                        <button
                          type="button"
                          onClick={() => onSaveNote(st.station_id, noteVal)}
                          className="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-sky-500 hover:text-slate-950 text-xs text-cyan-300 font-semibold inline-flex items-center gap-1"
                          title="Simpan Catatan"
                        >
                          <Save className="w-3.5 h-3.5" />
                        </button>
                      </div>

                      <div className="flex items-center justify-between pt-1">
                        {st.latitude !== null && st.longitude !== null && (
                          <a
                            href={`https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${st.latitude},${st.longitude}`)}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 text-xs font-semibold text-cyan-300 hover:text-cyan-200"
                          >
                            <Navigation className="w-3.5 h-3.5" />
                            <span>Google Maps</span>
                          </a>
                        )}
                        <button
                          type="button"
                          onClick={() => onRemove(st.station_id)}
                          className="inline-flex items-center gap-1 text-xs text-red-300 hover:text-red-200 ml-auto"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                          <span>Hapus</span>
                        </button>
                      </div>
                    </div>
                  );
                })
              )}
            </div>
          </motion.aside>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
