export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

export function returnToTop() {
  const { hash, pathname, search } = window.location;
  if (hash) {
    window.history.replaceState(window.history.state, '', pathname + search);
  }
  window.scrollTo(0, 0);
}

export const prefersReduced = () =>
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Join class names, skipping falsy values. */
export const cx = (...c) => c.filter(Boolean).join(' ');

/** Combine several refs (objects or callbacks) into one callback ref. */
export const mergeRefs =
  (...refs) =>
  (el) => {
    refs.forEach((r) => {
      if (typeof r === 'function') {
r(el);
} else if (r) {
r.current = el;
}
    });
  };

/**
 * Runs fn(progress 0..1) on every animation frame for `dur` ms.
 * `alive()` lets the caller cancel. Eased (ease-out) unless `linear` is true.
 */
export const animate = (dur, fn, alive = () => true, linear = false) =>
  new Promise((res) => {
    const t0 = performance.now();
    const f = (t) => {
      if (!alive()) {
return res();
}

      const p = Math.min((t - t0) / dur, 1);
      fn(linear ? p : 1 - (1 - p) ** 3);

      if (p < 1) {
requestAnimationFrame(f);
} else {
res();
}
    };
    requestAnimationFrame(f);
  });

/** Small side-to-side shake for wrong input. */
export const shake = (el) => {
  if (!el || !el.animate || prefersReduced()) {
return;
}

  el.animate(
    [
      { transform: 'translateX(0)' },
      { transform: 'translateX(-6px)' },
      { transform: 'translateX(6px)' },
      { transform: 'translateX(-6px)' },
      { transform: 'translateX(6px)' },
      { transform: 'translateX(0)' },
    ],
    { duration: 400 }
  );
};
