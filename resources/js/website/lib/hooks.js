import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { prefersReduced } from './utils.js';

/** True when the visitor's phone/OS asks for less motion. */
export function useReducedMotion() {
  const [reduced, setReduced] = useState(prefersReduced);
  useEffect(() => {
    const m = window.matchMedia('(prefers-reduced-motion: reduce)');
    const f = () => setReduced(m.matches);
    m.addEventListener('change', f);

    return () => m.removeEventListener('change', f);
  }, []);

  return reduced;
}

/* One shared IntersectionObserver per option set, so 60+ elements cost almost nothing. */
const pools = new Map();
function observe(el, opts, cb) {
  const key = `${opts.threshold}|${opts.rootMargin}`;
  let pool = pools.get(key);

  if (!pool) {
    const map = new Map();
    const io = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        const f = map.get(e.target);

        if (f) {
f(e.isIntersecting);
}
      });
    }, opts);
    pool = { io, map };
    pools.set(key, pool);
  }

  pool.map.set(el, cb);
  pool.io.observe(el);

  return () => {
    pool.map.delete(el);
    pool.io.unobserve(el);
  };
}

/** Returns [ref, inView]. With once:true it stays true after the first time. */
export function useInView({ threshold = 0.3, rootMargin = '0px', once = false } = {}) {
  const ref = useRef(null);
  const [inView, setInView] = useState(false);
  useEffect(() => {
    const el = ref.current;

    if (!el) {
return undefined;
}

    let stop = () => {};
    stop = observe(el, { threshold, rootMargin }, (v) => {
      if (v) {
        setInView(true);

        if (once) {
stop();
}
      } else if (!once) {
setInView(false);
}
    });

    return () => stop();
  }, [threshold, rootMargin, once]);

  return [ref, inView];
}

/**
 * Scroll reveal: returns [ref, className, inView].
 * Adds "in" when the element enters the screen, then "rd" (ready) so hover effects stay snappy.
 */
export function useReveal() {
  const [ref, inView] = useInView({ threshold: 0.08, rootMargin: '0px 0px -6% 0px', once: true });
  const [done, setDone] = useState(false);
  useEffect(() => {
    if (!inView) {
return undefined;
}

    const t = setTimeout(() => setDone(true), 1300);

    return () => clearTimeout(t);
  }, [inView]);

  return [ref, `rv${inView ? ' in' : ''}${done ? ' rd' : ''}`, inView];
}

/** Calls fn once per animation frame while the page scrolls or resizes. */
export function useScrollFrame(fn) {
  const fnRef = useRef(fn);
  useLayoutEffect(() => {
    fnRef.current = fn;
  });
  useEffect(() => {
    let tick = false;
    const run = () => {
      tick = false;
      fnRef.current();
    };
    const on = () => {
      if (!tick) {
        tick = true;
        requestAnimationFrame(run);
      }
    };
    window.addEventListener('scroll', on, { passive: true });
    window.addEventListener('resize', on);
    run();

    return () => {
      window.removeEventListener('scroll', on);
      window.removeEventListener('resize', on);
    };
  }, []);
}

/** Index that moves 0 → n-1 every `ms`, only while `active`. */
export function useCycle(n, ms, active) {
  const [i, setI] = useState(0);
  const reduced = useReducedMotion();
  useEffect(() => {
    if (!active || reduced) {
return undefined;
}

    const t = setInterval(() => setI((x) => (x + 1) % n), ms);

    return () => clearInterval(t);
  }, [active, n, ms, reduced]);

  return i;
}
