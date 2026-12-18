import logo from '../assets/logo-full.webp';
import { returnToTop } from '../lib/utils.js';

export default function HomeLogo({ className, width, height, onClick, src = logo, compact = false }) {
  function goHome(event) {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    // On the pricing or contact page, the logo is a normal link to the home page.
    if (window.location.pathname !== '/') return;

    event.preventDefault();
    onClick?.();
    returnToTop();
  }

  return (
    <a className={className} href="/" aria-label="Dhanode home" onClick={goHome}>
      {compact ? (
        <>
          <span className="brand-symbol">
            <img src="/assets/images/logo-mark.png?v=2" alt="" width="32" height="32" />
          </span>
          <img className="brand-wordmark" src="/assets/images/logo-wordmark.png?v=2" alt="" width="120" height="23" />
        </>
      ) : (
        <img src={src} alt="" width={width} height={height} />
      )}
    </a>
  );
}
