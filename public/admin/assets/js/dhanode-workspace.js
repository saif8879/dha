/* Presentation only: existing forms, endpoints and permissions remain authoritative. */
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('aside.sidebar, aside.sa-sidebar');
    const header = document.querySelector('.topbar, .sa-topbar, .top');
    if (!sidebar || !header) return;
    sidebar.id ||= 'dnWorkspaceNavigation';
    const links = [...sidebar.querySelectorAll('a.nav-link, .nav a')];
    links.forEach(link => {
        link.title ||= link.textContent.trim();
        if (link.classList.contains('active')) link.setAttribute('aria-current', 'page');
    });
    const searchBox = document.createElement('div');
    searchBox.className = 'dn-nav-search';
    const search = document.createElement('input');
    search.type = 'search'; search.placeholder = 'Find a page…';
    search.setAttribute('aria-label', 'Find a navigation page');
    searchBox.append(search);
    const menu = sidebar.querySelector('.sidebar-menu, .sa-sidebar-menu, .nav');
    if (menu) menu.before(searchBox);
    const empty = document.createElement('p');
    empty.className = 'dn-nav-empty'; empty.textContent = 'No matching pages';
    empty.hidden = true; empty.setAttribute('role', 'status'); searchBox.append(empty);
    // A page matches when every word typed is in its name or its keywords ("invoice" finds My Plan and Invoices).
    // Search-only links (account pages, actions inside pages) appear only as results. While searching, a section
    // heading shows only when something under it matches; the first heading stays, as it holds the search button.
    const headings = [...sidebar.querySelectorAll('[data-nav-heading]')];
    const words = link => `${link.textContent} ${link.dataset.navKeywords || ''}`.toLocaleLowerCase();
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
        const searching = query.length > 0;
        sidebar.classList.toggle('dn-nav-searching', searching);
        links.forEach(link => {
            link.hidden = searching ? !query.every(word => words(link).includes(word)) : link.hasAttribute('data-nav-search-only');
        });
        headings.forEach((heading, index) => {
            let match = false;
            for (let next = heading.nextElementSibling; next && !next.hasAttribute('data-nav-heading') && !match; next = next.nextElementSibling) {
                match = [next, ...next.querySelectorAll('a.nav-link')].some(node => node.matches('a.nav-link') && !node.hidden);
            }
            heading.classList.toggle('dn-nav-nomatch', searching && !match && index > 0);
        });
        empty.hidden = links.some(link => !link.hidden);
    });
    // The business workspace brings its own button and collapses to an icon rail. Other panels hide the sidebar.
    const rail = document.body.classList.contains('dn-crm');
    let toggle = header.querySelector('.dn-menu-toggle');
    if (!toggle) {
        toggle = document.createElement('button');
        toggle.type = 'button'; toggle.className = 'dn-menu-toggle';
        toggle.textContent = '☰'; toggle.setAttribute('aria-label', 'Toggle navigation');
        const target = header.querySelector(':scope > div');
        (target || header).prepend(toggle);
    }
    toggle.setAttribute('aria-controls', sidebar.id);
    if (rail) {
        const icon = document.createElement('button');
        icon.type = 'button'; icon.className = 'dn-search-toggle';
        icon.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';
        icon.setAttribute('aria-label', 'Search pages'); icon.setAttribute('aria-expanded', 'false');
        sidebar.querySelector('.nav-section')?.append(icon);
        searchBox.hidden = true;
        icon.addEventListener('click', () => {
            searchBox.hidden = !searchBox.hidden;
            icon.setAttribute('aria-expanded', String(!searchBox.hidden));
            if (searchBox.hidden) { search.value = ''; search.dispatchEvent(new Event('input')); } else search.focus();
        });
        sidebar.querySelector('.nav-link.active')?.scrollIntoView({ block: 'nearest' });
        const scrolled = () => document.body.classList.toggle('is-scrolled', scrollY > 8);
        addEventListener('scroll', scrolled, { passive: true }); scrolled();
    }
    const backdrop = document.createElement('button');
    backdrop.className = 'dn-menu-backdrop'; backdrop.type = 'button';
    backdrop.setAttribute('aria-label', 'Close navigation'); document.body.append(backdrop);
    const sync = () => {
        const open = innerWidth < 1200 ? document.body.classList.contains('dn-menu-open') : !document.body.classList.contains('layout-collapsed');
        toggle.setAttribute('aria-expanded', String(open));
        sidebar.inert = !open && !(rail && innerWidth >= 1200);
    };
    const close = () => { document.body.classList.remove('dn-menu-open'); sync(); toggle.focus(); };
    toggle.addEventListener('click', () => {
        document.body.classList.toggle(innerWidth < 1200 ? 'dn-menu-open' : 'layout-collapsed'); sync();
        if (rail) {
            const mode = document.body.classList.contains('layout-collapsed') ? 'collapsed' : 'expanded';
            try { localStorage.setItem('dn.sidebar', document.body.dataset.sidebarPreference + ':' + mode); } catch { /* Not saved in private browsing. */ }
        }
        if (document.body.classList.contains('dn-menu-open')) search.focus();
    });
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.body.classList.contains('dn-menu-open')) close();
        if (event.key === 'Tab' && innerWidth < 1200 && document.body.classList.contains('dn-menu-open')) {
            const focusable = [...sidebar.querySelectorAll('a[href],button,input,[tabindex="0"]')].filter(node => !node.hidden && node.getClientRects().length);
            const first = focusable[0], last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
    });
    addEventListener('resize', sync); sync();
});

/* Busy buttons: once a form is sent, its button shows a spinner and a second click is ignored until the next page
   opens. Forms that stop the send themselves (confirm boxes, pages that save with fetch) are left alone, and so are
   downloads, forms that open in another tab, and anything marked data-no-busy. */
(() => {
    const download = /export|download|\.csv|\.pdf|\.xlsx|print/i;
    const reset = button => { button.classList.remove('is-loading'); button.removeAttribute('aria-busy'); };
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.dnBusy === '1') { event.preventDefault(); return; }
        const button = event.submitter;
        setTimeout(() => { // runs after every other submit handler, so a cancelled send is never marked busy
            if (event.defaultPrevented || form.hasAttribute('data-no-busy') || button?.hasAttribute('data-no-busy')) return;
            const target = button?.getAttribute('formtarget') || form.getAttribute('target') || '';
            if (target && target !== '_self') return;
            if (download.test(button?.getAttribute('formaction') || form.getAttribute('action') || '')) return;
            form.dataset.dnBusy = '1';
            if (button?.classList.contains('btn')) { button.classList.add('is-loading'); button.setAttribute('aria-busy', 'true'); }
            setTimeout(() => { delete form.dataset.dnBusy; if (button) reset(button); }, 10000); // e.g. a file download kept this page open
        });
    });
    addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-dn-busy]').forEach(form => delete form.dataset.dnBusy);
        document.querySelectorAll('.btn.is-loading').forEach(reset);
    });
})();

/* The "Get more with AI" card in the sidebar can be hidden for 30 days. */
(() => {
    const key = 'dn.promo.hiddenUntil';
    const hidden = () => { try { return Number(localStorage.getItem(key) || 0) > Date.now(); } catch { return false; } };
    const apply = () => document.querySelectorAll('.dn-promo').forEach(card => { card.hidden = hidden(); });
    document.addEventListener('click', event => {
        if (!event.target.closest('[data-dn-promo-close]')) return;
        try { localStorage.setItem(key, String(Date.now() + 30 * 864e5)); } catch { /* Private browsing: hidden for this page only. */ }
        document.querySelectorAll('.dn-promo').forEach(card => { card.hidden = true; });
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', apply); else apply();
})();
