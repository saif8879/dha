import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import DemoModal from './DemoModal.jsx';

const DemoCtx = createContext(() => {});

/** Wrap the app once. Any <DemoButton> anywhere opens the booking + OTP sheet. */
export function DemoProvider({ children }) {
  const [open, setOpen] = useState(false);
  const openDemo = useCallback(() => setOpen(true), []);
  const close = useCallback(() => {
    setOpen(false);

    // Otherwise a refresh would open the form again.
    if (window.location.hash === '#demo') {
      window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
    }
  }, []);

  // Old "Book a demo" links (/website/demo) arrive as /#demo and open the form straight away.
  useEffect(() => {
    if (window.location.hash === '#demo') {
      setOpen(true);
    }
  }, []);

  return (
    <DemoCtx value={openDemo}>
      {children}
      <DemoModal open={open} onClose={close} />
    </DemoCtx>
  );
}

export const useDemo = () => useContext(DemoCtx);

export function DemoButton({ children, onClick, ...rest }) {
  const openDemo = useDemo();
  return (
    <button
      type="button"
      onClick={(e) => {
        onClick?.(e);
        openDemo();
      }}
      {...rest}
    >
      {children}
    </button>
  );
}
