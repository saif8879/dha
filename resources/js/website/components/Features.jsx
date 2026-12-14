import { useMemo } from 'react';
import { useCycle, useInView, useReveal } from '../lib/hooks.js';
import { mergeRefs } from '../lib/utils.js';
import { LANG_BUBBLES, REPORT_ROWS, SMALL_FEATURES, STAGES } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import Icon from './Icon.jsx';
import './Features.css';

const canHover = typeof window !== 'undefined' && window.matchMedia('(hover: hover)').matches;

/* Cursor spotlight on hover (desktop only) */
const spotlight = (e) => {
  if (!canHover) return;
  const t = e.currentTarget;
  const r = t.getBoundingClientRect();
  t.style.setProperty('--x', `${e.clientX - r.left}px`);
  t.style.setProperty('--y', `${e.clientY - r.top}px`);
};

/** A feature card. `children(active)` lets a card animate only while it is on screen. */
function Tile({ wide, delay = 0, className = '', children }) {
  const [rvRef, rv] = useReveal();
  const [ioRef, active] = useInView({ threshold: 0.3 });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  return (
    <article
      ref={ref}
      className={`tile ${rv}${wide ? ' w2' : ''}${active ? ' run' : ''} ${className}`}
      style={{ '--d': `${delay}s` }}
      onPointerMove={spotlight}
    >
      {typeof children === 'function' ? children(active) : children}
    </article>
  );
}

function Langs({ active }) {
  const i = useCycle(LANG_BUBBLES.length, 2400, active);
  return (
    <div className="langs" aria-hidden="true">
      {LANG_BUBBLES.map((b, n) => (
        <p key={b.t} className={`c${n === i ? ' on' : ''}`} lang={b.lang} dir={b.dir}>
          {b.t}{b.soon && <em>soon</em>}
        </p>
      ))}
    </div>
  );
}

function Stages({ active }) {
  const i = useCycle(STAGES.length, 1000, active);
  return (
    <div className="stages" aria-hidden="true">
      {STAGES.map((s, n) => (
        <span key={s} className={[s === 'Won' && 'won', n === i && 'on'].filter(Boolean).join(' ') || undefined}>{s}</span>
      ))}
      <span className="x">Lost</span>
    </div>
  );
}

const WAVE = [0.4, 0.7, 1, 0.6, 0.85, 0.5, 0.95, 0.65, 0.8, 0.45, 0.9, 0.55, 0.75, 1, 0.6, 0.4, 0.8, 0.5, 0.9, 0.35];

export default function Features({ ready }) {
  return (
    <section className="band" id="features">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">Features</span>
          <h2>One platform <span className="s">instead of five tools</span></h2>
          <p>CRM, AI chat, campaigns, social posting and reports, built to work together so nothing falls between apps.</p>
        </Reveal>
        <div className="bento">
          <Tile wide>
            {(active) => (
              <>
                <span className="ti"><Icon name="bot" /></span>
                <h3>AI chatbot that sounds human</h3>
                <p>Answers FAQs, qualifies buyers, books appointments and hands over to your team, 24/7 on WhatsApp, Instagram DM and Messenger.</p>
                <Langs active={active} />
                <small className="ln">English, Hindi and Hinglish today. Arabic and Urdu coming next.</small>
              </>
            )}
          </Tile>
          <Tile wide delay={0.09}>
            {(active) => (
              <>
                <span className="ti"><Icon name="kanban" /></span>
                <h3>CRM and sales pipeline</h3>
                <p>Every lead with its source, tags, owner and stage, so nothing sits in a spreadsheet again.</p>
                <Stages active={active} />
              </>
            )}
          </Tile>
          {SMALL_FEATURES.map((f, i) => (
            <Tile key={f.h} delay={stagger(i)}>
              <span className="ti"><Icon name={f.icon} /></span>
              <h3>{f.needs && !ready[f.needs] ? f.without : f.h}</h3>
              <p>{f.p}</p>
            </Tile>
          ))}
          <Tile wide>
            <span className="ti"><Icon name="chart" /></span>
            <h3>Reports that show revenue</h3>
            <p>See which campaign brought money, how fast your team replies and who is closing.</p>
            <div className="rep">
              {REPORT_ROWS.map((r, i) => (
                <div className="pr" key={r.name}>
                  <span>{r.name}</span>
                  <div className="pb"><i style={{ '--w': `${r.w}%`, '--i': i }} /></div>
                  <b>{r.v}</b>
                </div>
              ))}
              <small className="ln">Sample data</small>
            </div>
          </Tile>
          <Tile wide delay={0.09}>
            <span className="ti"><Icon name="layers" /></span>
            <h3>Team, branches and businesses</h3>
            <p>Add team members, branches and even separate businesses as you grow, all under one login.</p>
            <div className="avs" aria-hidden="true">
              {[['RS', '#0B6CFF'], ['NJ', '#7C3AED'], ['AM', '#DB2777'], ['KP', '#0891B2'], ['+6', '#334155']].map(([t, c]) => (
                <span key={t} className="av" style={{ background: c }}>{t}</span>
              ))}
            </div>
          </Tile>
          <Tile wide>
            {!ready.voice && <span className="soon">Coming soon</span>}
            <span className="ti"><Icon name="phone" /></span>
            <h3>AI voice calling</h3>
            <p>Instant calls to new leads, reconnecting missed leads and confirming appointments, in a natural voice.</p>
            <div className="wave" aria-hidden="true">
              {WAVE.map((s, k) => (
                <i key={k} className="lp" style={{ '--s': s, '--k': k }} />
              ))}
            </div>
          </Tile>
        </div>
      </div>
    </section>
  );
}
