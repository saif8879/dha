import logo from '../assets/logo-full.webp';
import { returnToTop } from '../lib/utils.js';

export default function HomeLogo({ className, width, height, onClick, src = logo }) {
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
      <img src={src} alt="" width={width} height={height} />
    </a>
  );
}
