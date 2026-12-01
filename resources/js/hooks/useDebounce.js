import { useEffect, useState } from 'react';

/**
 * Custom hook useDebounce untuk menunda pembaruan nilai input pencarian/filter.
 * Mencegah kalkulasi filter berulang kali pada setiap ketukan keyboard (keystroke).
 *
 * @param {any} value Nilai input mentah
 * @param {number} delay Waktu tunda dalam milidetik (default 250ms)
 */
export function useDebounce(value, delay = 250) {
  const [debouncedValue, setDebouncedValue] = useState(value);

  useEffect(() => {
    const timerId = window.setTimeout(() => {
      setDebouncedValue(value);
    }, delay);

    return () => window.clearTimeout(timerId);
  }, [value, delay]);

  return debouncedValue;
}
