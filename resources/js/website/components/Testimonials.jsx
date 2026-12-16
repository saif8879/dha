import { TESTIMONIALS } from '../data/content.js';
import Reveal, { stagger } from './Reveal.jsx';
import './Testimonials.css';

/** Customer quotes. Shows nothing until real, approved quotes are added to TESTIMONIALS in data/content.js. */
export default function Testimonials() {
  if (TESTIMONIALS.length === 0) return null;
  return (
    <section className="band quotes" id="customers">
      <div className="wrap">
        <Reveal className="head center">
          <span className="tag">Customers</span>
          <h2>What businesses <span className="s">say about Dhanode</span></h2>
        </Reveal>
        <ul className="qgrid">
          {TESTIMONIALS.map((t, i) => (
            <Reveal as="li" key={`${t.name}-${i}`} className="qcard" delay={stagger(i)}>
              <figure>
                <blockquote><p>“{t.quote}”</p></blockquote>
                <figcaption>
                  <b>{t.name}</b>
                  <small>{[t.role, t.company].filter(Boolean).join(', ')}</small>
                </figcaption>
              </figure>
            </Reveal>
          ))}
        </ul>
      </div>
    </section>
  );
}
