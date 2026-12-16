import { useEffect, useState } from 'react';
import { useInView, useReducedMotion } from '../lib/hooks.js';
import { sleep } from '../lib/utils.js';
import Icon from './Icon.jsx';
import './ChatDemo.css';

/* Chat timeline: [wait ms, step]. Step 1 lead arrives … step 9 hand-over toast. */
const TIMELINE = [[350, 1], [900, 2], [700, 3], [1500, 4], [1400, 5], [700, 6], [1400, 7], [700, 8], [900, 9]];

const Typing = () => (
  <p className="typing" aria-hidden="true"><i /><i /><i /></p>
);

/** A sample chat that plays on a loop while it is on screen: a lead arrives, the AI replies and books a visit, then hands over. */
export default function ChatDemo() {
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
