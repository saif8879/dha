import { useEffect, useId, useRef, useState } from 'react';
import Icon from './Icon.jsx';
import './ProductSwitcher.css';

export default function ProductSwitcher({ products }) {
  const [open, setOpen] = useState(false);
  const panelId = useId();
  const switcher = useRef(null);
  const trigger = useRef(null);

  function closeAndFocusTrigger() {
    setOpen(false);
    trigger.current?.focus();
  }

  useEffect(() => {
    if (!open) return undefined;

    const closeOutside = (event) => {
      if (!switcher.current?.contains(event.target)) setOpen(false);
    };
    const closeOnEscape = (event) => {
      if (event.key === 'Escape') closeAndFocusTrigger();
    };
    document.addEventListener('pointerdown', closeOutside);
    document.addEventListener('focusin', closeOutside);
    document.addEventListener('keydown', closeOnEscape);

    return () => {
      document.removeEventListener('pointerdown', closeOutside);
      document.removeEventListener('focusin', closeOutside);
      document.removeEventListener('keydown', closeOnEscape);
    };
  }, [open]);

  return (
    <div className="product-switcher" ref={switcher}>
      <button
        type="button"
        className="product-switcher-trigger"
        aria-label="Switch applications"
        aria-expanded={open}
        aria-controls={panelId}
        ref={trigger}
        onClick={() => setOpen((value) => !value)}
      >
        <Icon name="chevd" />
      </button>

      <div className="product-switcher-panel" id={panelId} inert={!open}>
        <ul className="product-switcher-list" role="list" aria-label="Applications">
          {Object.entries(products).map(([id, product]) => {
            const details = (
              <>
                <span className={`product-switcher-logo product-switcher-logo--${id}`}>
                  <img src={product.logo} alt="" width="48" height="48" />
                </span>
                <span className="product-switcher-details">
                  <strong>{product.name}</strong>
                  <span>{product.description}</span>
                </span>
              </>
            );
            return (
              <li key={id}>
                {product.url ? (
                  <a className="product-switcher-item" href={product.url} target="_blank" rel="noopener noreferrer"
                    aria-description="Opens in a new tab" onClick={closeAndFocusTrigger}>
                    {details}
                    <Icon name="arrow-up-right" />
                  </a>
                ) : (
                  <span className="product-switcher-item" aria-disabled="true">
                    {details}
                    <span className="product-switcher-status">Unavailable</span>
                  </span>
                )}
              </li>
            );
          })}
        </ul>
        <div className="product-switcher-footer">
          <span>Powered by</span>
          <img src="/assets/images/logo-wordmark.png?v=2" alt="Dhanode" width="78" height="15" />
        </div>
      </div>
    </div>
  );
}
