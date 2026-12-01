import React, { Suspense, lazy, useMemo, useState } from 'react';
import { motion, MotionConfig } from 'framer-motion';
import {
  Calculator,
  BarChart3,
  FileText,
  Network,
  UserCheck,
  Database,
  CheckCircle2,
  Sparkles,
} from 'lucide-react';
import GlassCard from './GlassCard';
import StatCards from './StatCards';
import { useDashboardStore } from '../../stores/useDashboardStore';
import { useInViewOnce } from '../../hooks/useInViewOnce';

// Lazy loading untuk komponen berat / di bawah lipatan (code-splitting otomatis di Vite)
const LazyChartsSection = lazy(() => import('./LazyChartsSection'));
const LazyUnitExplorer = lazy(() => import('./LazyUnitExplorer'));

function SectionSkeleton({ heightClass = 'h-72' }) {
  return (
    <div
      aria-hidden="true"
      className={`${heightClass} w-full rounded-2xl bg-white/60 border border-emerald-500/15 backdrop-blur-md animate-pulse`}
    />
  );
}

/**
 * Komponen utama GlassDashboard dengan tema terang (Hijau & Putih),
 * state management Zustand, lazy loading + IntersectionObserver, dan Framer Motion hover ringan.
 */
export default function GlassDashboard({ payload }) {
  const {
    user = { name: 'Administrator' },
    stats = {},
    satkerMonitor = [],
    unitWorkloads = [],
    routes = {},
    logoUrl = '/images/logo_ma.png',
    flashSuccess = null,
  } = payload || {};

  const selectedSatker = useDashboardStore((s) => s.selectedSatker);
  const setSelectedSatker = useDashboardStore((s) => s.setSelectedSatker);
  const [showFlash, setShowFlash] = useState(Boolean(flashSuccess));

  // Lazy load trigger berbasis visibilitas viewport untuk seksi bawah
  const [chartsRef, chartsVisible] = useInViewOnce('220px');
  const [explorerRef, explorerVisible] = useInViewOnce('220px');

  const activeStats = useMemo(() => {
    if (selectedSatker === 'all') {
      return {
        label: 'Seluruh Ditjen Badilag',
        ...stats,
      };
    }

    const found = satkerMonitor.find((s) => s.id === selectedSatker);
    if (!found) {
      return { label: 'Seluruh Ditjen Badilag', ...stats };
    }

    return {
      label: found.nama,
      total_jabatan: found.total ?? 0,
      struktural: found.struktural ?? 0,
      struktural_murni: found.struktural_murni ?? 0,
      pelaksana_murni: found.pelaksana ?? 0,
      fungsional: found.fungsional ?? 0,
      jabatan_ada: found.terisi ?? 0,
      jabatan_lowong: found.lowong ?? 0,
      anjab_selesai: found.selesai ?? 0,
      anjab_proses: found.proses ?? 0,
      persentase_anjab: found.persentase ?? 0,
      total_tugas_pokok: found.tugas_pokok ?? 0,
      total_beban_jam: found.beban_jam ?? 0,
    };
  }, [selectedSatker, stats, satkerMonitor]);

  const quickActions = useMemo(
    () => [
      { label: 'Analisis Beban Kerja (ABK)', href: routes.abk || '/abk', icon: Calculator, primary: true },
      { label: 'Rekapitulasi Unit (Form E)', href: routes.rekapitulasi || '/rekapitulasi', icon: BarChart3 },
      { label: 'Analisis Jabatan (Anjab)', href: routes.anjab || '/anjab', icon: FileText },
      { label: 'Bagan Struktur', href: routes.strukturOrganisasi || '/struktur-organisasi', icon: Network },
      { label: 'Data Pegawai', href: routes.pegawai || '/data-pegawai', icon: UserCheck },
      { label: 'Master Data Jabatan', href: routes.jabatan || '/data-jabatan', icon: Database },
    ],
    [routes]
  );

  const filterTabs = useMemo(
    () => [
      { id: 'all', label: 'Semua Satker', count: stats.total_jabatan ?? 0 },
      ...satkerMonitor.map((s) => ({
        id: s.id,
        label: s.short || s.nama,
        count: s.total,
      })),
    ],
    [stats.total_jabatan, satkerMonitor]
  );

  return (
    <MotionConfig reducedMotion="user">
      <div className="relative max-w-7xl mx-auto space-y-6 pb-4">
        {/* Dekorasi Cahaya Latar Terang Statis (tanpa JS loop berat) */}
        <div aria-hidden="true" className="pointer-events-none fixed inset-0 overflow-hidden z-0">
          <div className="absolute -top-28 right-[8%] w-[460px] h-[460px] rounded-full bg-emerald-200/45 blur-[110px]" />
          <div className="absolute bottom-[-120px] left-[16%] w-[420px] h-[420px] rounded-full bg-green-200/40 blur-[110px]" />
        </div>

        <div className="relative z-10 space-y-6">
          {/* Flash Alert */}
          {showFlash && flashSuccess && (
            <div className="glass-light rounded-2xl p-4 text-emerald-900 text-sm flex items-center justify-between fade-up-enter">
              <div className="flex items-center gap-3">
                <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0" />
                <span className="font-medium">{flashSuccess}</span>
              </div>
              <button
                type="button"
                onClick={() => setShowFlash(false)}
                className="text-xs font-semibold px-2.5 py-1 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-800 transition-colors"
              >
                Tutup
              </button>
            </div>
          )}

          {/* HERO BANNER GLASSMORPHISM TERANG (HIJAU & PUTIH) */}
          <GlassCard className="p-6 sm:p-8" enableHover={false}>
            <div
              aria-hidden="true"
              className="absolute right-6 lg:right-10 top-1/2 -translate-y-1/2 hidden md:block opacity-55 pointer-events-none select-none"
            >
              <img
                src={logoUrl}
                alt="Logo Mahkamah Agung RI"
                className="h-44 lg:h-48 w-auto object-contain contrast-125 saturate-125 drop-shadow-[0_6px_16px_rgba(6,78,59,0.2)]"
                style={{ aspectRatio: '691 / 880' }}
              />
            </div>

            <div className="relative z-10 max-w-4xl md:pr-48 lg:pr-56">
              <div className="flex flex-wrap items-center gap-2 mb-3.5">
                <span className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-emerald-500/12 border border-emerald-500/25 text-xs font-semibold text-emerald-800">
                  <span className="w-2 h-2 rounded-full bg-emerald-500" />
                  Direktorat Jenderal Badan Peradilan Agama &bull; Mahkamah Agung RI
                </span>
                <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/80 border border-emerald-500/20 text-[11px] font-medium text-emerald-800">
                  <Sparkles className="w-3.5 h-3.5 text-emerald-600" />
                  SK Sekma No. 415/SEK/SK/VIII/2019
                </span>
              </div>

              <h2 className="text-2xl sm:text-3xl font-extrabold tracking-tight text-emerald-950 mb-2 leading-tight">
                Selamat Datang, <span className="text-emerald-700">{user.name}</span>
              </h2>
              <p className="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-3xl mb-5">
                Sistem Informasi Analisis Jabatan (Anjab) dan Analisis Beban Kerja (ABK) Ditjen
                Badilag Mahkamah Agung RI. Mengelola{' '}
                <strong className="text-emerald-800">{stats.total_jabatan} formasi jabatan</strong>{' '}
                dengan{' '}
                <strong className="text-emerald-800">{stats.jabatan_ada} pemangku aktif</strong>{' '}
                dan perhitungan beban kerja efektif secara akurat.
              </p>

              {/* Tombol Aksi dengan Framer Motion hover ringan */}
              <div className="flex flex-wrap gap-2.5">
                {quickActions.map((act) => {
                  const Icon = act.icon;
                  return (
                    <motion.a
                      key={act.label}
                      href={act.href}
                      whileHover={{ y: -2, scale: 1.02 }}
                      style={{ willChange: 'transform' }}
                      className={`inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-[background-color,box-shadow,border-color,transform] duration-150 ${
                        act.primary
                          ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md shadow-emerald-600/20'
                          : 'bg-white/75 hover:bg-white text-emerald-900 border border-emerald-500/20 hover:border-emerald-500/45 shadow-xs'
                      }`}
                    >
                      <Icon
                        className={`w-4 h-4 ${act.primary ? 'text-emerald-100' : 'text-emerald-600'}`}
                      />
                      <span>{act.label}</span>
                    </motion.a>
                  );
                })}
              </div>
            </div>
          </GlassCard>

          {/* FILTER LINGKUP SATKER (ZUSTAND STATE) */}
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div className="flex items-center gap-2 text-xs text-slate-600">
              <span className="font-bold text-emerald-950">Lingkup Satker:</span>
              <span className="text-emerald-700 font-semibold">{activeStats.label}</span>
            </div>

            <div className="flex flex-wrap items-center gap-1.5 p-1.5 rounded-2xl bg-white/70 border border-white/90 ring-1 ring-emerald-500/15 backdrop-blur-lg shadow-xs">
              {filterTabs.map((tab) => {
                const isActive = selectedSatker === tab.id;
                return (
                  <motion.button
                    key={tab.id}
                    type="button"
                    whileHover={{ scale: 1.02 }}
                    style={{ willChange: 'transform' }}
                    onClick={() => setSelectedSatker(tab.id)}
                    className={`px-3 py-1.5 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-[background-color,color,transform] duration-150 ${
                      isActive
                        ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/25'
                        : 'text-slate-600 hover:text-emerald-900 hover:bg-emerald-50/80'
                    }`}
                  >
                    <span>{tab.label}</span>
                    <span
                      className={`text-[10px] font-mono px-1.5 py-0.5 rounded-md ${
                        isActive
                          ? 'bg-white/20 text-white'
                          : 'bg-emerald-500/10 text-emerald-800'
                      }`}
                    >
                      {tab.count}
                    </span>
                  </motion.button>
                );
              })}
            </div>
          </div>

          {/* 4 KARTU STATISTIK TRANSPARAN */}
          <StatCards activeStats={activeStats} selectedSatker={selectedSatker} />

          {/* SEKSI GRAFIK INTERAKTIF (LAZY LOADED) */}
          <div ref={chartsRef}>
            {chartsVisible ? (
              <Suspense fallback={<SectionSkeleton heightClass="h-80" />}>
                <LazyChartsSection
                  satkerMonitor={satkerMonitor}
                  unitWorkloads={unitWorkloads}
                  activeStats={activeStats}
                />
              </Suspense>
            ) : (
              <SectionSkeleton heightClass="h-80" />
            )}
          </div>

          {/* SEKSI EKSPLORASI SATKER & UNIT KERJA DENGAN DEBOUNCE (LAZY LOADED) */}
          <div ref={explorerRef}>
            {explorerVisible ? (
              <Suspense fallback={<SectionSkeleton heightClass="h-96" />}>
                <LazyUnitExplorer
                  satkerMonitor={satkerMonitor}
                  unitWorkloads={unitWorkloads}
                  stats={stats}
                  routes={routes}
                />
              </Suspense>
            ) : (
              <SectionSkeleton heightClass="h-96" />
            )}
          </div>
        </div>
      </div>
    </MotionConfig>
  );
}
