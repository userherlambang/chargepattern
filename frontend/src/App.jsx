import React, { useState, useEffect, useRef, useCallback } from 'react';
import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { motion, AnimatePresence } from 'framer-motion';

import { cpApi } from './services/api';
import Navbar from './components/Navbar';
import HeroSection from './components/HeroSection';
import StatisticsSection from './components/StatisticsSection';
import FeatureShowcaseSection from './components/FeatureShowcaseSection';
import ExploreStationsSection from './components/ExploreStationsSection';
import AprioriInsightsSection from './components/AprioriInsightsSection';
import RecommendationSection from './components/RecommendationSection';
import StationDetailModal from './components/StationDetailModal';
import FavoritesModal from './components/FavoritesModal';
import Footer from './components/Footer';
import BackToTop from './components/BackToTop';
import Tesla3DStage from './components/Tesla3DStage';
import AssistantChat from './components/AssistantChat';

gsap.registerPlugin(ScrollTrigger);

const SECTIONS = ['hero', 'statistics', 'showcase', 'explore', 'apriori', 'recommendations'];

export default function App() {
  const lenisRef = useRef(null);
  const interactionRef = useRef({ yaw: 0, pitch: 0 });

  const [activeSection, setActiveSection] = useState('hero');
  const [overview, setOverview] = useState(null);
  const [filterOptions, setFilterOptions] = useState(null);
  const [aprioriData, setAprioriData] = useState(null);
  const [recommendations, setRecommendations] = useState(null);
  const [favorites, setFavorites] = useState([]);
  const [favMap, setFavMap] = useState({});

  const [initialLoading, setInitialLoading] = useState(true);
  const [rerunningApriori, setRerunningApriori] = useState(false);
  const [selectedStationId, setSelectedStationId] = useState(null);
  const [favDrawerOpen, setFavDrawerOpen] = useState(false);
  const [toast, setToast] = useState('');

  const showToast = useCallback((msg) => {
    setToast(msg);
  }, []);

  useEffect(() => {
    if (!toast) return;
    const t = setTimeout(() => setToast(''), 2800);
    return () => clearTimeout(t);
  }, [toast]);

  // Lenis + GSAP ScrollTrigger Integration
  useEffect(() => {
    const lenis = new Lenis({
      duration: 1.15,
      easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      smoothWheel: true
    });
    lenisRef.current = lenis;

    lenis.on('scroll', ScrollTrigger.update);

    const rafTick = (time) => {
      lenis.raf(time * 1000);
    };
    gsap.ticker.add(rafTick);
    gsap.ticker.lagSmoothing(0);

    return () => {
      gsap.ticker.remove(rafTick);
      lenis.destroy();
      lenisRef.current = null;
    };
  }, []);

  // Scrollspy for Active Section Indicator
  useEffect(() => {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            setActiveSection(entry.target.id);
          }
        });
      },
      { rootMargin: '-38% 0px -48% 0px', threshold: 0.01 }
    );

    SECTIONS.forEach((id) => {
      const el = document.getElementById(id);
      if (el) observer.observe(el);
    });

    return () => observer.disconnect();
  }, [initialLoading]);

  const loadFavorites = useCallback(async () => {
    try {
      const res = await cpApi.getFavorites();
      const list = res.favorites || [];
      setFavorites(list);
      const map = {};
      list.forEach((item) => {
        map[item.station_id] = true;
      });
      setFavMap(map);
    } catch {
      // Ignore silent favorite fetch error
    }
  }, []);

  // Fetch initial datasets from PHP + MySQL API
  useEffect(() => {
    let active = true;
    async function loadAll() {
      setInitialLoading(true);
      try {
        const [ov, flt, apr, rec] = await Promise.all([
          cpApi.getOverview(),
          cpApi.getFilterOptions(),
          cpApi.getApriori(),
          cpApi.getRecommendations()
        ]);
        if (!active) return;
        setOverview(ov);
        setFilterOptions(flt.options);
        setAprioriData(apr);
        setRecommendations(rec);
        await loadFavorites();
      } catch (err) {
        console.error('Gagal memuat data awal ChargePattern:', err);
        if (active) showToast('Gagal memuat sebagian data dari backend.');
      } finally {
        if (active) {
          setInitialLoading(false);
          setTimeout(() => ScrollTrigger.refresh(), 120);
        }
      }
    }
    loadAll();
    return () => {
      active = false;
    };
  }, [loadFavorites, showToast]);

  const scrollToSection = useCallback((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    if (lenisRef.current) {
      lenisRef.current.scrollTo(el, { offset: -64 });
    } else {
      el.scrollIntoView({ behavior: 'smooth' });
    }
  }, []);

  const handleToggleFavorite = useCallback(
    async (stationId) => {
      try {
        const res = await cpApi.toggleFavorite(stationId);
        await loadFavorites();
        showToast(res.favorited ? 'SPKLU disimpan ke Favorit.' : 'SPKLU dihapus dari Favorit.');
      } catch {
        showToast('Gagal memperbarui favorit.');
      }
    },
    [loadFavorites, showToast]
  );

  const handleSaveFavoriteNote = useCallback(
    async (stationId, catatan) => {
      try {
        await cpApi.saveFavoriteNote(stationId, catatan);
        await loadFavorites();
        showToast('Catatan favorit disimpan.');
      } catch {
        showToast('Gagal menyimpan catatan.');
      }
    },
    [loadFavorites, showToast]
  );

  const handleRerunApriori = useCallback(
    async (params) => {
      setRerunningApriori(true);
      try {
        const newApr = await cpApi.runApriori(params);
        setAprioriData(newApr);
        const rec = await cpApi.getRecommendations();
        setRecommendations(rec);
        showToast(
          `Model Apriori selesai: ${newApr.summary?.total_rules ?? 0} aturan ditemukan.`
        );
      } catch (err) {
        showToast(err.message || 'Gagal menjalankan ulang model Apriori.');
      } finally {
        setRerunningApriori(false);
      }
    },
    [showToast]
  );

  return (
    <div className="min-h-screen flex flex-col relative">
      <Tesla3DStage interactionRef={interactionRef} />

      <Navbar
        activeSection={activeSection}
        onNavigate={scrollToSection}
        favCount={favorites.length}
        onOpenFavorites={() => setFavDrawerOpen(true)}
      />

      <main className="flex-1 relative z-10">
        <HeroSection
          kpi={overview?.kpi}
          onExplore={() => scrollToSection('explore')}
          onDiscover={() => scrollToSection('apriori')}
          interactionRef={interactionRef}
        />

        <StatisticsSection overview={overview} loading={initialLoading} />

        <FeatureShowcaseSection />

        <ExploreStationsSection
          filterOptions={filterOptions}
          onSelectStation={setSelectedStationId}
          onToggleFavorite={handleToggleFavorite}
          favMap={favMap}
        />

        <AprioriInsightsSection
          aprioriData={aprioriData}
          onRerunApriori={handleRerunApriori}
          rerunning={rerunningApriori}
        />

        <RecommendationSection recommendations={recommendations} />
      </main>

      <div className="relative z-10">
        <Footer kpi={overview?.kpi} onNavigate={scrollToSection} />
      </div>

      <BackToTop
        onScrollTop={() => {
          if (lenisRef.current) {
            lenisRef.current.scrollTo(0);
          } else {
            window.scrollTo({ top: 0, behavior: 'smooth' });
          }
        }}
      />

      <AssistantChat />

      <StationDetailModal
        stationId={selectedStationId}
        onClose={() => setSelectedStationId(null)}
        onSelectStation={setSelectedStationId}
        onToggleFavorite={handleToggleFavorite}
        favMap={favMap}
      />

      <FavoritesModal
        open={favDrawerOpen}
        onClose={() => setFavDrawerOpen(false)}
        favorites={favorites}
        onRemove={handleToggleFavorite}
        onSaveNote={handleSaveFavoriteNote}
        onSelectStation={setSelectedStationId}
      />

      {/* Toast Notification */}
      <AnimatePresence>
        {toast && (
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 20 }}
            className="fixed bottom-6 left-1/2 -translate-x-1/2 z-[80] px-5 py-3 rounded-2xl glass-panel border-cyan-400/40 text-xs font-semibold text-white shadow-2xl"
          >
            {toast}
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
