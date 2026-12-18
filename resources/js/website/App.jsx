import Shell from './components/Shell.jsx';
import ProductSwitcher from './components/ProductSwitcher.jsx';
import Hero from './components/Hero.jsx';
import Channels from './components/Channels.jsx';
import Tour from './components/Tour.jsx';
import Problem from './components/Problem.jsx';
import HowItWorks from './components/HowItWorks.jsx';
import Features from './components/Features.jsx';
import LiveDemos from './components/LiveDemos.jsx';
import Industries from './components/Industries.jsx';
import Testimonials from './components/Testimonials.jsx';
import Trust from './components/Trust.jsx';
import PlansBand from './components/PlansBand.jsx';
import Faq from './components/Faq.jsx';
import Cta from './components/Cta.jsx';

/** The home page. Prices are on their own page (/pricing); PlansBand only links there. `ready` says which modules are switched on for this server. */
export default function App({ ready, products }) {
  return (
    <Shell page="home" brandAction={<ProductSwitcher products={products} />}>
      <Hero />
      <Channels />
      <Tour />
      <Problem />
      <HowItWorks />
      <Features ready={ready} />
      <LiveDemos />
      <Industries />
      <Testimonials />
      <Trust />
      <PlansBand />
      <Faq />
      <Cta />
    </Shell>
  );
}
