import React, { useMemo, useState } from 'react';
import { motion } from 'framer-motion';
import { BarChart3, TrendingUp, Layers, PieChart, MousePointerClick } from 'lucide-react';
import GlassCard from './GlassCard';
import { useDashboardStore } from '../../stores/useDashboardStore';

/**
 * Seksi Grafik Interaktif yang dimuat secara lazy (code-split chunk terpisah).
 * Seluruh transisi batang, kurva, dan donut menggunakan CSS transform & opacity + GPU hint.
 */
const LazyChartsSection = React.memo(function LazyChartsSection({
  satkerMonitor = [],
  unitWorkloads = [],
  activeStats = {},
}) {
  const selectedSatker = useDashboardStore((s) => s.selectedSatker);
  const setSelectedSatker = useDashboardStore((s) => s.setSelectedSatker);
  const chartMode = useDashboardStore((s) => s.chartMode);
  const setChartMode = useDashboardStore((s) => s.setChartMode);
  const donutMode = useDashboardStore((s) => s.donutMode);
  const setDonutMode = useDashboardStore((s) => s.setDonutMode);

  const [hoveredSatkerIdx, setHoveredSatkerIdx] = useState(null);
  const [hoveredUnitIdx, setHoveredUnitIdx] = useState(null);
  const [hoveredSlice, setHoveredSlice] = useState(null);

  // Kalkulasi skala maksimum batang Satker
  const maxSatkerTotal = useMemo(() => {
    const vals = satkerMonitor.map((s) => Math.max(s.total || 0, s.kebutuhan || 0));
    return Math.max(10, ...vals);
  }, [satkerMonitor]);

  // Kalkulasi koordinat kurva beban kerja unit
  const svgW = 620;
  const svgH = 230;
  const padL = 44;
  const padR = 24;
  const padT = 22;
  const padB = 36;

  const { coords, linePath, areaPath, maxWorkVal } = useMemo(() => {
    const filtered =
      selectedSatker === 'all'
        ? unitWorkloads.slice(0, 8)
        : unitWorkloads.filter((u) => u.division_id === selectedSatker);

    if (!filtered.length) {
      return { coords: [], linePath: '', areaPath: '', maxWorkVal: 1000 };
    }

    const maxV = Math.max(1000, ...filtered.map((p) => Number(p.beban_jam) || 0));
    const innerW = svgW - padL - padR;
    const innerH = svgH - padT - padB;

    const pts = filtered.map((p, i) => {
      const val = Number(p.beban_jam) || 0;
      const x =
        filtered.length === 1 ? padL + innerW / 2 : padL + (i / (filtered.length - 1)) * innerW;
      const y = padT + innerH - (val / maxV) * innerH;
      return { ...p, value: val, x, y };
    });

    let d = `M ${pts[0].x} ${pts[0].y}`;
    for (let i = 0; i < pts.length - 1; i++) {
      const p0 = pts[i];
      const p1 = pts[i + 1];
      const cpx1 = p0.x + (p1.x - p0.x) * 0.45;
      const cpx2 = p1.x - (p1.x - p0.x) * 0.45;
      d += ` C ${cpx1} ${p0.y}, ${cpx2} ${p1.y}, ${p1.x} ${p1.y}`;
    }

    const baseY = padT + innerH;
    const area =
      pts.length === 1 ? '' : `${d} L ${pts[pts.length - 1].x} ${baseY} L ${pts[0].x} ${baseY} Z`;

    return { coords: pts, linePath: d, areaPath: area, maxWorkVal: maxV };
  }, [unitWorkloads, selectedSatker]);

  // Kalkulasi segmen Donut SVG
  const donutSize = 180;
  const strokeW = 22;
  const radius = (donutSize - strokeW) / 2;
  const circumference = 2 * Math.PI * radius;

  const arcData = useMemo(() => {
    const items =
      donutMode === 'kategori'
        ? [
            {
              id: 'fungsional',
              label: 'Jabatan Fungsional',
              value: activeStats.fungsional || 0,
              color: '#059669',
              dotClass: 'bg-emerald-600',
              desc: 'Keahlian & Keterampilan Teknis',
            },
            {
              id: 'pelaksana',
              label: 'Jabatan Pelaksana',
              value: activeStats.pelaksana_murni || 0,
              color: '#34d399',
              dotClass: 'bg-emerald-400',
              desc: 'Staf Operasional & Administrasi',
            },
            {
              id: 'struktural',
              label: 'Pimpinan Struktural',
              value: activeStats.struktural_murni || 0,
              color: '#064e3b',
              dotClass: 'bg-emerald-900',
              desc: 'Eselon I, II, III & IV',
            },
          ]
        : [
            {
              id: 'ada',
              label: 'Terisi Pemangku (Ada)',
              value: activeStats.jabatan_ada || 0,
              color: '#10b981',
              dotClass: 'bg-emerald-500',
              desc: 'Sesuai 110 Pegawai Existing',
            },
            {
              id: 'lowong',
              label: 'Kosong / Lowong',
              value: activeStats.jabatan_lowong || 0,
              color: '#cbd5e1',
              dotClass: 'bg-slate-300',
              desc: 'Formasi Belum Terisi',
            },
          ];

    const total = Math.max(
      1,
      items.reduce((acc, item) => acc + item.value, 0)
    );

    let cumulative = 0;
    return {
      total,
      arcs: items.map((item) => {
        const pct = item.value / total;
        const dash = pct * circumference;
        const offset = -cumulative * circumference;
        cumulative += pct;
        return {
          ...item,
          pctRounded: Math.round(pct * 1000) / 10,
          dash,
          offset,
        };
      }),
    };
  }, [donutMode, activeStats, circumference]);

  const activePoint = hoveredUnitIdx !== null ? coords[hoveredUnitIdx] : null;
  const activeSlice = hoveredSlice
    ? arcData.arcs.find((a) => a.id === hoveredSlice) || null
    : null;

  return (
    <section
      aria-label="Grafik Interaktif Formasi dan Beban Kerja"
      className="grid grid-cols-1 lg:grid-cols-12 gap-6"
    >
      {/* GRAFIK KIRI: BAR SATKER / KURVA BEBAN KERJA */}
      <GlassCard className="lg:col-span-7 p-5 sm:p-6 flex flex-col justify-between" enableHover={false}>
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
          <div>
            <h3 className="text-base font-bold text-emerald-950 tracking-tight">
              Analisis Formasi &amp; Beban Kerja
            </h3>
            <p className="text-xs text-slate-600 mt-0.5">
              {chartMode === 'satker'
                ? 'Klik batang Satker untuk memfilter statistik dashboard secara instan'
                : 'Kurva beban kerja jam efektif per Bagian/Subdirektorat'}
            </p>
          </div>

          <div
            role="tablist"
            aria-label="Mode Grafik Utama"
            className="inline-flex p-1 rounded-xl bg-emerald-950/5 border border-emerald-500/15 self-start sm:self-auto"
          >
            {[
              { id: 'satker', label: 'Per Satker', icon: BarChart3 },
              { id: 'workload', label: 'Beban Kerja', icon: TrendingUp },
            ].map((tab) => {
              const Icon = tab.icon;
              const isActive = chartMode === tab.id;
              return (
                <motion.button
                  key={tab.id}
                  type="button"
                  role="tab"
                  aria-selected={isActive}
                  whileHover={{ scale: 1.03 }}
                  style={{ willChange: 'transform' }}
                  onClick={() => setChartMode(tab.id)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-[background-color,color,transform] duration-150 ${
                    isActive
                      ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/25'
                      : 'text-slate-600 hover:text-emerald-900'
                  }`}
                >
                  <Icon className="w-3.5 h-3.5" />
                  <span>{tab.label}</span>
                </motion.button>
              );
            })}
          </div>
        </div>

        {chartMode === 'satker' ? (
          <div className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
              <div className="flex flex-wrap items-center gap-4">
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-emerald-600" />
                  Total Formasi
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-emerald-300" />
                  Terisi Pemangku
                </span>
                <span className="inline-flex items-center gap-1.5">
                  <span className="w-2.5 h-2.5 rounded-sm bg-slate-200 border border-slate-300" />
                  Lowong
                </span>
              </div>
              <span className="inline-flex items-center gap-1 text-emerald-700 font-medium">
                <MousePointerClick className="w-3.5 h-3.5" />
                Klik untuk filter
              </span>
            </div>

            <div className="rounded-xl bg-white/55 border border-emerald-500/15 p-4">
              <div className="grid grid-cols-4 gap-3 sm:gap-5 items-end h-52 relative">
                {[0.25, 0.5, 0.75, 1].map((step) => (
                  <div
                    key={step}
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-0 border-t border-dashed border-emerald-900/10"
                    style={{ bottom: `${step * 80}%` }}
                  />
                ))}

                {satkerMonitor.map((satker, idx) => {
                  const totalScale = Math.max(0.08, (satker.total || 0) / maxSatkerTotal);
                  const terisiScale = Math.max(0.06, (satker.terisi || 0) / maxSatkerTotal);
                  const lowongScale = Math.max(0.06, (satker.lowong || 0) / maxSatkerTotal);
                  const isSelected = selectedSatker === satker.id;
                  const isHovered = hoveredSatkerIdx === idx;

                  return (
                    <motion.div
                      key={satker.id}
                      role="button"
                      tabIndex={0}
                      whileHover={{ y: -2 }}
                      style={{ willChange: 'transform' }}
                      onMouseEnter={() => setHoveredSatkerIdx(idx)}
                      onMouseLeave={() => setHoveredSatkerIdx(null)}
                      onClick={() => setSelectedSatker(satker.id)}
                      onKeyDown={(e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                          e.preventDefault();
                          setSelectedSatker(satker.id);
                        }
                      }}
                      className={`relative h-full flex flex-col justify-end items-center rounded-xl px-1.5 pt-5 pb-1 cursor-pointer transition-[background-color,transform] duration-150 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 ${
                        isSelected
                          ? 'bg-emerald-500/12 ring-1 ring-emerald-500/40'
                          : 'hover:bg-emerald-50/70'
                      }`}
                    >
                      {/* Tooltip ringan menggunakan CSS opacity + transform */}
                      <div
                        style={{ willChange: 'transform, opacity' }}
                        className={`pointer-events-none absolute -top-2 left-1/2 -translate-x-1/2 -translate-y-full z-20 w-44 rounded-xl bg-white/95 border border-emerald-500/25 backdrop-blur-md p-2.5 shadow-lg text-[11px] transition-[opacity,transform] duration-150 ${
                          isHovered
                            ? 'opacity-100 translate-y-[-100%] scale-100'
                            : 'opacity-0 translate-y-[-92%] scale-95'
                        }`}
                      >
                        <div className="font-bold text-emerald-950 truncate mb-1">
                          {satker.nama}
                        </div>
                        <div className="flex justify-between text-emerald-700 font-medium">
                          <span>Formasi</span>
                          <span className="font-mono font-bold">{satker.total}</span>
                        </div>
                        <div className="flex justify-between text-slate-700">
                          <span>Terisi</span>
                          <span className="font-mono font-bold">{satker.terisi}</span>
                        </div>
                        <div className="flex justify-between text-slate-500">
                          <span>Lowong</span>
                          <span className="font-mono">{satker.lowong}</span>
                        </div>
                      </div>

                      {/* Batang Grafik menggunakan CSS transform scaleY + will-change: transform */}
                      <div className="w-full flex items-end justify-center gap-1.5 h-[80%] px-1">
                        <div className="flex-1 max-w-[18px] h-full flex items-end">
                          <div
                            style={{
                              transform: `scaleY(${totalScale})`,
                              transformOrigin: 'bottom center',
                              willChange: 'transform',
                            }}
                            className="w-full h-full rounded-t-md bg-gradient-to-t from-emerald-700 to-emerald-500 transition-transform duration-300 ease-out"
                          />
                        </div>
                        <div className="flex-1 max-w-[18px] h-full flex items-end">
                          <div
                            style={{
                              transform: `scaleY(${terisiScale})`,
                              transformOrigin: 'bottom center',
                              willChange: 'transform',
                            }}
                            className="w-full h-full rounded-t-md bg-gradient-to-t from-emerald-400 to-emerald-300 transition-transform duration-300 ease-out"
                          />
                        </div>
                        <div className="flex-1 max-w-[18px] h-full flex items-end">
                          <div
                            style={{
                              transform: `scaleY(${lowongScale})`,
                              transformOrigin: 'bottom center',
                              willChange: 'transform',
                            }}
                            className="w-full h-full rounded-t-md bg-slate-200/90 border border-slate-300/70 transition-transform duration-300 ease-out"
                          />
                        </div>
                      </div>

                      <div className="mt-2 text-center w-full">
                        <div
                          className={`text-[11px] font-bold truncate ${
                            isSelected ? 'text-emerald-700' : 'text-slate-700'
                          }`}
                        >
                          {satker.short}
                        </div>
                        <div className="text-[10px] font-mono text-emerald-700/80">
                          {satker.total} jab
                        </div>
                      </div>
                    </motion.div>
                  );
                })}
              </div>
            </div>
          </div>
        ) : (
          <div className="space-y-2.5">
            <div className="flex items-center justify-between text-[11px] text-slate-600">
              <span>Arahkan kursor pada titik kurva untuk rincian beban kerja jam/tahun</span>
              <span className="font-mono font-semibold text-emerald-700">
                {coords.length} Unit
              </span>
            </div>

            <div className="relative rounded-xl bg-white/55 border border-emerald-500/15 p-3">
              {coords.length > 0 ? (
                <>
                  <svg
                    viewBox={`0 0 ${svgW} ${svgH}`}
                    className="w-full h-52 overflow-visible"
                    role="img"
                    aria-label="Kurva Beban Kerja Unit Kerja"
                  >
                    <defs>
                      <linearGradient id="lightEmeraldArea" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#10b981" stopOpacity="0.32" />
                        <stop offset="100%" stopColor="#10b981" stopOpacity="0.02" />
                      </linearGradient>
                    </defs>

                    {[0, 0.25, 0.5, 0.75, 1].map((r) => {
                      const innerH = svgH - padT - padB;
                      const y = padT + innerH - r * innerH;
                      return (
                        <g key={r}>
                          <line
                            x1={padL}
                            y1={y}
                            x2={svgW - padR}
                            y2={y}
                            stroke="rgba(6, 78, 59, 0.08)"
                            strokeDasharray="4 4"
                          />
                          <text
                            x={padL - 8}
                            y={y + 4}
                            textAnchor="end"
                            fill="#64748b"
                            fontSize="10"
                            fontFamily="monospace"
                          >
                            {Math.round((r * maxWorkVal) / 1000)}rb
                          </text>
                        </g>
                      );
                    })}

                    {areaPath && <path d={areaPath} fill="url(#lightEmeraldArea)" />}
                    {coords.length > 1 && (
                      <path
                        d={linePath}
                        fill="none"
                        stroke="#059669"
                        strokeWidth="2.75"
                        strokeLinecap="round"
                      />
                    )}

                    {activePoint && (
                      <line
                        x1={activePoint.x}
                        y1={padT}
                        x2={activePoint.x}
                        y2={svgH - padB}
                        stroke="rgba(5, 150, 105, 0.4)"
                        strokeDasharray="3 3"
                      />
                    )}

                    {coords.map((pt, idx) => {
                      const isActive = hoveredUnitIdx === idx;
                      const lbl = pt.label.length > 12 ? `${pt.label.slice(0, 11)}…` : pt.label;
                      return (
                        <g key={pt.nama}>
                          <text
                            x={pt.x}
                            y={svgH - 10}
                            textAnchor="middle"
                            fill={isActive ? '#047857' : '#475569'}
                            fontSize="9.5"
                            fontWeight={isActive ? '700' : '500'}
                          >
                            {lbl}
                          </text>
                          <circle
                            cx={pt.x}
                            cy={pt.y}
                            r={isActive ? 6 : 4}
                            fill={isActive ? '#ffffff' : '#10b981'}
                            stroke="#047857"
                            strokeWidth="2"
                            style={{ willChange: 'transform' }}
                          />
                          <rect
                            x={pt.x - 24}
                            y={padT - 8}
                            width={48}
                            height={svgH - padT}
                            fill="transparent"
                            className="cursor-pointer"
                            onMouseEnter={() => setHoveredUnitIdx(idx)}
                            onMouseLeave={() => setHoveredUnitIdx(null)}
                          />
                        </g>
                      );
                    })}
                  </svg>

                  {activePoint && (
                    <div className="pointer-events-none absolute top-2 right-2 rounded-xl bg-white/95 border border-emerald-500/30 backdrop-blur-md px-3 py-2 text-xs shadow-md">
                      <div className="font-bold text-emerald-950">{activePoint.nama}</div>
                      <div className="font-mono font-bold text-emerald-700 mt-0.5">
                        {new Intl.NumberFormat('id-ID').format(activePoint.beban_jam)} Jam/Tahun
                      </div>
                      <div className="text-[10px] text-slate-500">
                        {activePoint.jumlah_jabatan} Jabatan &bull; {activePoint.tugas_pokok} ABK
                      </div>
                    </div>
                  )}
                </>
              ) : (
                <div className="h-52 flex items-center justify-center text-xs text-slate-400">
                  Data beban kerja tidak tersedia.
                </div>
              )}
            </div>
          </div>
        )}
      </GlassCard>

      {/* GRAFIK KANAN: DONUT KOMPOSISI FORMASI */}
      <GlassCard className="lg:col-span-5 p-5 sm:p-6 flex flex-col justify-between" enableHover={false}>
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <div>
            <h3 className="text-base font-bold text-emerald-950 tracking-tight">
              Komposisi Formasi
            </h3>
            <p className="text-xs text-slate-600 truncate max-w-[210px]">
              Lingkup: <span className="font-semibold text-emerald-700">{activeStats.label}</span>
            </p>
          </div>

          <div
            role="tablist"
            aria-label="Mode Donut Komposisi"
            className="inline-flex p-1 rounded-xl bg-emerald-950/5 border border-emerald-500/15 self-start sm:self-auto"
          >
            {[
              { id: 'kategori', label: 'Kategori', icon: Layers },
              { id: 'bezetting', label: 'Pemangku', icon: PieChart },
            ].map((tab) => {
              const Icon = tab.icon;
              const isActive = donutMode === tab.id;
              return (
                <button
                  key={tab.id}
                  type="button"
                  role="tab"
                  aria-selected={isActive}
                  onClick={() => {
                    setDonutMode(tab.id);
                    setHoveredSlice(null);
                  }}
                  className={`px-2.5 py-1.5 rounded-lg text-[11px] font-semibold flex items-center gap-1 transition-colors ${
                    isActive
                      ? 'bg-emerald-600 text-white shadow-xs'
                      : 'text-slate-600 hover:text-emerald-900'
                  }`}
                >
                  <Icon className="w-3 h-3" />
                  <span>{tab.label}</span>
                </button>
              );
            })}
          </div>
        </div>

        <div className="flex flex-col sm:flex-row items-center justify-between gap-5 my-auto py-1">
          <div className="relative flex items-center justify-center shrink-0">
            <svg
              width={donutSize}
              height={donutSize}
              viewBox={`0 0 ${donutSize} ${donutSize}`}
              className="-rotate-90"
              role="img"
              aria-label="Grafik Lingkaran Komposisi Formasi"
            >
              <circle
                cx={donutSize / 2}
                cy={donutSize / 2}
                r={radius}
                fill="none"
                stroke="rgba(16, 185, 129, 0.1)"
                strokeWidth={strokeW}
              />
              {arcData.arcs.map((arc) => {
                const isHl = hoveredSlice === arc.id;
                const gap = arc.dash > 6 ? 4 : 0;
                return (
                  <circle
                    key={arc.id}
                    cx={donutSize / 2}
                    cy={donutSize / 2}
                    r={radius}
                    fill="none"
                    stroke={arc.color}
                    strokeWidth={isHl ? strokeW + 4 : strokeW}
                    strokeLinecap="round"
                    strokeDasharray={`${Math.max(0, arc.dash - gap)} ${circumference}`}
                    strokeDashoffset={arc.offset}
                    opacity={hoveredSlice && !isHl ? 0.45 : 1}
                    className="cursor-pointer transition-[opacity,stroke-width] duration-200"
                    onMouseEnter={() => setHoveredSlice(arc.id)}
                    onMouseLeave={() => setHoveredSlice(null)}
                  />
                );
              })}
            </svg>

            <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-3">
              <span className="text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                {activeSlice ? activeSlice.label.split(' ')[0] : 'Total'}
              </span>
              <span className="text-2xl font-extrabold text-emerald-950">
                {activeSlice ? activeSlice.value : arcData.total}
              </span>
              <span className="text-[11px] font-mono text-slate-500">
                {activeSlice ? `${activeSlice.pctRounded}%` : 'Formasi'}
              </span>
            </div>
          </div>

          <div className="flex-1 w-full space-y-2">
            {arcData.arcs.map((arc) => {
              const isHl = hoveredSlice === arc.id;
              return (
                <motion.div
                  key={arc.id}
                  whileHover={{ x: 3 }}
                  style={{ willChange: 'transform' }}
                  onMouseEnter={() => setHoveredSlice(arc.id)}
                  onMouseLeave={() => setHoveredSlice(null)}
                  className={`p-2.5 rounded-xl border cursor-pointer transition-[background-color,border-color,transform] duration-150 ${
                    isHl
                      ? 'bg-emerald-50/95 border-emerald-400/60'
                      : 'bg-white/55 border-white/80 ring-1 ring-emerald-500/10'
                  }`}
                >
                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-2 min-w-0">
                      <span className={`w-2.5 h-2.5 rounded-full shrink-0 ${arc.dotClass}`} />
                      <span className="text-xs font-bold text-emerald-950 truncate">
                        {arc.label}
                      </span>
                    </div>
                    <div className="flex items-center gap-1.5 shrink-0">
                      <span className="text-xs font-extrabold font-mono text-emerald-950">
                        {arc.value}
                      </span>
                      <span className="text-[10px] font-mono px-1.5 py-0.5 rounded bg-emerald-500/12 text-emerald-800">
                        {arc.pctRounded}%
                      </span>
                    </div>
                  </div>
                  <p className="text-[10px] text-slate-500 mt-0.5 pl-4.5">{arc.desc}</p>
                </motion.div>
              );
            })}
          </div>
        </div>
      </GlassCard>
    </section>
  );
});

export default LazyChartsSection;
