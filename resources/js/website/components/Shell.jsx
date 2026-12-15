import '../styles/global.css';
import { useEffect } from 'react';
import { returnToTop } from '../lib/utils.js';
import { DemoProvider } from './DemoContext.jsx';
import { SvgDefs } from './Icon.jsx';
import Nav from './Nav.jsx';
import Footer from './Footer.jsx';

/** The frame every website page shares: top bar, footer and the "Book free demo" form. `page` marks the current link in the top bar. */
export default function Shell({ page, children }) {
  useEffect(() => {
    // Keep old /#top links working without leaving the fragment in the address bar.
    const cleanTopLink = () => {
      if (window.location.hash === '#top') returnToTop();
    };
    cleanTopLink();
    window.addEventListener('hashchange', cleanTopLink);
    return () => window.removeEventListener('hashchange', cleanTopLink);
  }, []);

  return (
    <DemoProvider>
      <SvgDefs />
      <Nav page={page} />
      <main>{children}</main>
      <Footer />
    </DemoProvider>
  );
}
