/* Small SVG charts for the CRM dashboard: line, grouped bars and ring. Drawn at the real pixel width, so text never stretches. */
window.DhanodeCharts = (() => {
    const NS = 'http://www.w3.org/2000/svg';
    const number = new Intl.NumberFormat('en-IN');
    const drawn = new WeakMap();

    const el = (name, attributes = {}, parent = null, text = null) => {
        const node = document.createElementNS(NS, name);
        for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
        if (text !== null) node.textContent = text;
        parent?.append(node);
        return node;
    };

    const trim = (value, digits = 1) => String(Number(value.toFixed(digits)));
    const compact = value => {
        if (value >= 1e7) return trim(value / 1e7, 2) + 'Cr';
        if (value >= 1e5) return trim(value / 1e5, 2) + 'L';
        return value >= 1000 ? trim(value / 1000, 2) + 'K' : String(value);
    };

    /** Round steps of whole numbers, because every chart here counts people, leads or chats. */
    function scale(low, high, wanted = 4) {
        if (low === high) { low = Math.max(0, low - 2); high += 2; }
        const raw = Math.max(1, (high - low) / wanted);
        const power = 10 ** Math.floor(Math.log10(raw));
        const step = [1, 2, 2.5, 5, 10].map(n => n * power).find(n => n >= raw && Number.isInteger(n));
        const from = Math.floor(low / step) * step, to = Math.ceil(high / step) * step;
        const ticks = [];
        for (let tick = from; tick <= to; tick += step) ticks.push(tick);
        return { from, to, ticks };
    }

    /** A smooth curve that never swings above or below its own points (monotone cubic). */
    function curve(points) {
        const slope = points.slice(1).map((p, i) => (p.y - points[i].y) / (p.x - points[i].x));
        const tangent = points.map((_, i) => {
            if (i === 0) return slope[0];
            if (i === points.length - 1) return slope[i - 1];
            return slope[i - 1] * slope[i] <= 0 ? 0 : 2 * slope[i - 1] * slope[i] / (slope[i - 1] + slope[i]);
        });
        return points.reduce((path, p, i) => {
            if (i === 0) return `M${p.x},${p.y}`;
            const before = points[i - 1], third = (p.x - before.x) / 3;
            return `${path}C${before.x + third},${before.y + tangent[i - 1] * third} ${p.x - third},${p.y - tangent[i] * third} ${p.x},${p.y}`;
        }, '');
    }

    function tooltip(host) {
        const box = document.createElement('div');
        box.className = 'dash-tooltip';
        box.hidden = true;
        box.setAttribute('role', 'status');
        host.append(box);
        return {
            /** Sits above the point, or beside it when "beside" gives the space to keep free. */
            show(title, rows, x, y, beside = 0) {
                box.replaceChildren();
                const heading = document.createElement('b');
                heading.textContent = title;
                box.append(heading);
                for (const [tone, label, value] of rows) {
                    const row = document.createElement('span'), amount = document.createElement('strong');
                    if (tone) {
                        const dot = document.createElement('i');
                        dot.className = `dash-dot is-${tone}`;
                        row.append(dot);
                    }
                    amount.textContent = number.format(value);
                    row.append(label, amount);
                    box.append(row);
                }
                box.hidden = false;
                const last = host.clientWidth - box.offsetWidth;
                let left = Math.min(Math.max(0, x - box.offsetWidth / 2), last), top = y - box.offsetHeight - 12;
                if (beside) {
                    left = x + beside > last ? Math.max(0, x - beside - box.offsetWidth) : x + beside;
                    top = Math.max(0, y);
                } else if (top < -30) top = y + 16;
                box.style.transform = `translate(${left}px, ${top}px)`;
            },
            hide() { box.hidden = true; },
        };
    }

    function empty(host, text) {
        const note = document.createElement('p');
        note.className = 'dash-chart-empty';
        note.textContent = text;
        host.append(note);
    }

    /** The same numbers as a table, for screen readers. */
    function table(host, head, rows) {
        // A table ignores the tiny hidden size, so the box around it is what gets hidden.
        const box = document.createElement('div'), sheet = document.createElement('table');
        box.className = 'visually-hidden';
        const add = (cells, tag) => {
            const line = sheet.insertRow();
            cells.forEach(text => {
                const cell = document.createElement(tag);
                cell.textContent = text;
                line.append(cell);
            });
        };
        add(head, 'th');
        rows.forEach(row => add(row, 'td'));
        box.append(sheet);
        host.append(box);
    }

    /** Pointer, touch and arrow keys all pick the nearest step. */
    function explore(svg, steps, at, pick, clear) {
        let active = -1;
        const choose = index => { active = Math.max(0, Math.min(steps - 1, index)); pick(active); };
        const point = event => choose(at(event.clientX - svg.getBoundingClientRect().left));
        svg.setAttribute('tabindex', '0');
        svg.addEventListener('pointermove', point);
        svg.addEventListener('pointerdown', point);
        svg.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') clear(); });
        svg.addEventListener('blur', clear);
        svg.addEventListener('keydown', event => {
            if (event.key === 'Escape') return clear();
            if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
            event.preventDefault();
            choose(active < 0 ? steps - 1 : active + (event.key === 'ArrowRight' ? 1 : -1));
        });
    }

    /** Shows only as many date labels as fit. */
    function labels(svg, points, y, width) {
        const widest = Math.max(...points.map(p => p.label.length)) * 7.2 + 12;
        const every = Math.ceil(points.length * widest / width);
        points.forEach((p, i) => {
            if ((points.length - 1 - i) % every === 0) el('text', { x: p.x, y, 'text-anchor': 'middle' }, svg, p.label);
        });
    }

    function frame(host, name) {
        host.replaceChildren();
        const width = host.clientWidth, height = host.clientHeight;
        return { width, height, svg: el('svg', { width, height, viewBox: `0 0 ${width} ${height}`, role: 'img', 'aria-label': name }, host) };
    }

    function grid(svg, ticks, y, left, right) {
        ticks.forEach(tick => {
            el('line', { class: 'grid', x1: left, x2: right, y1: y(tick), y2: y(tick) }, svg);
            el('text', { x: left - 11, y: y(tick) + 4, 'text-anchor': 'end' }, svg, compact(tick));
        });
    }

    function line(host, data) {
        const { width, height, svg } = frame(host, 'Line chart of total customers. Use the left and right arrow keys to read each day.');
        if (width < 60) return;
        if (!data.some(p => p.value)) { svg.remove(); return empty(host, 'No customers saved yet'); }
        const values = data.map(p => p.value), { from, to, ticks } = scale(Math.min(...values), Math.max(...values));
        const left = 12 + Math.max(...ticks.map(t => compact(t).length)) * 7.6, right = 12, top = 10, bottom = height - 28;
        const y = value => bottom - (value - from) / (to - from) * (bottom - top);
        const many = data.length > 1, room = width - left - right;
        const inset = many ? 14 : room / 2, gap = many ? (room - inset) / (data.length - 1) : 0;
        const points = data.map((p, i) => ({ ...p, x: left + inset + i * gap, y: y(p.value) }));
        grid(svg, ticks, y, left, width - right + 4);
        if (many) {
            const fade = el('linearGradient', { id: 'dashArea', x1: 0, y1: 0, x2: 0, y2: 1 }, el('defs', {}, svg));
            el('stop', { offset: 0, 'stop-color': '#4a96ff', 'stop-opacity': .62 }, fade);
            el('stop', { offset: 1, 'stop-color': '#9cc8ff', 'stop-opacity': .12 }, fade);
            const path = curve(points);
            el('path', { d: `${path}L${points[points.length - 1].x},${bottom}L${points[0].x},${bottom}Z`, fill: 'url(#dashArea)' }, svg);
            el('path', { class: 'line', d: path }, svg);
        }
        labels(svg, points, height - 6, width - left);
        const cross = el('line', { class: 'cross', y1: top, y2: bottom, visibility: 'hidden' }, svg);
        const resting = points.length > 14 ? 0 : 4.6;
        const dots = points.map(p => el('circle', { class: 'point', cx: p.x, cy: p.y, r: resting, visibility: resting ? 'visible' : 'hidden' }, svg));
        const tip = tooltip(host);
        const clear = () => {
            tip.hide();
            cross.setAttribute('visibility', 'hidden');
            dots.forEach(dot => {
                dot.classList.remove('is-active');
                dot.setAttribute('r', resting);
                dot.setAttribute('visibility', resting ? 'visible' : 'hidden');
            });
        };
        explore(svg, points.length, x => gap ? Math.round((x - left - inset) / gap) : 0, i => {
            clear();
            const p = points[i];
            dots[i].classList.add('is-active');
            dots[i].setAttribute('r', 5.6);
            dots[i].setAttribute('visibility', 'visible');
            cross.setAttribute('x1', p.x);
            cross.setAttribute('x2', p.x);
            cross.setAttribute('visibility', 'visible');
            tip.show(p.title, [['strong', 'Customers', p.value], [null, 'New', p.new]], p.x, p.y);
        }, clear);
        table(host, ['Date', 'Total customers', 'New customers'], data.map(p => [p.title, p.value, p.new]));
    }

    function bars(host, data) {
        const { width, height, svg } = frame(host, 'Bar chart of new leads and won conversions. Use the left and right arrow keys to read each day.');
        if (width < 60) return;
        const highest = Math.max(...data.flatMap(p => [p.leads, p.won]));
        const { to, ticks } = scale(0, Math.max(4, highest), 5);
        const left = 14 + Math.max(...ticks.map(t => compact(t).length)) * 7.6, right = 4, top = 9, bottom = height - 27;
        const y = value => bottom - value / to * (bottom - top), gap = (width - left - right) / data.length;
        grid(svg, ticks, y, left, width - right);
        const points = data.map((p, i) => ({ ...p, x: left + gap * (i + .5) }));
        labels(svg, points, height - 5, width - left);
        if (!highest) empty(host, 'No lead or conversion activity in this period');
        const band = el('rect', { class: 'band', y: top, width: gap, height: bottom - top, rx: 6, visibility: 'hidden' }, svg);
        const bar = Math.max(2, Math.min(21, gap * .38)), space = data.length > 14 ? 1 : 2;
        const column = (x, value, tone) => {
            if (!value) return;
            const tall = Math.max(2, bottom - y(value)), round = Math.min(4, bar / 2, tall);
            el('path', { class: `bar-${tone}`, d: `M${x},${bottom}v${-(tall - round)}q0,${-round} ${round},${-round}h${bar - 2 * round}q${round},0 ${round},${round}v${tall - round}z` }, svg);
        };
        points.forEach(p => {
            column(p.x - bar - space / 2, p.leads, 'strong');
            column(p.x + space / 2, p.won, 'soft');
        });
        const tip = tooltip(host);
        const clear = () => { tip.hide(); band.setAttribute('visibility', 'hidden'); };
        explore(svg, points.length, x => Math.floor((x - left) / gap), i => {
            const p = points[i];
            band.setAttribute('x', p.x - gap / 2);
            band.setAttribute('visibility', 'visible');
            tip.show(p.title, [['strong', 'Leads', p.leads], ['soft', 'Won', p.won]], p.x, Math.min(y(Math.max(p.leads, p.won)), height / 2), gap / 2 + 6);
        }, clear);
        table(host, ['Date', 'New leads', 'Won'], data.map(p => [p.title, p.leads, p.won]));
    }

    /** Parts of a whole. Each part starts where the one before it ended, from the top. */
    function ring(host, parts, { thickness = 17, name }) {
        host.querySelector('svg.ring')?.remove();
        host.querySelector('.dash-tooltip')?.remove();
        const size = host.clientWidth || 142, radius = (size - thickness) / 2, around = 2 * Math.PI * radius;
        const svg = el('svg', { class: 'ring', viewBox: `0 0 ${size} ${size}`, role: 'img', 'aria-label': name });
        host.prepend(svg);
        const base = { cx: size / 2, cy: size / 2, r: radius, 'stroke-width': thickness };
        el('circle', { ...base, style: 'stroke:var(--dash-track)' }, svg);
        const shown = parts.filter(part => part.value);
        const total = shown.reduce((sum, part) => sum + part.value, 0);
        const tip = tooltip(host), space = shown.length > 1 ? 2 : 0;
        let start = 0;
        for (const part of shown) {
            const length = part.value / total * around;
            const arc = el('circle', {
                ...base, class: 'arc', style: `stroke:${part.color}`,
                'stroke-dasharray': `${Math.max(1, length - space)} ${around}`, 'stroke-dashoffset': -start,
                transform: `rotate(-90 ${size / 2} ${size / 2})`,
            }, svg);
            arc.addEventListener('pointerenter', () => tip.show(`${trim(part.value / total * 100)}%`, [[null, part.label, part.value]], size / 2, 18));
            arc.addEventListener('pointerleave', tip.hide);
            start += length;
        }
    }

    /** Draws now and again whenever the card changes width. */
    function keep(host, draw) {
        drawn.get(host)?.disconnect();
        let width = host.clientWidth;
        draw();
        const watcher = new ResizeObserver(() => {
            if (Math.abs(host.clientWidth - width) <= 1) return;
            width = host.clientWidth;
            draw();
        });
        watcher.observe(host);
        drawn.set(host, watcher);
    }

    return {
        number,
        line: (host, data) => keep(host, () => line(host, data)),
        bars: (host, data) => keep(host, () => bars(host, data)),
        ring: (host, parts, options) => keep(host, () => ring(host, parts, options)),
    };
})();
