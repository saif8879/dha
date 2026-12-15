import Icon from './Icon.jsx';
import './PageHero.css';

/**
 * Top of an inner page (pricing, contact): tag, large title and a short lede on the soft grid.
 * `title` may contain a <span className="s"> accent word. `ticks` is an optional list of short promises.
 */
export default function PageHero({ tag, title, lede, ticks, children }) {
  return (
    <section className="ph-hero">
      <div className="ph-grid" aria-hidden="true" />
      <div className="ph-glow" aria-hidden="true" />
      <div className="wrap ph-in">
        <span className="tag fade">{tag}</span>
        <h1 className="fade" style={{ '--d': '0.08s' }}>{title}</h1>
        {lede && <p className="ph-lede fade" style={{ '--d': '0.16s' }}>{lede}</p>}
        {ticks && (
          <ul className="ph-ticks fade" style={{ '--d': '0.24s' }}>
            {ticks.map((t) => (
              <li key={t}><Icon name="check" />{t}</li>
            ))}
          </ul>
        )}
        {children}
      </div>
    </section>
  );
}
