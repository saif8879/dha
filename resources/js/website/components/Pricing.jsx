import { useReveal } from '../lib/hooks.js';
import { ADDONS } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import Reveal, { stagger } from './Reveal.jsx';
import CountUp from './CountUp.jsx';
import Icon from './Icon.jsx';
import './Pricing.css';

function Plan({ plan, i }) {
  const [ref, rv, inView] = useReveal();
  return (
    <article ref={ref} className={`plan ${rv}${plan.featured ? ' rec' : ''}`} style={{ '--d': `${stagger(i)}s` }}>
      {plan.featured && <span className="badge">Recommended</span>}
      <h3>{plan.name}</h3>
      <p className="pd">{plan.description}</p>
      <div className="amt">
        <span>{plan.symbol}</span>
        <b><CountUp to={plan.amount} dec={Number.isInteger(plan.amount) ? 0 : 2} start={inView} /></b>
        <small>/ {plan.interval}</small>
      </div>
      <ul className="pf">
        {plan.features.map((f) => (
          <li key={f}><Icon name="check" />{f}</li>
        ))}
        <li><Icon name="check" />Top up credits anytime</li>
      </ul>
      <DemoButton className={`btn ${plan.featured ? 'pri' : 'sec'}`}>
        Book free demo{plan.featured && <Icon name="arrow" />}
      </DemoButton>
    </article>
  );
}

export default function Pricing({ plans }) {
  return (
    <section className="band" id="pricing">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">Pricing</span>
          <h2>Simple plans. <span className="s">Credits included.</span></h2>
          <p>Every plan covers normal use. Heavy use, like bulk campaigns or AI images, uses credits you can top up anytime.</p>
        </Reveal>
        <div className="plans">
          {plans.map((p, i) => (
            <Plan key={p.code} plan={p} i={i} />
          ))}
        </div>
        <Reveal className="addons">
          <b>Add as you grow</b>
          {ADDONS.map((a) => (
            <span key={a.name}>{a.name} <strong>{a.price}</strong>/month</span>
          ))}
        </Reveal>
      </div>
    </section>
  );
}
