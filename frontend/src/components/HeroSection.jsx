import React, { useEffect, useRef } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { motion } from 'framer-motion';
import { ArrowRight, Sparkles, ChevronDown, BatteryCharging, Activity, Cpu } from 'lucide-react';

gsap.registerPlugin(ScrollTrigger);

export default function HeroSection({ kpi, onExplore, onDiscover, interactionRef }) {
  const sectionRef = useRef(null);
  const visualRef = useRef(null);
  const orb1Ref = useRef(null);
  const orb2Ref = useRef(null);
  const dragStateRef = useRef({ active: false, startX: 0, startY: 0, baseYaw: 0, basePitch: 0 });

  const onStagePointerDown = (e) => {
    if (!interactionRef?.current) return;
    dragStateRef.current = {
      active: true,
      startX: e.clientX,
      startY: e.clientY,
      baseYaw: interactionRef.current.yaw || 0,
      basePitch: interactionRef.current.pitch || 0
    };
    e.currentTarget.setPointerCapture?.(e.pointerId);
  };

  const onStagePointerMove = (e) => {
    if (!dragStateRef.current.active || !interactionRef?.current) return;
    const dx = e.clientX - dragStateRef.current.startX;
    const dy = e.clientY - dragStateRef.current.startY;
    interactionRef.current.yaw = dragStateRef.current.baseYaw + dx * 0.009;
    interactionRef.current.pitch = Math.max(-0.22, Math.min(0.28, dragStateRef.current.basePitch + dy * 0.003));
  };

  const onStagePointerUp = (e) => {
    dragStateRef.current.active = false;
    e.currentTarget.releasePointerCapture?.(e.pointerId);
  };

  useEffect(() => {
    const ctx = gsap.context(() => {
      gsap.from('.hero-stagger', {
        y: 34,
        opacity: 0,
        duration: 0.85,
        stagger: 0.11,
        ease: 'power3.out'
      });

      gsap.from(visualRef.current, {
        scale: 0.92,
        opacity: 0,
        duration: 1,
        delay: 0.2,
        ease: 'power3.out'
      });

      // Subtle parallax on scroll
      if (visualRef.current) {
        gsap.to(visualRef.current, {
          y: -45,
          ease: 'none',
          scrollTrigger: {
            trigger: sectionRef.current,
            start: 'top top',
            end: 'bottom top',
            scrub: true
          }
        });
      }

      if (orb1Ref.current) {
        gsap.to(orb1Ref.current, {
          y: 70,
          x: -30,
          ease: 'none',
          scrollTrigger: {
            trigger: sectionRef.current,
            start: 'top top',
            end: 'bottom top',
            scrub: true
          }
        });
      }

      if (orb2Ref.current) {
        gsap.to(orb2Ref.current, {
          y: -60,
          x: 35,
          ease: 'none',
          scrollTrigger: {
            trigger: sectionRef.current,
            start: 'top top',
            end: 'bottom top',
            scrub: true
          }
        });
      }
    }, sectionRef);

    return () => ctx.revert();
  }, []);

  return (
    <section
      id="hero"
      ref={sectionRef}
      className="relative min-h-screen flex items-center pt-28 pb-20 overflow-hidden ev-grid-bg"
    >
      {/* Ambient Electric Blue & Cyan Parallax Glows */}
      <div
        ref={orb1Ref}
        className="pointer-events-none absolute -top-24 -left-24 w-[460px] h-[460px] rounded-full bg-sky-500/20 blur-[120px]"
      />
      <div
        ref={orb2Ref}
        className="pointer-events-none absolute top-1/3 -right-24 w-[520px] h-[520px] rounded-full bg-cyan-400/15 blur-[130px]"
      />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 w-full relative z-10">
        <div className="grid lg:grid-cols-12 gap-12 items-center">
          {/* Left Copy */}
          <div className="lg:col-span-6 space-y-6">
            <div className="hero-stagger inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sky-500/10 border border-sky-400/30 text-cyan-200 text-xs font-semibold tracking-wide">
              <Sparkles className="w-3.5 h-3.5 text-cyan-300" />
              <span>Smart Electric Vehicle Charging Intelligence Platform</span>
            </div>

            <h1 className="hero-stagger font-display text-3xl sm:text-4xl lg:text-[48px] font-bold tracking-tight text-white leading-[1.12]">
              Power Your{' '}
              <span className="bg-gradient-to-r from-sky-400 via-cyan-300 to-white bg-clip-text text-transparent">
                Electric Journey.
              </span>
            </h1>

            <p className="hero-stagger text-sm sm:text-base text-slate-300/90 max-w-lg leading-relaxed">
              <strong>ChargePattern</strong> membantu pengendara menemukan lokasi SPKLU di Indonesia sekaligus memahami pola sebaran stasiun dari data nyata.
            </p>

            <ul className="hero-stagger space-y-1.5 text-xs sm:text-sm text-slate-300/90">
              <li className="flex items-center gap-2">
                <span className="w-1.5 h-1.5 rounded-full bg-cyan-400 shrink-0" />
                <span>Pencarian SPKLU berdasarkan kota, daya, dan operator</span>
              </li>
              <li className="flex items-center gap-2">
                <span className="w-1.5 h-1.5 rounded-full bg-sky-400 shrink-0" />
                <span>Peta interaktif dengan rute langsung ke Google Maps</span>
              </li>
              <li className="flex items-center gap-2">
                <span className="w-1.5 h-1.5 rounded-full bg-cyan-300 shrink-0" />
                <span>Analisis pola karakteristik SPKLU untuk insight infrastruktur</span>
              </li>
            </ul>

            <div className="hero-stagger flex flex-wrap items-center gap-3.5 pt-2">
              <motion.button
                whileHover={{ scale: 1.03 }}
                whileTap={{ scale: 0.98 }}
                type="button"
                onClick={onExplore}
                className="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-sky-500 to-cyan-400 text-slate-950 font-bold text-sm shadow-[0_12px_32px_rgba(14,165,233,0.4)] hover:shadow-[0_16px_38px_rgba(34,211,238,0.55)] transition-shadow"
              >
                <span>Explore Stations</span>
                <ArrowRight className="w-4 h-4" />
              </motion.button>

              <motion.button
                whileHover={{ scale: 1.03 }}
                whileTap={{ scale: 0.98 }}
                type="button"
                onClick={onDiscover}
                className="inline-flex items-center gap-2.5 px-6 py-3.5 rounded-2xl glass-panel text-white font-semibold text-sm hover:border-cyan-300/50 transition-colors"
              >
                <Cpu className="w-4 h-4 text-cyan-300" />
                <span>Discover Insights</span>
              </motion.button>
            </div>

            {/* Live Quick Telemetry Strip from Real DB */}
            <div className="hero-stagger grid grid-cols-3 gap-3 pt-4 max-w-lg">
              <div className="glass-card rounded-2xl p-3.5">
                <div className="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">SPKLU Terdata</div>
                <div className="font-mono text-xl font-bold text-white mt-1">
                  {kpi ? kpi.total_stations.toLocaleString('id-ID') : '2.454'}
                </div>
              </div>
              <div className="glass-card rounded-2xl p-3.5">
                <div className="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total Konektor</div>
                <div className="font-mono text-xl font-bold text-cyan-300 mt-1">
                  {kpi ? kpi.sum_connectors.toLocaleString('id-ID') : '4.665'}
                </div>
              </div>
              <div className="glass-card rounded-2xl p-3.5">
                <div className="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Pola Ditemukan</div>
                <div className="font-mono text-xl font-bold text-sky-400 mt-1">
                  {kpi ? kpi.rules_count.toLocaleString('id-ID') : '1.028'}
                </div>
              </div>
            </div>
          </div>

          {/* Right 3D Tesla Showcase HUD Frame (objek utama 3D FBX berada di Tesla3DStage) */}
          <div className="lg:col-span-6 relative" ref={visualRef}>
            <div className="relative rounded-3xl border border-sky-400/20 bg-slate-950/15 backdrop-blur-[1px] p-5 sm:p-7 min-h-[360px] sm:min-h-[430px] flex flex-col justify-between shadow-[0_20px_60px_rgba(2,6,23,0.45)]">
              {/* Corner HUD Accents */}
              <div className="pointer-events-none absolute top-3 left-3 w-5 h-5 border-t-2 border-l-2 border-cyan-400/60 rounded-tl-lg" />
              <div className="pointer-events-none absolute top-3 right-3 w-5 h-5 border-t-2 border-r-2 border-cyan-400/60 rounded-tr-lg" />
              <div className="pointer-events-none absolute bottom-3 left-3 w-5 h-5 border-b-2 border-l-2 border-sky-400/50 rounded-bl-lg" />
              <div className="pointer-events-none absolute bottom-3 right-3 w-5 h-5 border-b-2 border-r-2 border-sky-400/50 rounded-br-lg" />

              {/* Top HUD */}
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2.5">
                  <span className="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping" />
                  <span className="text-xs font-mono uppercase tracking-widest text-cyan-300">
                    Tesla 3D Interactive Stage
                  </span>
                </div>
                <span className="px-2.5 py-1 rounded-full bg-sky-500/15 border border-sky-400/30 text-[11px] font-mono text-sky-200">
                  Max {kpi ? kpi.max_power_kw : 720} kW DC
                </span>
              </div>

              {/* Open interactive viewport window for dragging/spinning the 3D Tesla FBX */}
              <div
                onPointerDown={onStagePointerDown}
                onPointerMove={onStagePointerMove}
                onPointerUp={onStagePointerUp}
                onPointerCancel={onStagePointerUp}
                style={{ touchAction: 'pan-y' }}
                className="flex-1 min-h-[240px] sm:min-h-[300px] flex items-end justify-end pb-2 cursor-grab active:cursor-grabbing select-none"
                title="Klik dan geser untuk memutar model 3D Tesla"
              >
                <span className="px-3 py-1.5 rounded-xl bg-slate-950/75 border border-cyan-400/30 text-[11px] font-mono text-cyan-200 shadow-lg">
                  Drag di sini untuk putar 3D &bull; Scroll untuk transisi
                </span>
              </div>

              {/* Bottom Telemetry Strip */}
              <div className="grid grid-cols-2 gap-3">
                <div className="rounded-xl bg-slate-950/70 backdrop-blur-md border border-sky-400/25 px-3.5 py-2.5 flex items-center gap-3">
                  <BatteryCharging className="w-5 h-5 text-cyan-300 shrink-0" />
                  <div>
                    <div className="text-[11px] text-slate-400">Rata-rata Daya Nasional</div>
                    <div className="font-mono text-sm font-bold text-white">
                      {kpi ? `${kpi.avg_power_kw} kW` : '36.6 kW'}
                    </div>
                  </div>
                </div>
                <div className="rounded-xl bg-slate-950/70 backdrop-blur-md border border-sky-400/25 px-3.5 py-2.5 flex items-center gap-3">
                  <Activity className="w-5 h-5 text-sky-400 shrink-0" />
                  <div>
                    <div className="text-[11px] text-slate-400">Cakupan Nasional</div>
                    <div className="font-mono text-sm font-bold text-white">
                      {kpi ? `${kpi.total_provinces} Provinsi` : '34 Provinsi'}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Scroll Indicator */}
        <div className="mt-12 flex justify-center">
          <button
            type="button"
            onClick={() => document.getElementById('statistics')?.scrollIntoView({ behavior: 'smooth' })}
            className="group flex flex-col items-center gap-2 text-xs font-medium text-slate-400 hover:text-cyan-300 transition-colors"
          >
            <span className="tracking-widest uppercase text-[10px]">Scroll untuk Menjelajahi</span>
            <span className="w-8 h-12 rounded-full border border-sky-400/35 flex items-start justify-center p-1.5">
              <ChevronDown className="w-4 h-4 text-cyan-300 animate-bounce" />
            </span>
          </button>
        </div>
      </div>
    </section>
  );
}
