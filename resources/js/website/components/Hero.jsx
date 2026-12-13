import { Fragment, useEffect, useState } from 'react';
import { useInView, useReducedMotion, useScrollFrame } from '../lib/hooks.js';
import { sleep } from '../lib/utils.js';
import { LOGIN_URL } from '../data/content.js';
import { DemoButton } from './DemoContext.jsx';
import Icon from './Icon.jsx';
import './Hero.css';

const HEADLINE = [
  ['Catch', 'every', 'lead.'],
  ['Reply', 'in', '5', 'seconds.'],
  ['Never', 'lose', 'money', 'to', '*slow', '*follow-up.'],
];

/* Chat timeline: [wait ms, step]. Step 1 lead arrives … step 9 hand-over toast. */
const TIMELINE = [[350, 1], [900, 2], [700, 3], [1500, 4], [1400, 5], [700, 6], [1400, 7], [700, 8], [900, 9]];

function Headline() {
  let n = 0;
  return (
    <h1>
      {HEADLINE.map((line, li) => (
        <Fragment key={li}>
          {line.map((word, wi) => {
            const serif = word.startsWith('*');
            const i = n++;
            return (
              <Fragment key={wi}>
                <span className={serif ? 'w s' : 'w'}>
                  <i style={{ '--i': i }}>{serif ? word.slice(1) : word}</i>
                </span>
                {wi < line.length - 1 && ' '}
              </Fragment>
            );
          })}
          {li < HEADLINE.length - 1 && <br />}
        </Fragment>
      ))}
    </h1>
  );
}

const Typing = () => (
  <p className="typing" aria-hidden="true"><i /><i /><i /></p>
);

function Inbox() {
  const reduced = useReducedMotion();
  const [ref, inView] = useInView({ threshold: 0.3 });
  const [k, setK] = useState(reduced ? 99 : 0);
  const [resetting, setResetting] = useState(false);

  // Plays the conversation on a loop, only while it is on screen.
  useEffect(() => {
    if (reduced) {
      setK(99);
      return undefined;
    }
    if (!inView) return undefined;
    let alive = true;
    (async () => {
      while (alive) {
        setResetting(false);
        setK(0);
        for (const [ms, step] of TIMELINE) {
          await sleep(ms);
          if (!alive) return;
          setK(step);
        }
        await sleep(4200);
        if (!alive) return;
        setResetting(true);
        await sleep(450);
      }
    })();
    return () => {
      alive = false;
    };
  }, [inView, reduced]);

  // Soft parallax on large screens
  useScrollFrame(() => {
    const el = ref.current;
    if (!el || reduced) return;
    const y = window.scrollY;
    if (window.innerWidth >= 1000 && y < window.innerHeight * 1.3) el.style.transform = `translate3d(0,${(y * 0.07).toFixed(1)}px,0)`;
    else if (window.innerWidth < 1000) el.style.transform = '';
  });

  const status = k >= 8 ? ['Visit booked', 'st ok'] : k >= 4 ? ['Replied', 'st'] : ['New', 'st'];

  return (
    <div className={`hvis${resetting ? ' rs' : ''}`} ref={ref}>
      <div className="app">
        <div className="atop">
          <span className="dots"><i /><i /><i /></span>
          <b>Inbox</b>
          <span className="live"><i />Live</span>
        </div>
        <ul className="leads">
          {k >= 1 && (
            <li className="lead new">
              <span className="av" style={{ background: '#0B6CFF' }}>PS</span>
              <div><b>Priya Sharma</b><small>Meta ad · 2BHK, Wakad</small></div>
              <span className={status[1]}>{status[0]}</span>
            </li>
          )}
          <li className="lead">
            <span className="av" style={{ background: '#7C3AED' }}>AK</span>
            <div><b>Amit Kulkarni</b><small>WhatsApp · Price enquiry</small></div>
            <span className="st q">Qualified</span>
          </li>
          <li className="lead">
            <span className="av" style={{ background: '#DB2777' }}>RM</span>
            <div><b>Riya Mehta</b><small>Instagram DM · Spa booking</small></div>
            <span className="st f">Follow-up</span>
          </li>
        </ul>
        <div className="chat">
          {k >= 2 && <p className="b in">Hi, is the 2BHK in Wakad still available?</p>}
          {k === 3 && <Typing />}
          {k >= 4 && (
            <p className="b out">
              Hi Priya! Yes, it is. Would you like a site visit this Saturday or Sunday?
              <span className="ai"><Icon name="bolt" />AI · replied in 4s</span>
            </p>
          )}
          {k >= 5 && <p className="b in">Saturday, 11 am works.</p>}
          {k === 6 && <Typing />}
          {k >= 7 && (
            <p className="b out">
              Booked for Sat, 11:00 AM. Rahul from our team will meet you there.
              <span className="ai"><Icon name="bolt" />AI</span>
            </p>
          )}
        </div>
      </div>
      <div className={`toast${k >= 9 ? ' show' : ''}`}>
        <span className="ic"><Icon name="check" /></span>
        <div><b>Assigned to Rahul</b><small>Full chat shared · follow-up set for Friday</small></div>
      </div>
      <p className="note">Sample conversation</p>
    </div>
  );
}

export default function Hero() {
  const [ref, inView] = useInView({ threshold: 0.05 });
  return (
    <section className={`hero${inView ? ' run' : ''}`} id="top" ref={ref}>
      <div className="gridbg" aria-hidden="true" />
      <div className="beams" aria-hidden="true">
        <i className="beam lp" /><i className="beam lp" /><i className="beam lp" />
      </div>
      <div className="wrap hin">
        <div>
          <a className="pill fade" href="#how">
            <Icon name="spark" />
            WhatsApp CRM for India, UAE and global service teams
          </a>
          <Headline />
          <p className="lede fade" style={{ '--d': '.7s' }}>
            Dhanode catches every enquiry from WhatsApp, Instagram and Meta ads, replies with human-like AI in seconds, and alerts your sales team before the buyer goes cold.
          </p>
          <div className="ctas fade" style={{ '--d': '.85s' }}>
            <DemoButton className="btn pri">Book free demo<Icon name="arrow" /></DemoButton>
            <a className="btn sec" href={LOGIN_URL}>Open dashboard</a>
          </div>
          <ul className="ticks fade" style={{ '--d': '1s' }}>
            <li><Icon name="check" />Trained on your business before it goes live</li>
            <li><Icon name="check" />You control who sees what</li>
            <li><Icon name="check" />English, Hindi and Hinglish</li>
          </ul>
        </div>
        <Inbox />
      </div>
    </section>
  );
}
