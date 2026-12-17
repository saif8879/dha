import { Fragment } from 'react';
import { SIGN_UP_URL } from '../data/content.js';
import shot960 from '../assets/shots/dashboard-960.webp';
import shot1600 from '../assets/shots/dashboard-1600.webp';
import shot2400 from '../assets/shots/dashboard-2400.webp';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import './Hero.css';

const HEADLINE = [
  ['Catch', 'every', 'lead.', 'Reply', 'in', '5', 'seconds.'],
  ['Never', 'lose', 'money', 'to', '*slow', '*follow-up.'],
];

/** The headline rises in word by word. Words marked "*" use the blue serif accent. */
function Headline() {
  let n = 0;
  return (
    <h1>
      {HEADLINE.map((line, li) => (
        <span className="hl" key={li}>
          {line.map((word, wi) => {
            const serif = word.startsWith('*');
            const i = n++;
            return (
              <Fragment key={wi}>
                <span className={serif ? 'w s' : 'w'}>
                  <i style={{ '--i': i }}>{serif ? word.slice(1) : word}</i>
                </span>
                {wi < line.length - 1 && ' '}
              </Fragment>
            );
          })}
        </span>
      ))}
    </h1>
  );
}

export default function Hero() {
  return (
    <section className="hero" id="top">
      <div className="hero-bg" aria-hidden="true" />
      <div className="wrap hin">
        <a className="pill fade" href="#how">
          <Icon name="spark" />
          WhatsApp CRM for India, UAE and global service teams
        </a>
        <Headline />
        <p className="lede fade" style={{ '--d': '.55s' }}>
          Dhanode catches every enquiry from WhatsApp, Instagram and Meta ads, replies with human-like AI in seconds, and alerts your sales team before the buyer goes cold.
        </p>
        <div className="ctas fade" style={{ '--d': '.65s' }}>
          <DemoButton className="btn pri lg">Book free demo<Icon name="arrow" /></DemoButton>
          <a className="btn sec lg" href={SIGN_UP_URL}>Start free trial</a>
        </div>
        <ul className="ticks fade" style={{ '--d': '.75s' }}>
          <li><Icon name="check" />Trained on your business before it goes live</li>
          <li><Icon name="check" />You control who sees what</li>
          <li><Icon name="check" />English, Hindi and Hinglish</li>
        </ul>
      </div>

      <div className="wrap hshot">
        <figure className="frame">
          <div className="fbar" aria-hidden="true"><span className="dots"><i /><i /><i /></span><span>CRM Dashboard</span></div>
          <img
            src={shot1600}
            srcSet={`${shot960} 960w, ${shot1600} 1600w, ${shot2400} 2400w`}
            sizes="(min-width: 1240px) 1160px, calc(100vw - 40px)"
            width="1600"
            height="1000"
            alt="The Dhanode CRM Dashboard: customers, pipeline leads, hot leads, won leads, the live inbox and conversion"
            fetchPriority="high"
            decoding="async"
          />
        </figure>
        <div className="float f1" aria-hidden="true">
          <span className="fi"><Icon name="bolt" /></span>
          <div><b>AI replied in 4s</b><small>WhatsApp · Priya Nair</small></div>
        </div>
        <div className="float f2" aria-hidden="true">
          <span className="fi ok"><Icon name="check" /></span>
          <div><b>Visit booked · Sat, 11 AM</b><small>Assigned to Rahul with the full chat</small></div>
        </div>
        <p className="note">A real Dhanode screen, shown with sample data.</p>
      </div>
    </section>
  );
}
