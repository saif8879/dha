import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useEffect } from 'react';

gsap.registerPlugin(ScrollTrigger);

export function PremiumMotion({ pageKey }: { pageKey: string }) {
    useEffect(() => {
        const reduceMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        ScrollTrigger.getAll().forEach((trigger) => trigger.kill());

        if (reduceMotion) {
            return undefined;
        }

        const cleanupFns: Array<() => void> = [];

        const context = gsap.context(() => {
            gsap.fromTo(
                'header nav',
                { y: -22, opacity: 0, scale: 0.98 },
                {
                    y: 0,
                    opacity: 1,
                    scale: 1,
                    duration: 0.8,
                    ease: 'power3.out',
                },
            );

            gsap.fromTo(
                'main > section:first-child h1',
                { y: 36, opacity: 0, filter: 'blur(12px)' },
                {
                    y: 0,
                    opacity: 1,
                    filter: 'blur(0px)',
                    duration: 1,
                    ease: 'power4.out',
                    delay: 0.08,
                },
            );

            gsap.fromTo(
                'main > section:first-child p, main > section:first-child a, main > section:first-child button',
                { y: 20, opacity: 0 },
                {
                    y: 0,
                    opacity: 1,
                    duration: 0.75,
                    ease: 'power3.out',
                    stagger: 0.06,
                    delay: 0.2,
                },
            );

            gsap.fromTo(
                '.premium-route-scene span',
                { y: 32, opacity: 0, rotateX: -22, rotateY: 18 },
                {
                    y: 0,
                    opacity: 1,
                    rotateX: 0,
                    rotateY: 0,
                    duration: 1.4,
                    ease: 'expo.out',
                    stagger: 0.08,
                },
            );

            gsap.to('.premium-route-scene', {
                yPercent: 8,
                ease: 'none',
                scrollTrigger: {
                    trigger: 'main',
                    start: 'top top',
                    end: 'bottom bottom',
                    scrub: 1.2,
                },
            });

            gsap.utils
                .toArray<HTMLElement>('main > section')
                .forEach((section, index) => {
                    if (index === 0) {
                        return;
                    }

                    gsap.fromTo(
                        section,
                        { y: 52, opacity: 0.82 },
                        {
                            y: 0,
                            opacity: 1,
                            duration: 0.9,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: section,
                                start: 'top 82%',
                                once: true,
                            },
                        },
                    );
                });

            gsap.utils
                .toArray<HTMLElement>(
                    'main article, main form, main table, main [data-premium-card]',
                )
                .forEach((card) => {
                    gsap.fromTo(
                        card,
                        {
                            y: 34,
                            opacity: 0,
                            rotateX: 5,
                            transformPerspective: 900,
                        },
                        {
                            y: 0,
                            opacity: 1,
                            rotateX: 0,
                            duration: 0.75,
                            ease: 'power3.out',
                            scrollTrigger: {
                                trigger: card,
                                start: 'top 88%',
                                once: true,
                            },
                        },
                    );
                });

            gsap.utils
                .toArray<HTMLElement>(
                    'main article, .atb-dashboard-tilt, [data-tilt-card]',
                )
                .forEach((card) => {
                    const rotateX = gsap.quickTo(card, 'rotateX', {
                        duration: 0.35,
                        ease: 'power3.out',
                    });
                    const rotateY = gsap.quickTo(card, 'rotateY', {
                        duration: 0.35,
                        ease: 'power3.out',
                    });
                    const y = gsap.quickTo(card, 'y', {
                        duration: 0.35,
                        ease: 'power3.out',
                    });

                    const onMove = (event: MouseEvent) => {
                        const rect = card.getBoundingClientRect();
                        const px = (event.clientX - rect.left) / rect.width;
                        const py = (event.clientY - rect.top) / rect.height;

                        rotateX((0.5 - py) * 5);
                        rotateY((px - 0.5) * 7);
                        y(-4);
                    };

                    const onLeave = () => {
                        rotateX(0);
                        rotateY(0);
                        y(0);
                    };

                    card.addEventListener('mousemove', onMove);
                    card.addEventListener('mouseleave', onLeave);

                    cleanupFns.push(() => {
                        card.removeEventListener('mousemove', onMove);
                        card.removeEventListener('mouseleave', onLeave);
                    });
                });
        });

        return () => {
            cleanupFns.forEach((cleanup) => cleanup());
            context.revert();
            ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
        };
    }, [pageKey]);

    return null;
}

export function PremiumRouteScene() {
    return (
        <div className="premium-route-scene" aria-hidden="true">
            <span className="premium-orbit premium-orbit-one" />
            <span className="premium-orbit premium-orbit-two" />
            <span className="premium-glass-plane premium-glass-plane-one" />
            <span className="premium-glass-plane premium-glass-plane-two" />
            <span className="premium-light-thread premium-light-thread-one" />
            <span className="premium-light-thread premium-light-thread-two" />
        </div>
    );
}
