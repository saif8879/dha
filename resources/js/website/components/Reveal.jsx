import { useReveal } from '../lib/hooks.js';

/**
 * Fades + slides its content in when it scrolls into view.
 * <Reveal as="li" delay={0.09} className="card">…</Reveal>
 * variant="sc" scales in instead of sliding up.
 */
export default function Reveal({ as: Tag = 'div', className = '', variant, delay = 0, style, children, ...rest }) {
  const [ref, rv] = useReveal();
  const cls = [rv, variant === 'sc' && 'rv-sc', className].filter(Boolean).join(' ');
  const st = delay ? { '--d': `${delay}s`, ...style } : style;
  return (
    <Tag ref={ref} className={cls} style={st} {...rest}>
      {children}
    </Tag>
  );
}

/** Stagger delay for the i-th item in a row of three. */
export const stagger = (i) => (i % 3) * 0.09;
