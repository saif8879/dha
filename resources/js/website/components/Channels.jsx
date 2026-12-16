import { useInView } from '../lib/hooks.js';
import { CHANNELS } from '../data/content.js';
import './Channels.css';

const Set = ({ hidden }) => (
  <div className="set" aria-hidden={hidden || undefined}>
    {CHANNELS.map((c) => (
      <span className="chip" key={c.name}>
        <i style={c.c ? { '--c': c.c } : undefined} />
        {c.name}
      </span>
    ))}
  </div>
);

export default function Channels() {
  const [ref, inView] = useInView({ threshold: 0.3 });
  return (
    <section className={`chan${inView ? ' run' : ''}`} id="channels" aria-label="Lead sources" ref={ref}>
      <p>Every enquiry lands in one inbox</p>
      <div className="mq">
        <div className="mqt lp">
          <Set />
          <Set hidden />
        </div>
      </div>
    </section>
  );
}
