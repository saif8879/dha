import { PRICING_TICKS } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import Reveal from './Reveal.jsx';
import Icon from './Icon.jsx';
import './PlansBand.css';

/** A short pointer to the packages page. Prices stay on /pricing, so they are listed in one place only. */
export default function PlansBand() {
  return (
    <section className="plans-band" aria-labelledby="plans-band-title">
      <div className="wrap">
        <Reveal className="pb-card">
          <div className="pb-copy">
            <span className="tag">Packages</span>
            <h2 id="plans-band-title">Monthly packages that <span className="s">grow with you</span></h2>
            <ul className="pb-ticks">
              {PRICING_TICKS.map((t) => (
                <li key={t}><Icon name="check" />{t}</li>
              ))}
            </ul>
          </div>
          <div className="pb-acts">
            <a className="btn pri" href="/pricing">See packages and prices<Icon name="arrow" /></a>
            <DemoButton className="btn sec">Book free demo</DemoButton>
          </div>
        </Reveal>
      </div>
    </section>
  );
}
