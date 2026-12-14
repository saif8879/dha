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
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        links.forEach(link => { link.hidden = !link.textContent.toLocaleLowerCase().includes(query); });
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
