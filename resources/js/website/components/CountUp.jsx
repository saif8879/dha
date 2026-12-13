import { useEffect, useState } from 'react';
import { animate, prefersReduced } from '../lib/utils.js';

/** Shows `to` (Indian number format) and counts up to it once `start` becomes true. Before that the real value stands, never 0. */
export default function CountUp({ to, dec = 0, start }) {
  const [v, setV] = useState(to);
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
