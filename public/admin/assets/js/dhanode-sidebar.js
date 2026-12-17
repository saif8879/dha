/* Business menu, arranged by each person for themselves.
   Double-click a page (double-tap on a phone) to open its options: Move up, Move down, Hide. Keyboard: Shift+F10 or
   the menu key on a focused page. A single click still opens the page, a moment later, once no second click came.
   Hidden pages wait under "Hidden", right below System Settings; they still open from there, and the eye button puts
   one back in its place. Every change is saved for the signed-in person, so the menu looks the same after they sign
   in again. The server decides which pages a person may see at all: this file only arranges what it was given.
   The desktop sidebar and the mobile menu are two copies of the same list; both follow every change. */
(() => {
    'use strict';
    const trees = [...document.querySelectorAll('[data-nav-tree]')];
    if (!trees.length) return;

    const DOUBLE_TAP_MS = 300;
    const first = trees[0];
    const saveUrl = first.dataset.navSave;
    const pinned = first.dataset.navPinned;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const calm = matchMedia('(prefers-reduced-motion: reduce)');

    const read = json => {
        try {
            const value = JSON.parse(json || '{}');
            return { order: Array.isArray(value.order) ? value.order : [], hidden: Array.isArray(value.hidden) ? value.hidden : [] };
        } catch {
            return { order: [], hidden: [] };
        }
    };
    const keyOf = link => link.dataset.navKey;
    const labelOf = link => (link.querySelector('.dn-nav-label') || link).textContent.trim();
    const underHidden = node => !!node.closest('[data-nav-hidden-list]');
    const linksIn = tree => [...tree.querySelectorAll('a[data-nav-key]')];

    let state = read(first.dataset.navLayout);
    linksIn(first).forEach(link => { if (!state.order.includes(keyOf(link))) state.order.push(keyOf(link)); });
    const standard = read(first.dataset.navStandard);
    let saved = state; // what the server has
    let queued = null;
    let sending = false;
    let options = null; // { tree, link, bar }: the open options
    let pending = null; // { link, timer }: a first click waiting to see whether a second one follows
    let keyOpenedAt = 0;

    /* ---------- Placing the pages ---------- */

    /* Puts every page of one copy of the menu where the state says: in its section in order, or under Hidden. */
    function arrange(tree) {
        const links = new Map(linksIn(tree).map(link => [keyOf(link), link]));
        const hidden = new Set(state.hidden);
        const block = tree.querySelector('[data-nav-hidden]');
        const list = tree.querySelector('[data-nav-hidden-list]');
        let blockPlaced = false;

        tree.querySelectorAll('[data-nav-heading]').forEach((heading, index) => {
            let anchor = heading;
            let shown = 0;
            for (const key of state.order) {
                const link = links.get(key);
                if (!link || hidden.has(key) || link.dataset.navSection !== heading.dataset.navHeading) continue;
                const row = link.closest('.dn-nav-hidden-row');
                if (anchor.nextElementSibling !== link) anchor.after(link);
                row?.remove();
                anchor = link;
                shown++;
                if (key === pinned) {
                    if (anchor.nextElementSibling !== block) anchor.after(block);
                    anchor = block;
                    blockPlaced = true;
                }
            }
            // An emptied section loses its heading. The first one stays: the page search opens from it.
            heading.hidden = index > 0 && shown === 0;
        });
        if (!blockPlaced) tree.querySelector('template[data-nav-options-template]').before(block);

        const rows = state.order.filter(key => hidden.has(key) && links.has(key))
            .map(key => links.get(key).closest('.dn-nav-hidden-row') || hiddenRow(tree, links.get(key)));
        if (rows.length !== list.children.length || rows.some((row, at) => list.children[at] !== row)) list.replaceChildren(...rows);

        const count = tree.querySelector('[data-nav-hidden-count]');
        count.textContent = String(rows.length);
        count.hidden = rows.length === 0;
        tree.querySelector('[data-nav-hidden-empty]').hidden = rows.length > 0;
    }

    function hiddenRow(tree, link) {
        const row = document.createElement('div');
        row.className = 'dn-nav-hidden-row';
        const restoreButton = tree.querySelector('template[data-nav-restore-template]').content.firstElementChild.cloneNode(true);
        restoreButton.setAttribute('aria-label', `Show ${labelOf(link)} in the menu`);
        row.append(link, restoreButton);
        return row;
    }

    /* Runs a change and lets every page that moved glide from where it was (FLIP). */
    function glide(tree, change, except) {
        if (calm.matches) { change(); return; }
        const parts = [...tree.querySelectorAll('a[data-nav-key], [data-nav-heading], [data-nav-hidden], [data-nav-options]')];
        const before = new Map(parts.map(part => [part, part.getBoundingClientRect()]));
        change();
        for (const part of parts) {
            if (part === except || !part.isConnected || underHidden(part)) continue;
            const was = before.get(part);
            const now = part.getBoundingClientRect();
            const shift = was.top - now.top;
            if (!was.height || !now.height || Math.abs(shift) < 1) continue;
            part.animate([{ transform: `translateY(${shift}px)` }, { transform: 'none' }], { duration: 240, easing: 'cubic-bezier(.2, .8, .2, 1)' });
        }
    }

    /* ---------- Changing and saving ---------- */

    /* Applies a new arrangement to both copies of the menu (gliding in the one in use) and saves it. */
    function commit(next, tree, message, undo = null, except = null) {
        state = next;
        trees.forEach(each => {
            if (each === tree) glide(each, () => { arrange(each); follow(); }, except);
            else arrange(each);
        });
        say(message, undo);
        queued = state;
        send();
    }

    /* One save at a time, always the newest arrangement, so a slow answer can never overwrite a newer one. */
    async function send() {
        if (sending) return;
        sending = true;
        while (queued) {
            const body = queued;
            queued = null;
            try {
                const response = await fetch(saveUrl, {
                    method: 'PUT',
                    credentials: 'same-origin',
                    redirect: 'manual', // a signed-out session answers with a redirect: that is not a save
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(body),
                });
                if (!response.ok) throw new Error(String(response.status || 'redirect'));
                const answer = await response.json();
                if (!Array.isArray(answer.order)) throw new Error('unexpected answer');
                saved = body;
            } catch (error) {
                queued = null;
                state = saved;
                closeOptions(false);
                trees.forEach(arrange);
                const ended = ['401', '419', 'redirect'].includes(error.message);
                say(ended ? 'Your session has ended. Reload the page to arrange the menu.' : 'Your menu could not be saved. Check your connection and try again.', null, true);
            }
        }
        sending = false;
    }

    function move(tree, link, step) {
        const other = neighbour(tree, link, step);
        if (!other) return;
        const key = keyOf(link);
        const order = state.order.filter(each => each !== key);
        order.splice(order.indexOf(keyOf(other)) + (step > 0 ? 1 : 0), 0, key);
        commit({ order, hidden: state.hidden }, tree, `${labelOf(link)} moved ${step > 0 ? 'down' : 'up'}.`);
    }

    function hide(tree, link) {
        const key = keyOf(link);
        if (key === pinned || state.hidden.includes(key)) return;
        const label = labelOf(link);
        const next = neighbour(tree, link, 1) || neighbour(tree, link, -1) || tree.querySelector('[data-nav-hidden-toggle]');
        const hadFocus = !!options?.bar.contains(document.activeElement);
        closeOptions(false);
        const done = () => {
            commit({ order: state.order, hidden: [...state.hidden, key] }, tree, `${label} is hidden. Find it under Hidden, below System Settings.`, () => {
                const back = tree.querySelector(`a[data-nav-key="${CSS.escape(key)}"]`);
                if (back && state.hidden.includes(key)) restore(tree, back);
            });
            if (hadFocus) next.focus({ preventScroll: true });
            bump(tree);
        };
        if (calm.matches) { done(); return; }
        const fade = link.animate([{ opacity: 1, transform: 'none' }, { opacity: 0, transform: 'translateX(-14px)' }], { duration: 170, easing: 'ease-in', fill: 'forwards' });
        fade.finished.then(() => { done(); fade.cancel(); }, done);
    }

    function restore(tree, link) {
        const key = keyOf(link);
        const row = link.closest('.dn-nav-hidden-row');
        const after = row?.nextElementSibling?.querySelector('[data-nav-restore]') || row?.previousElementSibling?.querySelector('[data-nav-restore]');
        const hadFocus = !!row?.contains(document.activeElement);
        // The page fades in where it belongs instead of flying across the menu from the Hidden list.
        commit({ order: state.order, hidden: state.hidden.filter(each => each !== key) }, tree, `${labelOf(link)} is back in the menu.`, null, link);
        if (!calm.matches) link.animate([{ opacity: 0, transform: 'translateX(-14px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'ease-out' });
        if (hadFocus) (after || tree.querySelector('[data-nav-hidden-toggle]')).focus({ preventScroll: true });
    }

    function reset(tree) {
        const before = state;
        closeOptions(false);
        commit({ order: [...standard.order], hidden: [] }, tree, 'The menu is back to its standard order.', () => commit(before, tree, 'Your arrangement is back.'));
    }

    /* The page right above (step -1) or below (step 1) in the same section, skipping hidden pages. */
    function neighbour(tree, link, step) {
        const section = linksIn(tree).filter(other => other.dataset.navSection === link.dataset.navSection && !underHidden(other));
        const at = section.indexOf(link);
        return at < 0 ? null : section[at + step] || null;
    }

    /* ---------- Options under a page ---------- */

    function openOptions(tree, link) {
        closeOptions(false);
        const label = labelOf(link);
        const bar = tree.querySelector('template[data-nav-options-template]').content.firstElementChild.cloneNode(true);
        bar.setAttribute('aria-label', `Options for ${label}`);
        bar.querySelector('[data-nav-action="up"]').setAttribute('aria-label', `Move ${label} up`);
        bar.querySelector('[data-nav-action="down"]').setAttribute('aria-label', `Move ${label} down`);
        bar.querySelector('[data-nav-action="hide"]').setAttribute('aria-label', `Hide ${label}`);
        options = { tree, link, bar };
        link.classList.add('is-customizing');
        link.after(bar);
        refreshButtons();
        if (!calm.matches) bar.animate([{ opacity: 0, transform: 'translateY(-6px)' }, { opacity: 1, transform: 'none' }], { duration: 160, easing: 'ease-out' });
        bar.scrollIntoView({ block: 'nearest' });
        bar.querySelector('button:not(:disabled)')?.focus({ preventScroll: true });
    }

    function closeOptions(focusPage = true) {
        if (!options) return;
        const { link, bar } = options;
        options = null;
        link.classList.remove('is-customizing');
        if (focusPage && bar.contains(document.activeElement)) link.focus({ preventScroll: true });
        bar.remove();
    }

    /* The options stay open under their page while it moves, so it can be moved several places in a row. */
    function follow() {
        if (!options) return;
        if (underHidden(options.link)) { closeOptions(false); return; }
        if (options.link.nextElementSibling !== options.bar) options.link.after(options.bar);
        refreshButtons();
    }

    function refreshButtons() {
        const { tree, link, bar } = options;
        bar.querySelector('[data-nav-action="up"]').disabled = !neighbour(tree, link, -1);
        bar.querySelector('[data-nav-action="down"]').disabled = !neighbour(tree, link, 1);
        const hideButton = bar.querySelector('[data-nav-action="hide"]');
        hideButton.disabled = keyOf(link) === pinned;
        hideButton.title = hideButton.disabled ? 'System Settings always stays in the menu' : '';
    }

    function act(action) {
        const { tree, link, bar } = options;
        if (action === 'close') { closeOptions(); return; }
        if (action === 'hide') { hide(tree, link); return; }
        const hadFocus = bar.contains(document.activeElement);
        move(tree, link, action === 'up' ? -1 : 1);
        // The bar is put back under its page after the move, which drops the focus. Return it to the pressed
        // button, or to the other one when the page reached the top or bottom and the pressed one turned off.
        const pressed = bar.querySelector(`[data-nav-action="${action}"]`);
        if (hadFocus || document.activeElement === document.body) {
            (pressed.disabled ? bar.querySelector('button:not(:disabled)') : pressed)?.focus({ preventScroll: true });
        }
    }

    /* ---------- The Hidden list ---------- */

    function togglePanel(tree, open) {
        const toggle = tree.querySelector('[data-nav-hidden-toggle]');
        const panel = tree.querySelector('[data-nav-hidden-panel]');
        open ??= toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        panel.getAnimations().forEach(animation => animation.cancel());
        if (calm.matches) { panel.hidden = !open; return; }
        if (open) {
            panel.hidden = false;
            panel.animate([{ height: '0px', opacity: 0 }, { height: `${panel.scrollHeight}px`, opacity: 1 }], { duration: 220, easing: 'ease-out' })
                .finished.then(() => panel.scrollIntoView({ block: 'nearest', behavior: 'smooth' }), () => {});
        } else {
            panel.animate([{ height: `${panel.scrollHeight}px`, opacity: 1 }, { height: '0px', opacity: 0 }], { duration: 180, easing: 'ease-in' })
                .finished.then(() => { panel.hidden = true; }, () => {});
        }
    }

    function bump(tree) {
        const count = tree.querySelector('[data-nav-hidden-count]');
        if (!calm.matches && !count.hidden) count.animate([{ transform: 'scale(1.45)' }, { transform: 'none' }], { duration: 320, easing: 'ease-out' });
    }

    /* ---------- Messages ---------- */

    const live = document.createElement('div');
    live.className = 'visually-hidden';
    live.setAttribute('role', 'status');
    const toast = document.createElement('div');
    toast.className = 'dn-nav-toast';
    toast.hidden = true;
    document.body.append(live, toast);
    let toastTimer = 0;

    /* Every change is read out; hiding, resetting and errors also show a note (with Undo where it helps). */
    function say(message, undo, error = false) {
        live.textContent = message;
        if (!undo && !error) return;
        const text = document.createElement('span');
        text.textContent = message;
        toast.replaceChildren(text);
        if (undo) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Undo';
            button.addEventListener('click', () => { closeToast(); undo(); });
            toast.append(button);
        }
        toast.classList.toggle('is-error', error);
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(closeToast, undo ? 6000 : 4500);
    }

    function closeToast() {
        clearTimeout(toastTimer);
        toast.hidden = true;
    }

    /* ---------- Clicks, taps and keys ---------- */

    const cancelPending = () => {
        if (!pending) return;
        clearTimeout(pending.timer);
        pending.link.classList.remove('is-pressed');
        pending = null;
    };

    trees.forEach(tree => {
        tree.addEventListener('click', event => {
            const action = event.target.closest('[data-nav-action]');
            if (action) { event.preventDefault(); if (options) act(action.dataset.navAction); return; }
            const restoreButton = event.target.closest('[data-nav-restore]');
            if (restoreButton) { restore(tree, restoreButton.parentElement.querySelector('a[data-nav-key]')); return; }
            if (event.target.closest('[data-nav-hidden-toggle]')) { togglePanel(tree); return; }
            if (event.target.closest('[data-nav-reset]')) { reset(tree); return; }

            const link = event.target.closest('a[data-nav-key]');
            if (!link || underHidden(link)) return; // pages under Hidden open straight away
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return; // new tab or window
            if (event.detail === 0) return; // Enter on a focused page opens it at once
            event.preventDefault();
            if (options?.link === link) { cancelPending(); closeOptions(); return; } // a tap on the page being arranged closes its options
            if (pending?.link === link) { cancelPending(); openOptions(tree, link); return; }
            cancelPending();
            link.classList.add('is-pressed');
            pending = {
                link,
                timer: setTimeout(() => {
                    pending = null;
                    closeOptions(false);
                    window.location.assign(link.href);
                }, DOUBLE_TAP_MS),
            };
        });

        tree.addEventListener('keydown', event => {
            // Escape closes the options only, not the mobile menu around them.
            if (event.key === 'Escape' && options) { event.stopPropagation(); closeOptions(); return; }
            const link = event.target.closest('a[data-nav-key]');
            if (link && !underHidden(link) && (event.key === 'ContextMenu' || (event.shiftKey && event.key === 'F10'))) {
                event.preventDefault();
                keyOpenedAt = performance.now();
                openOptions(tree, link);
            }
        });
        tree.addEventListener('contextmenu', event => {
            if (performance.now() - keyOpenedAt < 400) event.preventDefault(); // the menu key also asks for the browser menu
        });
    });

    document.addEventListener('pointerdown', event => {
        if (options && !options.bar.contains(event.target) && !options.link.contains(event.target)) closeOptions(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && options) closeOptions();
    });
    // Coming back with the browser's Back button shows this page as it was left: clear a half-finished click.
    addEventListener('pageshow', () => { cancelPending(); document.querySelectorAll('.is-pressed').forEach(link => link.classList.remove('is-pressed')); });
})();
