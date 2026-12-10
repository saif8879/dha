import express from 'express';
import makeWASocket, {
  DisconnectReason,
  fetchLatestBaileysVersion,
  useMultiFileAuthState,
} from '@whiskeysockets/baileys';
import pino from 'pino';
import fs from 'node:fs';
import path from 'node:path';
import { timingSafeEqual } from 'node:crypto';

const app = express();
const port = Number(process.env.WHATSAPP_QR_SERVICE_PORT || process.env.PORT || 8080);
const sessionsDir = path.resolve(process.env.WHATSAPP_SESSIONS_DIR || 'storage/app/whatsapp-sessions');
const envFile = loadEnvFile(path.resolve('.env'));
const apiKey = process.env.AUTHENTICATION_API_KEY || process.env.EVOLUTION_API_KEY || envFile.AUTHENTICATION_API_KEY || envFile.EVOLUTION_API_KEY || '';
const logger = pino({ level: process.env.WHATSAPP_QR_LOG_LEVEL || 'silent' });
const sessions = new Map();

app.use(express.json({ limit: '2mb' }));

function loadEnvFile(file) {
  if (!fs.existsSync(file)) return {};

  return fs.readFileSync(file, 'utf8')
    .split(/\r?\n/)
    .reduce((values, line) => {
      const match = line.match(/^\s*([A-Z0-9_]+)\s*=\s*(.*)\s*$/i);
      if (!match) return values;

      const value = match[2].replace(/^['"]|['"]$/g, '');
      values[match[1]] = value;
      return values;
    }, {});
}

// SECURITY FIX: fail closed. The old code let every request through when no API key was set.
if (!apiKey) {
  console.error('AUTHENTICATION_API_KEY / EVOLUTION_API_KEY is not set. Refusing to start the WhatsApp QR service.');
  process.exit(1);
}

const sameSecret = (provided, expected) => {
  const a = Buffer.from(String(provided));
  const b = Buffer.from(String(expected));

  return a.length === b.length && timingSafeEqual(a, b);
};

const requireApiKey = (request, response, next) => {
  const header = request.get('apikey') || request.get('x-api-key') || '';
  if (sameSecret(header, apiKey)) return next();

  return response.status(401).json({ status: 401, message: 'Invalid API key' });
};

app.use(requireApiKey);

const normalizeNumber = (number) => {
  const digits = String(number || '').replace(/\D/g, '');
  if (!digits) return null;

  return `${digits}@s.whatsapp.net`;
};

// SECURITY FIX: instance names become folder names, so only allow safe characters
// (blocks ../ path traversal out of the sessions folder).
const validInstanceName = (name) => typeof name === 'string' && /^[A-Za-z0-9_-]{1,100}$/.test(name);

const sessionPath = (name) => {
  if (!validInstanceName(name)) throw Object.assign(new Error('Invalid instance name'), { status: 422 });
  const resolved = path.resolve(sessionsDir, name);
  if (path.dirname(resolved) !== sessionsDir) throw Object.assign(new Error('Invalid instance name'), { status: 422 });

  return resolved;
};

const hasAuthState = (name) => {
  const authPath = sessionPath(name);

  return fs.existsSync(authPath) && fs.readdirSync(authPath).length > 0;
};

const serviceLog = (name, event, values = {}) => {
  console.log(JSON.stringify({
    time: new Date().toISOString(),
    instance: name,
    event,
    ...values,
  }));
};

const statusPayload = (name, session) => ({
  instance: {
    instanceName: name,
    state: session?.state || 'close',
    connectedAt: session?.connectedAt || null,
    owner: session?.owner || null,
  },
  qrcode: session?.qr ? { code: session.qr } : undefined,
  error: session?.lastError || undefined,
});

const waitForQr = async (session, timeoutMs = 25000) => {
  if (session.qr || ['open', 'logged_out'].includes(session.state)) return session.qr;

  return new Promise((resolve) => {
    const timeout = setTimeout(() => {
      session.waiters.delete(resolve);
      resolve(session.qr || null);
    }, timeoutMs);

    const waiter = (qr) => {
      clearTimeout(timeout);
      session.waiters.delete(waiter);
      resolve(qr);
    };

    session.waiters.add(waiter);
  });
};

const ensureSession = async (name) => {
  const existing = sessions.get(name);
  if (existing && existing.socket && !['close', 'logged_out'].includes(existing.state)) {
    return existing;
  }

  if (existing?.starting) return existing.starting;

  fs.mkdirSync(sessionsDir, { recursive: true });

  const authPath = sessionPath(name);
  const { state, saveCreds } = await useMultiFileAuthState(authPath);
  const { version } = await fetchLatestBaileysVersion();
  const session = existing || {
    name,
    qr: null,
    state: 'connecting',
    lastError: null,
    waiters: new Set(),
    socket: null,
  };

  session.state = 'connecting';
  session.lastError = null;
  sessions.set(name, session);
  serviceLog(name, 'socket_start');

  const socket = makeWASocket({
    auth: state,
    browser: ['DhanodeAI', 'Chrome', '1.0.0'],
    logger,
    printQRInTerminal: false,
    version,
  });

  session.socket = socket;
  session.starting = null;
  socket.ev.on('creds.update', saveCreds);
  socket.ev.on('connection.update', ({ connection, lastDisconnect, qr }) => {
    if (qr) {
      session.qr = qr;
      session.state = 'qr';
      session.lastError = null;
      serviceLog(name, 'qr');
      for (const waiter of session.waiters) waiter(qr);
    }

    if (connection === 'open') {
      session.state = 'open';
      session.qr = null;
      session.lastError = null;
      session.connectedAt = new Date().toISOString();
      session.owner = socket.user || null;
      serviceLog(name, 'open', { owner: session.owner?.id || null });
      for (const waiter of session.waiters) waiter(null);
    }

    if (connection === 'connecting') {
      session.state = 'connecting';
    }

    if (connection === 'close') {
      const statusCode = lastDisconnect?.error?.output?.statusCode;
      const errorMessage = lastDisconnect?.error?.message || 'WhatsApp WebSocket connection closed before QR was issued';
      const loggedOut = statusCode === DisconnectReason.loggedOut;
      session.lastError = loggedOut ? 'WhatsApp session was logged out' : errorMessage;
      session.state = loggedOut ? 'logged_out' : 'close';
      session.socket = null;
      serviceLog(name, 'close', { statusCode, loggedOut, error: session.lastError });

      if (!loggedOut) {
        setTimeout(() => {
          const current = sessions.get(name);
          if (!current || current.socket || current.state === 'open') return;
          ensureSession(name).catch((error) => {
            current.lastError = error.message || 'Unable to reconnect WhatsApp session';
            serviceLog(name, 'reconnect_failed', { error: current.lastError });
          });
        }, 1500);
      }
    }
  });

  return session;
};

app.get('/', (request, response) => {
  response.json({
    status: 200,
    message: 'Local WhatsApp QR service is working',
    documentation: 'Evolution-compatible endpoints: /instance/create, /instance/connect/:instance, /instance/connectionState/:instance',
  });
});

app.post('/instance/create', async (request, response, next) => {
  try {
    const name = request.body?.instanceName || request.body?.instance || request.body?.name;
    if (!name) return response.status(422).json({ message: 'instanceName is required' });

    const session = await ensureSession(String(name));
    await waitForQr(session);

    return response.status(201).json(statusPayload(String(name), session));
  } catch (error) {
    return next(error);
  }
});

app.get('/instance/connect/:instance', async (request, response, next) => {
  try {
    const name = String(request.params.instance);
    const session = await ensureSession(name);
    await waitForQr(session);

    return response.json(statusPayload(name, session));
  } catch (error) {
    return next(error);
  }
});

app.get('/instance/connectionState/:instance', async (request, response) => {
  const name = String(request.params.instance);
  let session = sessions.get(name);

  if (!session && hasAuthState(name)) {
    session = await ensureSession(name);
  }

  return response.json(statusPayload(name, session));
});

app.post('/message/sendText/:instance', async (request, response) => {
  const name = String(request.params.instance);
  const session = sessions.get(name);
  const jid = normalizeNumber(request.body?.number);

  if (!session?.socket || session.state !== 'open') {
    return response.status(409).json({ message: 'WhatsApp instance is not connected' });
  }

  if (!jid || !request.body?.text) {
    return response.status(422).json({ message: 'number and text are required' });
  }

  const result = await session.socket.sendMessage(jid, { text: String(request.body.text) });
  return response.json(result);
});

app.use((error, request, response, next) => {
  console.error(error);
  if (error?.status === 422) return response.status(422).json({ message: 'Invalid instance name' });
  serviceLog('service', 'error', { message: error?.message });
  response.status(500).json({ message: 'WhatsApp QR service failed' });
});

app.listen(port, '127.0.0.1', () => {
  console.log(`Local WhatsApp QR service listening on http://127.0.0.1:${port}`);
});
