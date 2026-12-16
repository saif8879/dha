import { useEffect, useRef, useState } from 'react';
import { TOUR } from '../data/content.js';
import { useInView } from '../lib/hooks.js';
import inbox960 from '../assets/shots/inbox-960.webp';
import inbox1600 from '../assets/shots/inbox-1600.webp';
import pipeline960 from '../assets/shots/pipeline-960.webp';
import pipeline1600 from '../assets/shots/pipeline-1600.webp';
import leads960 from '../assets/shots/leads-960.webp';
import leads1600 from '../assets/shots/leads-1600.webp';
import reports960 from '../assets/shots/reports-960.webp';
import reports1600 from '../assets/shots/reports-1600.webp';
import Reveal from './Reveal.jsx';
import ChatDemo from './ChatDemo.jsx';
import Icon from './Icon.jsx';
import './Tour.css';

const SHOTS = {
  inbox: [inbox960, inbox1600],
  pipeline: [pipeline960, pipeline1600],
  leads: [leads960, leads1600],
  reports: [reports960, reports1600],
};

/** Product tour: pick a part of Dhanode on the left, see the real screen on the right. Links like /#tour-pipeline open that part. */
export default function Tour() {
  const [active, setActive] = useState(TOUR[0].id);
  const [ref, near] = useInView({ threshold: 0, rootMargin: '400px 0px', once: true });
  const tabsRef = useRef(null);
  const item = TOUR.find((t) => t.id === active);

  useEffect(() => {
    const fromHash = () => {
      const id = window.location.hash.match(/^#tour-(.+)$/)?.[1];
      if (id && TOUR.some((t) => t.id === id)) setActive(id);
    };
    fromHash();
    window.addEventListener('hashchange', fromHash);
    return () => window.removeEventListener('hashchange', fromHash);
  }, []);

  // On phones the tabs scroll sideways: keep the chosen one fully in view.
  useEffect(() => {
    const row = tabsRef.current;
    const tab = row?.querySelector('.tab.on');
    if (!row || !tab || row.scrollWidth <= row.clientWidth) return;
    const left = tab.offsetLeft - row.offsetLeft;
    if (left < row.scrollLeft || left + tab.offsetWidth > row.scrollLeft + row.clientWidth) {
      row.scrollTo({ left: left - 20, behavior: 'smooth' });
    }
  }, [active]);

  // Arrow keys move between the tabs, as screen-reader users expect.
  const onKey = (e) => {
    const keys = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
    if (!(e.key in keys) && e.key !== 'Home' && e.key !== 'End') return;
    e.preventDefault();
    const i = TOUR.findIndex((t) => t.id === active);
    const next = e.key === 'Home' ? 0 : e.key === 'End' ? TOUR.length - 1 : (i + keys[e.key] + TOUR.length) % TOUR.length;
    setActive(TOUR[next].id);
    tabsRef.current?.querySelector(`#tour-${TOUR[next].id}`)?.focus();
  };

  return (
    <section className="band tour" id="product" ref={ref}>
      <div className="wrap">
        <Reveal className="head center">
          <span className="tag">Product tour</span>
          <h2>Everything your team needs, <span className="s">in one place</span></h2>
          <p>Real Dhanode screens. Click through to see how a lead moves from the first message to a won deal.</p>
        </Reveal>

        <div className="tgrid">
          <div className="tabs" role="tablist" aria-label="Parts of Dhanode" aria-orientation="vertical" ref={tabsRef} onKeyDown={onKey}>
            {TOUR.map((t) => (
              <button
                key={t.id}
                type="button"
                role="tab"
                id={`tour-${t.id}`}
                className={`tab${t.id === active ? ' on' : ''}`}
                aria-selected={t.id === active}
                aria-controls="tour-panel"
                aria-labelledby={`tour-${t.id}-l`}
                tabIndex={t.id === active ? 0 : -1}
                onClick={() => setActive(t.id)}
              >
                <span className="tab-ic"><Icon name={t.icon} /></span>
                <span className="tab-tx">
                  <b id={`tour-${t.id}-l`}>{t.label}</b>
                  <span className="tab-more"><span><strong>{t.h}.</strong> {t.p}</span></span>
                </span>
              </button>
            ))}
          </div>

          <div className="tcopy" aria-live="polite">
            <h3>{item.h}</h3>
            <p>{item.p}</p>
          </div>

          <div className="tpanel" id="tour-panel" role="tabpanel" aria-labelledby={`tour-${active}-l`}>
            <div className={`tscreen${item.demo ? ' demo' : ''}`}>
              {TOUR.filter((t) => t.shot).map((t) => (
                <img
                  key={t.id}
                  className={t.id === active ? 'on' : undefined}
                  src={near ? SHOTS[t.shot][1] : undefined}
                  srcSet={near ? `${SHOTS[t.shot][0]} 960w, ${SHOTS[t.shot][1]} 1600w` : undefined}
                  sizes="(min-width: 1240px) 760px, (min-width: 980px) 62vw, calc(100vw - 40px)"
                  width="1600"
                  height="1000"
                  alt={t.alt}
                  aria-hidden={t.id !== active}
                  loading="lazy"
                  decoding="async"
                />
              ))}
              {item.demo === 'chat' && (
                <div className="tdemo">
                  <ChatDemo />
                </div>
              )}
            </div>
            {!item.demo && <p className="note">A real Dhanode screen, shown with sample data.</p>}
          </div>
        </div>
      </div>
    </section>
  );
}
