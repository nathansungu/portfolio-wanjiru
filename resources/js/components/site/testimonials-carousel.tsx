import { ChevronLeft, ChevronRight, Quote } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Testimonial } from '@/types/site';

const INTERVAL_MS = 7000;

function prefersReducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/**
 * One quote at a time, fading to the next every few seconds. Pauses while
 * hovered or focused, stops for good once the visitor picks a quote, and never
 * auto-advances with reduced motion. A single quote is shown on its own.
 */
export function TestimonialsCarousel({
    testimonials,
}: {
    testimonials: Testimonial[];
}) {
    const [index, setIndex] = useState(0);
    const [held, setHeld] = useState(false);
    const [stopped, setStopped] = useState(prefersReducedMotion);
    const count = testimonials.length;
    const t = testimonials[index % count];

    useEffect(() => {
        if (count < 2 || held || stopped) {
            return;
        }

        const id = window.setTimeout(
            () => setIndex((i) => (i + 1) % count),
            INTERVAL_MS,
        );

        return () => window.clearTimeout(id);
    }, [count, held, stopped, index]);

    const go = (i: number) => {
        setStopped(true);
        setIndex((i + count) % count);
    };

    return (
        <div
            className="relative mx-auto max-w-3xl text-center"
            onMouseEnter={() => setHeld(true)}
            onMouseLeave={() => setHeld(false)}
            onFocus={() => setHeld(true)}
            onBlur={() => setHeld(false)}
        >
            <Quote
                aria-hidden
                className="mx-auto mb-4 size-10 fill-cta/30 text-cta"
            />
            {/* aria-live off while rotating on its own, so screen readers are not interrupted. */}
            <figure
                key={t.id}
                className="quote-in min-h-40"
                aria-live={stopped ? 'polite' : 'off'}
            >
                <blockquote className="mb-5 font-serif text-xl leading-relaxed text-balance md:text-2xl">
                    “{t.quote}”
                </blockquote>
                <figcaption>
                    <b>{t.name}</b>
                    {t.role && (
                        <span className="block text-sm text-muted-foreground">
                            {t.role}
                        </span>
                    )}
                </figcaption>
            </figure>

            {count > 1 && (
                <div className="mt-6 flex items-center justify-center gap-3">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Previous testimonial"
                        onClick={() => go(index - 1)}
                    >
                        <ChevronLeft />
                    </Button>
                    <div className="flex gap-2">
                        {testimonials.map((q, i) => (
                            <button
                                key={q.id}
                                type="button"
                                aria-label={`Show testimonial ${i + 1} of ${count}`}
                                aria-current={i === index % count}
                                onClick={() => go(i)}
                                className={cn(
                                    'h-2 rounded-full transition-all',
                                    i === index % count
                                        ? 'w-6 bg-brand'
                                        : 'w-2 bg-muted-foreground/30 hover:bg-muted-foreground/60',
                                )}
                            />
                        ))}
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Next testimonial"
                        onClick={() => go(index + 1)}
                    >
                        <ChevronRight />
                    </Button>
                </div>
            )}
        </div>
    );
}
