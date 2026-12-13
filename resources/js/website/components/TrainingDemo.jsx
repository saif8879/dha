import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useInView, useReveal } from '../lib/hooks.js';
import { animate, mergeRefs, prefersReduced, sleep } from '../lib/utils.js';
import { TRAINING_ITEMS } from '../data/content.js';
import Icon from './Icon.jsx';

/* Lock colour goes red → orange → yellow → green as training climbs to 100%. */
const LEVELS = [
  { fill: '#EF4444', text: '#DC2626', label: 'Just started' },
  { fill: '#F59E0B', text: '#B45309', label: 'Learning your business' },
  { fill: '#EAB308', text: '#A16207', label: 'Almost there' },
  { fill: '#22C55E', text: '#15803D', label: '100% trained' },
];

export default function TrainingDemo({ delay }) {
  const [rvRef, rv] = useReveal();
  const [ioRef, inView] = useInView({ threshold: 0.3, once: true });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  const [p, setP] = useState(1);
  const [done, setDone] = useState(true);
  const runId = useRef(0);

  const run = useCallback(async () => {
    const id = ++runId.current;
    const alive = () => id === runId.current;
    setDone(false);
    setP(0);
    if (prefersReduced()) {
      setP(1);
      setDone(true);
      return;
    }
    await sleep(400);
    if (!alive()) return;
    await animate(5200, setP, alive, true);
    if (alive()) {
      setP(1);
      setDone(true);
    }
  }, []);

  useEffect(() => {
    if (inView) run();
  }, [inView, run]);
  useEffect(() => () => { runId.current += 1; }, []);

  const lv = LEVELS[p >= 1 ? 3 : p >= 0.6 ? 2 : p >= 0.3 ? 1 : 0];

  return (
    <article
      ref={ref}
      className={`demo train ${rv}${done ? ' done' : ' open'}`}
      style={{ '--d': `${delay}s`, '--lc': lv.fill, '--tc': lv.text, '--bc': lv.fill }}
    >
      <div className="dtop">
        <svg className="glo lock" viewBox="0 0 80 80" aria-hidden="true">
          <ellipse cx="40" cy="76" rx="20" ry="3.5" fill="rgba(11,27,51,.14)" />
          <path className="shk" d="M27 38V27a13 13 0 0 1 26 0v11" fill="none" stroke="currentColor" strokeWidth="8" strokeLinecap="round" />
          <rect x="15" y="34" width="50" height="38" rx="11" fill="currentColor" />
          <rect x="15" y="34" width="50" height="38" rx="11" fill="url(#dh-gloss)" />
          <g className="kh">
            <circle cx="40" cy="50" r="5" fill="rgba(0,0,0,.22)" />
            <rect x="37.8" y="51" width="4.4" height="10" rx="2.2" fill="rgba(0,0,0,.22)" />
          </g>
          <path className="ck" d="M30 53l7 7 13-14" fill="none" stroke="#fff" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
        <div>
          <h3>Training your AI</h3>
          <p className="sub">It talks to customers only at 100%.</p>
        </div>
      </div>
      <div>
        <div className="mrow">
          <span className="tlab">{lv.label}</span>
          <b className="tpct">{Math.round(p * 100)}%</b>
        </div>
        <div className="bar"><i style={{ '--p': p }} /></div>
      </div>
      <ul className="checks">
        {TRAINING_ITEMS.map((t, i) => (
          <li key={t} className={p * 10 >= i + 1 - 1e-6 ? 'ok' : undefined}>
            <span className="cb"><Icon name="check" /></span>
            {t}
          </li>
        ))}
      </ul>
      <div className="dfoot">
        <span className={`go${done ? ' on' : ''}`}>{done ? 'AI is live' : 'Goes live at 100%'}</span>
        <button type="button" className="replay" onClick={run}>
          <Icon name="replay" />
          Replay
        </button>
      </div>
    </article>
  );
}
