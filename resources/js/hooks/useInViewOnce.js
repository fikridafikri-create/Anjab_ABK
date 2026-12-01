import { useEffect, useRef, useState } from 'react';

/**
 * Hook IntersectionObserver ringan untuk memicu lazy loading komponen
 * ketika area tersebut mendekati viewport pengguna (hemat CPU & bandwidth awal).
 */
export function useInViewOnce(rootMargin = '160px') {
  const ref = useRef(null);
  const [hasEntered, setHasEntered] = useState(false);

  useEffect(() => {
    if (hasEntered || !ref.current) return;

    // Fallback aman untuk browser tanpa IntersectionObserver
    if (typeof IntersectionObserver === 'undefined') {
      setHasEntered(true);
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting) {
          setHasEntered(true);
          observer.disconnect();
        }
      },
      { rootMargin }
    );

    observer.observe(ref.current);
    return () => observer.disconnect();
  }, [hasEntered, rootMargin]);

  return [ref, hasEntered];
}
