import { CONTACT_MAP_URL, FOOTER_ABOUT, FOOTER_COLUMNS, SOCIAL, TRIAL_URL } from '../data/content.js';
import { useContact } from '../lib/site.js';
import { returnToTop } from '../lib/utils.js';
import logoOnDark from '../assets/logo-full-dark.webp';
import { DemoButton } from './DemoContext.jsx';
import HomeLogo from './HomeLogo.jsx';
import Icon from './Icon.jsx';
import './Footer.css';

/* One footer link: a page link, the demo form, or the cookie choice. */
function FooterLink({ link }) {
  if (link.demo) return <DemoButton className="flink">{link.label}</DemoButton>;
  // Opens the cookie choice again (public/assets/website/consent.js).
  if (link.prefs) return <button type="button" className="flink" data-cookie-preferences>{link.label}</button>;
  return <a className="flink" href={link.href}>{link.label}</a>;
}

export default function Footer() {
  const year = new Date().getFullYear();
  const contact = useContact();
  return (
    <footer className="foot">
      <div className="foot-bg" aria-hidden="true" />
      <div className="wrap">
        <div className="fg">
          <div className="fbr">
            <HomeLogo className="flogo" src={logoOnDark} width={104} height={108} />
            <p className="fabout">{FOOTER_ABOUT}</p>
            <div className="fcta">
              <DemoButton className="btn wht sm">Book free demo<Icon name="arrow" /></DemoButton>
              <a className="btn ghb sm" href={TRIAL_URL}>Start free trial</a>
            </div>
            {SOCIAL.length > 0 && (
              <ul className="fsoc" aria-label="Dhanode on social media">
                {SOCIAL.map((s) => (
                  <li key={s.href}>
                    <a href={s.href} target="_blank" rel="noopener noreferrer" aria-label={s.label}>
                      <Icon name={s.icon} />
                    </a>
                  </li>
                ))}
              </ul>
            )}
          </div>
          <div className="fcols">
            {FOOTER_COLUMNS.map((col) => (
              <nav className="fcol" key={col.id} aria-labelledby={`foot-${col.id}`}>
                <h2 id={`foot-${col.id}`}>{col.title}</h2>
                <ul>
                  {col.links.map((l) => (
                    <li key={l.label}><FooterLink link={l} /></li>
                  ))}
                </ul>
              </nav>
            ))}
          </div>
        </div>

        <ul className="freach" aria-label="Contact Dhanode">
          <li>
            <a href={contact.phoneHref}>
              <span className="fic"><Icon name="phone" /></span>
              <span><small>Call us</small>{contact.phone}</span>
            </a>
          </li>
          <li>
            <a href={`mailto:${contact.email}`}>
              <span className="fic"><Icon name="mail" /></span>
              <span><small>Email us</small>{contact.email}</span>
            </a>
          </li>
          <li>
            <a href={CONTACT_MAP_URL} target="_blank" rel="noopener noreferrer">
              <span className="fic"><Icon name="pin" /></span>
              <span><small>Visit us</small>{contact.address}</span>
            </a>
          </li>
        </ul>

        <div className="fl">
          <p>© {year} {contact.company}. All rights reserved.</p>
          <button type="button" className="ftop" onClick={returnToTop}>
            Back to top<Icon name="up" />
          </button>
        </div>
      </div>
      <p className="fword" aria-hidden="true">Dhanode</p>
    </footer>
  );
}
