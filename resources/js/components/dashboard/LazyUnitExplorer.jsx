import React, { useMemo } from 'react';
import { motion } from 'framer-motion';
import { Search, X, ArrowUpRight, ChevronRight, Clock } from 'lucide-react';
import GlassCard from './GlassCard';
import { useDashboardStore } from '../../stores/useDashboardStore';
import { useDebounce } from '../../hooks/useDebounce';

/**
 * Seksi Eksplorasi Satker & Pencarian Unit Kerja (dimuat secara lazy).
 * Menggunakan useDebounce (250ms) untuk menyaring 15 unit kerja agar input ketik tetap instan.
 */
const LazyUnitExplorer = React.memo(function LazyUnitExplorer({
  satkerMonitor = [],
  unitWorkloads = [],
  stats = {},
  routes = {},
}) {
  const selectedSatker = useDashboardStore((s) => s.selectedSatker);
  const setSelectedSatker = useDashboardStore((s) => s.setSelectedSatker);
  const searchQuery = useDashboardStore((s) => s.searchQuery);
  const setSearchQuery = useDashboardStore((s) => s.setSearchQuery);
  const unitFilter = useDashboardStore((s) => s.unitFilter);
  const setUnitFilter = useDashboardStore((s) => s.setUnitFilter);

  // Debounce input pencarian 250ms agar tidak memfilter di setiap keystroke
  const debouncedQuery = useDebounce(searchQuery, 250);

  const filteredUnits = useMemo(() => {
    const q = debouncedQuery.trim().toLowerCase();
    return unitWorkloads.filter((u) => {
      if (selectedSatker !== 'all' && u.division_id !== selectedSatker) {
        return false;
      }
      if (unitFilter === 'high_load' && (u.beban_jam || 0) < 30000) {
        return false;
      }
      if (unitFilter === 'vacant' && (u.jumlah_jabatan || 0) <= (u.terisi || 0)) {
        return false;
      }
      if (q && !u.nama.toLowerCase().includes(q) && !u.label.toLowerCase().includes(q)) {
        return false;
      }
      return true;
    });
  }, [unitWorkloads, selectedSatker, unitFilter, debouncedQuery]);

  return (
    <section
      aria-label="Monitoring Satker dan Unit Kerja"
      className="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
      {/* KOLOM KIRI: 4 SATKER UTAMA & PROGRESS ANJAB */}
      <GlassCard className="lg:col-span-7 p-5 sm:p-6 flex flex-col justify-between" enableHover={false}>
        <div>
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
              <h3 className="text-base font-bold text-emerald-950">
                Satker Utama Ditjen Badilag MA-RI
              </h3>
              <p className="text-xs text-slate-600">
                Struktur unit eselon II di bawah Direktur Jenderal Badan Peradilan Agama
              </p>
            </div>
            <motion.a
              whileHover={{ x: 2 }}
              style={{ willChange: 'transform' }}
              href={routes.strukturOrganisasi || '/struktur-organisasi'}
              className="inline-flex items-center gap-1 text-xs font-semibold px-3 py-1.5 rounded-full bg-emerald-500/12 border border-emerald-500/25 text-emerald-800 hover:bg-emerald-500/20 transition self-start sm:self-auto"
            >
              <span>Lihat Hierarki Penuh</span>
              <ArrowUpRight className="w-3.5 h-3.5" />
            </motion.a>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            {satkerMonitor.map((satker, idx) => {
              const progressScale = Math.min(1, Math.max(0, (satker.persentase || 0) / 100));
              return (
                <motion.a
                  key={satker.id}
                  href={`${routes.strukturOrganisasi || '/struktur-organisasi'}?divisi=${satker.id}`}
                  whileHover={{ y: -3 }}
                  style={{ willChange: 'transform' }}
                  className="group p-4 rounded-xl bg-white/60 hover:bg-emerald-50/85 border border-white/85 ring-1 ring-emerald-500/15 hover:ring-emerald-500/40 transition-[transform,background-color,box-shadow] duration-200 block shadow-xs"
                >
                  <div className="flex items-center justify-between mb-2">
                    <span className="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-600/10 border border-emerald-600/20 text-emerald-800 uppercase tracking-wider">
                      Satker {idx + 1}
                    </span>
                    <span className="text-[11px] font-mono text-slate-500">
                      {satker.eselon} &bull; {satker.total} jab
                    </span>
                  </div>
                  <div className="flex items-center justify-between gap-2">
                    <h4 className="font-bold text-sm text-emerald-950 group-hover:text-emerald-700 transition-colors truncate">
                      {satker.nama}
                    </h4>
                    <ChevronRight className="w-4 h-4 text-slate-400 group-hover:text-emerald-600 transition-colors shrink-0" />
                  </div>
                  <p className="text-xs text-slate-600 mt-1 line-clamp-2">{satker.deskripsi}</p>

                  {/* Progres Bar GPU-accelerated */}
                  <div className="mt-3 pt-2.5 border-t border-emerald-900/10 space-y-1.5">
                    <div className="w-full bg-emerald-950/10 rounded-full h-1.5 overflow-hidden">
                      <div
                        style={{
                          transform: `scaleX(${progressScale})`,
                          transformOrigin: 'left center',
                          willChange: 'transform',
                        }}
                        className="h-1.5 w-full rounded-full bg-emerald-500 transition-transform duration-500"
                      />
                    </div>
                    <div className="flex items-center justify-between text-[11px] font-mono">
                      <span className="text-emerald-700 font-semibold">{satker.terisi} Terisi</span>
                      <span className="text-slate-500">
                        {satker.lowong} Lowong &bull; {satker.persentase}% Anjab
                      </span>
                    </div>
                  </div>
                </motion.a>
              );
            })}
          </div>
        </div>

        <div className="mt-5 pt-4 border-t border-emerald-900/10 flex flex-wrap items-center justify-between gap-2 text-xs">
          <span className="text-slate-600 inline-flex items-center gap-1.5">
            <Clock className="w-3.5 h-3.5 text-emerald-600" />
            Total Beban Kerja ABK:{' '}
            <strong className="text-emerald-950 font-mono">
              {new Intl.NumberFormat('id-ID').format(stats.total_beban_jam || 0)} Jam/Tahun
            </strong>
          </span>
          <a
            href={routes.jabatan || '/data-jabatan'}
            className="font-semibold text-emerald-700 hover:text-emerald-900 inline-flex items-center transition-colors"
          >
            <span>Buka Master Data Jabatan</span>
            <ChevronRight className="w-4 h-4 ml-0.5" />
          </a>
        </div>
      </GlassCard>

      {/* KOLOM KANAN: PENCARIAN & FILTER UNIT KERJA DENGAN DEBOUNCE */}
      <GlassCard className="lg:col-span-5 p-5 sm:p-6 flex flex-col justify-between" enableHover={false}>
        <div>
          <div className="flex items-center justify-between gap-2 mb-3">
            <div>
              <h3 className="text-base font-bold text-emerald-950">Eksplorasi Unit Kerja</h3>
              <p className="text-xs text-slate-600">
                Pencarian instan Bagian &amp; Subdirektorat (Debounced)
              </p>
            </div>
            <span className="text-[11px] font-mono font-bold px-2.5 py-1 rounded-full bg-emerald-600/10 text-emerald-800 border border-emerald-600/20">
              {filteredUnits.length} Unit
            </span>
          </div>

          {/* Input Pencarian dengan Debounce */}
          <div className="relative mb-3">
            <Search className="w-4 h-4 text-emerald-600/70 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Cari Bagian atau Subdirektorat..."
              aria-label="Cari Unit Kerja"
              className="w-full pl-9 pr-9 py-2 rounded-xl bg-white/80 border border-emerald-500/25 text-xs text-emerald-950 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/35 focus:border-emerald-500 transition"
            />
            {searchQuery && (
              <button
                type="button"
                onClick={() => setSearchQuery('')}
                aria-label="Hapus pencarian"
                className="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-md text-slate-400 hover:text-emerald-700"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            )}
          </div>

          {/* Filter Cepat Unit */}
          <div className="flex flex-wrap gap-1.5 mb-3">
            {[
              { id: 'all', label: 'Semua' },
              { id: 'high_load', label: 'Beban Tinggi (>30rb Jam)' },
              { id: 'vacant', label: 'Ada Formasi Lowong' },
            ].map((chip) => (
              <button
                key={chip.id}
                type="button"
                onClick={() => setUnitFilter(chip.id)}
                className={`px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors ${
                  unitFilter === chip.id
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-white/60 text-slate-600 border-emerald-500/20 hover:border-emerald-500/40'
                }`}
              >
                {chip.label}
              </button>
            ))}
          </div>

          {/* Daftar Unit Terfilter */}
          <div className="max-h-64 overflow-y-auto pr-1 divide-y divide-emerald-900/10">
            {filteredUnits.length > 0 ? (
              filteredUnits.map((unit) => (
                <div
                  key={`${unit.division_id}-${unit.nama}`}
                  onClick={() => setSelectedSatker(unit.division_id)}
                  className="py-2.5 px-2 -mx-1 rounded-lg hover:bg-emerald-50/75 cursor-pointer transition-colors"
                >
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-xs font-bold text-emerald-950 truncate">
                      {unit.nama}
                    </span>
                    <span className="text-[11px] font-mono font-bold text-emerald-700 shrink-0">
                      {unit.terisi}/{unit.jumlah_jabatan}
                    </span>
                  </div>
                  <div className="flex items-center justify-between text-[10px] text-slate-500 mt-0.5">
                    <span>{unit.tugas_pokok} Tugas Pokok ABK</span>
                    <span className="font-mono text-emerald-800/80">
                      {new Intl.NumberFormat('id-ID').format(unit.beban_jam)} jam
                    </span>
                  </div>
                </div>
              ))
            ) : (
              <div className="py-8 text-center text-xs text-slate-400">
                Unit kerja yang sesuai filter tidak ditemukan.
              </div>
            )}
          </div>
        </div>

        <div className="mt-4 pt-3.5 border-t border-emerald-900/10 flex items-center justify-between text-xs">
          <span className="text-slate-600">
            Dokumen Anjab:{' '}
            <strong className="text-emerald-950">
              {stats.anjab_selesai}/{stats.total_jabatan}
            </strong>{' '}
            Lengkap
          </span>
          <a
            href={routes.anjab || '/anjab'}
            className="font-semibold text-emerald-700 hover:text-emerald-900 inline-flex items-center transition-colors"
          >
            <span>Buka Modul Anjab</span>
            <ChevronRight className="w-4 h-4 ml-0.5" />
          </a>
        </div>
      </GlassCard>
    </section>
  );
});

export default LazyUnitExplorer;
