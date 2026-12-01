import React from 'react';
import { motion } from 'framer-motion';

/**
 * Komponen GlassCard tema terang (hijau & putih) dengan performa tinggi.
 * - Menggunakan CSS transform + opacity + backdrop-filter.
 * - Framer Motion digunakan HANYA untuk efek hover ringan (`whileHover`).
 * - Menyertakan `will-change: transform` untuk akselerasi GPU tanpa layout reflow.
 */
const GlassCard = React.memo(function GlassCard({
  children,
  className = '',
  active = false,
  enableHover = true,
  onClick,
}) {
  const hoverConfig = enableHover
    ? {
        y: -3,
        scale: 1.006,
        transition: { duration: 0.18, ease: [0.22, 1, 0.36, 1] },
      }
    : undefined;

  return (
    <motion.div
      whileHover={hoverConfig}
      onClick={onClick}
      style={{ willChange: 'transform' }}
      className={`relative overflow-hidden rounded-2xl backdrop-blur-xl transition-[transform,opacity,border-color,box-shadow] duration-200 fade-up-enter ${
        active
          ? 'bg-emerald-50/85 border border-emerald-500/45 ring-2 ring-emerald-500/20 shadow-[0_14px_34px_-12px_rgba(16,185,129,0.28)]'
          : 'bg-white/70 border border-white/80 ring-1 ring-emerald-600/15 hover:border-emerald-400/50 shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_10px_28px_-14px_rgba(6,78,59,0.12)]'
      } ${onClick ? 'cursor-pointer' : ''} ${className}`}
    >
      {/* Garis pantulan kaca putih halus di sisi atas */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-white to-transparent"
      />
      <div className="relative z-10 h-full">{children}</div>
    </motion.div>
  );
});

export default GlassCard;
