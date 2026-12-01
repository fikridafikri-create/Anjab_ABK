import React, { useMemo } from 'react';
import { Building2, Users, Briefcase, CheckCircle2 } from 'lucide-react';
import GlassCard from './GlassCard';

/**
 * 4 Kartu Statistik Utama dengan border transparan & tema hijau-putih terang.
 * Dibungkus React.memo agar tidak re-render saat pencarian unit berubah.
 */
const StatCards = React.memo(function StatCards({ activeStats, selectedSatker }) {
  const { strukturalPct, fungsionalPct } = useMemo(() => {
    const total = Math.max(1, activeStats.total_jabatan || 0);
    return {
      strukturalPct: Math.round(((activeStats.struktural || 0) / total) * 1000) / 10,
      fungsionalPct: Math.round(((activeStats.fungsional || 0) / total) * 1000) / 10,
    };
  }, [activeStats.total_jabatan, activeStats.struktural, activeStats.fungsional]);

  const progressScale = Math.min(1, Math.max(0, (activeStats.persentase_anjab || 0) / 100));

  return (
    <section
      aria-label="Ringkasan Statistik Formasi Jabatan"
      className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5"
    >
      {/* Kartu 1: Total Formasi Jabatan */}
      <GlassCard className="p-5 flex flex-col justify-between">
        <div className="flex items-center justify-between mb-3">
          <span className="text-[11px] font-bold text-emerald-900/60 uppercase tracking-wider">
            Total Formasi Jabatan
          </span>
          <div className="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 flex items-center justify-center">
            <Building2 className="w-5 h-5" />
          </div>
        </div>
        <div>
          <div className="text-3xl font-extrabold text-emerald-950 tracking-tight">
            {new Intl.NumberFormat('id-ID').format(activeStats.total_jabatan || 0)}
          </div>
          <p className="text-xs text-slate-600 mt-1">
            {selectedSatker === 'all'
              ? '4 Satker Eselon II • Ditjen Badilag MA-RI'
              : activeStats.label}
          </p>
        </div>
        <div className="mt-4 pt-3 border-t border-emerald-900/10 text-[11px] text-emerald-700 font-semibold flex items-center justify-between">
          <span className="inline-flex items-center">
            <span className="w-2 h-2 rounded-full bg-emerald-500 mr-1.5" />
            Formasi aktif terdata
          </span>
          <span className="font-mono text-emerald-800/80">
            {new Intl.NumberFormat('id-ID').format(activeStats.total_tugas_pokok || 0)} ABK
          </span>
        </div>
      </GlassCard>

      {/* Kartu 2: Jabatan Struktural & Pelaksana */}
      <GlassCard className="p-5 flex flex-col justify-between">
        <div className="flex items-center justify-between mb-3">
          <span className="text-[11px] font-bold text-emerald-900/60 uppercase tracking-wider">
            Jabatan Struktural
          </span>
          <div className="w-10 h-10 rounded-xl bg-white/90 border border-emerald-500/20 text-emerald-700 flex items-center justify-center shadow-xs">
            <Users className="w-5 h-5" />
          </div>
        </div>
        <div>
          <div className="text-3xl font-extrabold text-emerald-950 tracking-tight">
            {activeStats.struktural || 0}
          </div>
          <p className="text-xs text-slate-600 mt-1">
            {activeStats.struktural_murni || 0} Pimpinan &bull; {activeStats.pelaksana_murni || 0}{' '}
            Pelaksana
          </p>
        </div>
        <div className="mt-4 pt-3 border-t border-emerald-900/10 text-[11px] flex items-center justify-between">
          <span className="text-emerald-700 font-semibold">{strukturalPct}% dari Total</span>
          <span className="px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-800 text-[10px] font-mono">
            Manajerial
          </span>
        </div>
      </GlassCard>

      {/* Kartu 3: Jabatan Fungsional */}
      <GlassCard className="p-5 flex flex-col justify-between">
        <div className="flex items-center justify-between mb-3">
          <span className="text-[11px] font-bold text-emerald-900/60 uppercase tracking-wider">
            Jabatan Fungsional
          </span>
          <div className="w-10 h-10 rounded-xl bg-teal-500/10 border border-teal-500/20 text-teal-700 flex items-center justify-center">
            <Briefcase className="w-5 h-5" />
          </div>
        </div>
        <div>
          <div className="text-3xl font-extrabold text-emerald-950 tracking-tight">
            {activeStats.fungsional || 0}
          </div>
          <p className="text-xs text-slate-600 mt-1">Keahlian &amp; Keterampilan Teknis</p>
        </div>
        <div className="mt-4 pt-3 border-t border-emerald-900/10 text-[11px] flex items-center justify-between">
          <span className="text-teal-700 font-semibold">{fungsionalPct}% dari Total</span>
          <span className="px-2 py-0.5 rounded-full bg-teal-500/10 border border-teal-500/20 text-teal-800 text-[10px] font-mono">
            Teknis JF
          </span>
        </div>
      </GlassCard>

      {/* Kartu 4: Penyelesaian Anjab & Status Pemangku */}
      <GlassCard className="p-5 flex flex-col justify-between">
        <div className="flex items-center justify-between mb-3">
          <span className="text-[11px] font-bold text-emerald-900/60 uppercase tracking-wider">
            Penyelesaian Anjab
          </span>
          <div className="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-sm shadow-emerald-600/25">
            <CheckCircle2 className="w-5 h-5" />
          </div>
        </div>
        <div>
          <div className="flex items-baseline justify-between gap-2">
            <div className="text-3xl font-extrabold text-emerald-950 tracking-tight">
              {activeStats.persentase_anjab || 0}%
            </div>
            <span className="text-[10px] font-mono font-semibold px-2 py-0.5 rounded-full bg-emerald-500/12 text-emerald-800 border border-emerald-500/25">
              {activeStats.jabatan_ada || 0} Ada &bull; {activeStats.jabatan_lowong || 0} Lowong
            </span>
          </div>
          <p className="text-xs text-slate-600 mt-1">
            {activeStats.anjab_selesai || 0} Lengkap &bull; {activeStats.anjab_proses || 0} Proses
          </p>
        </div>
        <div className="mt-4 pt-3 border-t border-emerald-900/10">
          {/* Progress bar menggunakan CSS transform scaleX + will-change: transform agar zero reflow */}
          <div className="w-full bg-emerald-950/10 rounded-full h-2 overflow-hidden">
            <div
              style={{
                transform: `scaleX(${progressScale})`,
                transformOrigin: 'left center',
                willChange: 'transform',
              }}
              className="h-2 w-full rounded-full bg-gradient-to-r from-emerald-500 to-green-400 transition-transform duration-500 ease-out"
            />
          </div>
        </div>
      </GlassCard>
    </section>
  );
});

export default StatCards;
