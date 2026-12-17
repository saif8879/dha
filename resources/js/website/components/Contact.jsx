import { useEffect, useRef, useState } from 'react';
import { CONTACT_HELP, CONTACT_MAP_URL } from '../data/content.js';
import { useContact } from '../lib/site.js';
import { sendContactMessage } from '../lib/contactApi.js';
import { prefersReduced, shake } from '../lib/utils.js';
import { DemoButton } from './DemoContext.jsx';
import PageHero from './PageHero.jsx';
import Reveal from './Reveal.jsx';
import Icon from './Icon.jsx';
import './Contact.css';

const MAX = 3000;
const EMPTY = { name: '', email: '', phone: '', business: '', message: '', website: '' };
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const PHONE = /^\+?[0-9 ()-]{7,20}$/;

/** Same rules as the server, so most mistakes are caught before sending. */
function check(form) {
  const e = {};
  if (form.name.trim().length < 2) e.name = 'Please enter your name.';
  if (!EMAIL.test(form.email.trim())) e.email = 'Enter a valid email address.';
  if (form.phone.trim() && !PHONE.test(form.phone.trim())) e.phone = 'Enter a valid phone number.';
  if (form.message.trim().length < 10) e.message = 'Please tell us a little more (at least 10 characters).';
  return e;
}

function CopyButton({ text, label }) {
  const [done, setDone] = useState(false);
  useEffect(() => {
    if (!done) return undefined;
    const t = setTimeout(() => setDone(false), 1800);
    return () => clearTimeout(t);
  }, [done]);
  if (typeof navigator === 'undefined' || !navigator.clipboard) return null;
  return (
    <button type="button" className={`ct-copy${done ? ' ok' : ''}`} aria-label={`Copy ${label}`}
      onClick={() => navigator.clipboard.writeText(text).then(() => setDone(true), () => {})}>
      <Icon name={done ? 'check' : 'copy'} />
      <span aria-live="polite">{done ? 'Copied' : 'Copy'}</span>
    </button>
  );
}

function Field({ id, label, optional, error, children }) {
  return (
    <div className={`fl-f${error ? ' bad' : ''}`}>
      {children}
      <label htmlFor={id}>{label}{optional && <em> (optional)</em>}</label>
      {error && <p className="fl-e" id={`${id}-e`}><Icon name="alert" />{error}</p>}
    </div>
  );
}

function ContactForm({ topics }) {
  const [topic, setTopic] = useState(() => {
    const asked = new URLSearchParams(window.location.search).get('topic');
    return topics.some((t) => t.code === asked) ? asked : topics[0]?.code;
  });
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [status, setStatus] = useState('idle'); // idle | sending | sent
  const [note, setNote] = useState('');
  const formRef = useRef(null);
  const sentRef = useRef(null);

  useEffect(() => {
    if (status !== 'sent' || !sentRef.current) return;
    const el = sentRef.current;
    el.focus({ preventScroll: true });
    // The card gets shorter after sending, so bring the thank-you note into view.
    const r = el.getBoundingClientRect();
    if (r.top < 90 || r.bottom > window.innerHeight) el.scrollIntoView({ block: 'center', behavior: prefersReduced() ? 'auto' : 'smooth' });
  }, [status]);

  const set = (k) => (e) => {
    const v = k === 'message' ? e.target.value.slice(0, MAX) : e.target.value;
    setForm((f) => ({ ...f, [k]: v }));
    if (errors[k]) setErrors(({ [k]: _gone, ...rest }) => rest);
    setNote('');
  };

  // A field is checked when the visitor leaves it, but only once something was typed.
  const blur = (k) => () => {
    if (!form[k].trim()) return;
    const e = check(form)[k];
    if (e) setErrors((x) => ({ ...x, [k]: e }));
  };

  const grow = (e) => {
    e.target.style.height = 'auto';
    e.target.style.height = `${Math.min(e.target.scrollHeight, 360)}px`;
  };

  const showErrors = (found) => {
    setErrors(found);
    const first = ['name', 'email', 'phone', 'business', 'message'].find((k) => found[k]);
    const el = first && formRef.current?.querySelector(`#ct-${first}`);
    if (el) {
      shake(el.parentElement);
      el.focus();
    }
  };

  const submit = async (e) => {
    e.preventDefault();
    const found = check(form);
    if (Object.keys(found).length) {
      setNote('Please check the highlighted fields.');
      showErrors(found);
      return;
    }
    setStatus('sending');
    setNote('');
    try {
      const trimmed = Object.fromEntries(Object.entries(form).map(([k, v]) => [k, v.trim()]));
      await sendContactMessage({ ...trimmed, phone: trimmed.phone || null, business: trimmed.business || null, topic });
      setStatus('sent');
    } catch (x) {
      setStatus('idle');
      setNote(x.message);
      if (x.fields && Object.keys(x.fields).length) showErrors(x.fields);
    }
  };

  const reset = () => {
    setForm(EMPTY);
    setErrors({});
    setStatus('idle');
  };

  const aria = (k) => ({ 'aria-invalid': errors[k] ? true : undefined, 'aria-describedby': errors[k] ? `ct-${k}-e` : undefined });
  const firstName = form.name.trim().split(/\s+/)[0];

  if (status === 'sent') {
    return (
      <div className="ct-sent" ref={sentRef} tabIndex={-1} role="status">
        <div className="burst">
          <span className="okc"><Icon name="check" /></span>
          {Array.from({ length: 8 }, (_, i) => {
            const a = (i * Math.PI) / 4;
            return <i key={i} style={{ '--tx': `${Math.round(Math.sin(a) * 64)}px`, '--ty': `${Math.round(-Math.cos(a) * 64)}px` }} />;
          })}
        </div>
        <h3>Message sent</h3>
        <p>Thank you{firstName ? `, ${firstName}` : ''}. Our team will reply to <b>{form.email.trim()}</b>{form.phone.trim() ? ' or call you' : ''}.</p>
        <button type="button" className="btn sec" onClick={reset}>Send another message</button>
      </div>
    );
  }

  return (
    <form ref={formRef} className="ct-form" onSubmit={submit} noValidate>
      <fieldset className="ct-topics">
        <legend>What can we help with?</legend>
        <div>
          {topics.map((t) => (
            <label key={t.code} className={`chip${topic === t.code ? ' on' : ''}`}>
              <input type="radio" name="topic" value={t.code} checked={topic === t.code} onChange={() => setTopic(t.code)} />
              <Icon name="check" />
              {t.label}
            </label>
          ))}
        </div>
      </fieldset>

      <div className="ct-row">
        <Field id="ct-name" label="Your name" error={errors.name}>
          <input id="ct-name" name="name" autoComplete="name" placeholder=" " maxLength={100} value={form.name} onChange={set('name')} onBlur={blur('name')} {...aria('name')} />
        </Field>
        <Field id="ct-email" label="Work email" error={errors.email}>
          <input id="ct-email" name="email" type="email" inputMode="email" autoComplete="email" placeholder=" " maxLength={190} value={form.email} onChange={set('email')} onBlur={blur('email')} {...aria('email')} />
        </Field>
      </div>
      <div className="ct-row">
        <Field id="ct-phone" label="Phone" optional error={errors.phone}>
          <input id="ct-phone" name="phone" type="tel" inputMode="tel" autoComplete="tel" placeholder=" " maxLength={20} value={form.phone} onChange={set('phone')} onBlur={blur('phone')} {...aria('phone')} />
        </Field>
        <Field id="ct-business" label="Business name" optional error={errors.business}>
          <input id="ct-business" name="business" autoComplete="organization" placeholder=" " maxLength={190} value={form.business} onChange={set('business')} {...aria('business')} />
        </Field>
      </div>
      <Field id="ct-message" label="How can we help?" error={errors.message}>
        <textarea id="ct-message" name="message" rows={5} placeholder=" " value={form.message} onChange={set('message')} onInput={grow} onBlur={blur('message')} {...aria('message')} />
        <span className={`ct-count${form.message.length > MAX - 200 ? ' warn' : ''}`} aria-hidden="true">{form.message.length}/{MAX}</span>
      </Field>

      {/* People never see this field. Bots fill it, and their message is dropped. */}
      <div className="ct-hp" aria-hidden="true">
        <label htmlFor="ct-website">Website</label>
        <input id="ct-website" name="website" tabIndex={-1} autoComplete="off" value={form.website} onChange={set('website')} />
      </div>

      <div className="ct-send">
        <button type="submit" className="btn pri" disabled={status === 'sending'}>
          {status === 'sending' ? <><span className="spn ct-spn" />Sending…</> : <>Send message<Icon name="arrow" /></>}
        </button>
        <p className="ct-legal">By sending, you agree that we may contact you about your message. Read our <a href="/privacy-policy">privacy policy</a>.</p>
      </div>
      <p className={`ct-note${note ? ' on' : ''}`} role="alert">{note}</p>
    </form>
  );
}

/** Phone, email and address from config/company.php. */
const ways = (contact) => [
  { icon: 'phone', h: 'Call us', v: contact.phone, href: contact.phoneHref, copy: contact.phone, label: 'phone number' },
  { icon: 'mail', h: 'Email us', v: contact.email, href: `mailto:${contact.email}`, copy: contact.email, label: 'email address' },
  { icon: 'pin', h: 'Visit us', v: contact.address, href: CONTACT_MAP_URL, cta: 'Get directions', external: true },
];

/** The /contact page. `topics` comes from ContactMessageService::TOPICS. */
export default function Contact({ topics }) {
  const contact = useContact();
  return (
    <>
      <PageHero
        tag="Contact"
        title={<>Let&apos;s talk about <span className="s">your leads</span></>}
        lede="Questions about plans, a demo or your account? Send us a message or call us. A person from our team reads every message."
      />

      <section className="ct">
        <div className="wrap ct-in">
          <Reveal className="ct-card" variant="sc">
            <div className="ct-card-h">
              <h2>Send us a message</h2>
              <p>Tell us a little about your business and what you need.</p>
            </div>
            <ContactForm topics={topics} />
          </Reveal>

          <aside className="ct-side" aria-label="Contact details">
            <ul className="ct-ways">
              {ways(contact).map((w, i) => (
                <Reveal as="li" key={w.h} delay={0.08 * i}>
                  <span className="ti"><Icon name={w.icon} /></span>
                  <div className="ct-w">
                    <b>{w.h}</b>
                    <a href={w.href} {...(w.external ? { target: '_blank', rel: 'noopener noreferrer' } : {})}>{w.v}</a>
                    {w.cta && (
                      <a className="ct-dir" href={w.href} target="_blank" rel="noopener noreferrer">{w.cta}<Icon name="arrow" /></a>
                    )}
                  </div>
                  {w.copy && <CopyButton text={w.copy} label={w.label} />}
                </Reveal>
              ))}
            </ul>
            <Reveal className="ct-company" delay={0.24}>
              <span className="ct-live" aria-hidden="true" />
              <p><b>{contact.company}</b><br />{contact.address}</p>
            </Reveal>
          </aside>
        </div>
      </section>

      <section className="band ct-help">
        <div className="wrap">
          <Reveal className="head">
            <span className="tag">More ways to get help</span>
            <h2>Pick the <span className="s">fastest</span> route</h2>
          </Reveal>
          <ul className="ct-hl">
            {CONTACT_HELP.map((h, i) => (
              <Reveal as="li" key={h.h} delay={0.09 * i}>
                <span className="ti"><Icon name={h.icon} /></span>
                <h3>{h.h}</h3>
                <p>{h.p}</p>
                {h.demo ? (
                  <DemoButton className="ct-go">{h.cta}<Icon name="arrow" /></DemoButton>
                ) : (
                  <a className="ct-go" href={h.href}>{h.cta}<Icon name="arrow" /></a>
                )}
              </Reveal>
            ))}
          </ul>
        </div>
      </section>
    </>
  );
}
