import { useEffect, useRef, useState } from 'react';

const DURATION = 1400;

function prefersReducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/**
 * Counts the number in a stat up from 0 the first time it is on screen:
 * "12+" → 0+ … 12+, "200+" → 0+ … 200+. Values without a leading number
 * ("CPA(K)") are shown as they are. Screen readers always get the final value.
 */
export function CountUp({ value }: { value: string }) {
    const match = value.match(/^(\d[\d,]*)(.*)$/);
    const target = match ? Number(match[1].replace(/,/g, '')) : null;
    const suffix = match ? match[2] : '';

    const ref = useRef<HTMLSpanElement>(null);
    const [n, setN] = useState(() =>
        target === null || prefersReducedMotion() ? target : 0,
    );

    useEffect(() => {
        const el = ref.current;

        if (target === null || !el || prefersReducedMotion()) {
            return;
        }

        let frame = 0;
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.disconnect();
            const start = performance.now();
            const tick = (now: number) => {
                const t = Math.min((now - start) / DURATION, 1);
                // Ease out so it slows down as it lands.
                setN(Math.round(target * (1 - Math.pow(1 - t, 3))));

                if (t < 1) {
                    frame = requestAnimationFrame(tick);
                }
            };
            frame = requestAnimationFrame(tick);
        });

        observer.observe(el);

        return () => {
            observer.disconnect();
            cancelAnimationFrame(frame);
        };
    }, [target]);

    if (target === null) {
        return <>{value}</>;
    }

    return (
        <span ref={ref}>
            <span aria-hidden className="tabular-nums">
                {(n ?? target).toLocaleString('en-KE')}
                {suffix}
            </span>
            <span className="sr-only">{value}</span>
        </span>
    );
}
