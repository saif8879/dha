import { useEffect, useRef, useState } from 'react';
import { useScrollFrame } from '../lib/hooks.js';
import { NAV_LINKS, LOGIN_URL } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import HomeLogo from './HomeLogo.jsx';
import './Nav.css';

export default function Nav({ page }) {
  const [scrolled, setScrolled] = useState(false);
  const [hidden, setHidden] = useState(false);
  const [menu, setMenu] = useState(false);
  const progRef = useRef(null);
  const lastY = useRef(0);
  const menuRef = useRef(false);

  useEffect(() => {
    menuRef.current = menu;
    if (menu) setHidden(false);
  }, [menu]);

  // Scroll progress bar + glass nav + hide on scroll down / show on scroll up
  useScrollFrame(() => {
    const y = window.scrollY;
    const h = document.documentElement.scrollHeight - window.innerHeight;
    if (progRef.current) progRef.current.style.transform = `scaleX(${h > 0 ? Math.min(y / h, 1) : 0})`;
    setScrolled(y > 8);
    if (Math.abs(y - lastY.current) > 6) {
      setHidden(!menuRef.current && y > lastY.current && y > 600);
      lastY.current = y;
    }
  });

  const close = () => setMenu(false);

  return (
    <>
      <div className="prog" ref={progRef} />
      <header className={`nav${scrolled || menu ? ' scrolled' : ''}${hidden ? ' hide' : ''}`}>
        <div className="wrap">
          <HomeLogo className="brand" width={116} height={121} onClick={close} />
          <nav className="links" aria-label="Main">
            {NAV_LINKS.map((l) => (
              <a key={l.href} href={l.href} aria-current={l.page && l.page === page ? 'page' : undefined}>{l.label}</a>
            ))}
          </nav>
          <div className="acts">
            <a className="btn sec login" href={LOGIN_URL}>Log in</a>
            <DemoButton className="btn pri">
              <span>Book <span className="lg">free </span>demo</span>
            </DemoButton>
            <button className="burger" aria-label="Menu" aria-expanded={menu} aria-controls="mnav" onClick={() => setMenu((m) => !m)}>
              <Icon name={menu ? 'x' : 'menu'} />
            </button>
          </div>
        </div>
      </header>
      <nav className={`mnav${menu ? ' open' : ''}`} id="mnav" aria-label="Mobile" inert={!menu}>
        {NAV_LINKS.map((l) => (
          <a key={l.href} href={l.href} onClick={close} aria-current={l.page && l.page === page ? 'page' : undefined}>{l.label}</a>
        ))}
        <a href={LOGIN_URL} onClick={close}>Log in</a>
        <DemoButton className="btn pri" onClick={close}>
          Book free demo
          <Icon name="arrow" />
        </DemoButton>
      </nav>
    </>
  );
}
