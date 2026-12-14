/* Live inbox beside the dashboard. It uses the WhatsApp inbox page's own endpoints, so both always show the same chats. */
window.DhanodeInbox = function ({ root, unread }) {
    if (!root) return;
    const find = name => root.querySelector(`[data-${name}]`);
    const list = find('list'), chat = find('chat'), thread = find('messages'), live = find('live'), composer = find('composer');
    const filters = [...root.querySelectorAll('[data-channel]')];
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const number = new Intl.NumberFormat('en-IN');
    const LABELS = { replied: 'Replied', qualified: 'Qualified', follow_up: 'Follow-up' };
    const ZONE = { timeZone: 'Asia/Kolkata' };
    const phone = matchMedia('(max-width: 767.98px)');
    const realtime = JSON.parse(document.getElementById('dashRealtime')?.textContent || 'null');

    let channel = 'all', chats = [], current = null, listTurn = 0;
    // The open chat: whether a person opened it, the newest message shown, and the live connection.
    let opened = false, lastId = 0, previous = null, reading = false, again = false, disconnect = null;

    function make(tag, className = '', text = null) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== null) node.textContent = text;
        return node;
    }
    function note(text, label = '', action = null) {
        const box = make('div', 'dash-inbox-note', text);
        if (!label) return box;
        const button = make(typeof action === 'string' ? 'a' : 'button', '', label);
        if (typeof action === 'string') button.href = action;
        else { button.type = 'button'; button.addEventListener('click', action); }
        box.append(button);
        return box;
    }
    async function get(url) {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok || response.redirected) throw new Error(String(response.status));
        return response.json();
    }
    function status(online) {
        const text = online ? 'Live' : 'Offline';
        live.className = `dash-live ${online ? 'is-live' : 'is-offline'}`;
        if (live.lastElementChild.textContent !== text) live.lastElementChild.textContent = text;
    }

    /* Conversation list */
    function ago(iso) {
        if (!iso) return '';
        const minutes = Math.max(0, Math.floor((Date.now() - new Date(iso)) / 60000));
        if (minutes < 1) return 'now';
        if (minutes < 60) return `${minutes}m`;
        if (minutes < 1440) return `${Math.floor(minutes / 60)}h`;
        return minutes < 10080 ? `${Math.floor(minutes / 1440)}d` : new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', ...ZONE });
    }
    function person(item) {
        const circle = make('span', `dash-person tone-${item.tone}`, item.initials);
        if (item.avatar_url?.startsWith('https://')) {
            const photo = make('img');
            photo.alt = '';
            photo.loading = 'lazy';
            photo.referrerPolicy = 'no-referrer';
            photo.onerror = () => photo.remove();
            photo.src = item.avatar_url;
            circle.append(photo);
        }
        return circle;
    }
    function row(item) {
        const button = make('button', 'dash-conversation');
        button.type = 'button';
        button.dataset.id = item.id;
        if (current?.id === item.id) button.setAttribute('aria-current', 'true');
        const main = make('span', 'dash-conversation-main'), name = make('span', 'dash-conversation-name'), side = make('span', 'dash-conversation-side');
        name.append(make('span', '', item.name));
        if (item.unread) {
            const badge = make('span', 'dash-unread', item.unread > 99 ? '99+' : String(item.unread));
            badge.append(make('span', 'visually-hidden', ' unread'));
            name.append(badge);
        }
        const topic = make('span', 'dash-conversation-topic', `${item.source} · ${item.topic}`), time = make('time', '', ago(item.last_message_at));
        topic.title = item.topic;
        time.dateTime = item.last_message_at || '';
        time.title = item.last_message_title;
        main.append(name, topic);
        side.append(time, make('span', `dash-status is-${item.status}`, LABELS[item.status]));
        button.append(person(item), main, side);
        button.addEventListener('click', () => open(item, true));
        return button;
    }
    function drawList() {
        if (!chats.length) {
            const label = filters.find(button => button.dataset.channel === channel).dataset.label;
            return list.replaceChildren(channel === 'all'
                ? note('No open conversations yet. New customer chats appear here.', 'Connect WhatsApp', root.dataset.connectUrl)
                : note(`No open ${label} conversations.`));
        }
        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.id : null, top = list.scrollTop;
        list.replaceChildren(...chats.map(row));
        list.scrollTop = top;
        if (focused) list.querySelector(`[data-id="${CSS.escape(focused)}"]`)?.focus({ preventScroll: true });
    }
    async function refreshList(changed = false) {
        const turn = ++listTurn;
        try {
            const answer = await get(`${root.dataset.listUrl}?channel=${channel}`);
            if (turn !== listTurn) return;
            status(true);
            answer.filters.forEach(filter => {
                const button = filters.find(other => other.dataset.channel === filter.key);
                button.dataset.label = filter.label;
                button.textContent = `${filter.label} (${number.format(filter.total)})`;
            });
            chats = answer.conversations;
            if (channel === 'all') {
                const waiting = chats.reduce((sum, item) => sum + item.unread, 0);
                unread.hidden = !waiting;
                unread.textContent = waiting > 99 ? '99+' : waiting;
            }
            const fresh = current && chats.find(item => item.id === current.id);
            if (fresh) {
                current = fresh;
                heading();
            } else if (changed || !current) {
                close();
                // Show the newest chat straight away, but leave it unread until someone opens it.
                if (chats.length && !phone.matches) open(chats[0], false);
            }
            drawList();
        } catch {
            if (turn !== listTurn) return;
            status(false);
            if (!chats.length || changed) list.replaceChildren(note('Conversations could not be loaded.', 'Try again', () => refreshList(true)));
        } finally {
            if (turn === listTurn) list.setAttribute('aria-busy', 'false');
        }
    }

    /* Open chat */
    const clock = date => date.toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit', ...ZONE });
    const day = date => date.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', ...ZONE });
    const nearEnd = () => thread.scrollHeight - thread.scrollTop - thread.clientHeight < 90;
    const toEnd = () => { thread.scrollTop = thread.scrollHeight; };

    function wait(seconds) {
        if (seconds < 60) return `${seconds}s`;
        if (seconds < 3600) return `${Math.round(seconds / 60)}m`;
        return seconds < 86400 ? `${Math.round(seconds / 3600)}h` : `${Math.round(seconds / 86400)}d`;
    }
    function media(message) {
        const link = make('a', '', `Open ${message.message_type}`);
        link.href = message.media_url;
        link.target = '_blank';
        link.rel = 'noopener';
        if (!['image', 'sticker'].includes(message.message_type)) return link;
        const photo = make('img'), stick = nearEnd();
        photo.alt = 'Photo in this chat';
        photo.onerror = () => { link.textContent = 'Photo is not available'; };
        photo.onload = () => { if (stick) toEnd(); };
        photo.src = message.media_url;
        link.replaceChildren(photo);
        return link;
    }
    function aiMark(seconds) {
        const mark = make('span', 'ai');
        mark.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 10-12h-7z"/></svg>';
        mark.append(seconds === null ? 'AI reply' : `AI · replied in ${wait(seconds)}`);
        return mark;
    }
    function bubble(message) {
        if (thread.querySelector(`[data-message="${message.id}"]`)) return;
        const sent = new Date(message.created_at), out = message.direction === 'outbound', failed = message.status === 'failed';
        if (!previous || day(previous.date) !== day(sent)) thread.append(make('span', 'dash-day', day(sent) === day(new Date()) ? 'Today' : day(sent)));
        const box = make('div', `dash-bubble${out ? ' is-out' : ''}${failed ? ' is-failed' : ''}`), meta = make('div', 'dash-bubble-meta');
        box.dataset.message = message.id;
        box.dataset.publicId = message.public_id;
        if (message.media_url) box.append(media(message));
        if (message.text_body) box.append(make('p', '', message.text_body));
        if (out && message.sender_type === 'ai') meta.append(aiMark(previous?.direction === 'inbound' ? Math.max(0, Math.round((sent - previous.date) / 1000)) : null));
        const time = make('time', '', (failed ? 'Not delivered · ' : '') + clock(sent));
        time.dateTime = message.created_at;
        meta.append(time);
        box.append(meta);
        thread.append(box);
        previous = { direction: message.direction, date: sent };
        lastId = Math.max(lastId, Number(message.id));
    }
    function heading() {
        find('chat-name').textContent = current.name;
        find('chat-mode').textContent = current.mode === 'ai' ? '· AI replying' : '· Team replying';
        find('chat-open').href = current.inbox_url;
    }
    function close() {
        disconnect?.();
        disconnect = null;
        current = null;
        opened = false;
        chat.hidden = true;
        root.classList.remove('is-reading');
    }
    async function open(item, byPerson) {
        if (byPerson && phone.matches) root.classList.add('is-reading');
        if (current?.id === item.id) { if (byPerson) markRead(); return; }
        disconnect?.();
        disconnect = null;
        current = item;
        opened = byPerson;
        chat.hidden = false;
        heading();
        resetComposer();
        list.querySelectorAll('.dash-conversation').forEach(node => {
            if (node.dataset.id === item.id) node.setAttribute('aria-current', 'true');
            else node.removeAttribute('aria-current');
        });
        await readMessages(true);
        if (current?.id !== item.id) return;
        if (byPerson) refreshList();
        if (realtime?.key && window.connectWhatsAppInbox) {
            disconnect = window.connectWhatsAppInbox({
                ...realtime, channel: item.channel_name, csrf,
                refresh: () => readMessages(),
                updateStatus(message) {
                    if (message.status === 'failed') thread.querySelector(`[data-public-id="${CSS.escape(message.public_id)}"]`)?.classList.add('is-failed');
                },
            });
        }
    }
    /** The server marks the chat read on every load, unless it is only a preview. */
    async function readMessages(first = false) {
        if (!current) return;
        if (first) {
            lastId = 0;
            previous = null;
            thread.replaceChildren(note('Loading messages…'));
        } else if (reading || !previous && thread.querySelector('.dash-inbox-note button')) {
            again = reading;
            return;
        }
        reading = true;
        const item = current;
        try {
            const answer = await get(`${item.messages_url}?${first ? 'latest=1' : `after_id=${lastId}`}${opened ? '' : '&preview=1'}`);
            if (current?.id !== item.id) return;
            const stick = first || nearEnd();
            if (first) thread.replaceChildren();
            if (answer.messages.length) thread.querySelector('.dash-inbox-note')?.remove();
            else if (first) thread.append(note('No messages in this chat yet.'));
            answer.messages.forEach(bubble);
            if (stick && answer.messages.length) toEnd();
        } catch {
            if (first && current?.id === item.id) thread.replaceChildren(note('Messages could not be loaded.', 'Try again', () => readMessages(true)));
        } finally {
            if (current?.id === item.id || !current) {
                reading = false;
                if (again) { again = false; readMessages(); }
            }
        }
    }
    async function markRead() {
        if (opened || !current) return;
        opened = true;
        try {
            await fetch(current.read_url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
            refreshList();
        } catch { /* The next message check marks it read. */ }
    }

    /* Reply box */
    const text = find('text'), file = find('file'), attachment = find('attachment'), problem = find('composer-error'), panel = find('emoji-panel'), smile = find('emoji-toggle');
    const grow = () => { text.style.height = 'auto'; text.style.height = Math.min(104, text.scrollHeight) + 'px'; };
    const showFile = () => { attachment.hidden = !file.files[0]; attachment.querySelector('span').textContent = file.files[0]?.name || ''; };
    const emoji = shown => { panel.hidden = !shown; smile.setAttribute('aria-expanded', String(shown)); };
    function resetComposer() {
        if (!composer) return;
        text.value = '';
        text.style.height = '';
        file.value = '';
        problem.hidden = true;
        showFile();
        emoji(false);
    }
    function explain(response, answer) {
        if (response.status === 419) return 'Your session has ended. Reload the page and sign in again.';
        if (response.status >= 500) return 'WhatsApp did not accept the message. Check that the number is still connected, then try again.';
        return Object.values(answer.errors || {})[0]?.[0] || answer.message || 'The message was not sent. Please try again.';
    }
    async function send(event) {
        event.preventDefault();
        const button = composer.querySelector('.dash-send'), words = text.value.trim(), item = current, body = new FormData();
        if (button.disabled || !item) return;
        if (!words && !file.files[0]) return text.focus();
        if (file.files[0]) {
            body.append('file', file.files[0]);
            body.append('caption', words);
        } else body.append('text', words);
        button.disabled = true;
        problem.hidden = true;
        try {
            const response = await fetch(item.send_url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body });
            const answer = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(explain(response, answer));
            // Another chat may have been opened while this message was being sent.
            if (current?.id === item.id) {
                thread.querySelector('.dash-inbox-note')?.remove();
                resetComposer();
                // Loads anything the customer wrote meanwhile too, in the right order.
                await readMessages();
                bubble(answer.message);
                toEnd();
                text.focus();
            }
            refreshList();
        } catch (error) {
            if (current?.id === item.id) {
                problem.textContent = error instanceof TypeError ? 'No connection. Your message was not sent.' : error.message;
                problem.hidden = false;
            }
        } finally {
            button.disabled = false;
        }
    }

    if (composer) {
        ['😀', '😊', '🙂', '😍', '😅', '🤔', '😢', '🤝', '🙏', '👍', '👌', '👏', '🙌', '💪', '👋', '🎉', '✅', '⭐', '🔥', '💙', '❤️', '🎁', '📞', '📍', '📅', '⏰', '🏠', '🚗', '🛒', '💳', '💰', '📷'].forEach(symbol => {
            const button = make('button', '', symbol);
            button.type = 'button';
            button.setAttribute('aria-label', `Insert ${symbol}`);
            button.addEventListener('click', () => {
                text.setRangeText(symbol, text.selectionStart, text.selectionEnd, 'end');
                grow();
                emoji(false);
                text.focus();
            });
            panel.append(button);
        });
        smile.addEventListener('click', () => emoji(panel.hidden));
        document.addEventListener('click', event => { if (!panel.hidden && !composer.contains(event.target)) emoji(false); });
        composer.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { emoji(false); smile.focus(); } });
        find('attach').addEventListener('click', () => file.click());
        file.addEventListener('change', () => { problem.hidden = true; showFile(); });
        attachment.querySelector('button').addEventListener('click', () => { file.value = ''; showFile(); text.focus(); });
        text.addEventListener('input', grow);
        text.addEventListener('focus', markRead);
        text.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing) return;
            event.preventDefault();
            composer.requestSubmit();
        });
        composer.addEventListener('submit', send);
    }

    filters.forEach(button => button.addEventListener('click', () => {
        channel = button.dataset.channel;
        filters.forEach(other => other.setAttribute('aria-pressed', String(other === button)));
        list.scrollTop = 0;
        list.setAttribute('aria-busy', 'true');
        refreshList(true);
    }));
    find('chat-back').addEventListener('click', () => {
        root.classList.remove('is-reading');
        list.querySelector('[aria-current]')?.focus();
    });
    thread.addEventListener('pointerdown', markRead);

    const visible = action => () => { if (!document.hidden) action(); };
    setInterval(visible(() => readMessages()), 4000);
    setInterval(visible(() => refreshList()), 10000);
    document.addEventListener('visibilitychange', visible(() => { refreshList(); readMessages(); }));
    addEventListener('offline', () => status(false));
    addEventListener('online', () => refreshList());
    refreshList();
};
