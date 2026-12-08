import React, { useEffect, useRef } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { MapPin, Building2, Zap, PlugZap, Cpu, Globe2 } from 'lucide-react';
import {
  ResponsiveContainer,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
  Cell
} from 'recharts';

gsap.registerPlugin(ScrollTrigger);

export default function StatisticsSection({ overview, loading }) {
  const sectionRef = useRef(null);
  const kpi = overview?.kpi;
  const topProvinces = (overview?.provinces || []).slice(0, 8);
  const powerTiers = overview?.power_tiers || [];

  useEffect(() => {
    if (!kpi) return;
    const ctx = gsap.context(() => {
      // Fade up stagger cards
      gsap.from('.stat-reveal', {
        y: 36,
        opacity: 0,
        duration: 0.75,
        stagger: 0.1,
        ease: 'power3.out',
        scrollTrigger: {
          trigger: sectionRef.current,
          start: 'top 78%',
          once: true
        }
      });

      // Animated counters from 0 to real dataset numbers
      const counters = sectionRef.current.querySelectorAll('[data-counter-target]');
      counters.forEach((el) => {
        const target = parseFloat(el.getAttribute('data-counter-target') || '0');
        const decimals = parseInt(el.getAttribute('data-counter-decimals') || '0', 10);
        const obj = { val: 0 };
        gsap.to(obj, {
          val: target,
          duration: 1.6,
          ease: 'power2.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 86%',
            once: true
          },
          onUpdate: () => {
            el.textContent = obj.val.toLocaleString('id-ID', {
              minimumFractionDigits: decimals,
              maximumFractionDigits: decimals
            });
          }
        });
      });
    }, sectionRef);

    return () => ctx.revert();
  }, [kpi]);

  const statCards = [
    {
      label: 'Total Lokasi SPKLU',
      value: kpi?.total_stations ?? 0,
      decimals: 0,
      sub: 'Stasiun terverifikasi di dataset',
      icon: MapPin,
      accent: 'text-cyan-300'
    },
    {
      label: 'Wilayah Provinsi & Kota',
      value: kpi?.total_provinces ?? 0,
      decimals: 0,
      sub: `Mencakup ${kpi ? kpi.total_cities.toLocaleString('id-ID') : 0} kota/kabupaten`,
      icon: Globe2,
      accent: 'text-sky-400'
    },
    {
      label: 'Operator / Brand SPKLU',
      value: kpi?.distinct_operators ?? 0,
      decimals: 0,
      sub: `${kpi?.total_provider_types ?? 0} kelompok tipe penyedia utama`,
      icon: Building2,
      accent: 'text-indigo-300'
    },
    {
      label: 'Unit Charger & Konektor',
      value: kpi?.sum_connectors ?? 0,
      decimals: 0,
      sub: `${kpi ? kpi.sum_chargers.toLocaleString('id-ID') : 0} unit charger • ${kpi ? kpi.sum_connectors.toLocaleString('id-ID') : 0} konektor`,
      icon: PlugZap,
      accent: 'text-emerald-300'
    }
  ];

  return (
    <section id="statistics" ref={sectionRef} className="relative py-24 sm:py-28">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        {/* Section Heading */}
        <div className="stat-reveal max-w-3xl mb-12">
          <div className="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-widest text-cyan-300 mb-3">
            <Zap className="w-4 h-4" />
            <span>National EV Telemetry</span>
          </div>
          <h2 className="font-display text-3xl sm:text-4xl font-bold text-white tracking-tight">
            Skala Infrastruktur SPKLU Indonesia dalam Angka Nyata
          </h2>
          <p className="text-slate-400 mt-3 text-base">
            Seluruh angka dihitung langsung dari <code>spklu_stations.csv</code> melalui database MySQL. Jumlah charger dan konektor dipisahkan sesuai kolom dataset.
          </p>
        </div>

        {/* Counter Cards */}
        {loading && !kpi ? (
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {[1, 2, 3, 4].map((i) => (
              <div key={i} className="glass-card rounded-2xl p-6 h-36 animate-pulse" />
            ))}
          </div>
        ) : (
          <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {statCards.map((card) => {
              const Icon = card.icon;
              return (
                <div
                  key={card.label}
                  className="stat-reveal glass-card rounded-2xl p-6 flex flex-col justify-between group hover:-translate-y-1"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold uppercase tracking-wider text-slate-400">
                      {card.label}
                    </span>
                    <div className="w-9 h-9 rounded-xl bg-sky-500/10 border border-sky-400/20 flex items-center justify-center">
                      <Icon className={`w-4 h-4 ${card.accent}`} />
                    </div>
                  </div>
                  <div className="my-3">
                    <span
                      data-counter-target={card.value}
                      data-counter-decimals={card.decimals}
                      className="font-display text-4xl font-bold text-white tracking-tight"
                    >
                      0
                    </span>
                  </div>
                  <div className="text-xs text-slate-400">{card.sub}</div>
                </div>
              );
            })}
          </div>
        )}

        {/* Distribution Charts */}
        <div className="grid lg:grid-cols-12 gap-6 mt-8">
          <div className="stat-reveal lg:col-span-7 glass-card rounded-3xl p-6">
            <div className="flex flex-wrap items-center justify-between gap-2 mb-5">
              <div>
                <h3 className="font-display text-lg font-bold text-white">
                  Persebaran SPKLU pada 8 Provinsi Teratas
                </h3>
                <p className="text-xs text-slate-400">
                  Perbandingan jumlah lokasi stasiun dan total port konektor
                </p>
              </div>
              <span className="text-xs font-mono text-cyan-300 bg-cyan-400/10 px-2.5 py-1 rounded-full border border-cyan-400/20">
                Top {topProvinces.length} Provinsi
              </span>
            </div>

            <div className="h-72 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={topProvinces} margin={{ top: 8, right: 12, left: -12, bottom: 20 }}>
                  <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.12)" />
                  <XAxis
                    dataKey="province_name"
                    tick={{ fill: '#94a3b8', fontSize: 11 }}
                    angle={-20}
                    textAnchor="end"
                    height={55}
                  />
                  <YAxis tick={{ fill: '#94a3b8', fontSize: 11 }} />
                  <Tooltip
                    contentStyle={{
                      backgroundColor: '#060d1f',
                      borderColor: 'rgba(56,189,248,0.35)',
                      borderRadius: '12px',
                      color: '#f8fafc',
                      fontSize: '12px'
                    }}
                  />
                  <Bar dataKey="stations" name="Lokasi SPKLU" fill="#0ea5e9" radius={[6, 6, 0, 0]} />
                  <Bar dataKey="connectors" name="Total Konektor" fill="#22d3ee" radius={[6, 6, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>

          <div className="stat-reveal lg:col-span-5 glass-card rounded-3xl p-6 flex flex-col justify-between">
            <div>
              <div className="flex items-center justify-between mb-5">
                <div>
                  <h3 className="font-display text-lg font-bold text-white">
                    Distribusi Kapasitas Daya (Power Tier)
                  </h3>
                  <p className="text-xs text-slate-400">
                    Klasifikasi stasiun dari AC Slow hingga DC Ultra-Rapid
                  </p>
                </div>
                <Cpu className="w-5 h-5 text-sky-400" />
              </div>

              <div className="h-56 w-full">
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart
                    data={powerTiers}
                    layout="vertical"
                    margin={{ top: 4, right: 16, left: 10, bottom: 4 }}
                  >
                    <CartesianGrid strokeDasharray="3 3" stroke="rgba(148,163,184,0.1)" />
                    <XAxis type="number" tick={{ fill: '#94a3b8', fontSize: 11 }} />
                    <YAxis
                      type="category"
                      dataKey="tier"
                      width={130}
                      tick={{ fill: '#cbd5e1', fontSize: 11 }}
                    />
                    <Tooltip
                      contentStyle={{
                        backgroundColor: '#060d1f',
                        borderColor: 'rgba(56,189,248,0.35)',
                        borderRadius: '12px',
                        color: '#f8fafc',
                        fontSize: '12px'
                      }}
                    />
                    <Bar dataKey="count" name="Jumlah SPKLU" radius={[0, 6, 6, 0]}>
                      {powerTiers.map((entry, idx) => {
                        const colors = ['#0ea5e9', '#22d3ee', '#38bdf8', '#818cf8', '#f59e0b'];
                        return <Cell key={entry.tier} fill={colors[idx % colors.length]} />;
                      })}
                    </Bar>
                  </BarChart>
                </ResponsiveContainer>
              </div>
            </div>

            <div className="mt-4 pt-4 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
              <span>Rata-rata daya nasional: <strong className="text-white font-mono">{kpi?.avg_power_kw ?? 0} kW</strong></span>
              <span>Rata-rata tetangga 5 km: <strong className="text-cyan-300 font-mono">{kpi?.avg_neighbors_5km ?? 0}</strong></span>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
