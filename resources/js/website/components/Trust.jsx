import { useMemo } from 'react';
import { useInView, useReveal } from '../lib/hooks.js';
import { mergeRefs } from '../lib/utils.js';
import { TRUST } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import Icon, { SHIELD_PATH } from './Icon.jsx';
import './Trust.css';

function ShieldVisual() {
  const [rvRef, rv] = useReveal();
  const [ioRef, inView] = useInView({ threshold: 0.3 });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  return (
    <div ref={ref} className={`tvis ${rv} rv-sc${inView ? ' run' : ''}`} aria-hidden="true">
      <div className="orb o2" />
      <div className="orb o1 lp">
        <span className="chp lp"><Icon name="ucheck" />Team roles</span>
        <span className="chp lp"><Icon name="mobile" />OTP login</span>
        <span className="chp lp"><Icon name="log" />Activity log</span>
      </div>
      <svg className="shd" viewBox="0 0 80 80">
        <ellipse cx="40" cy="77" rx="18" ry="3" fill="rgba(0,0,0,.35)" />
        <path d={SHIELD_PATH} fill="currentColor" />
        <path d={SHIELD_PATH} fill="url(#dh-gloss)" />
        <rect x="31" y="35" width="18" height="14" rx="3.5" fill="#fff" />
        <path d="M35 35v-4a5 5 0 0 1 10 0v4" fill="none" stroke="#fff" strokeWidth="3.4" />
      </svg>
    </div>
  );
}

export default function Trust() {
  return (
    <section className="band trust" id="trust">
      <div className="wrap tin">
        <ShieldVisual />
        <div>
          <Reveal className="head">
            <span className="tag">Privacy &amp; security</span>
            <h2>Your customers&apos; chats <span className="s">stay yours</span></h2>
            <p>Your leads are your business. You decide who on your team can see them.</p>
          </Reveal>
          <ul className="tlist">
            {TRUST.map((t, i) => (
              <Reveal as="li" key={t.h} delay={stagger(i)}>
                <span className="ti"><Icon name={t.icon} /></span>
                <div><b>{t.h}</b><p>{t.p}</p></div>
              </Reveal>
            ))}
          </ul>
        </div>
      </div>
    </section>
  );
}
