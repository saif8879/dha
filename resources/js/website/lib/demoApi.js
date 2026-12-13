/*
 * Book-demo + OTP calls. The code is created, sent and checked on the server
 * (PublicWebsiteController + DemoRequestService), never in the browser.
 */
const BASE = '/website/demo';

const cookie = (name) => {
  const row = document.cookie.split('; ').find((c) => c.startsWith(`${name}=`));

  return row ? decodeURIComponent(row.slice(name.length + 1)) : '';
};

/** Throws an Error whose message can be shown to the visitor. */
async function post(path, body) {
  let res;

  try {
    res = await fetch(BASE + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
      credentials: 'same-origin',
      body: JSON.stringify(body),
    });
  } catch {
    throw new Error('No connection. Check your internet and try again.');
  }

  const data = await res.json().catch(() => ({}));

  if (res.ok) {
return data;
}

  if (res.status === 419) {
throw new Error('This page has been open for too long. Refresh it and try again.');
}

  if (res.status === 429 && data.message === 'Too Many Attempts.') {
throw new Error('Too many tries. Please wait a few minutes and try again.');
}

  throw new Error((res.status < 500 || res.status === 503) && data.message ? data.message : 'Something went wrong. Please try again.');
}

/** Returns how many seconds to wait before a new code can be sent. */
export const sendOtp = async ({ cc, phone }) => (await post('/send-otp', { cc, phone })).resend_after;

export const verifyOtp = ({ cc, phone, code }) => post('/verify-otp', { cc, phone, code });

export const submitDemo = (data) => post('/request', data);
