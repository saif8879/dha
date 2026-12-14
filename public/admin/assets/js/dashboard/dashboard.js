/* Owner CRM dashboard: date range, numbers, charts and background refresh. Every number comes from the server. */
(() => {
    const root = document.getElementById('crmDashboard');
    if (!root) return;
    const charts = window.DhanodeCharts, REFRESH = 120000;
    const PANELS = ['kpis', 'customers', 'assignment', 'conversion', 'sales', 'conversations'];
    const all = (selector, scope = root) => [...scope.querySelectorAll(selector)];
    let metrics = JSON.parse(document.getElementById('dashMetrics').textContent);

    const toQuery = ({ key, from, to }) => key === 'custom' ? { period: key, from, to } : { period: key };
    // The customer card has its own range. Until someone uses it, it follows the page.
    let range = toQuery(metrics.period), customerRange = null, newest = 0;

    const value = path => path.split('.').reduce((node, key) => node?.[key], metrics);
    const decimal = amount => String(Math.round(amount * 10) / 10);
    const formats = {
        number: amount => charts.number.format(amount ?? 0),
        rupees: amount => '₹' + charts.number.format(Math.round((amount ?? 0) / 100)),
        percent: amount => Math.round(amount ?? 0) + '%',
        percent1: amount => amount === null ? '—' : decimal(amount) + '%',
        duration(seconds) {
            if (seconds === null) return '—';
            if (seconds < 60) return decimal(seconds) + 's';
            const whole = Math.round(seconds);
            if (whole < 3600) return `${Math.floor(whole / 60)}m ${whole % 60}s`;
            if (whole < 86400) return `${Math.floor(whole / 3600)}h ${Math.floor(whole % 3600 / 60)}m`;
            return decimal(whole / 86400) + ' days';
        },
    };
    const ARROWS = { up: '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>', down: '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>', flat: '<path d="M5 12h14"/>' };

    function trend(node) {
        const path = node.dataset.trend;
        const data = path === 'conversion' ? { value: metrics.conversion.rate, change: metrics.conversion.change } : value(path);
        const direction = data.change === null ? (data.value > 0 ? 'new' : 'flat') : data.change > 0 ? 'up' : data.change < 0 ? 'down' : 'flat';
        const size = Math.abs(data.change ?? 0), amount = size < 10 ? decimal(size) : charts.number.format(Math.round(size));
        const text = { up: `+${amount}%`, down: `-${amount}%`, new: 'New', flat: '0%' }[direction];
        if (path !== 'kpis.ai_replies') node.dataset.comparison = metrics.period.comparison;
        node.className = `dash-trend is-${direction}`;
        node.title = direction === 'new' ? `Nothing to compare ${node.dataset.comparison}` : `${text} ${node.dataset.comparison}`;
        node.querySelector('[data-trend-text]').textContent = text;
        node.querySelector('svg').innerHTML = ARROWS[direction] || ARROWS.up;
    }

    function numbers() {
        all('[data-value]').forEach(node => {
            node.textContent = formats[node.dataset.format || 'number'](value(node.dataset.value));
            node.style.setProperty('--chars', node.textContent.length);
        });
        all('[data-trend]').forEach(trend);
        all('[data-progress]').forEach(bar => {
            const amount = value(bar.dataset.progress);
            bar.setAttribute('aria-valuenow', amount);
            bar.firstElementChild.style.width = Math.min(100, amount) + '%';
        });
        root.querySelector('[data-updated]').textContent = `Updated ${metrics.updated_at}`;
        root.querySelector('[data-comparison-label]').textContent = metrics.period.comparison;
        root.querySelector('[data-period-text]').textContent = metrics.period.label;
    }

    function pictures() {
        const { customers, assignment, sales, conversations } = metrics;
        const at = name => root.querySelector(`[data-chart="${name}"]`);
        charts.line(at('customers'), customers.trend);
        charts.bars(at('sales'), sales.trend);
        charts.ring(at('assignment'), [
            { label: 'Assigned', value: assignment.assigned, color: 'url(#dashRing)' },
            { label: 'Unassigned', value: assignment.unassigned, color: 'var(--dash-soft)' },
        ], { thickness: 18, name: `${Math.round(assignment.rate)}% of leads are assigned` });
        const colors = { whatsapp: '#66abfb', instagram: '#0a6cff', meta: '#0b3f9e' };
        charts.ring(at('conversations'), conversations.channels.map(channel => ({ label: channel.label, value: channel.total, color: colors[channel.key] })),
            { thickness: 13, name: conversations.channels.map(channel => `${channel.label} ${channel.total}`).join(', ') });
    }

    function menu(name, period) {
        const box = root.querySelector(`[data-period-menu="${name}"]`);
        box.querySelector('[data-period-label]').textContent = period.label;
        box.querySelector('[data-bs-toggle]').setAttribute('aria-label', `Date range: ${period.label}`);
        all('[data-period]', box).forEach(item => item.classList.toggle('active', item.dataset.period === period.key));
        const form = box.querySelector('[data-custom-range]');
        if (!form) return;
        form.hidden = period.key !== 'custom';
        form.elements.from.value = period.from;
        form.elements.to.value = period.to;
    }

    function address(query) {
        const url = new URL(location.href);
        ['period', 'from', 'to'].forEach(key => url.searchParams.delete(key));
        if (query.period !== 'last_7_days') Object.entries(query).forEach(([key, text]) => url.searchParams.set(key, text));
        history.replaceState(history.state, '', url);
    }

    async function load(query) {
        const response = await fetch(`${root.dataset.metricsUrl}?${new URLSearchParams(query)}`, { headers: { Accept: 'application/json' } });
        if (response.redirected || [401, 419].includes(response.status)) throw new Error('Your session has ended. Reload the page and sign in again.');
        const answer = await response.json().catch(() => ({}));
        if (response.status === 422) throw new Error(Object.values(answer.errors || {})[0]?.[0] || answer.message);
        if (!response.ok) throw new Error('The dashboard numbers could not be updated.');
        return answer;
    }

    const busy = (names, on) => names.forEach(name => root.querySelector(`[data-panel="${name}"]`).classList.toggle('is-loading', on));
    const banner = root.querySelector('[data-metrics-error]');
    let retry = null;
    function fail(error, again) {
        banner.querySelector('span').textContent = error instanceof TypeError ? 'No connection. The numbers shown may be old.' : error.message;
        retry = again;
        banner.hidden = false;
    }
    banner.querySelector('[data-retry]').addEventListener('click', () => retry?.());

    /** Only the newest request may change the page, in whatever order the answers arrive. */
    async function refresh(query = range, quiet = false) {
        const turn = ++newest;
        if (!quiet) busy(PANELS, true);
        try {
            // A background refresh keeps the customer card's own range. Choosing a page range resets it.
            const own = quiet ? customerRange : null;
            const [answer, card] = await Promise.all([load(query), own && load(own)]);
            if (turn !== newest) return;
            metrics = answer;
            range = query;
            customerRange = own;
            if (card) metrics.customers = card.customers; else menu('customers', metrics.period);
            menu('all', metrics.period);
            banner.hidden = true;
            address(query);
            numbers();
            pictures();
        } catch (error) {
            if (turn === newest) fail(error, () => refresh(query, quiet));
        } finally {
            if (turn === newest) busy(PANELS, false);
        }
    }

    async function customers(query) {
        const turn = ++newest;
        busy(PANELS, false);
        busy(['customers'], true);
        try {
            const answer = await load(query);
            if (turn !== newest) return;
            metrics.customers = answer.customers;
            customerRange = query;
            banner.hidden = true;
            menu('customers', answer.period);
            numbers();
            charts.line(root.querySelector('[data-chart="customers"]'), metrics.customers.trend);
        } catch (error) {
            if (turn === newest) fail(error, () => customers(query));
        } finally {
            if (turn === newest) busy(['customers'], false);
        }
    }

    all('[data-period-menu]').forEach(box => {
        const change = box.dataset.periodMenu === 'all' ? query => refresh(query) : customers;
        const form = box.querySelector('[data-custom-range]');
        const close = () => bootstrap.Dropdown.getOrCreateInstance(box.querySelector('[data-bs-toggle]')).hide();
        all('[data-period]', box).forEach(item => item.addEventListener('click', () => {
            if (item.dataset.period === 'custom') {
                form.hidden = false;
                form.elements.from.focus();
                return;
            }
            close();
            change({ period: item.dataset.period });
        }));
        form?.addEventListener('submit', event => {
            event.preventDefault();
            const { from, to } = form.elements, problem = form.querySelector('.dash-range-error');
            let message = '';
            if (!from.value || !to.value) message = 'Choose both dates.';
            else if (from.value > to.value) message = 'The end date must be on or after the start date.';
            else if (to.value > to.max) message = 'The end date cannot be in the future.';
            problem.textContent = message;
            problem.hidden = !message;
            if (message) return;
            close();
            change({ period: 'custom', from: from.value, to: to.value });
        });
    });

    function toast(message, { url, warning = false } = {}) {
        const note = document.createElement('div'), text = document.createElement('span');
        note.className = `dash-toast${warning ? ' is-warning' : ''}`;
        text.textContent = message;
        note.append(text);
        if (url) {
            const link = document.createElement('a');
            link.href = url;
            link.textContent = 'Open lead';
            note.append(link);
        }
        root.querySelector('[data-toasts]').append(note);
        setTimeout(() => note.remove(), 7000);
    }

    all('[data-show]').forEach(button => button.addEventListener('click', () => {
        root.dataset.view = button.dataset.show;
        all('[data-show]').forEach(other => other.setAttribute('aria-pressed', String(other === button)));
    }));
    all('[data-bs-toggle="tooltip"]').forEach(node => new bootstrap.Tooltip(node));

    let last = Date.now();
    const tick = () => {
        if (document.hidden || Date.now() - last < REFRESH) return;
        last = Date.now();
        refresh(range, true);
    };
    setInterval(tick, 15000);
    document.addEventListener('visibilitychange', tick);

    numbers();
    pictures();
    window.DhanodeLeadForm({
        onSaved(answer) {
            toast(answer.message, { url: answer.url, warning: answer.duplicate });
            refresh(range, true);
        },
    });
    window.DhanodeInbox({ root: document.getElementById('dashInbox'), unread: root.querySelector('[data-unread]') });
})();
