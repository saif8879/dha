import { useEffect, useRef, useState } from 'react';
import { shake, sleep } from '../lib/utils.js';
import { sendOtp, submitDemo, verifyOtp } from '../lib/demoApi.js';
import { INDUSTRY_OPTIONS } from '../data/content.js';
import Icon, { SHIELD_PATH } from './Icon.jsx';
import './DemoModal.css';

const EMPTY = ['', '', '', '', '', ''];
const BURST = (r) => [[0, -r], [r * 0.71, -r * 0.71], [r, 0], [r * 0.71, r * 0.71], [0, r], [-r * 0.71, r * 0.71], [-r, 0], [-r * 0.71, -r * 0.71]];

const Burst = ({ r, children }) => (
  <div className="burst">
    {children}
    {BURST(r).map(([x, y], i) => (
      <i key={i} style={{ '--tx': `${Math.round(x)}px`, '--ty': `${Math.round(y)}px` }} />
    ))}
  </div>
);

/** Indian mobile: 10 digits starting 6-9. UAE mobile: 9 digits starting 5. */
const validPhone = (cc, d) => (cc === '91' ? /^[6-9]\d{9}$/.test(d) : /^5\d{8}$/.test(d));
const fmtPhone = (cc, d) => (cc === '91' ? `+91 ${d.slice(0, 5)} ${d.slice(5)}` : `+971 ${d.slice(0, 2)} ${d.slice(2, 5)} ${d.slice(5)}`);
const maskPhone = (cc, d) => `+${cc} ${d.slice(0, 2)}${'•'.repeat(Math.max(d.length - 5, 0))}${d.slice(-3)}`;

/* Book demo → verify phone with OTP → done. Backend calls live in lib/demoApi.js */
export default function DemoModal({ open, onClose }) {
  const [step, setStep] = useState(1);
  const [calendar, setCalendar] = useState(null);
  const [booking, setBooking] = useState(null);
  const [form, setForm] = useState({ name: '', business: '', cc: '91', phone: '', industry: INDUSTRY_OPTIONS[0] });
  const [err, setErr] = useState(''); // a message for the whole form (from the server, or on the code screen)
  const [bad, setBad] = useState({}); // field -> message, so every missing field shows at once
  const [sending, setSending] = useState(false);
  const [code, setCode] = useState(EMPTY);
  const [vstate, setVstate] = useState('idle'); // idle | checking | ok | wrong | unsent (verified, but the request was not saved)
  const [wait, setWait] = useState(60); // seconds before a new code can be sent, set by the server
  const [left, setLeft] = useState(60);
  const [resendKey, setResendKey] = useState(0);

  const nameRef = useRef(null);
  const phoneRef = useRef(null);
  const otpRef = useRef(null);
  const boxes = useRef([]);
  const lastFocus = useRef(null);
  const openRef = useRef(open);
  const digits = form.phone.replace(/\D/g, '');

  // Open / close: lock page scroll, Esc to close, return focus afterwards
  useEffect(() => {
    openRef.current = open;
    if (!open) return undefined;
    lastFocus.current = document.activeElement;
    setStep(1);
    setErr('');
    setBad({});
    document.body.style.overflow = 'hidden';
    const t = setTimeout(() => nameRef.current?.focus({ preventScroll: true }), 380);
    const onKey = (e) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', onKey);
    return () => {
      clearTimeout(t);
      document.body.style.overflow = '';
      document.removeEventListener('keydown', onKey);
      lastFocus.current?.focus?.({ preventScroll: true });
    };
  }, [open, onClose]);

  // Fresh OTP screen + resend timer
  useEffect(() => {
    if (!open || step !== 2) return undefined;
    setLeft(wait);
    const t = setInterval(() => setLeft((l) => (l <= 1 ? 0 : l - 1)), 1000);
    return () => clearInterval(t);
  }, [open, step, resendKey, wait]);

  useEffect(() => {
    if (step !== 2) return undefined;
    setCode(EMPTY);
    setVstate('idle');
    setErr('');
    const t = setTimeout(() => boxes.current[0]?.focus({ preventScroll: true }), 60);
    return () => clearTimeout(t);
  }, [step]);

  const update = (k) => (e) => {
    setForm((f) => ({ ...f, [k]: e.target.value }));
    // Changing the country code changes what a valid number is, so its message goes too.
    const field = k === 'cc' ? 'phone' : k;
    if (bad[field]) {
      setBad((b) => {
        const next = { ...b };
        delete next[field];
        return next;
      });
    }
    setErr('');
  };

  const submit = async (e) => {
    e.preventDefault();
    // Check every field first, so all the missing ones are marked together.
    const found = {};
    if (form.name.trim().length < 2) found.name = 'Please enter your name.';
    if (!validPhone(form.cc, digits)) {
      found.phone = !digits ? 'Please enter your mobile number.'
        : form.cc === '91' ? 'Enter a valid 10-digit Indian mobile number.' : 'Enter a valid UAE mobile number (9 digits, starts with 5).';
    }
    setBad(found);
    if (found.name || found.phone) {
      setErr('');
      if (found.name) shake(nameRef.current);
      if (found.phone) shake(phoneRef.current);
      (found.name ? nameRef : phoneRef).current?.focus();
      return;
    }
    setSending(true);
    try {
      setWait(await sendOtp({ cc: form.cc, phone: digits }));
      setStep(2);
    } catch (x) {
      setErr(x.message);
    } finally {
      setSending(false);
    }
  };

  const verify = async (c) => {
    setVstate('checking');
    setErr('');
    try {
      await verifyOtp({ cc: form.cc, phone: digits, code: c });
    } catch (x) {
      setCode(EMPTY);
      setVstate('wrong');
      setErr(x.message);
      shake(otpRef.current);
      return;
    }
    await send();
  };

  // The number is verified at this point, so a failed save can be retried without a new code.
  const send = async () => {
    setVstate('ok');
    setErr('');
    try {
      const result = await submitDemo({ name: form.name.trim(), business: form.business.trim(), cc: form.cc, phone: digits, industry: form.industry });
      setCalendar(result.calendar);
      setBooking(result.booking);
      // Counted for our ads only if the visitor allowed ads measurement (public/assets/website/consent.js).
      window.dhanodeTrack?.('Schedule');
      await sleep(1500);
      if (openRef.current) setStep(3);
    } catch (x) {
      setVstate('unsent');
      setErr(x.message);
    }
  };

  // After a wrong code, put the cursor back in the first box (after the boxes are enabled again)
  useEffect(() => {
    if (vstate === 'wrong') boxes.current[0]?.focus();
  }, [vstate]);

  // Verify automatically once all 6 digits are in
  useEffect(() => {
    const c = code.join('');
    if (step === 2 && c.length === 6 && vstate === 'idle') verify(c);
  }, [code, step, vstate]);

  const fill = (str, start) => {
    const next = [...code];
    let k = 0;
    for (; k < str.length && start + k < 6; k++) next[start + k] = str[k];
    setCode(next);
    boxes.current[Math.min(start + k, 5)]?.focus();
  };

  const onDigit = (i) => (e) => {
    if (vstate === 'wrong') {
      setVstate('idle');
      setErr('');
    }
    const v = e.target.value.replace(/\D/g, '');
    if (v.length > 1) {
      fill(v, i);
      return;
    }
    setCode((c) => c.map((x, j) => (j === i ? v : x)));
    if (v && i < 5) boxes.current[i + 1]?.focus();
  };

  const onKeyDown = (i) => (e) => {
    if (e.key === 'Backspace' && !code[i] && i > 0) {
      e.preventDefault();
      setCode((c) => c.map((x, j) => (j === i - 1 ? '' : x)));
      boxes.current[i - 1]?.focus();
    } else if (e.key === 'ArrowLeft' && i > 0) boxes.current[i - 1]?.focus();
    else if (e.key === 'ArrowRight' && i < 5) boxes.current[i + 1]?.focus();
  };

  const onPaste = (i) => (e) => {
    e.preventDefault();
    const t = e.clipboardData.getData('text').replace(/\D/g, '');
    if (t) fill(t, i);
  };

  const resend = async () => {
    try {
      setErr('');
      setWait(await sendOtp({ cc: form.cc, phone: digits }));
      setResendKey((k) => k + 1);
    } catch (x) {
      setErr(x.message);
    }
  };

  const checking = vstate === 'checking';
  const unsent = vstate === 'unsent';
  const verified = vstate === 'ok' || unsent;

  return (
    <div className={`ov${open ? ' open' : ''}`} aria-hidden={!open} inert={!open} onClick={(e) => e.target === e.currentTarget && onClose()}>
      <div className="sheet" role="dialog" aria-modal="true" aria-labelledby="demo-title">
        <button type="button" className="mx" aria-label="Close" onClick={onClose}><Icon name="x" /></button>

        {step === 1 && (
          <div className="step">
            <p className="stepno">Step 1 of 2</p>
            <h3 id="demo-title">Book your free demo</h3>
            <p className="sub">We&apos;ll verify your number with a one-time code.</p>
            <form onSubmit={submit} noValidate>
              <label htmlFor="demo-name">Your name</label>
              <input id="demo-name" ref={nameRef} autoComplete="name" placeholder="Full name" value={form.name} onChange={update('name')} className={bad.name ? 'bad-in' : undefined} aria-required="true" aria-invalid={!!bad.name} aria-describedby={bad.name ? 'demo-name-error' : undefined} />
              {bad.name && <p className="err" id="demo-name-error" role="alert">{bad.name}</p>}
              <label htmlFor="demo-business">Business name (optional)</label>
              <input id="demo-business" autoComplete="organization" placeholder="Business name" value={form.business} onChange={update('business')} />
              <label htmlFor="demo-phone">Mobile number</label>
              <div className="ph">
                <select id="demo-cc" aria-label="Country code" value={form.cc} onChange={update('cc')}>
                  <option value="91">+91 India</option>
                  <option value="971">+971 UAE</option>
                </select>
                <input id="demo-phone" ref={phoneRef} type="tel" inputMode="numeric" autoComplete="tel-national" placeholder="98765 43210" value={form.phone} onChange={update('phone')} className={bad.phone ? 'bad-in' : undefined} aria-required="true" aria-invalid={!!bad.phone} aria-describedby={bad.phone ? 'demo-phone-error' : undefined} />
              </div>
              {bad.phone && <p className="err" id="demo-phone-error" role="alert">{bad.phone}</p>}
              <label htmlFor="demo-industry">Industry</label>
              <select id="demo-industry" value={form.industry} onChange={update('industry')}>
                {INDUSTRY_OPTIONS.map((o) => <option key={o}>{o}</option>)}
              </select>
              {err && <p className="err" role="alert">{err}</p>}
              <button className="btn pri" type="submit" disabled={sending}>
                {sending ? 'Sending code…' : 'Send OTP'}
                {!sending && <Icon name="arrow" />}
              </button>
            </form>
          </div>
        )}

        {step === 2 && (
          <div className={`step${verified ? ' vok' : ''}`}>
            <Burst r={56}>
              <svg className="shield" viewBox="0 0 80 80" aria-hidden="true">
                <ellipse cx="40" cy="77" rx="18" ry="3" fill="rgba(11,27,51,.14)" />
                <path d={SHIELD_PATH} fill="currentColor" />
                <path d={SHIELD_PATH} fill="url(#dh-gloss)" />
                <g className="kh">
                  <rect x="31" y="35" width="18" height="14" rx="3.5" fill="#fff" />
                  <path d="M35 35v-4a5 5 0 0 1 10 0v4" fill="none" stroke="#fff" strokeWidth="3.4" />
                </g>
                <path className="ck" d="M28 38l8 8 16-16" fill="none" stroke="#fff" strokeWidth="6" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
            </Burst>
            {!verified && <p className="stepno">Step 2 of 2</p>}
            <h3 id="demo-title">{verified ? 'Number verified' : 'Verification code'}</h3>
            <p className="sub">Enter the 6-digit code sent to {maskPhone(form.cc, digits)}.</p>
            <div ref={otpRef} className={`otp${verified ? ' ok' : ''}${vstate === 'wrong' ? ' no' : ''}`} role="group" aria-label="6-digit code">
              {code.map((d, i) => (
                <input
                  key={i}
                  ref={(el) => { boxes.current[i] = el; }}
                  value={d}
                  inputMode="numeric"
                  autoComplete={i === 0 ? 'one-time-code' : 'off'}
                  maxLength={6}
                  aria-label={`Digit ${i + 1}`}
                  disabled={checking || verified}
                  className={d ? 'has' : undefined}
                  onChange={onDigit(i)}
                  onKeyDown={onKeyDown(i)}
                  onPaste={onPaste(i)}
                  onFocus={(e) => e.target.select()}
                />
              ))}
            </div>
            {err && <p className="err" role="alert">{err}</p>}
            {checking ? (
              <p className="chk2"><span className="spn" />Checking your code securely…</p>
            ) : !verified && (
              <p className="hint">
                Didn&apos;t get a code?{' '}
                <button type="button" className="lnk" disabled={left > 0} onClick={resend}>
                  {left > 0 ? `Resend in ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}` : 'Resend code'}
                </button>
              </p>
            )}
            <button type="button" className="btn pri" disabled={!unsent && (code.join('').length < 6 || checking || verified)} onClick={() => (unsent ? send() : verify(code.join('')))}>
              {unsent ? 'Send request again' : 'Verify number'}
            </button>
            {!verified && <button type="button" className="lnk" onClick={() => setStep(1)}>Change number</button>}
          </div>
        )}

        {step === 3 && (
          <div className="step step3">
            <Burst r={62}>
              <span className="okc"><Icon name="check" /></span>
            </Burst>
            <h3 id="demo-title">Demo request received</h3>
            <p className="sub">{booking ? 'Choose a time using your Google email, or wait for our team to call you.' : 'Our team will call you on ' + fmtPhone(form.cc, digits) + ' to fix a time that suits you.'}</p>
            <p className="acc"><Icon name="check" />Mobile number verified</p>
            {booking && <a className="btn pri" href={booking}>Choose a Google Meet time</a>}
            {calendar && <a className="lnk" href={calendar}>Add a follow-up reminder to Google Calendar for tomorrow</a>}
            <button type="button" className="btn pri" onClick={onClose}>Done</button>
          </div>
        )}
      </div>
    </div>
  );
}
