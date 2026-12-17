import React, { useState, useMemo } from 'react';
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
  ScatterChart,
  Scatter,
  ZAxis,
  Cell
} from 'recharts';
import { Cpu, Play, Download, Search, AlertTriangle, Sparkles } from 'lucide-react';
import { getBaseUrl } from '../services/api';

function CooccurrenceNetworkGraph({ network }) {
  const [hoveredNode, setHoveredNode] = useState(null);
  const nodes = network?.nodes || [];
  const edges = network?.edges || [];

  const positioned = useMemo(() => {
    const cx = 310;
    const cy = 185;
    const rx = 220;
    const ry = 132;
    const map = {};
    nodes.forEach((n, i) => {
      const angle = (2 * Math.PI * i) / Math.max(1, nodes.length) - Math.PI / 2;
      map[n.id] = {
        ...n,
        x: cx + rx * Math.cos(angle),
        y: cy + ry * Math.sin(angle)
      };
    });
    return map;
  }, [nodes]);

  if (nodes.length === 0) {
    return (
      <div className="h-[370px] flex items-center justify-center text-sm text-slate-400">
        Tidak cukup relasi antar-item untuk ditampilkan pada parameter saat ini.
      </div>
    );
  }

  return (
    <div className="relative">
      <svg viewBox="0 0 620 370" className="w-full h-[355px] select-none">
        <defs>
          <radialGradient id="nodeGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stopColor="#22d3ee" stopOpacity="0.45" />
            <stop offset="100%" stopColor="#22d3ee" stopOpacity="0" />
          </radialGradient>
        </defs>

        {/* Edges */}
        {edges.map((e, idx) => {
          const s = positioned[e.source];
          const t = positioned[e.target];
          if (!s || !t) return null;
          const isFocus = !hoveredNode || hoveredNode === e.source || hoveredNode === e.target;
          const strokeOpacity = isFocus ? Math.min(0.95, 0.25 + (e.lift - 1) * 0.5) : 0.08;
          return (
            <line
              key={`${e.source}-${e.target}-${idx}`}
              x1={s.x}
              y1={s.y}
              x2={t.x}
              y2={t.y}
              stroke={e.lift >= 1.6 ? '#22d3ee' : '#38bdf8'}
              strokeWidth={Math.min(3.6, 1 + (e.lift - 1) * 1.4)}
              strokeOpacity={strokeOpacity}
            />
          );
        })}

        {/* Nodes */}
        {nodes.map((n) => {
          const p = positioned[n.id];
          if (!p) return null;
          const isHover = hoveredNode === n.id;
          const shortLabel = n.id.length > 22 ? `${n.id.slice(0, 20)}..` : n.id;
          return (
            <g
              key={n.id}
              transform={`translate(${p.x}, ${p.y})`}
              onMouseEnter={() => setHoveredNode(n.id)}
              onMouseLeave={() => setHoveredNode(null)}
              className="cursor-pointer"
            >
              {isHover && <circle r="24" fill="url(#nodeGlow)" />}
              <circle
                r={isHover ? 11 : 8.5}
                fill={isHover ? '#22d3ee' : '#0ea5e9'}
                stroke="#030712"
                strokeWidth="2"
              />
              <text
                y={p.y < 185 ? -14 : 21}
                textAnchor="middle"
                fill={isHover ? '#67e8f9' : '#cbd5e1'}
                fontSize="10"
                fontWeight={isHover ? '700' : '500'}
              >
                {shortLabel}
              </text>
            </g>
          );
        })}
      </svg>

      {hoveredNode && (
        <div className="mt-2 px-3 py-2 rounded-xl bg-slate-900/90 border border-cyan-400/30 text-xs text-slate-200 flex items-center justify-between">
          <span>Atribut: <strong className="text-cyan-300">{hoveredNode}</strong></span>
          <span className="font-mono text-slate-400">
            Relasi kuat: {positioned[hoveredNode]?.degree || 0} • Max Lift: {(positioned[hoveredNode]?.max_lift || 0).toFixed(2)}
          </span>
        </div>
      )}
    </div>
  );
}

export default function AprioriInsightsSection({ aprioriData, onRerunApriori, rerunning }) {
  const meta = aprioriData?.meta;
  const summary = aprioriData?.summary;
  const rules = aprioriData?.rules || [];
  const itemsets = aprioriData?.frequent_itemsets || [];
  const network = aprioriData?.network;

  const [minSup, setMinSup] = useState(meta ? Math.round(meta.min_support * 1000) / 10 : 8);
  const [minConf, setMinConf] = useState(meta ? Math.round(meta.min_confidence * 100) : 50);
  const [minLift, setMinLift] = useState(meta ? meta.min_lift : 1.05);
  const [maxLen, setMaxLen] = useState(4);

  const [ruleQuery, setRuleQuery] = useState('');
  const [itemLenFilter, setItemLenFilter] = useState(0);
  const [activeTab, setActiveTab] = useState('rules');

  const top10Lift = useMemo(
    () =>
      rules.slice(0, 10).map((r, i) => ({
        rank: `#${i + 1}`,
        shortRule:
          `${r.antecedents} → ${r.consequents}`.length > 36
            ? `${(`${r.antecedents} → ${r.consequents}`).slice(0, 34)}..`
            : `${r.antecedents} → ${r.consequents}`,
        fullRule: `${r.antecedents} → ${r.consequents}`,
        lift: Number(r.lift.toFixed(3)),
        confidence: Number((r.confidence * 100).toFixed(1)),
        support: Number((r.support * 100).toFixed(1))
      })),
    [rules]
  );

  const scatterData = useMemo(
    () =>
      rules.slice(0, 180).map((r) => ({
        x: Number((r.support * 100).toFixed(2)),
        y: Number((r.confidence * 100).toFixed(2)),
        z: Number(r.lift.toFixed(3)),
        rule: `${r.antecedents} → ${r.consequents}`
      })),
    [rules]
  );

  const topCombinations = useMemo(
    () =>
      itemsets
        .filter((it) => it.item_count >= 2)
        .sort((a, b) => b.support - a.support)
        .slice(0, 8)
        .map((it) => ({
          name: it.itemset.length > 34 ? `${it.itemset.slice(0, 32)}..` : it.itemset,
          full: it.itemset,
          supportPct: Number((it.support * 100).toFixed(1)),
          count: it.support_count
        })),
    [itemsets]
  );

  const filteredRules = useMemo(() => {
    const q = ruleQuery.trim().toLowerCase();
    return rules
      .filter((r) => !q || `${r.antecedents} ${r.consequents}`.toLowerCase().includes(q))
      .slice(0, 80);
  }, [rules, ruleQuery]);

  const filteredItemsets = useMemo(() => {
    return itemsets
      .filter((it) => itemLenFilter === 0 || it.item_count === itemLenFilter)
      .slice(0, 80);
  }, [itemsets, itemLenFilter]);

  const handleSubmit = (e) => {
    e.preventDefault();
    onRerunApriori({
      min_support: Number(minSup),
      min_confidence: Number(minConf),
      min_lift: Number(minLift),
      max_len: Number(maxLen)
    });
  };

  return (
    <section id="apriori" className="py-24 sm:py-28 relative border-t border-slate-800/70">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        {/* Heading */}
        <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
          <div className="max-w-3xl">
            <div className="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-widest text-cyan-300 mb-2.5">
              <Cpu className="w-4 h-4" />
              <span>Temuan Menarik dari Data</span>
            </div>
            <h2 className="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">
              Analisis Pola SPKLU
            </h2>
            <p className="text-slate-400 mt-2 text-sm sm:text-base leading-relaxed">
              Melihat kombinasi karakteristik SPKLU yang sering ditemukan bersama pada{' '}
              <strong className="text-white">{meta?.total_transactions?.toLocaleString('id-ID') ?? '2.454'}</strong> stasiun di Indonesia{' '}
              <span className="text-xs text-slate-500">(metode Apriori)</span>.
            </p>
          </div>

          <div className="flex flex-wrap gap-2">
            <a
              href={`${getBaseUrl()}/database/apriori_frequent_itemsets.csv`}
              download
              className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl glass-card text-xs font-semibold text-slate-200 hover:text-cyan-300"
            >
              <Download className="w-3.5 h-3.5" />
              <span>Kombinasi Sering (CSV)</span>
            </a>
            <a
              href={`${getBaseUrl()}/database/apriori_association_rules.csv`}
              download
              className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl glass-card text-xs font-semibold text-slate-200 hover:text-cyan-300"
            >
              <Download className="w-3.5 h-3.5" />
              <span>Hubungan Karakteristik (CSV)</span>
            </a>
          </div>
        </div>

        {/* Concise Plain-Language Guide */}
        <div className="glass-panel rounded-2xl p-4 sm:p-5 mb-8 border-amber-400/25 bg-amber-500/5 space-y-2">
          <div className="flex items-start gap-2.5 text-xs sm:text-sm text-slate-200">
            <AlertTriangle className="w-4 h-4 text-amber-300 shrink-0 mt-0.5" />
            <span>
              <strong>Cara Membaca Pola:</strong> Angka di bawah menunjukkan ciri-ciri yang sering muncul bersamaan, <strong>bukan hubungan sebab-akibat</strong> dan bukan status konektor kosong real-time.
            </span>
          </div>
          <ul className="grid sm:grid-cols-3 gap-2 pl-6 text-[11.5px] text-slate-400 list-disc">
            <li><strong className="text-slate-200">Seberapa Sering Kombinasi Muncul</strong> <span className="text-slate-500">(Support)</span>: porsi SPKLU dengan ciri gabungan.</li>
            <li><strong className="text-slate-200">Seberapa Sering Pola Terjadi</strong> <span className="text-slate-500">(Confidence)</span>: peluang ciri kedua ikut muncul.</li>
            <li><strong className="text-slate-200">Kekuatan Hubungan Pola</strong> <span className="text-slate-500">(Lift &gt; 1)</span>: ikatan pola lebih kuat dari kebetulan.</li>
          </ul>
        </div>

        {/* Summary KPI + Parameter Controls */}
        <div className="grid lg:grid-cols-12 gap-6 mb-8">
          <div className="lg:col-span-5 grid grid-cols-2 gap-4">
            <div className="glass-card rounded-2xl p-5">
              <div className="text-xs text-slate-300 font-medium">Kombinasi Sering Ditemukan</div>
              <div className="font-mono text-3xl font-bold text-white mt-1">
                {(summary?.total_itemsets ?? 0).toLocaleString('id-ID')}
              </div>
              <div className="text-[11px] text-cyan-300 mt-1">Frequent Itemsets</div>
            </div>
            <div className="glass-card rounded-2xl p-5">
              <div className="text-xs text-slate-300 font-medium">Hubungan Antar Karakteristik</div>
              <div className="font-mono text-3xl font-bold text-cyan-300 mt-1">
                {(summary?.total_rules ?? 0).toLocaleString('id-ID')}
              </div>
              <div className="text-[11px] text-slate-400 mt-1">Association Rules</div>
            </div>
            <div className="glass-card rounded-2xl p-5">
              <div className="text-xs text-slate-300 font-medium">Kekuatan Hubungan Pola Tertinggi</div>
              <div className="font-mono text-3xl font-bold text-sky-400 mt-1">
                {Number(summary?.max_lift ?? 0).toFixed(2)}
              </div>
              <div className="text-[11px] text-slate-400 mt-1">Lift Ratio Maksimum</div>
            </div>
            <div className="glass-card rounded-2xl p-5">
              <div className="text-xs text-slate-300 font-medium">Rata-rata Seberapa Sering Pola Terjadi</div>
              <div className="font-mono text-3xl font-bold text-white mt-1">
                {(Number(summary?.avg_confidence ?? 0) * 100).toFixed(1)}%
              </div>
              <div className="text-[11px] text-slate-400 mt-1">Confidence Rata-rata</div>
            </div>
          </div>

          <form onSubmit={handleSubmit} className="lg:col-span-7 glass-panel rounded-3xl p-6 flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between mb-4">
                <h3 className="font-display text-base font-bold text-white flex items-center gap-2">
                  <Sparkles className="w-4 h-4 text-cyan-300" />
                  <span>Atur Sensitivitas Pola (Live MySQL)</span>
                </h3>
                <span className="text-[11px] font-mono text-slate-400">
                  Batas Muncul {meta ? `${(meta.min_support * 100).toFixed(1)}%` : '8%'}
                </span>
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Min. Kemunculan (%) <span className="text-slate-500">Support</span></label>
                  <input
                    type="number"
                    step="0.5"
                    min="2"
                    max="50"
                    value={minSup}
                    onChange={(e) => setMinSup(e.target.value)}
                    className="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-slate-700 text-sm font-mono text-white focus:border-cyan-400 focus:outline-none"
                  />
                </div>
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Min. Peluang Pola (%) <span className="text-slate-500">Conf</span></label>
                  <input
                    type="number"
                    step="1"
                    min="20"
                    max="99"
                    value={minConf}
                    onChange={(e) => setMinConf(e.target.value)}
                    className="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-slate-700 text-sm font-mono text-white focus:border-cyan-400 focus:outline-none"
                  />
                </div>
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Min. Kekuatan <span className="text-slate-500">Lift</span></label>
                  <input
                    type="number"
                    step="0.05"
                    min="1.00"
                    max="5.00"
                    value={minLift}
                    onChange={(e) => setMinLift(e.target.value)}
                    className="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-slate-700 text-sm font-mono text-white focus:border-cyan-400 focus:outline-none"
                  />
                </div>
                <div>
                  <label className="block text-[11px] text-slate-400 mb-1">Jumlah Ciri Maks.</label>
                  <select
                    value={maxLen}
                    onChange={(e) => setMaxLen(e.target.value)}
                    className="w-full px-3 py-2 rounded-xl bg-slate-950/80 border border-slate-700 text-sm font-mono text-white focus:border-cyan-400 focus:outline-none"
                  >
                    <option value="3">3 Ciri</option>
                    <option value="4">4 Ciri</option>
                  </select>
                </div>
              </div>
            </div>

            <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
              <p className="text-xs text-slate-400">
                Ubah nilai di atas untuk menghitung ulang pola dari data stasiun secara langsung.
              </p>
              <button
                type="submit"
                disabled={rerunning}
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold text-xs disabled:opacity-60"
              >
                <Play className="w-3.5 h-3.5 fill-current" />
                <span>{rerunning ? 'Menghitung Pola...' : 'Hitung Ulang Pola'}</span>
              </button>
            </div>
          </form>
        </div>

        {/* 4 Distinct Visualizations */}
        <div className="grid lg:grid-cols-2 gap-6 mb-8">
          {/* Viz 1: Top 10 by Lift */}
          <div className="glass-card rounded-3xl p-6">
            <h3 className="font-display text-base sm:text-lg font-bold text-white mb-1">
              10 Hubungan Karakteristik Terkuat
            </h3>
            <p className="text-xs text-slate-400 mb-4">
              Diurutkan berdasarkan Kekuatan Hubungan Pola <span className="text-slate-500">(Lift)</span> tertinggi.
            </p>
            <div className="h-80 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={top10Lift} layout="vertical" margin={{ top: 4, right: 16, left: 10, bottom: 4 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.1)" />
                  <XAxis type="number" tick={{ fill: '#94a3b8', fontSize: 11 }} />
                  <YAxis type="category" dataKey="shortRule" width={190} tick={{ fill: '#cbd5e1', fontSize: 10.5 }} />
                  <Tooltip
                    contentStyle={{
                      backgroundColor: '#060d1f',
                      borderColor: 'rgba(56,189,248,0.35)',
                      borderRadius: '12px',
                      color: '#f8fafc',
                      fontSize: '12px'
                    }}
                    formatter={(val) => [val, 'Kekuatan Hubungan (Lift)']}
                    labelFormatter={(_, payload) => payload?.[0]?.payload?.fullRule || ''}
                  />
                  <Bar dataKey="lift" radius={[0, 6, 6, 0]}>
                    {top10Lift.map((entry, idx) => (
                      <Cell key={entry.rank} fill={idx < 3 ? '#22d3ee' : '#0ea5e9'} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>

          {/* Viz 2: Support vs Confidence Scatter */}
          <div className="glass-card rounded-3xl p-6">
            <h3 className="font-display text-base sm:text-lg font-bold text-white mb-1">
              Frekuensi Kemunculan vs Konsistensi Pola
            </h3>
            <p className="text-xs text-slate-400 mb-4">
              Membandingkan seberapa sering kombinasi muncul <span className="text-slate-500">(Support)</span> dan seberapa sering pola terjadi <span className="text-slate-500">(Confidence)</span>.
            </p>
            <div className="h-80 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <ScatterChart margin={{ top: 10, right: 16, bottom: 16, left: -10 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.1)" />
                  <XAxis
                    type="number"
                    dataKey="x"
                    name="Seberapa Sering Muncul"
                    unit="%"
                    tick={{ fill: '#94a3b8', fontSize: 11 }}
                  />
                  <YAxis
                    type="number"
                    dataKey="y"
                    name="Seberapa Sering Pola Terjadi"
                    unit="%"
                    domain={[0, 105]}
                    tick={{ fill: '#94a3b8', fontSize: 11 }}
                  />
                  <ZAxis type="number" dataKey="z" range={[45, 280]} name="Kekuatan Hubungan (Lift)" />
                  <Tooltip
                    cursor={{ strokeDasharray: '3 3' }}
                    content={({ active, payload }) => {
                      if (!active || !payload?.length) return null;
                      const d = payload[0].payload;
                      return (
                        <div className="p-3 rounded-xl bg-[#060d1f] border border-cyan-400/40 text-xs max-w-xs shadow-xl">
                          <div className="font-semibold text-white mb-1">{d.rule}</div>
                          <div className="font-mono text-cyan-300">
                            Muncul: {d.x}% | Pola Terjadi: {d.y}% | Kekuatan: {d.z}
                          </div>
                        </div>
                      );
                    }}
                  />
                  <Scatter data={scatterData} fill="#38bdf8" fillOpacity={0.65} stroke="#67e8f9" />
                </ScatterChart>
              </ResponsiveContainer>
            </div>
          </div>

          {/* Viz 3: Top Multi-Item Combinations */}
          <div className="glass-card rounded-3xl p-6">
            <h3 className="font-display text-base sm:text-lg font-bold text-white mb-1">
              Kombinasi Karakteristik Paling Sering Muncul
            </h3>
            <p className="text-xs text-slate-400 mb-4">
              Gabungan dua atau lebih ciri SPKLU yang paling banyak ditemukan di dataset <span className="text-slate-500">(Frequent Itemsets)</span>.
            </p>
            <div className="h-80 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={topCombinations} layout="vertical" margin={{ top: 4, right: 16, left: 10, bottom: 4 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.1)" />
                  <XAxis type="number" unit="%" tick={{ fill: '#94a3b8', fontSize: 11 }} />
                  <YAxis type="category" dataKey="name" width={190} tick={{ fill: '#cbd5e1', fontSize: 10.5 }} />
                  <Tooltip
                    contentStyle={{
                      backgroundColor: '#060d1f',
                      borderColor: 'rgba(56,189,248,0.35)',
                      borderRadius: '12px',
                      color: '#f8fafc',
                      fontSize: '12px'
                    }}
                    formatter={(val, _, props) => [`${val}% (${props.payload.count} stasiun)`, 'Seberapa Sering Muncul (Support)']}
                    labelFormatter={(_, payload) => payload?.[0]?.payload?.full || ''}
                  />
                  <Bar dataKey="supportPct" fill="#818cf8" radius={[0, 6, 6, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>

          {/* Viz 4: Interactive Attribute Co-occurrence Network Graph */}
          <div className="glass-card rounded-3xl p-6">
            <h3 className="font-display text-base sm:text-lg font-bold text-white mb-1">
              Peta Keterkaitan Ciri SPKLU
            </h3>
            <p className="text-xs text-slate-400 mb-2">
              Arahkan kursor ke salah satu ciri untuk melihat hubungan terkuatnya dengan ciri lain.
            </p>
            <CooccurrenceNetworkGraph network={network} />
          </div>
        </div>

        {/* Interactive Explorer Table */}
        <div className="glass-panel rounded-3xl p-6">
          <div className="flex flex-wrap items-center justify-between gap-4 mb-5">
            <div className="flex items-center gap-2 p-1 rounded-xl bg-slate-950/80 border border-slate-800">
              <button
                type="button"
                onClick={() => setActiveTab('rules')}
                className={`px-4 py-2 rounded-lg text-xs font-bold transition-colors ${
                  activeTab === 'rules' ? 'bg-sky-500 text-slate-950' : 'text-slate-300 hover:text-white'
                }`}
              >
                Hubungan Antar Karakteristik ({rules.length})
              </button>
              <button
                type="button"
                onClick={() => setActiveTab('itemsets')}
                className={`px-4 py-2 rounded-lg text-xs font-bold transition-colors ${
                  activeTab === 'itemsets' ? 'bg-sky-500 text-slate-950' : 'text-slate-300 hover:text-white'
                }`}
              >
                Kombinasi Sering Muncul ({itemsets.length})
              </button>
            </div>

            {activeTab === 'rules' ? (
              <div className="relative w-full sm:w-72">
                <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  value={ruleQuery}
                  onChange={(e) => setRuleQuery(e.target.value)}
                  placeholder="Cari pola (cth: Daya, Lokasi, Jawa)..."
                  className="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-950/80 border border-slate-700 text-xs text-white focus:border-cyan-400 focus:outline-none"
                />
              </div>
            ) : (
              <div className="flex flex-wrap gap-1.5">
                {[0, 1, 2, 3, 4].map((k) => (
                  <button
                    key={k}
                    type="button"
                    onClick={() => setItemLenFilter(k)}
                    className={`px-3 py-1.5 rounded-lg text-xs font-semibold border ${
                      itemLenFilter === k
                        ? 'bg-cyan-400/20 border-cyan-300 text-cyan-200'
                        : 'bg-slate-900/70 border-slate-700 text-slate-400'
                    }`}
                  >
                    {k === 0 ? 'Semua' : `${k} Ciri`}
                  </button>
                ))}
              </div>
            )}
          </div>

          <div className="overflow-x-auto max-h-[420px] overflow-y-auto rounded-2xl border border-slate-800/90">
            {activeTab === 'rules' ? (
              <table className="w-full text-left border-collapse text-xs">
                <thead className="bg-slate-900/95 sticky top-0 text-slate-400 tracking-wide">
                  <tr>
                    <th className="py-3 px-4">#</th>
                    <th className="py-3 px-4">Jika Memiliki Ciri</th>
                    <th className="py-3 px-4">Sering Disertai Ciri</th>
                    <th className="py-3 px-4">Seberapa Sering Kombinasi Muncul <span className="block text-[10px] font-normal text-slate-500">(Support)</span></th>
                    <th className="py-3 px-4">Seberapa Sering Pola Terjadi <span className="block text-[10px] font-normal text-slate-500">(Confidence)</span></th>
                    <th className="py-3 px-4">Kekuatan Hubungan Pola <span className="block text-[10px] font-normal text-slate-500">(Lift)</span></th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800/70">
                  {filteredRules.map((r, i) => (
                    <tr key={r.id || i} className="hover:bg-sky-500/5">
                      <td className="py-2.5 px-4 font-mono text-slate-500">{i + 1}</td>
                      <td className="py-2.5 px-4">
                        <span className="inline-block px-2.5 py-1 rounded-lg bg-slate-900 border border-slate-700 text-slate-200">
                          {r.antecedents}
                        </span>
                      </td>
                      <td className="py-2.5 px-4">
                        <span className="inline-block px-2.5 py-1 rounded-lg bg-cyan-500/15 border border-cyan-400/30 text-cyan-200 font-medium">
                          {r.consequents}
                        </span>
                      </td>
                      <td className="py-2.5 px-4 font-mono text-slate-300">{(r.support * 100).toFixed(2)}%</td>
                      <td className="py-2.5 px-4 font-mono font-bold text-white">{(r.confidence * 100).toFixed(2)}%</td>
                      <td className="py-2.5 px-4 font-mono font-bold text-cyan-300">{r.lift.toFixed(3)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
              <table className="w-full text-left border-collapse text-xs">
                <thead className="bg-slate-900/95 sticky top-0 text-slate-400 tracking-wide">
                  <tr>
                    <th className="py-3 px-4">#</th>
                    <th className="py-3 px-4">Kombinasi Karakteristik <span className="text-[10px] font-normal text-slate-500">(Frequent Itemset)</span></th>
                    <th className="py-3 px-4">Jumlah Ciri</th>
                    <th className="py-3 px-4">Jumlah Stasiun</th>
                    <th className="py-3 px-4">Seberapa Sering Muncul <span className="text-[10px] font-normal text-slate-500">(Support)</span></th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-800/70">
                  {filteredItemsets.map((it, i) => (
                    <tr key={it.id || i} className="hover:bg-sky-500/5">
                      <td className="py-2.5 px-4 font-mono text-slate-500">{i + 1}</td>
                      <td className="py-2.5 px-4 font-semibold text-slate-100">{it.itemset}</td>
                      <td className="py-2.5 px-4 font-mono text-slate-400">{it.item_count}</td>
                      <td className="py-2.5 px-4 font-mono text-slate-300">{it.support_count.toLocaleString('id-ID')}</td>
                      <td className="py-2.5 px-4 font-mono font-bold text-cyan-300">{(it.support * 100).toFixed(2)}%</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </div>
      </div>
    </section>
  );
}
