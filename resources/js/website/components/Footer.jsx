import { CONTACT, CONTACT_MAP_URL, FOOTER_ABOUT, FOOTER_COMPANY, FOOTER_LEGAL, FOOTER_PRODUCT, GRIEVANCE_OFFICER, SOCIAL } from '../data/content.js';
import logoOnDark from '../assets/logo-full-dark.webp';
import HomeLogo from './HomeLogo.jsx';
import Icon from './Icon.jsx';
import './Footer.css';

export default function Footer() {
  const year = new Date().getFullYear();
  return (
    <footer className="foot">
      <div className="wrap">
        <div className="fg">
          <div className="fbr">
            <HomeLogo className="flogo" src={logoOnDark} width={104} height={108} />
            <p className="fabout">{FOOTER_ABOUT}</p>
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
          <nav className="fcol" aria-labelledby="foot-product">
            <h2 id="foot-product">Product</h2>
            <ul>
              {FOOTER_PRODUCT.map((l) => (
                <li key={l.href}><a href={l.href}>{l.label}</a></li>
              ))}
            </ul>
          </nav>
          <nav className="fcol" aria-labelledby="foot-company">
            <h2 id="foot-company">Company</h2>
            <ul>
              {FOOTER_COMPANY.map((l) => (
                <li key={l.label}><a href={l.href}>{l.label}</a></li>
              ))}
            </ul>
          </nav>
          <nav className="fcol" aria-labelledby="foot-legal">
            <h2 id="foot-legal">Legal</h2>
            <ul>
              {FOOTER_LEGAL.map((l) => (
                <li key={l.label}><a href={l.href}>{l.label}</a></li>
              ))}
              {/* Opens the cookie choice again (public/assets/website/consent.js). */}
              <li><button type="button" className="fprefs" data-cookie-preferences>Cookie preferences</button></li>
            </ul>
          </nav>
          <div className="fcol fct">
            <h2>Get in touch</h2>
            <ul>
              <li><a href={CONTACT.phoneHref}><Icon name="phone" />{CONTACT.phone}</a></li>
              <li><a href={`mailto:${CONTACT.email}`}><Icon name="mail" />{CONTACT.email}</a></li>
              <li>
                <a href={CONTACT_MAP_URL} target="_blank" rel="noopener noreferrer">
                  <Icon name="pin" /><span>{CONTACT.address}</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
        <div className="fl">
          <p>© {year} {CONTACT.company}. All rights reserved.</p>
          <p>
            Grievance Officer: {GRIEVANCE_OFFICER.name}, {GRIEVANCE_OFFICER.title},{' '}
            <a href={`mailto:${GRIEVANCE_OFFICER.email}`}>{GRIEVANCE_OFFICER.email}</a>
          </p>
        </div>
      </div>
    </footer>
  );
}
