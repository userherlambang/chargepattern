import React from 'react';
import { Zap, Database, ExternalLink } from 'lucide-react';
import { getBaseUrl } from '../services/api';

export default function Footer({ kpi, onNavigate }) {
  const base = getBaseUrl();

  return (
    <footer className="relative border-t border-sky-400/15 bg-[#02050f] pt-16 pb-10 overflow-hidden">
      <div className="pointer-events-none absolute bottom-0 left-1/2 -translate-x-1/2 w-[720px] h-[220px] bg-sky-500/10 blur-[120px]" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 relative z-10">
        {/* Big Headline Banner */}
        <div className="glass-panel rounded-3xl p-8 sm:p-10 mb-12 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div>
            <div className="text-xs font-mono uppercase tracking-widest text-cyan-300 mb-2">
              ChargePattern Intelligence Platform
            </div>
            <h2 className="font-display text-3xl sm:text-4xl font-bold text-white tracking-tight">
              Charge Smarter. Drive Further.
            </h2>
            <p className="text-sm text-slate-300 mt-2 max-w-xl">
              Platform pencarian SPKLU Indonesia dan analisis pola infrastruktur kendaraan listrik berbasis algoritma Association Rule Mining (Apriori).
            </p>
          </div>
          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              onClick={() => onNavigate('explore')}
              className="px-5 py-3 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold text-xs"
            >
              Explore Charging Stations
            </button>
            <button
              type="button"
              onClick={() => onNavigate('apriori')}
              className="px-5 py-3 rounded-xl glass-card text-white font-semibold text-xs"
            >
              Analisis Apriori
            </button>
          </div>
        </div>

        {/* Footer Links Grid */}
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-slate-800/80 text-sm">
          <div className="space-y-3">
            <div className="flex items-center gap-2.5">
              <div className="w-8 h-8 rounded-lg bg-gradient-to-br from-sky-400 to-cyan-300 text-slate-950 flex items-center justify-center">
                <Zap className="w-4 h-4 fill-current" />
              </div>
              <span className="font-display font-bold text-white text-base">ChargePattern</span>
            </div>
            <p className="text-xs text-slate-400 leading-relaxed">
              Menggabungkan peta lokasi SPKLU bagi pengendara kendaraan listrik dengan visualisasi statistik dan penggalian pola infrastruktur (Apriori).
            </p>
          </div>

          <div>
            <h4 className="font-display font-bold text-white text-xs uppercase tracking-wider mb-3">
              Navigasi Halaman
            </h4>
            <ul className="space-y-2 text-xs text-slate-400">
              <li><button type="button" onClick={() => onNavigate('hero')} className="hover:text-cyan-300">Beranda</button></li>
              <li><button type="button" onClick={() => onNavigate('statistics')} className="hover:text-cyan-300">Statistik Nasional</button></li>
              <li><button type="button" onClick={() => onNavigate('explore')} className="hover:text-cyan-300">Explore SPKLU</button></li>
              <li><button type="button" onClick={() => onNavigate('apriori')} className="hover:text-cyan-300">Data Mining &amp; Apriori</button></li>
              <li><button type="button" onClick={() => onNavigate('recommendations')} className="hover:text-cyan-300">Rekomendasi</button></li>
            </ul>
          </div>

          <div>
            <h4 className="font-display font-bold text-white text-xs uppercase tracking-wider mb-3">
              Portal Multi-Halaman PHP
            </h4>
            <ul className="space-y-2 text-xs text-slate-400">
              <li>
                <a href={`${base}/cari-charging.php`} className="hover:text-cyan-300 inline-flex items-center gap-1">
                  Cari Charging Station <ExternalLink className="w-3 h-3" />
                </a>
              </li>
              <li>
                <a href={`${base}/peta.php`} className="hover:text-cyan-300 inline-flex items-center gap-1">
                  Peta SPKLU Penuh <ExternalLink className="w-3 h-3" />
                </a>
              </li>
              <li>
                <a href={`${base}/dashboard/index.php`} className="hover:text-cyan-300 inline-flex items-center gap-1">
                  Dashboard Infrastruktur <ExternalLink className="w-3 h-3" />
                </a>
              </li>
              <li>
                <a href={`${base}/dashboard/apriori.php`} className="hover:text-cyan-300 inline-flex items-center gap-1">
                  Dashboard Apriori <ExternalLink className="w-3 h-3" />
                </a>
              </li>
              <li>
                <a href={`${base}/tentang.php`} className="hover:text-cyan-300 inline-flex items-center gap-1">
                  Tentang &amp; Metodologi <ExternalLink className="w-3 h-3" />
                </a>
              </li>
            </ul>
          </div>

          <div>
            <h4 className="font-display font-bold text-white text-xs uppercase tracking-wider mb-3 flex items-center gap-1.5">
              <Database className="w-3.5 h-3.5 text-cyan-300" />
              <span>Sumber Dataset</span>
            </h4>
            <p className="text-xs text-slate-400 leading-relaxed">
              Dataset berasal dari <code>spklu_stations.csv</code> ({kpi ? kpi.total_stations.toLocaleString('id-ID') : '2.454'} lokasi SPKLU di {kpi ? kpi.total_provinces : 34} provinsi) yang tersimpan pada database MySQL <code>chargepattern</code>.
            </p>
          </div>
        </div>

        <div className="pt-6 flex flex-wrap items-center justify-between gap-4 text-xs text-slate-500">
          <span>&copy; {new Date().getFullYear()} ChargePattern – Smart Electric Vehicle Charging Intelligence Platform</span>
          <span>Powered by PHP + MySQL + React + Tailwind + GSAP + Lenis + Leaflet + Recharts</span>
        </div>
      </div>
    </footer>
  );
}
