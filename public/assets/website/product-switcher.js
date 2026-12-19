/*
 * The Dhanode logo's product switcher on the plain policy pages (resources/views/website/_product-switcher.blade.php).
 * It is a <details>, so a click or tap already opens and closes it. This adds what the React version
 * (resources/js/website/components/ProductSwitcher.jsx) does:
 * - a mouse opens it by hovering and closes it by leaving; a click on the logo then keeps it open;
 * - Escape, a click outside or focus moving outside closes it;
 * - the arrow keys, Home and End move between the products.
 * No data is sent anywhere.
 */
(function () {
  'use strict';

  var HOVER_CLOSE_DELAY = 150; // ms: time for the mouse to cross from the logo to the panel

  function setUp(root) {
    var summary = root.querySelector('summary');
    var hoverOpened = false; // true while only the mouse hovering keeps it open
    var closeTimer = 0;

    function links() {
      return Array.prototype.slice.call(root.querySelectorAll('a.product-switcher-item'));
    }

    function close(returnFocus) {
      root.open = false;
      if (returnFocus) summary.focus();
    }

    // Once the panel is clicked or used with the keyboard, it stays open when the mouse leaves.
    function pin() {
      hoverOpened = false;
      clearTimeout(closeTimer);
    }

    root.addEventListener('pointerenter', function (event) {
      if (event.pointerType !== 'mouse') return;
      clearTimeout(closeTimer);
      if (!root.open) {
        hoverOpened = true;
        root.open = true;
      }
    });

    root.addEventListener('pointerleave', function (event) {
      if (event.pointerType !== 'mouse' || !hoverOpened) return;
      closeTimer = setTimeout(function () { close(false); }, HOVER_CLOSE_DELAY);
    });

    // A click on a panel the mouse opened keeps it open instead of closing it.
    summary.addEventListener('click', function (event) {
      if (root.open && hoverOpened) {
        event.preventDefault();
        pin();
      }
    });

    root.addEventListener('toggle', function () {
      if (!root.open) {
        hoverOpened = false;
        return;
      }
      // The phone menu and the product switcher are never open together.
      var menu = document.querySelector('details.mnav-d[open]');
      if (menu) menu.open = false;
    });

    function closeOutside(event) {
      if (root.open && !root.contains(event.target)) close(false);
    }
    document.addEventListener('pointerdown', closeOutside);
    document.addEventListener('focusin', closeOutside);

    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !root.open) return;
      event.preventDefault();
      close(true);
    });

    root.addEventListener('keydown', function (event) {
      var all = links();
      if (!all.length) return;
      var next;
      if (document.activeElement === summary) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        root.open = true;
        next = event.key === 'ArrowUp' ? all[all.length - 1] : all[0];
      } else {
        var at = all.indexOf(document.activeElement);
        if (at < 0) return;
        next = {
          ArrowDown: all[(at + 1) % all.length],
          ArrowUp: all[at === 0 ? all.length - 1 : at - 1],
          Home: all[0],
          End: all[all.length - 1],
        }[event.key];
      }
      if (!next) return;
      event.preventDefault();
      pin();
      next.focus();
    });

    // Choosing a product closes the panel. The other products open in a new tab, so this page stays as it is.
    root.addEventListener('click', function (event) {
      var link = event.target.closest ? event.target.closest('a.product-switcher-item') : null;
      if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      if (link.target === '_blank') close(true);
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('details[data-product-switcher]'), setUp);
})();
