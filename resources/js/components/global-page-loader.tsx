import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

const initialVisibleMs = 1250;
const minimumVisibleMs = 760;
const exitMs = 420;

type LoaderPhase = 'visible' | 'leaving' | 'hidden';

export default function GlobalPageLoader() {
    const [phase, setPhase] = useState<LoaderPhase>('visible');
    const visibleStartedAt = useRef(Date.now());
    const hideTimer = useRef<number | null>(null);
    const exitTimer = useRef<number | null>(null);

    const clearTimers = useCallback(() => {
        if (hideTimer.current) {
            window.clearTimeout(hideTimer.current);
            hideTimer.current = null;
        }

        if (exitTimer.current) {
            window.clearTimeout(exitTimer.current);
            exitTimer.current = null;
        }
    }, []);

    const showLoader = useCallback(() => {
        clearTimers();
        visibleStartedAt.current = Date.now();
        setPhase('visible');
    }, [clearTimers]);

    const hideLoader = useCallback(() => {
        const elapsed = Date.now() - visibleStartedAt.current;
        const wait = Math.max(minimumVisibleMs - elapsed, 0);

        hideTimer.current = window.setTimeout(() => {
            setPhase('leaving');
            exitTimer.current = window.setTimeout(() => {
                setPhase('hidden');
            }, exitMs);
        }, wait);
    }, []);

    useEffect(() => {
        hideTimer.current = window.setTimeout(hideLoader, initialVisibleMs);

        const offStart = router.on('start', (event) => {
            if (event.detail.visit.showProgress === false) {
                return;
            }

            showLoader();
        });
        const offFinish = router.on('finish', hideLoader);
        const offCancel = router.on('cancel', hideLoader);
        const offError = router.on('error', hideLoader);

        return () => {
            clearTimers();
            offStart();
            offFinish();
            offCancel();
            offError();
        };
    }, [clearTimers, hideLoader, showLoader]);

    if (phase === 'hidden') {
        return null;
    }

    return (
        <div
            className={`dhanode-page-loader ${phase === 'leaving' ? 'is-leaving' : ''}`}
            role="status"
            aria-live="polite"
            aria-label="Loading Dhanode"
        >
            <div className="dhanode-page-loader__shell">
                <div className="dhanode-page-loader__stage" aria-hidden="true">
                    <div className="dhanode-page-loader__mark">
                        <img src="/assets/images/logo-mark.png?v=2" alt="" />
                    </div>
                </div>

                <div className="dhanode-page-loader__copy">
                    <p>
                        <img src="/assets/images/logo-wordmark.png" alt="Dhanode" width="110" height="21" />
                    </p>
                    <span>Preparing your workspace</span>
                </div>

                <div
                    className="dhanode-page-loader__progress"
                    aria-hidden="true"
                >
                    <span />
                </div>
            </div>
        </div>
    );
}
