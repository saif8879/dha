import { useMemo, useRef, useState } from 'react';
import { useReveal } from '../lib/hooks.js';
import { mergeRefs, prefersReduced } from '../lib/utils.js';
import { FAQS } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import Icon from './Icon.jsx';
import './Faq.css';

const EASE = 'cubic-bezier(.2,.75,.2,1)';

/* Native <details> (works with keyboard and screen readers) with a smooth height animation. */
function FaqItem({ q, a, i }) {
  const [rvRef, rv] = useReveal();
  const dRef = useRef(null);
  const sRef = useRef(null);
  const anim = useRef(null);
  const [open, setOpen] = useState(false);
  const ref = useMemo(() => mergeRefs(rvRef, dRef), [rvRef]);

  const onClick = (e) => {
    const d = dRef.current;
    const s = sRef.current;
    if (prefersReduced()) {
      requestAnimationFrame(() => setOpen(d.open));
      return;
    }
    e.preventDefault();
    if (anim.current) return;
    if (d.open) {
      setOpen(false);
      const h = d.offsetHeight;
      anim.current = d.animate({ height: [`${h}px`, `${s.offsetHeight}px`] }, { duration: 300, easing: EASE });
      anim.current.onfinish = () => {
        d.open = false;
        anim.current = null;
      };
    } else {
      const sh = d.offsetHeight;
      d.open = true;
      setOpen(true);
      const h = d.offsetHeight;
      anim.current = d.animate({ height: [`${sh}px`, `${h}px`] }, { duration: 340, easing: EASE });
      anim.current.onfinish = () => {
        anim.current = null;
      };
    }
  };

  return (
    <details ref={ref} className={`${rv}${open ? ' op' : ''}`} style={{ '--d': `${stagger(i)}s` }}>
      <summary ref={sRef} onClick={onClick}>
        {q}
        <span className="pl"><Icon name="plus" /></span>
      </summary>
      <p>{a}</p>
    </details>
  );
}

export default function Faq({ items = FAQS, id = 'faq', title = <>Questions, <span className="s">answered</span></>, lede = 'Still unsure? Book a demo and ask us directly.' }) {
  return (
    <section className="band faq" id={id}>
      <div className="wrap fin">
        <Reveal className="head">
          <span className="tag">FAQ</span>
          <h2>{title}</h2>
          <p>{lede}</p>
        </Reveal>
        <div className="qs">
          {items.map((f, i) => (
            <FaqItem key={f.q} q={f.q} a={f.a} i={i} />
          ))}
        </div>
      </div>
    </section>
  );
}
