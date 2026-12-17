import { Fragment } from 'react';
import { useInView } from '../lib/hooks.js';
import { useContact } from '../lib/site.js';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import './Cta.css';

/* The closing call to action: a blue card that sits half on the page and half on the footer. "Click. Connect. Continue." lights up one word at a time. */
export default function Cta() {
  const contact = useContact();
  const [ref, inView] = useInView({ threshold: 0.3, once: true });
  return (
    <section className={`cta${inView ? ' on' : ''}`} id="contact" ref={ref}>
      <div className="wrap">
        <div className="cta-card">
        <h2 className="cw">
          {['Click.', 'Connect.', 'Continue.'].map((w, i) => (
            <Fragment key={w}>
              <span style={{ '--i': i }}>{w}</span>
              {i < 2 && ' '}
            </Fragment>
          ))}
        </h2>
        <p>Book a free demo. We&apos;ll show you Dhanode working on leads like yours.</p>
        <div className="ctas">
          <DemoButton className="btn wht lg">Book free demo<Icon name="arrow" /></DemoButton>
          <a className="btn ghb lg" href={contact.phoneHref}><Icon name="phone" />{contact.phone}</a>
        </div>
        </div>
      </div>
    </section>
  );
}
