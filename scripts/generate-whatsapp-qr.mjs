import QRCode from 'qrcode';

const chunks = [];

for await (const chunk of process.stdin) {
  chunks.push(chunk);
}

const input = Buffer.concat(chunks).toString('utf8').trim();
const payload = input ? JSON.parse(input) : {};
const text = payload.text;

if (!text || typeof text !== 'string') {
  throw new Error('QR text is required');
}

const dataUrl = await QRCode.toDataURL(text, {
  errorCorrectionLevel: 'M',
  margin: 2,
  width: Number(payload.width || 280),
  color: {
    dark: '#082B54',
    light: '#FFFFFF',
  },
});

process.stdout.write(JSON.stringify({ dataUrl }));
