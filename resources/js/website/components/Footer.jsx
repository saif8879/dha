import { CONTACT, FOOTER_COMPANY, FOOTER_LEGAL, NAV_LINKS } from '../data/content.js';
import logo from '../assets/logo.webp';
import wordmark from '../assets/logo-wordmark.webp';
import './Footer.css';

export default function Footer() {
  const year = new Date().getFullYear();
  return (
    <footer className="foot">
      <div className="wrap">
        <div className="fg">
          <div className="fbr">
            <a className="brand" href="#top">
              <span className="lt"><img src={logo} alt="" width="28" height="28" /></span>
              <img className="word" src={wordmark} alt="Dhanode" width="115" height="22" />
            </a>
            <p>Click. Connect. Continue.</p>
            <p>{CONTACT.company}<br />{CONTACT.address}</p>
          </div>
          <nav aria-label="Product">
            <b>Product</b>
            {NAV_LINKS.filter((l) => l.href !== '#faq').map((l) => (
              <a key={l.href} href={l.href}>{l.label}</a>
            ))}
          </nav>
          <nav aria-label="Company">
            <b>Company</b>
            {FOOTER_COMPANY.map((l) => (
              <a key={l.label} href={l.href}>{l.label}</a>
            ))}
          </nav>
          <nav aria-label="Contact">
            <b>Contact</b>
            <a href={CONTACT.phoneHref}>{CONTACT.phone}</a>
            <a href={`mailto:${CONTACT.email}`}>{CONTACT.email}</a>
          </nav>
        </div>
        <div className="fl">
          <span>© {year} {CONTACT.company}</span>
          <span>
            {FOOTER_LEGAL.map((l) => (
              <a key={l.label} href={l.href}>{l.label}</a>
            ))}
          </span>
        </div>
      </div>
    </footer>
  );
}
