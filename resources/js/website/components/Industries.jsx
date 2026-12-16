import { useEffect, useRef, useState } from 'react';
import { prefersReduced } from '../lib/utils.js';
import { INDUSTRIES } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import Icon from './Icon.jsx';
import './Industries.css';

export default function Industries() {
  const railRef = useRef(null);
  const [edge, setEdge] = useState({ start: true, end: false });

  const update = () => {
    const r = railRef.current;
    if (!r) return;
    setEdge({ start: r.scrollLeft < 8, end: r.scrollLeft + r.clientWidth >= r.scrollWidth - 8 });
  };

  useEffect(() => {
    update();
    window.addEventListener('resize', update);
    return () => window.removeEventListener('resize', update);
  }, []);

  const step = (dir) => {
    const r = railRef.current;
    const card = r.querySelector('.card');
    r.scrollBy({ left: dir * (card.getBoundingClientRect().width + 16), behavior: prefersReduced() ? 'auto' : 'smooth' });
  };

  const onKey = (e) => {
    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
      e.preventDefault();
      step(e.key === 'ArrowRight' ? 1 : -1);
    }
  };

  return (
    <section className="band ind" id="industries">
      <div className="wrap hrow">
        <Reveal className="head">
          <span className="tag">Industries</span>
          <h2>Made for businesses that <span className="s">run on enquiries</span></h2>
          <p>Ready setups for your industry, so your AI already knows what your customers ask.</p>
        </Reveal>
        <div className="rnav">
          <button className="rb" type="button" aria-label="Previous industries" disabled={edge.start} onClick={() => step(-1)}><Icon name="chevl" /></button>
          <button className="rb" type="button" aria-label="Next industries" disabled={edge.end} onClick={() => step(1)}><Icon name="chevr" /></button>
        </div>
      </div>
      <div className="rail" ref={railRef} tabIndex={0} aria-label="Industries" onScroll={update} onKeyDown={onKey}>
        {INDUSTRIES.map((x, i) => (
          <Reveal as="article" className="card" id={`industry-${x.id}`} key={x.name} delay={stagger(i)}>
            <div className="ill" style={{ '--bgc': x.bg, '--fg': x.fg }}>
              <Icon name={x.icon} />
              <span className="msg">{x.msg}</span>
            </div>
            <div className="cb2"><h3>{x.name}</h3><p>{x.p}</p></div>
          </Reveal>
        ))}
      </div>
    </section>
  );
}
