import { useCallback, useEffect, useRef, useState } from 'react';
import { useScrollFrame } from '../lib/hooks.js';
import { LOGIN_URL, MENU } from '../data/content.js';
import { useContact, useDashboard, useProducts } from '../lib/site.js';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import HomeLogo, { BrandLockup } from './HomeLogo.jsx';
import ProductSwitcher from './ProductSwitcher.jsx';
import './Nav.css';

/**
 * The top bar sits over the hero and becomes a floating glass bar as the reader scrolls.
 * Below 1080px the links move into a full-screen menu.
 */
export default function Nav({ page }) {
  const [scrolled, setScrolled] = useState(false);
  const [drawer, setDrawer] = useState(false); // phone menu
  const progRef = useRef(null);
  const headRef = useRef(null);
  const contact = useContact();
  // A signed-in visitor goes back to their workspace instead of seeing "Log in".
  const dashboard = useDashboard();
  const products = useProducts();
  const account = dashboard ? { href: dashboard, label: 'Go to dashboard' } : { href: LOGIN_URL, label: 'Log in' };

  useScrollFrame(() => {
    const y = window.scrollY;
    const h = document.documentElement.scrollHeight - window.innerHeight;
    if (progRef.current) progRef.current.style.transform = `scaleX(${h > 0 ? Math.min(y / h, 1) : 0})`;
    setScrolled(y > 8);
  });

  const close = useCallback(() => setDrawer(false), []);
  const brand = <HomeLogo className="brand" width={116} height={121} onClick={close} />;

  // Escape closes the phone menu and puts the keyboard back on the menu button. A tap outside closes it too.
  useEffect(() => {
    if (!drawer) return undefined;
    const onKey = (e) => {
      if (e.key !== 'Escape') return;
      close();
      document.getElementById('burger')?.focus();
    };
    const onDown = (e) => {
      if (headRef.current && !headRef.current.contains(e.target) && !e.target.closest?.('.mnav')) close();
    };
    document.addEventListener('keydown', onKey);
    document.addEventListener('pointerdown', onDown);
    return () => {
      document.removeEventListener('keydown', onKey);
      document.removeEventListener('pointerdown', onDown);
    };
  }, [drawer, close]);

  // The page behind the phone menu does not scroll.
  useEffect(() => {
    document.documentElement.classList.toggle('nav-lock', drawer);
    return () => document.documentElement.classList.remove('nav-lock');
  }, [drawer]);

  // A wide screen has no phone menu.
  useEffect(() => {
    const m = window.matchMedia('(min-width: 1080px)');
    const f = () => m.matches && setDrawer(false);
    m.addEventListener('change', f);
    return () => m.removeEventListener('change', f);
  }, []);

  return (
    <>
      <div className="prog" ref={progRef} />
      <header ref={headRef} className={`nav${scrolled ? ' scrolled' : ''}${drawer ? ' open' : ''}`}>
        <div className="nav-bar">
          {/* The logo opens the product switcher; a page without products shows the plain logo link. */}
          {products ? (
            <div className="nav-identity" onClick={close}>
              <ProductSwitcher products={products} label="Dhanode: switch product"><BrandLockup /></ProductSwitcher>
            </div>
          ) : brand}
          <nav className="links" aria-label="Main">
            <ul>
              {MENU.map((m) => (
                <li key={m.id}>
                  <a className="nl" href={m.href} aria-current={m.page === page ? 'page' : undefined}>{m.label}</a>
                </li>
              ))}
            </ul>
          </nav>
          <div className="acts">
            <a className="btn ghost sm login" href={account.href}>{account.label}</a>
            <DemoButton className="btn pri sm" onClick={close}>
              <span>Book <span className="nav-free">free </span>demo</span>
              <Icon name="arrow" />
            </DemoButton>
            <button
              id="burger"
              className="burger"
              type="button"
              aria-label={drawer ? 'Close menu' : 'Open menu'}
              aria-expanded={drawer}
              aria-controls="mnav"
              onClick={() => setDrawer((d) => !d)}
            >
              <span aria-hidden="true" />
            </button>
          </div>
        </div>
      </header>

      <nav className={`mnav${drawer ? ' open' : ''}`} id="mnav" aria-label="Mobile" inert={!drawer}>
        <ul className="mlist">
          {MENU.map((m, i) => (
            <li key={m.id} style={{ '--k': i }}>
              <a className="mg" href={m.href} onClick={close} aria-current={m.page === page ? 'page' : undefined}>
                {m.label}
                <Icon name="chevr" />
              </a>
            </li>
          ))}
        </ul>
        <div className="mnav-acts">
          <DemoButton className="btn pri lg" onClick={close}>Book free demo<Icon name="arrow" /></DemoButton>
          <a className="btn sec lg" href={account.href} onClick={close}>{account.label}</a>
        </div>
        <div className="mnav-reach">
          <a href={contact.phoneHref}><Icon name="phone" />{contact.phone}</a>
          <a href={`mailto:${contact.email}`}><Icon name="mail" />{contact.email}</a>
        </div>
      </nav>
    </>
  );
}
