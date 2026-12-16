import { useState } from 'react';
import { useReveal } from '../lib/hooks.js';
import { PRICING_FAQS, PRICING_INCLUDES, PRICING_TICKS } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import PageHero from './PageHero.jsx';
import Reveal, { stagger } from './Reveal.jsx';
import Faq from './Faq.jsx';
import Cta from './Cta.jsx';
import Icon from './Icon.jsx';
import './Pricing.css';

const SIGN_UP = '/admin/registration-onboarding/registration-start';
const QUOTE = '/contact?topic=quote';
const ADDON_ICONS = { users: 'ucheck', whatsapp_numbers: 'phone', branches: 'building' };

/** A soft light follows the pointer across a card. */
const spotlight = (e) => {
  const r = e.currentTarget.getBoundingClientRect();
  e.currentTarget.style.setProperty('--mx', `${e.clientX - r.left}px`);
  e.currentTarget.style.setProperty('--my', `${e.clientY - r.top}px`);
};

/** "₹2,499" -> ["₹", "2,499"], so the symbol can be styled apart from the number. */
const split = (price) => [price.slice(0, 1), price.slice(1)];

function CurrencySwitch({ currency, onChange }) {
  return (
    <div className="pp-cur" role="radiogroup" aria-label="Currency">
      {[['INR', '₹ INR'], ['USD', '$ USD']].map(([code, label]) => (
        <button key={code} type="button" role="radio" aria-checked={currency === code} className={currency === code ? 'on' : ''} onClick={() => onChange(code)}>
          {label}
        </button>
      ))}
    </div>
  );
}

function Package({ p, currency, i }) {
  const [ref, rv] = useReveal();
  const [symbol, amount] = p.price ? split(p.price[currency]) : ['', ''];
  return (
    <article ref={ref} className={`plan ${rv}${p.featured ? ' rec' : ''}`} style={{ '--d': `${stagger(i)}s` }} onPointerMove={spotlight}>
      <div className="plan-top">
        <span className="pk-mo">Monthly</span>
        {p.featured && <span className="badge"><Icon name="spark" />Most chosen</span>}
      </div>
      <img className="pk-img" src={p.image} alt="" width="560" height="380" loading="lazy" decoding="async" />
      <div>
        <h3>{p.name} <span className="pk-hi" lang="hi">{p.name_hi}</span></h3>
        <p className="pd">“{p.tagline}”</p>
      </div>
      {p.custom_quote ? (
        <div className="amt quote"><b>Custom quote</b><small>Price and limits as agreed</small></div>
      ) : (
        <div className="amt"><span>{symbol}</span><b>{amount}</b><small>/ month</small></div>
      )}
      {p.limits ? (
        <p className="pk-key"><strong>{p.limits.users} users</strong> · <strong>{p.credits} AI credits</strong> a month</p>
      ) : (
        <p className="pk-key">Credits, users and numbers <strong>as agreed</strong></p>
      )}
      {p.custom_quote ? (
        <a className={`btn ${p.featured ? 'pri' : 'sec'}`} href={QUOTE}>Request a quote<Icon name="arrow" /></a>
      ) : (
        <a className={`btn ${p.featured ? 'pri' : 'sec'}`} href={SIGN_UP}>Start {p.name}<Icon name="arrow" /></a>
      )}
      <div className="pf-h">What you get</div>
      <ul className="pf">
        {p.limits ? (
          <>
            <li><Icon name="check" />{p.limits.whatsapp_numbers} WhatsApp {p.limits.whatsapp_numbers === '1' ? 'number' : 'numbers'}</li>
            <li><Icon name="check" />{p.limits.businesses} {p.limits.businesses === '1' ? 'business' : 'businesses'}, {p.limits.branches} {p.limits.branches === '1' ? 'branch' : 'branches'}</li>
            <li><Icon name="check" />{p.limits.customer_records} customer records</li>
          </>
        ) : (
          <li><Icon name="check" />Businesses, branches and records as agreed</li>
        )}
        <li><Icon name="check" />Team access: {p.team_access}</li>
        <li><Icon name="check" />Support: {p.support}</li>
      </ul>
    </article>
  );
}

function Packages({ bundle, currency, setCurrency }) {
  return (
    <section className="pp-plans" aria-label="Packages">
      <div className="wrap">
        <div className="pp-bar">
          <p><strong>One subscription per account.</strong> AI replies and images share the monthly credits. The owner counts as one user.</p>
          <CurrencySwitch currency={currency} onChange={setCurrency} />
        </div>
        <div className="plans n4">
          {bundle.packages.map((p, i) => <Package key={p.code} p={p} currency={currency} i={i} />)}
        </div>
        <p className="pp-fine">
          Prices are before taxes and Meta delivery. USD prices use ₹92 per $1 plus 10%, rounded up to whole dollars. Limits apply to the whole account, including all businesses and branches.
        </p>
        <Reveal className="addons">
          <div className="ad-h">
            <b>Add as you grow</b>
            <span>Pay only for what is above your package, per month</span>
          </div>
          <ul>
            {bundle.add_ons.map((a) => (
              <li key={a.code}>
                <span className="ti"><Icon name={ADDON_ICONS[a.code] || 'layers'} /></span>
                <span className="ad-n">{a.name}</span>
                <span className="ad-p"><strong>{a.price[currency]}</strong>/month</span>
              </li>
            ))}
          </ul>
        </Reveal>
        <p className="pp-fine">
          Example: Grow with 12 users, 4 WhatsApp numbers and 4 branches adds {currency === 'USD' ? '$6 + $5 + $6 = $17, so $47' : '₹398 + ₹399 + ₹499 = ₹1,296, so ₹3,795'} a month.
          Above the business or customer-record limit, we review the account with you. No extra fee is set for these.
        </p>
      </div>
    </section>
  );
}

function Wallet({ bundle, currency }) {
  return (
    <section className="band pp-cr">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">AI wallet</span>
          <h2>₹1 = 1 credit. <span className="s">$1 = 80 credits.</span></h2>
          <p>Your package's credits are used first each month. Top-ups you buy carry forward and never expire. Usage is tracked to two decimals.</p>
        </Reveal>
        <ol className="cr pp-rates">
          {bundle.rates.map((r, i) => (
            <Reveal as="li" key={r.code} delay={i * 0.12}>
              <span className="cr-n">{r.credits}</span>
              <h3>{r.name}</h3>
              <p>{r.code === 'manual_reply' ? 'Free, always.' : `${r.credits === '0.25' ? 'credit' : 'credits'} · ${r.price[currency]}`}{r.code === 'ai_reply' ? ' · 4 replies = 1 credit' : ''}</p>
            </Reveal>
          ))}
        </ol>
        <Reveal className="pp-trial">
          <Icon name="spark" />
          <div>
            <b>Free {bundle.trial.days}-day trial</b>
            <span>{bundle.trial.credits} credits once, enough for {bundle.trial.replies} standard AI replies. Self-setup {bundle.trial.setup[currency]}. Meta charges may apply.</span>
          </div>
          <a className="btn pri" href={SIGN_UP}>Start free trial<Icon name="arrow" /></a>
        </Reveal>
      </div>
    </section>
  );
}

function Includes({ bundle }) {
  return (
    <section className="band pp-inc">
      <div className="wrap">
        <Reveal className="head">
          <span className="tag">In every package</span>
          <h2>Everything you need to <span className="s">close the lead</span></h2>
          <p>{bundle.included.join(', ')}.</p>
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

/** The /pricing page: the Monthly Bundle in INR or USD. */
export default function Pricing({ bundle }) {
  const [currency, setCurrency] = useState('INR');
  return (
    <>
      <PageHero
        tag="Monthly Bundle"
        title={<>Launch, Grow, Scale. <span className="s">AI credits included.</span></>}
        lede="One package for your whole business: CRM, WhatsApp lead capture, follow-ups and AI replies. Start small and add users, numbers or branches when you need them."
        ticks={PRICING_TICKS}
      />
      <Packages bundle={bundle} currency={currency} setCurrency={setCurrency} />
      <Wallet bundle={bundle} currency={currency} />
      <Includes bundle={bundle} />
      <Faq items={PRICING_FAQS} id="pricing-faq" title={<>Pricing, <span className="s">explained</span></>} lede={<>Have another question? <a href="/contact?topic=sales">Talk to our team</a>, or <DemoButton className="pp-link">book a free demo</DemoButton>.</>} />
      <Cta />
    </>
  );
}
