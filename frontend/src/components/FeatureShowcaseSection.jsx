import React, { useEffect, useRef } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { Compass, Network, Layers, ShieldCheck, Radar } from 'lucide-react';

gsap.registerPlugin(ScrollTrigger);

const FEATURES = [
  {
    tag: '01 / Geospatial Exploration',
    title: 'Peta Interaktif & Navigasi Langsung',
    desc: 'Eksplorasi seluruh koordinat SPKLU Indonesia dengan filter provinsi, kota, daya pengisian, dan rute langsung ke Google Maps.',
    metric: 'Koordinat Lat/Lng Terverifikasi',
    icon: Compass
  },
  {
    tag: '02 / Apriori Mining Engine',
    title: 'Association Rule Mining Dinamis',
    desc: 'Analisis pola kemunculan bersama antar-atribut daya, lokasi, penyedia, dan kepadatan dengan ambang Support, Confidence, dan Lift yang dapat diatur.',
    metric: 'Frequent Itemsets & Lift Ratio',
    icon: Network
  },
  {
    tag: '03 / Hardware Integrity',
    title: 'Pemisahan Charger & Konektor',
    desc: 'Menampilkan total_chargers dan total_connectors secara terpisah sesuai data stasiun karena satu unit charger dapat memiliki beberapa port konektor.',
    metric: 'n_chargerboxes • chargers • connectors',
    icon: Layers
  },
  {
    tag: '04 / Local Density Radar',
    title: 'Analisis Kepadatan Radius 1–5 km',
    desc: 'Mengukur klaster stasiun terdekat dalam radius 1 km, 3 km, dan 5 km untuk membedakan koridor padat dan area yang masih jarang.',
    metric: 'Nearest Road & Cluster Radius',
    icon: Radar
  },
  {
    tag: '05 / Scientific Transparency',
    title: 'Interpretasi Non-Kausal & Jujur',
    desc: 'Lift > 1 dimaknai sebagai asosiasi positif relatif terhadap independensi, bukan sebab-akibat dan bukan status ketersediaan konektor real-time.',
    metric: 'Strict Data Disclaimer',
    icon: ShieldCheck
  }
];

export default function FeatureShowcaseSection() {
  const wrapperRef = useRef(null);
  const trackRef = useRef(null);

  useEffect(() => {
    const mm = gsap.matchMedia();
    const ctx = gsap.context(() => {
      mm.add('(min-width: 1024px)', () => {
        const track = trackRef.current;
        if (!track) return;
        const getScrollDistance = () => Math.max(0, track.scrollWidth - wrapperRef.current.clientWidth + 48);

        gsap.to(track, {
          x: () => -getScrollDistance(),
          ease: 'none',
          scrollTrigger: {
            trigger: wrapperRef.current,
            pin: true,
            scrub: 0.9,
            end: () => `+=${getScrollDistance() + 320}`,
            invalidateOnRefresh: true
          }
        });
      });
    }, wrapperRef);

    return () => {
      mm.revert();
      ctx.revert();
    };
  }, []);

  return (
    <section
      id="showcase"
      ref={wrapperRef}
      className="relative py-20 lg:py-28 overflow-hidden border-y border-slate-800/60 bg-gradient-to-b from-[#04091a]/45 via-[#061028]/55 to-[#030712]/50 backdrop-blur-[2px]"
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 mb-10">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div>
            <div className="text-xs font-mono uppercase tracking-widest text-cyan-300 mb-2">
              Platform Capabilities
            </div>
            <h2 className="font-display text-3xl sm:text-4xl font-bold text-white tracking-tight">
              Arsitektur Kecerdasan Pengisian Kendaraan Listrik
            </h2>
          </div>
          <p className="text-sm text-slate-400 max-w-md">
            Gulir ke bawah pada desktop untuk menjelajahi modul-modul utama ChargePattern secara horizontal.
          </p>
        </div>
      </div>

      {/* Horizontal Track */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        <div
          ref={trackRef}
          className="grid grid-cols-1 md:grid-cols-2 lg:flex lg:flex-nowrap gap-6 will-change-transform"
        >
          {FEATURES.map((f) => {
            const Icon = f.icon;
            return (
              <article
                key={f.tag}
                className="lg:w-[390px] lg:shrink-0 glass-panel rounded-3xl p-7 flex flex-col justify-between gap-8 hover:border-cyan-300/45 transition-colors"
              >
                <div>
                  <div className="flex items-center justify-between mb-6">
                    <span className="text-[11px] font-mono text-cyan-300 uppercase tracking-wider">
                      {f.tag}
                    </span>
                    <div className="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-500/20 to-cyan-400/15 border border-sky-400/30 flex items-center justify-center">
                      <Icon className="w-5 h-5 text-cyan-300" />
                    </div>
                  </div>

                  <h3 className="font-display text-xl font-bold text-white mb-3">
                    {f.title}
                  </h3>
                  <p className="text-sm text-slate-300/90 leading-relaxed">
                    {f.desc}
                  </p>
                </div>

                <div className="pt-4 border-t border-slate-800/80 flex items-center justify-between">
                  <span className="text-xs font-mono text-sky-300">{f.metric}</span>
                  <span className="w-2 h-2 rounded-full bg-cyan-400 shadow-[0_0_12px_#22d3ee]" />
                </div>
              </article>
            );
          })}
        </div>
      </div>
    </section>
  );
}
