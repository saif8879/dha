import logo from '../assets/logo-full.webp';
import { returnToTop } from '../lib/utils.js';

export default function HomeLogo({ className, width, height, onClick }) {
  function goHome(event) {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    onClick?.();
    returnToTop();
  }

  return (
    <a className={className} href="/" aria-label="Dhanode home" onClick={goHome}>
      <img src={logo} alt="" width={width} height={height} />
    </a>
  );
}
