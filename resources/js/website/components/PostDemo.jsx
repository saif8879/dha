import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useInView, useReveal } from '../lib/hooks.js';
import { animate, mergeRefs, prefersReduced, sleep } from '../lib/utils.js';
import { PLATFORMS, POST_CAPTION } from '../data/content.js';
import Icon from './Icon.jsx';

const DONE_LABEL = `Scheduled on ${PLATFORMS.length} platforms · Sat, 7:00 PM`;
const FINAL = { up: 1, cap: POST_CAPTION.length, plats: PLATFORMS.map(() => 'ok'), label: DONE_LABEL, uploading: false, done: true };
const PLAT_TEXT = { wait: 'Waiting', busy: 'Scheduling', ok: 'Scheduled' };
const CLOUD = 'M22 64c-7.7 0-14-6-14-13.5 0-6.8 5-12.4 11.6-13.4C21.6 28.4 29.4 22 38.6 22c9.8 0 18 7 19.6 16.4 6.3.8 11.2 6 11.2 12.4 0 7.3-6 13.2-13.4 13.2z';

/* Upload once → AI writes caption → scheduled on every platform. */
export default function PostDemo({ delay }) {
  const [rvRef, rv] = useReveal();
  const [ioRef, inView] = useInView({ threshold: 0.3, once: true });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  const [s, setS] = useState(FINAL);
  const runId = useRef(0);

  const run = useCallback(async () => {
    const id = ++runId.current;
    const alive = () => id === runId.current;
    setS({ up: 0, cap: 0, plats: PLATFORMS.map(() => 'wait'), label: 'Waiting for upload', uploading: true, done: false });
    if (prefersReduced()) {
      setS(FINAL);
      return;
    }
    await sleep(400);
    if (!alive()) return;
    await animate(2000, (v) => setS((o) => ({ ...o, up: v })), alive);
    if (!alive()) return;
    setS((o) => ({ ...o, up: 1, uploading: false, label: 'Writing caption…' }));
    for (let i = 2; i <= POST_CAPTION.length + 1; i += 2) {
      setS((o) => ({ ...o, cap: i }));
      await sleep(26);
      if (!alive()) return;
    }
    setS((o) => ({ ...o, cap: POST_CAPTION.length, label: 'Scheduling…' }));
    for (let i = 0; i < PLATFORMS.length; i++) {
      setS((o) => ({ ...o, plats: o.plats.map((x, j) => (j === i ? 'busy' : x)) }));
      await sleep(420);
      if (!alive()) return;
      setS((o) => ({ ...o, plats: o.plats.map((x, j) => (j === i ? 'ok' : x)) }));
    }
    setS(FINAL);
  }, []);

  useEffect(() => {
    if (inView) run();
  }, [inView, run]);
  useEffect(() => () => { runId.current += 1; }, []);

  return (
    <article
      ref={ref}
      className={`demo post ${rv}${s.done ? ' done' : ''}${s.uploading ? ' up' : ''}`}
      style={{ '--d': `${delay}s`, '--bc': s.uploading ? '#3B82F6' : '#22C55E' }}
    >
      <div className="dtop">
        <svg className="glo cloud" viewBox="0 0 80 80" aria-hidden="true">
          <ellipse cx="40" cy="76" rx="24" ry="3.5" fill="rgba(11,27,51,.14)" />
          <path d={CLOUD} fill="currentColor" />
          <path d={CLOUD} fill="url(#dh-gloss)" />
          <g className="arr">
            <path d="M39 57V39M31 46l8-8 8 8" fill="none" stroke="#fff" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
          </g>
          <path className="ck" d="M29 46l7 7 13-13" fill="none" stroke="#fff" strokeWidth="5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
        <div>
          <h3>Post to Instagram and Threads at once</h3>
          <p className="sub">Upload once. AI writes the caption, Dhanode schedules it.</p>
        </div>
      </div>
      <div className="file">
        <span className="ft">MP4</span>
        <div className="fm">
          <div className="mrow"><b>diwali-offer.mp4</b><span>{Math.round(s.up * 100)}%</span></div>
          <div className="bar"><i style={{ '--p': s.up }} /></div>
          <small>{s.uploading ? '24 MB · uploading…' : '24 MB · uploaded'}</small>
        </div>
      </div>
      <p className="cap">
        <Icon name="spark" />
        <span>{POST_CAPTION.slice(0, s.cap)}</span>
      </p>
      <ul className="plats">
        {PLATFORMS.map((pl, i) => (
          <li key={pl.name} className={s.plats[i] === 'wait' ? undefined : s.plats[i]}>
            <i style={{ '--c': pl.c }} />
            {pl.name}
            <span className="ps">
              {s.plats[i] === 'ok' && <Icon name="check" />}
              <em style={{ fontStyle: 'normal' }}>{PLAT_TEXT[s.plats[i]]}</em>
            </span>
          </li>
        ))}
      </ul>
      <div className="dfoot">
        <span className={`pdone${s.done ? '' : ' wait'}`}>
          {s.done && <Icon name="check" />}
          <span>{s.label}</span>
        </span>
        <button type="button" className="replay" onClick={run}>
          <Icon name="replay" />
          Replay
        </button>
      </div>
    </article>
  );
}
