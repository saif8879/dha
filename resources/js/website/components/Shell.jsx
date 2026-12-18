import '../styles/global.css';
import { useEffect } from 'react';
import { returnToTop } from '../lib/utils.js';
import { DemoProvider } from './DemoContext.jsx';
import { SvgDefs } from './Icon.jsx';
import Nav from './Nav.jsx';
import Footer from './Footer.jsx';

/** The frame every website page shares: top bar, footer and the "Book free demo" form. `page` marks the current link in the top bar. */
export default function Shell({ page, brandAction, children }) {
  useEffect(() => {
    // Keep old /#top links working without leaving the fragment in the address bar.
    const cleanTopLink = () => {
      if (window.location.hash === '#top') returnToTop();
    };
    cleanTopLink();
    window.addEventListener('hashchange', cleanTopLink);

    // The page is drawn after the browser has looked for the #section in the address, so go there now.
    const hash = window.location.hash.slice(1);
    let frame = 0;
    if (hash && hash !== 'top' && hash !== 'demo') {
      frame = requestAnimationFrame(() => {
        frame = requestAnimationFrame(() => document.getElementById(decodeURIComponent(hash))?.scrollIntoView({ block: 'start' }));
      });
    }
    return () => {
      window.removeEventListener('hashchange', cleanTopLink);
      cancelAnimationFrame(frame);
    };
  }, []);

  return (
    <DemoProvider>
      <SvgDefs />
      <a className="skip" href="#main">Skip to content</a>
      <Nav page={page} brandAction={brandAction} />
      <main id="main" tabIndex={-1}>{children}</main>
      <Footer />
    </DemoProvider>
  );
}
