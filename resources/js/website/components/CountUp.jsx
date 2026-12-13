import { useEffect, useState } from 'react';
import { animate, prefersReduced } from '../lib/utils.js';

/** Counts from 0 to `to` (Indian number format) once `start` becomes true. */
export default function CountUp({ to, dec = 0, start }) {
  const [v, setV] = useState(() => (prefersReduced() ? to : 0));
  useEffect(() => {
    if (!start) return undefined;
    if (prefersReduced()) {
      setV(to);
      return undefined;
    }
    let alive = true;
    animate(1400, (p) => setV(to * p), () => alive);
    return () => {
      alive = false;
    };
  }, [start, to]);
  return v.toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });
}
