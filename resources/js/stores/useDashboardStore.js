import { create } from 'zustand';

/**
 * Store Zustand ringan untuk mengelola state interaktif dashboard secara terpusat.
 * Memisahkan state filter, pencarian, dan mode grafik menghindari prop drilling
 * dan memastikan hanya komponen yang berlangganan slice terkait yang me-render ulang.
 */
export const useDashboardStore = create((set) => ({
  // Filter Satker aktif ('all' | 'sekretariat' | 'binganis' | 'binadmin' | 'pratalak')
  selectedSatker: 'all',
  // Kata kunci pencarian unit kerja (akan di-debounce sebelum memfilter daftar)
  searchQuery: '',
  // Mode tampilan grafik utama ('satker' | 'workload')
  chartMode: 'satker',
  // Mode tampilan grafik donut ('kategori' | 'bezetting')
  donutMode: 'kategori',
  // Filter kategori pada daftar unit ('all' | 'high_load' | 'vacant')
  unitFilter: 'all',

  // Action creators
  setSelectedSatker: (satkerId) =>
    set((state) => ({
      selectedSatker: state.selectedSatker === satkerId && satkerId !== 'all' ? 'all' : satkerId,
    })),
  resetSatker: () => set({ selectedSatker: 'all' }),
  setSearchQuery: (query) => set({ searchQuery: query }),
  setChartMode: (mode) => set({ chartMode: mode }),
  setDonutMode: (mode) => set({ donutMode: mode }),
  setUnitFilter: (filter) => set({ unitFilter: filter }),
  resetAllFilters: () =>
    set({
      selectedSatker: 'all',
      searchQuery: '',
      unitFilter: 'all',
    }),
}));
