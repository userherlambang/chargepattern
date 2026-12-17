import React, { useEffect, useRef } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { Compass, Network, Layers, ShieldCheck, Radar } from 'lucide-react';

gsap.registerPlugin(ScrollTrigger);

const FEATURES = [
  {
    tag: '01 / Peta & Pencarian',
    title: 'Cari Lokasi & Rute Cepat',
    desc: 'Filter SPKLU berdasarkan provinsi, kota, dan daya pengisian. Buka rute Google Maps hanya dengan satu klik.',
    metric: 'Peta OpenStreetMap HTTPS',
    icon: Compass
  },
  {
    tag: '02 / Analisis Pola SPKLU',
    title: 'Temukan Kebiasaan Atribut',
    desc: 'Mengenali ciri stasiun yang sering hadir bersamaan, seperti kapasitas daya dan jenis lokasi, menggunakan algoritma Apriori.',
    metric: 'Parameter dapat diatur',
    icon: Network
  },
  {
    tag: '03 / Data Perangkat Akurat',
    title: 'Charger & Konektor Terpisah',
    desc: 'Membedakan jumlah unit charger dan total port konektor sesuai dataset agar informasi teknis tetap akurat.',
    metric: 'Charger • Konektor • Daya kW',
    icon: Layers
  },
  {
    tag: '04 / Kepadatan Wilayah',
    title: 'Deteksi Area Padat & Jarang',
    desc: 'Memantau jumlah SPKLU sekitar dalam radius 1–5 km untuk melihat wilayah yang padat maupun yang butuh ekspansi.',
    metric: 'Radius 1 km, 3 km, 5 km',
    icon: Radar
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
              Fitur Utama Platform
            </div>
            <h2 className="font-display text-2xl sm:text-3xl font-bold text-white tracking-tight">
              Apa yang Bisa Anda Lakukan di ChargePattern
            </h2>
          </div>
          <p className="text-sm text-slate-400 max-w-md">
            Gulir ke bawah pada desktop untuk meninjau modul pencarian dan analitik secara ringkas.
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
