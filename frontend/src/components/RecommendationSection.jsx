import React, { useState } from 'react';
import { motion } from 'framer-motion';
import { Compass, Network, MapPinned, Zap, ArrowRight } from 'lucide-react';

export default function RecommendationSection({ recommendations }) {
  const [mode, setMode] = useState('both'); // 'both' | 'data' | 'apriori'

  const dataRecs = recommendations?.data_recommendations;
  const highPowerProvs = dataRecs?.high_power_provinces || [];
  const lowCovProvs = dataRecs?.low_coverage_provinces || [];
  const locProfiles = dataRecs?.location_group_profiles || [];
  const aprioriInsights = recommendations?.apriori_insights || [];

  return (
    <section id="recommendations" className="py-24 sm:py-28 relative border-t border-slate-800/70">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        <div className="flex flex-wrap items-end justify-between gap-4 mb-10">
          <div className="max-w-3xl">
            <div className="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-widest text-cyan-300 mb-2.5">
              <Compass className="w-4 h-4" />
              <span>Rekomendasi &amp; Temuan Menarik dari Data</span>
            </div>
            <h2 className="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">
              Rekomendasi Lokasi &amp; Pola Karakteristik SPKLU
            </h2>
            <p className="text-slate-400 mt-2 text-sm sm:text-base leading-relaxed">
              Informasi dipisahkan antara ringkasan data lokasi wilayah dengan temuan pola kemunculan bersama dari dataset.
            </p>
          </div>

          <div className="flex items-center gap-1.5 p-1 rounded-xl bg-slate-900/80 border border-slate-700/70">
            {[
              { id: 'both', label: 'Semua' },
              { id: 'data', label: 'Data Wilayah' },
              { id: 'apriori', label: 'Temuan Menarik dari Data' }
            ].map((tab) => (
              <button
                key={tab.id}
                type="button"
                onClick={() => setMode(tab.id)}
                className={`px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors ${
                  mode === tab.id ? 'bg-sky-500 text-slate-950 font-bold' : 'text-slate-300 hover:text-white'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>
        </div>

        <div className="space-y-10">
          {/* PART 1: Rekomendasi Lokasi Berbasis Data (SQL Aggregations) */}
          {(mode === 'both' || mode === 'data') && (
            <div className="glass-panel rounded-3xl p-6 sm:p-8 border-sky-400/25">
              <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-sky-500/15 border border-sky-400/30 flex items-center justify-center">
                    <MapPinned className="w-5 h-5 text-sky-400" />
                  </div>
                  <div>
                    <span className="text-[11px] font-mono uppercase tracking-wider text-sky-300">
                      Ringkasan Data Wilayah
                    </span>
                    <h3 className="font-display text-lg sm:text-xl font-bold text-white">
                      Rekomendasi Lokasi &amp; Profil Wilayah Berdasarkan Data
                    </h3>
                  </div>
                </div>
                <span className="px-3 py-1 rounded-full bg-sky-500/10 border border-sky-400/25 text-[11px] font-mono text-sky-200">
                  Sumber: Dataset Stasiun SPKLU
                </span>
              </div>

              <div className="grid lg:grid-cols-3 gap-6">
                {/* 1. Provinsi Berdaya Rata-rata Tertinggi */}
                <div className="glass-card rounded-2xl p-5">
                  <h4 className="font-display font-bold text-sm text-white mb-1 flex items-center gap-2">
                    <Zap className="w-4 h-4 text-cyan-300" />
                    <span>Provinsi Berdaya Rata-rata Tinggi</span>
                  </h4>
                  <p className="text-xs text-slate-400 mb-4">
                    Cocok untuk pengisian cepat pada rute antarkota (minimal 10 SPKLU).
                  </p>
                  <div className="space-y-2.5">
                    {highPowerProvs.map((p) => (
                      <div key={p.province} className="p-3 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between text-xs">
                        <div>
                          <div className="font-semibold text-white">{p.province}</div>
                          <div className="text-slate-400 text-[11px]">{p.total_stations} SPKLU • {p.ultra_count} Ultra-Rapid</div>
                        </div>
                        <div className="font-mono font-bold text-cyan-300">{p.avg_kw} kW</div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* 2. Wilayah Cakupan Masih Jarang (Peluang Ekspansi) */}
                <div className="glass-card rounded-2xl p-5">
                  <h4 className="font-display font-bold text-sm text-white mb-1">
                    Wilayah Kepadatan Rendah (Peluang Ekspansi)
                  </h4>
                  <p className="text-xs text-slate-400 mb-4">
                    Provinsi dengan jumlah stasiun paling sedikit dan jarak antar-SPKLU berjauhan.
                  </p>
                  <div className="space-y-2.5">
                    {lowCovProvs.map((p) => (
                      <div key={p.province} className="p-3 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between text-xs">
                        <div>
                          <div className="font-semibold text-white">{p.province}</div>
                          <div className="text-slate-400 text-[11px]">Avg 5km: {p.avg_5km} • Jarak terdekat: {p.avg_nearest_km} km</div>
                        </div>
                        <div className="font-mono font-bold text-amber-300">{p.total_stations} titik</div>
                      </div>
                    ))}
                  </div>
                </div>

                {/* 3. Karakteristik Kelompok Lokasi */}
                <div className="glass-card rounded-2xl p-5">
                  <h4 className="font-display font-bold text-sm text-white mb-1">
                    Profil Daya per Kelompok Lokasi
                  </h4>
                  <p className="text-xs text-slate-400 mb-4">
                    Perbandingan rata-rata daya dan konektor berdasarkan jenis area.
                  </p>
                  <div className="space-y-2">
                    {locProfiles.slice(0, 5).map((lg) => (
                      <div key={lg.location_group} className="p-2.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between text-xs">
                        <div>
                          <div className="font-semibold text-white">{lg.location_group}</div>
                          <div className="text-slate-400 text-[11px]">{lg.total_stations} SPKLU • {lg.avg_connectors} konektor/lokasi</div>
                        </div>
                        <div className="font-mono font-bold text-sky-300">{lg.avg_kw} kW</div>
                      </div>
                    ))}
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* PART 2: Temuan Menarik dari Data (Analisis Pola SPKLU / Apriori) */}
          {(mode === 'both' || mode === 'apriori') && (
            <div className="glass-panel rounded-3xl p-6 sm:p-8 border-cyan-400/25">
              <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div className="flex items-center gap-3">
                  <div className="w-10 h-10 rounded-xl bg-cyan-400/15 border border-cyan-300/30 flex items-center justify-center">
                    <Network className="w-5 h-5 text-cyan-300" />
                  </div>
                  <div>
                    <span className="text-[11px] font-mono uppercase tracking-wider text-cyan-300">
                      Analisis Pola SPKLU
                    </span>
                    <h3 className="font-display text-lg sm:text-xl font-bold text-white">
                      Kombinasi karakteristik SPKLU yang sering ditemukan bersama
                    </h3>
                  </div>
                </div>
                <span className="px-3 py-1 rounded-full bg-cyan-400/10 border border-cyan-300/25 text-[11px] font-mono text-cyan-200">
                  Temuan Menarik dari Data <span className="text-slate-400">(Apriori)</span>
                </span>
              </div>

              <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                {aprioriInsights.map((ins, idx) => (
                  <motion.article
                    key={`${ins.antecedents}-${ins.consequents}-${idx}`}
                    whileHover={{ y: -3 }}
                    className="glass-card rounded-2xl p-5 flex flex-col justify-between gap-4"
                  >
                    <div>
                      <div className="text-[10.5px] font-mono uppercase tracking-wider text-sky-300 mb-2.5">
                        {ins.category}
                      </div>
                      <div className="flex flex-wrap items-center gap-1.5 mb-3">
                        <span className="px-2 py-1 rounded-lg bg-slate-900 border border-slate-700 text-[11px] text-slate-200">
                          {ins.antecedents}
                        </span>
                        <ArrowRight className="w-3.5 h-3.5 text-cyan-300 shrink-0" />
                        <span className="px-2 py-1 rounded-lg bg-cyan-500/15 border border-cyan-400/35 text-[11px] text-cyan-200 font-semibold">
                          {ins.consequents}
                        </span>
                      </div>
                      <p className="text-xs text-slate-300/90 leading-relaxed">
                        {ins.narrative}
                      </p>
                    </div>

                    <div className="pt-3 border-t border-slate-800/80 grid grid-cols-3 gap-2 text-[10.5px] font-mono">
                      <div>
                        <span className="block text-slate-500">Muncul (Sup)</span>
                        <strong className="text-slate-200">{(ins.support * 100).toFixed(1)}%</strong>
                      </div>
                      <div>
                        <span className="block text-slate-500">Pola (Conf)</span>
                        <strong className="text-white">{(ins.confidence * 100).toFixed(1)}%</strong>
                      </div>
                      <div>
                        <span className="block text-slate-500">Kekuatan (Lift)</span>
                        <strong className="text-cyan-300">{ins.lift.toFixed(2)}</strong>
                      </div>
                    </div>
                  </motion.article>
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </section>
  );
}
