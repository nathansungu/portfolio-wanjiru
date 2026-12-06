import type { CSSProperties, ReactNode } from 'react';
import { Container, Eyebrow } from '@/components/site/container';
import { cn } from '@/lib/utils';

/** Entrance order for the staggered fade-up (see .hero-rise in app.css). */
export const riseOrder = (i: number) => ({ '--i': i }) as CSSProperties;

/** Slowly drifting brand colour and faint ledger lines, shared by the home hero and page headers. */
export function Backdrop({ compact = false }: { compact?: boolean }) {
    return (
        <div aria-hidden className="pointer-events-none absolute inset-0 -z-10">
            <div
                className={cn(
                    'hero-blob bg-brand/25',
                    compact
                        ? '-top-32 right-[-6%] size-80'
                        : '-top-24 right-[-10%] size-[28rem]',
                )}
            />
            <div
                className={cn(
                    'hero-blob bg-cta/25',
                    compact
                        ? '-bottom-40 left-[-6%] size-72'
                        : 'bottom-[-20%] left-[-8%] size-[24rem]',
                )}
                style={{ animationDelay: '-11s' }}
            />
            <div className="hero-ledger absolute inset-0" />
        </div>
    );
}

/**
 * The top of an inner public page: label, title, one intro line, optional
 * actions and an optional picture on the right. A shorter cousin of the home hero.
 */
export function PageHeader({
    eyebrow,
    title,
    intro,
    actions,
    aside,
    before,
}: {
    eyebrow?: string;
    title: string;
    intro?: ReactNode;
    actions?: ReactNode;
    /** Shown on the right from md up (e.g. an illustration). */
    aside?: ReactNode;
    /** Above the label, e.g. a back link. */
    before?: ReactNode;
}) {
    return (
        <section className="relative isolate overflow-x-clip border-b py-12 md:py-16">
            <Backdrop compact />
            <Container>
                <div
                    className={cn(
                        'grid items-center gap-8',
                        aside && 'md:grid-cols-[1.4fr_1fr] md:gap-12',
                    )}
                >
                    <div>
                        {before && (
                            <div
                                className="hero-rise mb-4"
                                style={riseOrder(0)}
                            >
                                {before}
                            </div>
                        )}
                        {eyebrow && (
                            <div className="hero-rise" style={riseOrder(0)}>
                                <Eyebrow>{eyebrow}</Eyebrow>
                            </div>
                        )}
                        <h1
                            className="hero-rise mb-3 text-4xl text-balance md:text-5xl"
                            style={riseOrder(1)}
                        >
                            {title}
                        </h1>
                        {intro && (
                            <p
                                className="hero-rise max-w-prose text-base text-pretty text-muted-foreground md:text-lg"
                                style={riseOrder(2)}
                            >
                                {intro}
                            </p>
                        )}
                        {actions && (
                            <div
                                className="hero-rise mt-6 flex flex-col gap-3 sm:flex-row"
                                style={riseOrder(3)}
                            >
                                {actions}
                            </div>
                        )}
                    </div>
                    {aside && (
                        <div className="hero-frame mx-auto w-full max-w-sm">
                            {aside}
                        </div>
                    )}
                </div>
            </Container>
        </section>
    );
}
