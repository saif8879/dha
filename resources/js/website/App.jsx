import Shell from './components/Shell.jsx';
import Hero from './components/Hero.jsx';
import Channels from './components/Channels.jsx';
import Problem from './components/Problem.jsx';
import HowItWorks from './components/HowItWorks.jsx';
import LiveDemos from './components/LiveDemos.jsx';
import Features from './components/Features.jsx';
import Industries from './components/Industries.jsx';
import Trust from './components/Trust.jsx';
import Faq from './components/Faq.jsx';
import Cta from './components/Cta.jsx';

/** The home page. Prices are on their own page (/pricing). `ready` says which modules are switched on for this server. */
export default function App({ ready }) {
  return (
    <Shell page="home">
      <Hero />
      <Channels />
      <Problem />
      <HowItWorks />
      <LiveDemos />
      <Features ready={ready} />
      <Industries />
      <Trust />
      <Faq />
      <Cta />
    </Shell>
  );
}
