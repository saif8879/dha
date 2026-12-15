/*
 * The contact form. Messages are saved on the server (PublicWebsiteController + ContactMessageService)
 * and listed in Super Admin > Contact Messages.
 */
const cookie = (name) => {
  const row = document.cookie.split('; ').find((c) => c.startsWith(`${name}=`));

  return row ? decodeURIComponent(row.slice(name.length + 1)) : '';
};

/** Error with a message for the visitor and, after a validation error, one message per field. */
export class ContactError extends Error {
  constructor(message, fields = {}) {
    super(message);
    this.fields = fields;
  }
}

export async function sendContactMessage(body) {
  let res;

  try {
    res = await fetch('/contact', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN') },
      credentials: 'same-origin',
      body: JSON.stringify(body),
    });
  } catch {
    throw new ContactError('No connection. Check your internet and try again.');
  }

  const data = await res.json().catch(() => ({}));

  if (res.ok) {
return data;
}

  if (res.status === 419) {
throw new ContactError('This page has been open for too long. Refresh it and try again.');
}

  if (res.status === 429) {
throw new ContactError('Too many messages. Please wait a few minutes, or call us.');
}

  if (res.status === 422) {
    const fields = Object.fromEntries(Object.entries(data.errors || {}).map(([k, v]) => [k, v[0]]));

    throw new ContactError('Please check the highlighted fields.', fields);
  }

  throw new ContactError(res.status === 503 && data.message ? data.message : 'Something went wrong. Please try again, or write to us by email.');
}
