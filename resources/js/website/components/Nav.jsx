import { useCallback, useEffect, useRef, useState } from 'react';
import { useScrollFrame } from '../lib/hooks.js';
import { LOGIN_URL, MENU } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import HomeLogo from './HomeLogo.jsx';
import './Nav.css';

export default function Nav({ page }) {
  const [scrolled, setScrolled] = useState(false);
  const [drawer, setDrawer] = useState(false); // phone menu
  const progRef = useRef(null);
  const headRef = useRef(null);

  useScrollFrame(() => {
    const y = window.scrollY;
    const h = document.documentElement.scrollHeight - window.innerHeight;
    if (progRef.current) progRef.current.style.transform = `scaleX(${h > 0 ? Math.min(y / h, 1) : 0})`;
    setScrolled(y > 8);
  });

  const close = useCallback(() => setDrawer(false), []);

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
      <header ref={headRef} className={`nav${scrolled || drawer ? ' scrolled' : ''}`}>
        <div className="wrap">
          <HomeLogo className="brand" width={116} height={121} onClick={close} />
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
            <a className="btn sec login" href={LOGIN_URL}>Log in</a>
            <DemoButton className="btn pri" onClick={close}>
              <span>Book <span className="lg">free </span>demo</span>
            </DemoButton>
            <button
              id="burger"
              className="burger"
              type="button"
              aria-label="Menu"
              aria-expanded={drawer}
              aria-controls="mnav"
              onClick={() => setDrawer((d) => !d)}
            >
              <Icon name={drawer ? 'x' : 'menu'} />
            </button>
          </div>
        </div>
      </header>

      <nav className={`mnav${drawer ? ' open' : ''}`} id="mnav" aria-label="Mobile" inert={!drawer}>
        <ul className="mlist">
          {MENU.map((m) => (
            <li key={m.id}>
              <a className="mg" href={m.href} onClick={close} aria-current={m.page === page ? 'page' : undefined}>{m.label}</a>
            </li>
          ))}
        </ul>
        <div className="mnav-acts">
          <a className="btn sec" href={LOGIN_URL} onClick={close}>Log in</a>
          <DemoButton className="btn pri" onClick={close}>Book free demo<Icon name="arrow" /></DemoButton>
        </div>
      </nav>
    </>
  );
}
