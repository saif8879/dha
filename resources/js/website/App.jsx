import './styles/global.css';
import { useEffect } from 'react';
import { returnToTop } from './lib/utils.js';
import { DemoProvider } from './components/DemoContext.jsx';
import { SvgDefs } from './components/Icon.jsx';
import Nav from './components/Nav.jsx';
import Hero from './components/Hero.jsx';
import Channels from './components/Channels.jsx';
import Problem from './components/Problem.jsx';
import HowItWorks from './components/HowItWorks.jsx';
import LiveDemos from './components/LiveDemos.jsx';
import Features from './components/Features.jsx';
import Industries from './components/Industries.jsx';
import Trust from './components/Trust.jsx';
import Pricing from './components/Pricing.jsx';
import Faq from './components/Faq.jsx';
import Cta from './components/Cta.jsx';
import Footer from './components/Footer.jsx';

/** `plans` is the live price list from Super Admin > Plans. `ready` says which modules are switched on for this server. */
export default function App({ plans, ready }) {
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
      <Nav />
      <main>
        <Hero />
        <Channels />
        <Problem />
        <HowItWorks />
        <LiveDemos />
        <Features ready={ready} />
        <Industries />
        <Trust />
        <Pricing plans={plans} />
        <Faq />
        <Cta />
      </main>
      <Footer />
    </DemoProvider>
  );
}
