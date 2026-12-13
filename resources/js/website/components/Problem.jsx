import { useEffect, useMemo, useState } from 'react';
import { useInView, useReveal } from '../lib/hooks.js';
import { mergeRefs, prefersReduced } from '../lib/utils.js';
import { LEAKS } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import Icon from './Icon.jsx';
import './Problem.css';

/* Each card shows the problem, then strikes it out and reveals the Dhanode fix. */
function LeakCard({ item, i }) {
  const [rvRef, rv] = useReveal();
  const [ioRef, inView] = useInView({ threshold: 0.3, once: true });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  const [fixed, setFixed] = useState(false);

  useEffect(() => {
    if (!inView) return undefined;
    const t = setTimeout(() => setFixed(true), prefersReduced() ? 0 : 650);
    return () => clearTimeout(t);
  }, [inView]);

  return (
    <li ref={ref} className={`leak ${rv}${fixed ? ' solved' : ''}`} style={{ '--d': `${stagger(i)}s` }}>
      <div className="p">
        <span className="ic bad"><Icon name="x" /></span>
        <s><span>{item.p}</span></s>
        <small>{item.d}</small>
      </div>
      <div className="f">
        <span className="ic good"><Icon name="check" /></span>
        {item.f}
      </div>
    </li>
  );
}

export default function Problem() {
  return (
    <section className="band" id="problem">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">The real problem</span>
          <h2>Your ads are working. Your <span className="s">follow-up</span> isn&apos;t.</h2>
          <p>Most enquiries aren&apos;t lost in the ad. They&apos;re lost in the hours after it. Here&apos;s where the money leaks, and how Dhanode closes each gap.</p>
        </Reveal>
        <ul className="leaks">
          {LEAKS.map((item, i) => (
            <LeakCard key={item.p} item={item} i={i} />
          ))}
        </ul>
      </div>
    </section>
  );
}
