import { useEffect, useId, useRef, useState } from 'react';
import { returnToTop } from '../lib/utils.js';
import Icon from './Icon.jsx';
import './ProductSwitcher.css';

const isExternal = (url) => /^https?:\/\//i.test(url);
const modified = (event) => event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;
const itemLinks = (list) => [...(list?.querySelectorAll('a.product-switcher-item') ?? [])];
const HOVER_CLOSE_DELAY = 150; // ms: time for the mouse to cross from the logo to the panel

/**
 * The product switcher: a button showing the brand (`children`) that opens a list of products.
 * `products` comes from config/product_switcher.php: { id: { name, description, logo, url, current } }.
 * The current product is marked; other products open in a new tab, so this page and its sign-in stay as they are.
 * A mouse opens it by hovering and closes it by leaving; a click on the button keeps it open.
 * A click outside, Escape or moving focus out closes it. Arrow keys, Home and End move between products.
 */
export default function ProductSwitcher({ products, label, children }) {
  const [open, setOpen] = useState(false);
  const panelId = useId();
  const root = useRef(null);
  const trigger = useRef(null);
  const list = useRef(null);
  const focusOnOpen = useRef(null); // 'first' or 'last' when the keyboard opened the panel
  const hoverOpened = useRef(false); // true while only the mouse hovering keeps the panel open
  const closeTimer = useRef(0);

  function close(returnFocus) {
    setOpen(false);
    if (returnFocus) trigger.current?.focus();
  }

  function onPointerEnter(event) {
    if (event.pointerType !== 'mouse') return;
    clearTimeout(closeTimer.current);
    if (!open) {
      hoverOpened.current = true;
      setOpen(true);
    }
  }

  function onPointerLeave(event) {
    if (event.pointerType !== 'mouse' || !hoverOpened.current) return;
    closeTimer.current = setTimeout(() => setOpen(false), HOVER_CLOSE_DELAY);
  }

  // Once the panel is clicked or used with the keyboard, it stays open when the mouse leaves.
  function pin() {
    hoverOpened.current = false;
    clearTimeout(closeTimer.current);
  }

  // A click on a panel the mouse opened keeps it open (it no longer closes when the mouse leaves); otherwise it toggles.
  function onTriggerClick() {
    if (open && hoverOpened.current) {
      pin();
      return;
    }
    setOpen((value) => !value);
  }

  useEffect(() => () => clearTimeout(closeTimer.current), []);

  useEffect(() => {
    if (!open) {
      hoverOpened.current = false;
      return undefined;
    }

    if (focusOnOpen.current) {
      const all = itemLinks(list.current);
      (focusOnOpen.current === 'last' ? all.at(-1) : all[0])?.focus();
      focusOnOpen.current = null;
    }

    const closeOutside = (event) => {
      if (!root.current?.contains(event.target)) setOpen(false);
    };
    const closeOnEscape = (event) => {
      if (event.key !== 'Escape') return;
      event.preventDefault();
      setOpen(false);
      trigger.current?.focus();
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

  function onTriggerKeyDown(event) {
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
    pin();
    event.preventDefault();
    const where = event.key === 'ArrowUp' ? 'last' : 'first';
    if (open) {
      const all = itemLinks(list.current);
      (where === 'last' ? all.at(-1) : all[0])?.focus();
    } else {
      focusOnOpen.current = where;
      setOpen(true);
    }
  }

  function onPanelKeyDown(event) {
    const all = itemLinks(list.current);
    const at = all.indexOf(document.activeElement);
    const next = {
      ArrowDown: all[(at + 1) % all.length],
      ArrowUp: all[at <= 0 ? all.length - 1 : at - 1],
      Home: all[0],
      End: all.at(-1),
    }[event.key];
    if (!next) return;
    pin();
    event.preventDefault();
    next.focus();
  }

  // The current product's link goes to the top of this page without reloading it.
  function openCurrent(event, url) {
    if (modified(event) || new URL(url, window.location.href).pathname !== window.location.pathname) return;
    event.preventDefault();
    close(true);
    returnToTop();
  }

  return (
    <div className="product-switcher" ref={root} data-open={open || undefined} onPointerEnter={onPointerEnter} onPointerLeave={onPointerLeave}>
      <button
        type="button"
        className="product-switcher-trigger"
        aria-label={label}
        aria-expanded={open}
        aria-controls={panelId}
        ref={trigger}
        onClick={onTriggerClick}
        onKeyDown={onTriggerKeyDown}
      >
        {children}
        <Icon name="chevd" className="i product-switcher-chevron" />
      </button>

      <div className="product-switcher-panel" id={panelId} inert={!open} onKeyDown={onPanelKeyDown}>
        <ul className="product-switcher-list" ref={list} aria-label="Products">
          {Object.entries(products).map(([id, product]) => {
            const details = (
              <>
                <span className={`product-switcher-logo product-switcher-logo--${id}`}>
                  <img src={product.logo} alt="" width="47" height="47" />
                </span>
                <span className="product-switcher-text">
                  <span className="product-switcher-name">{product.name}</span>
                  <span className="product-switcher-desc">{product.description}</span>
                </span>
              </>
            );

            let item;
            if (!product.url) {
              item = (
                <span className="product-switcher-item" aria-disabled="true">
                  {details}
                  <span className="product-switcher-status">Unavailable</span>
                </span>
              );
            } else if (product.current) {
              item = (
                <a className="product-switcher-item" href={product.url} aria-current="true" onClick={(e) => openCurrent(e, product.url)}>
                  {details}
                  <Icon name="check" className="i product-switcher-check" />
                  <span className="product-switcher-sr">(current product)</span>
                </a>
              );
            } else {
              const external = isExternal(product.url);
              item = (
                <a
                  className="product-switcher-item"
                  href={product.url}
                  target={external ? '_blank' : undefined}
                  rel={external ? 'noopener noreferrer' : undefined}
                  onClick={(e) => !modified(e) && close(true)}
                >
                  {details}
                  {external && <span className="product-switcher-sr">(opens in a new tab)</span>}
                </a>
              );
            }

            return <li key={id}>{item}</li>;
          })}
        </ul>

        <p className="product-switcher-footer">
          <span>Powered by</span>
          <img src="/assets/images/logo-wordmark.png?v=2" alt="Dhanode" width="70" height="13" />
        </p>
      </div>
    </div>
  );
}
