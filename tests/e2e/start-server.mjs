import { closeSync, existsSync, openSync } from 'node:fs';
import { resolve } from 'node:path';
import { spawn, spawnSync } from 'node:child_process';

const root = resolve(import.meta.dirname, '../..');
const database = resolve(root, 'database/e2e.sqlite');
if (!existsSync(database)) closeSync(openSync(database, 'w'));

const env = { ...process.env, APP_ENV: 'testing', APP_URL: 'http://127.0.0.1:8010', SANCTUM_STATEFUL_DOMAINS: '127.0.0.1:8010,localhost:8010', DB_CONNECTION: 'sqlite', DB_DATABASE: database, DB_FOREIGN_KEYS: 'true', SESSION_DRIVER: 'file', CACHE_STORE: 'array', QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'array', OTP_DELIVERY_MODE: 'log' };
for (const args of [
    ['artisan', 'migrate:fresh', '--force'],
    ['artisan', 'db:seed', '--class=DatabaseSeeder', '--force'],
    ['artisan', 'db:seed', '--class=WebParityStagingSeeder', '--force'],
]) {
    const result = spawnSync('php', args, { cwd: root, env, stdio: 'inherit', shell: process.platform === 'win32' });
    if (result.status !== 0) process.exit(result.status ?? 1);
}

const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', '--port=8010', '--no-reload'], { cwd: root, env, stdio: 'inherit', shell: process.platform === 'win32' });
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => server.kill(signal));
server.on('exit', code => process.exit(code ?? 0));
