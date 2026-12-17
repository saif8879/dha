// Reverb uses the same private Pusher channel protocol as the mobile inbox.
window.connectWhatsAppInbox = function ({ key, endpoint, port, channel, csrf, refresh, updateStatus }) {
    if (!key || !window.WebSocket) return;

    const local = location.protocol === 'http:' && ['localhost', '127.0.0.1'].includes(location.hostname);
    const base = local ? 'ws://127.0.0.1:' + port : (endpoint || 'wss://' + location.host);
    const url = base.replace(/\/$/, '') + '/app/' + encodeURIComponent(key) +
        '?protocol=7&client=dhanode-web&version=1.0&flash=false';
    let socket, retry, timeout, attempts = 0;
    let stopped = false;

    function connect() {
        if (stopped) return;
        const ws = socket = new WebSocket(url);
        const send = (event, data = {}) => ws.send(JSON.stringify({ event, data }));
        const watchdog = (ms) => {
            clearTimeout(timeout);
            timeout = setTimeout(() => ws.close(), ms);
        };
        watchdog(15000);
        ws.onmessage = async ({ data }) => {
            if (ws !== socket || stopped) return;
            try {
                const frame = JSON.parse(data);
                const payload = typeof frame.data === 'string' ? JSON.parse(frame.data) : frame.data;
                watchdog(125000);
                if (frame.event === 'pusher:connection_established') {
                    watchdog(15000);
                    const response = await fetch('/api/v1/broadcasting/auth', {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ socket_id: payload.socket_id, channel_name: channel }),
                    });
                    if (ws !== socket || ws.readyState !== WebSocket.OPEN) return;
                    if ([401, 403, 419].includes(response.status)) stopped = true;
                    if (!response.ok) return ws.close();
                    const { auth } = await response.json();
                    send('pusher:subscribe', { channel, auth });
                } else if (frame.event === 'pusher:ping') {
                    send('pusher:pong');
                } else if (frame.event === 'pusher:error') {
                    ws.close();
                } else if (frame.channel === channel) {
                    if (frame.event === 'pusher_internal:subscription_succeeded') {
                        attempts = 0;
                        refresh();
                    } else if (frame.event === 'whatsapp.message.created' || frame.event === 'social.inbox.updated') {
                        refresh();
                    } else if (frame.event === 'whatsapp.message.updated') {
                        updateStatus(payload.message);
                    }
                }
            } catch {
                ws.close();
            }
        };
        ws.onclose = () => {
            if (ws !== socket) return;
            clearTimeout(timeout);
            if (!stopped) retry = setTimeout(connect, Math.min(30000, 1000 * 2 ** attempts++));
        };
    }

    let closed = false;
    function stop() {
        stopped = true;
        clearTimeout(retry);
        clearTimeout(timeout);
        socket?.close();
    }
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && !closed) {
            stopped = false;
            connect();
        }
    });
    connect();

    // For a page that changes chats without reloading.
    return () => {
        closed = true;
        stop();
    };
};
