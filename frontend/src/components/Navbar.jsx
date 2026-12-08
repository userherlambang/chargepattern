import React, { useState, useEffect } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { Zap, Bookmark, Menu, X, ExternalLink } from 'lucide-react';
import { getBaseUrl } from '../services/api';

const NAV_ITEMS = [
  { id: 'hero', label: 'Beranda' },
  { id: 'statistics', label: 'Statistik' },
  { id: 'showcase', label: 'Kapabilitas' },
  { id: 'explore', label: 'Explore SPKLU' },
  { id: 'apriori', label: 'Apriori Insights' },
  { id: 'recommendations', label: 'Rekomendasi' }
];

export default function Navbar({ activeSection, onNavigate, favCount, onOpenFavorites }) {
  const [scrolled, setScrolled] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 28);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  const handleLink = (id) => {
    setMobileOpen(false);
    onNavigate(id);
  };

  return (
    <motion.header
      initial={{ y: -24, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ duration: 0.55, ease: 'easeOut' }}
      className={`fixed top-0 left-0 right-0 z-50 transition-all duration-300 ${
        scrolled
          ? 'py-2.5 bg-[#04091a]/85 backdrop-blur-xl border-b border-sky-400/15 shadow-[0_12px_36px_rgba(2,6,23,0.65)]'
          : 'py-4 bg-transparent'
      }`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 flex items-center justify-between gap-4">
        {/* Brand */}
        <button
          type="button"
          onClick={() => handleLink('hero')}
          className="flex items-center gap-3 text-left group"
        >
          <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-sky-400 to-cyan-300 text-slate-950 flex items-center justify-center shadow-[0_0_24px_rgba(56,189,248,0.45)] group-hover:scale-105 transition-transform">
            <Zap className="w-5 h-5 fill-current" />
          </div>
          <div>
            <div className="font-display font-bold text-lg tracking-tight text-white leading-tight">
              ChargePattern
            </div>
            <div className="text-[11px] font-medium text-cyan-300/80 tracking-wide">
              EV Charging Intelligence
            </div>
          </div>
        </button>

        {/* Desktop Nav */}
        <nav className="hidden lg:flex items-center gap-1 p-1 rounded-full bg-slate-900/60 border border-slate-700/50 backdrop-blur-md">
          {NAV_ITEMS.map((item) => {
            const isActive = activeSection === item.id;
            return (
              <button
                key={item.id}
                type="button"
                onClick={() => handleLink(item.id)}
                className={`relative px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors ${
                  isActive ? 'text-slate-950' : 'text-slate-300 hover:text-white'
                }`}
              >
                {isActive && (
                  <motion.span
                    layoutId="activeNavPill"
                    transition={{ type: 'spring', stiffness: 380, damping: 32 }}
                    className="absolute inset-0 rounded-full bg-gradient-to-r from-sky-400 to-cyan-300 shadow-[0_0_18px_rgba(34,211,238,0.45)]"
                  />
                )}
                <span className="relative z-10">{item.label}</span>
              </button>
            );
          })}
        </nav>

        {/* Actions */}
        <div className="flex items-center gap-2.5">
          <button
            type="button"
            onClick={onOpenFavorites}
            className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900/70 hover:bg-slate-800/90 border border-sky-400/25 text-xs font-semibold text-slate-100 transition-all hover:border-cyan-300/60"
          >
            <Bookmark className="w-4 h-4 text-cyan-300" />
            <span className="hidden sm:inline">Favorit</span>
            <span className="px-1.5 py-0.5 rounded-full bg-cyan-400/20 text-cyan-200 font-mono text-[11px]">
              {favCount}
            </span>
          </button>

          <a
            href={`${getBaseUrl()}/dashboard/index.php`}
            className="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-semibold text-slate-200 transition-all"
            title="Buka tampilan multi-halaman PHP"
          >
            <span>Portal Analitik</span>
            <ExternalLink className="w-3.5 h-3.5 text-sky-400" />
          </a>

          <button
            type="button"
            onClick={() => setMobileOpen((v) => !v)}
            className="lg:hidden p-2 rounded-xl bg-slate-900/80 border border-slate-700 text-slate-200"
            aria-label="Toggle Menu"
          >
            {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>
      </div>

      {/* Mobile Menu */}
      <AnimatePresence>
        {mobileOpen && (
          <motion.div
            initial={{ opacity: 0, height: 0 }}
            animate={{ opacity: 1, height: 'auto' }}
            exit={{ opacity: 0, height: 0 }}
            className="lg:hidden overflow-hidden bg-[#060d1f]/95 backdrop-blur-xl border-b border-sky-400/20"
          >
            <div className="px-4 py-4 flex flex-col gap-1.5">
              {NAV_ITEMS.map((item) => (
                <button
                  key={item.id}
                  type="button"
                  onClick={() => handleLink(item.id)}
                  className={`w-full text-left px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors ${
                    activeSection === item.id
                      ? 'bg-gradient-to-r from-sky-500/25 to-cyan-500/20 text-cyan-200 border border-cyan-400/30'
                      : 'text-slate-300 hover:bg-white/5'
                  }`}
                >
                  {item.label}
                </button>
              ))}
              <a
                href={`${getBaseUrl()}/dashboard/index.php`}
                className="mt-1 px-4 py-2.5 rounded-xl text-sm font-semibold text-sky-300 bg-sky-500/10 border border-sky-400/20 flex items-center justify-between"
              >
                <span>Buka Dashboard PHP Multi-Halaman</span>
                <ExternalLink className="w-4 h-4" />
              </a>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </motion.header>
  );
}
