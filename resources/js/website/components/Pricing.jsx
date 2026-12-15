import { useReveal } from '../lib/hooks.js';
import { ADDONS, CREDIT_STEPS, PRICING_FAQS, PRICING_INCLUDES, PRICING_TICKS } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import PageHero from './PageHero.jsx';
import Reveal, { stagger } from './Reveal.jsx';
import Faq from './Faq.jsx';
import Cta from './Cta.jsx';
import Icon from './Icon.jsx';
import './Pricing.css';

const ADDON_ICONS = ['ucheck', 'building', 'layers'];

/** A soft light follows the pointer across a card. */
const spotlight = (e) => {
  const r = e.currentTarget.getBoundingClientRect();
  e.currentTarget.style.setProperty('--mx', `${e.clientX - r.left}px`);
  e.currentTarget.style.setProperty('--my', `${e.clientY - r.top}px`);
};

const money = (n) => n.toLocaleString('en-IN', { minimumFractionDigits: Number.isInteger(n) ? 0 : 2, maximumFractionDigits: 2 });

function Plan({ plan, i }) {
  const [ref, rv] = useReveal();
  return (
    <article ref={ref} className={`plan ${rv}${plan.featured ? ' rec' : ''}`} style={{ '--d': `${stagger(i)}s` }} onPointerMove={spotlight}>
      <div className="plan-top">
        <h3>{plan.name}</h3>
        {plan.featured && <span className="badge"><Icon name="spark" />Recommended</span>}
      </div>
      {plan.description && <p className="pd">{plan.description}</p>}
      <div className="amt">
        <span>{plan.symbol}</span>
        <b>{money(plan.amount)}</b>
        <small>/ {plan.interval}</small>
      </div>
      <DemoButton className={`btn ${plan.featured ? 'pri' : 'sec'}`}>
        Book free demo<Icon name="arrow" />
      </DemoButton>
      <div className="pf-h">What you get</div>
      <ul className="pf">
        {plan.features.map((f) => (
          <li key={f}><Icon name="check" />{f}</li>
        ))}
        <li><Icon name="check" />Top up credits anytime</li>
      </ul>
    </article>
  );
}

function Plans({ plans }) {
  return (
    <section className="pp-plans" aria-label="Plans">
      <div className="wrap">
        {plans.length ? (
          <div className={`plans n${Math.min(plans.length, 4)}`}>
            {plans.map((p, i) => (
              <Plan key={p.code} plan={p} i={i} />
            ))}
          </div>
        ) : (
          <Reveal className="pp-empty">
            <Icon name="spark" />
            <h3>New plans are on the way</h3>
            <p>Book a free demo and we will share the current prices for your business.</p>
            <DemoButton className="btn pri">Book free demo<Icon name="arrow" /></DemoButton>
          </Reveal>
        )}
        <Reveal className="addons">
          <div className="ad-h">
            <b>Add as you grow</b>
            <span>Monthly add-ons for any plan</span>
          </div>
          <ul>
            {ADDONS.map((a, i) => (
              <li key={a.name}>
                <span className="ti"><Icon name={ADDON_ICONS[i % ADDON_ICONS.length]} /></span>
                <span className="ad-n">{a.name}</span>
                <span className="ad-p"><strong>{a.price}</strong>/month</span>
              </li>
            ))}
          </ul>
        </Reveal>
      </div>
    </section>
  );
}

function Includes() {
  return (
    <section className="band pp-inc">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">Built in</span>
          <h2>Everything you need to <span className="s">close the lead</span></h2>
          <p>Dhanode is one product, not a bundle of tools. Plan limits are listed on each plan above.</p>
        </Reveal>
        <ul className="inc">
          {PRICING_INCLUDES.map((f, i) => (
            <Reveal as="li" key={f.h} delay={stagger(i)} onPointerMove={spotlight}>
              <span className="ti"><Icon name={f.icon} /></span>
              <h3>{f.h}</h3>
              <p>{f.p}</p>
            </Reveal>
          ))}
        </ul>
      </div>
    </section>
  );
}

function Credits() {
  return (
    <section className="band pp-cr">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">Credits</span>
          <h2>How credits <span className="s">work</span></h2>
          <p>You see the price and the included credits before you pay, and you decide when to top up.</p>
        </Reveal>
        <ol className="cr">
          {CREDIT_STEPS.map((s, i) => (
            <Reveal as="li" key={s.n} delay={i * 0.12}>
              <span className="cr-n">{s.n}</span>
              <h3>{s.h}</h3>
              <p>{s.p}</p>
            </Reveal>
          ))}
        </ol>
      </div>
    </section>
  );
}

/** The /pricing page. `plans` is the live price list from Super Admin > Plans. */
export default function Pricing({ plans }) {
  return (
    <>
      <PageHero
        tag="Pricing"
        title={<>Simple plans. <span className="s">Credits included.</span></>}
        lede="Pick the plan that fits your team today. Every plan covers normal use, and heavy use like bulk campaigns or AI images uses credits you can top up anytime."
        ticks={PRICING_TICKS}
      />
      <Plans plans={plans} />
      <Includes />
      <Credits />
      <Faq items={PRICING_FAQS} id="pricing-faq" title={<>Pricing, <span className="s">explained</span></>} lede={<>Have another question? <a href="/contact?topic=sales">Talk to our team</a>.</>} />
      <Cta />
    </>
  );
}
