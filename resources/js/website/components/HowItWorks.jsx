import { useEffect, useMemo, useRef, useState } from 'react';
import { useReveal, useScrollFrame } from '../lib/hooks.js';
import { mergeRefs } from '../lib/utils.js';
import { STEPS } from '../data/content.js';
import Reveal from './Reveal.jsx';
import Icon from './Icon.jsx';
import './HowItWorks.css';

/* Small UI preview shown beside each step (sample data). */
const MINIS = [
  <div className="mini" key="0">
    <span className="av" style={{ background: '#0866FF' }}>SK</span>
    <div><b>New lead · Meta ad</b><small>Sneha K. · Spa offer · just now</small></div>
  </div>,
  <div className="mini col" key="1">
    <p className="bub">Hi Amit! Aapko 2BHK chahiye ya 3BHK? Budget bata dijiye.</p>
    <small>AI · replied in 3s</small>
  </div>,
  <div className="mini wr" key="2">
    <span className="t">Budget: ₹80L</span><span className="t">Location: Wakad</span>
    <span className="t">Wants a visit</span><span className="t hot">Hot lead</span>
  </div>,
  <div className="mini" key="3">
    <span className="av" style={{ background: '#7C3AED' }}>NJ</span>
    <div><b>Assigned to Neha</b><small>Rule: Pune · Hindi · Real estate</small></div>
  </div>,
  <div className="mini" key="4">
    <span className="ic good"><Icon name="ucheck" /></span>
    <div><b>Neha joined the chat</b><small>Full history and AI notes shared</small></div>
  </div>,
  <div className="mini col" key="5">
    <div className="mr"><b>Deal won</b><span className="t ok">Won</span></div>
    <div className="bar"><i /></div>
    <small>Source: Meta ad · Wakad 2BHK campaign</small>
  </div>,
];

function Step({ step, mini, on, register }) {
  const [rvRef, rv] = useReveal();
  const ref = useMemo(() => mergeRefs(rvRef, register), [rvRef, register]);
  return (
    <li ref={ref} className={`${rv}${on ? ' on' : ''}`}>
      <span className="node"><Icon name={step.icon} /></span>
      <div className="tx"><h3>{step.h}</h3><p>{step.p}</p></div>
      {mini}
    </li>
  );
}

export default function HowItWorks() {
  const wrapRef = useRef(null);
  const fillRef = useRef(null);
  const items = useRef([]);
  const offsets = useRef([]);
  const [active, setActive] = useState(0);
  const registers = useMemo(() => STEPS.map((_, i) => (el) => { items.current[i] = el; }), []);

  // Remember where each step sits, so scrolling only reads one position per frame.
  useEffect(() => {
    const measure = () => {
      offsets.current = items.current.map((li) => (li ? li.offsetTop + 22 : Infinity));
    };
    measure();
    const ro = new ResizeObserver(measure);
    ro.observe(wrapRef.current);
    document.fonts?.ready.then(measure);
    return () => ro.disconnect();
  }, []);

  // The line fills as you scroll and each step lights up when the line reaches it.
  useScrollFrame(() => {
    const el = wrapRef.current;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const vh = window.innerHeight;
    if (r.top < vh && r.bottom > 0) {
      const line = vh * 0.55 - r.top;
      fillRef.current.style.transform = `scaleY(${Math.max(0, Math.min(1, line / r.height))})`;
      setActive(offsets.current.filter((o) => line > o).length);
    }
  });

  return (
    <section className="band how" id="how">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">How it works</span>
          <h2>From ad click to closed deal, <span className="s">without dropping a lead</span></h2>
          <p>Click. Connect. Continue. Six steps that run on their own, every hour of the day.</p>
        </Reveal>
        <div className="tlw" ref={wrapRef}>
          <span className="tlf" ref={fillRef} />
          <ol className="tl">
            {STEPS.map((s, i) => (
              <Step key={s.h} step={s} mini={MINIS[i]} on={i < active} register={registers[i]} />
            ))}
          </ol>
        </div>
        <p className="note">Names and messages are samples.</p>
      </div>
    </section>
  );
}
