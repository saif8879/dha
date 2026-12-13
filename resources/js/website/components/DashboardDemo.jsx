import { useMemo } from 'react';
import { useInView, useReveal } from '../lib/hooks.js';
import { mergeRefs } from '../lib/utils.js';
import { KPIS, LEADS_PER_DAY, PIPELINE } from '../data/content.js';
import CountUp from './CountUp.jsx';

/* Numbers count up, bars grow. All SAMPLE data. */
export default function DashboardDemo({ delay }) {
  const [rvRef, rv] = useReveal();
  const [ioRef, inView] = useInView({ threshold: 0.3, once: true });
  const ref = useMemo(() => mergeRefs(rvRef, ioRef), [rvRef, ioRef]);
  const max = Math.max(...LEADS_PER_DAY);

  return (
    <article ref={ref} className={`demo dash ${rv}${inView ? ' on' : ''}`} style={{ '--d': `${delay}s` }}>
      <div className="dh">
        <h3>Your control room</h3>
        <span className="smp">Sample data</span>
      </div>
      <div className="kpis">
        {KPIS.map((k) => (
          <div key={k.label}>
            <small>{k.label}</small>
            <b>{k.prefix}<CountUp to={k.to} dec={k.dec || 0} start={inView} />{k.suffix}</b>
          </div>
        ))}
      </div>
      <div className="chart">
        <div className="mrow"><b>Leads per day</b><small>Last 14 days</small></div>
        <div className="bars" aria-hidden="true">
          {LEADS_PER_DAY.map((v, i) => (
            <span key={i} style={{ '--h': `${(v / max) * 98}%`, '--i': i }} />
          ))}
        </div>
      </div>
      <div className="pipe">
        {PIPELINE.map((r, i) => (
          <div className="pr" key={r.stage}>
            <span>{r.stage}</span>
            <div className="pb"><i style={{ '--w': `${r.w}%`, '--i': i }} /></div>
            <b>{r.n}</b>
          </div>
        ))}
      </div>
    </article>
  );
}
