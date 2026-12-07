import { Link } from '@inertiajs/react';
import { Award, CalendarCheck } from 'lucide-react';
import { Fragment, useEffect } from 'react';
import type { CSSProperties } from 'react';
import { Container, Eyebrow } from '@/components/site/container';
import { CountUp } from '@/components/site/count-up';
import { Backdrop, riseOrder } from '@/components/site/page-header';
import { Portrait } from '@/components/site/portrait';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';
import { index as expertiseIndex } from '@/routes/expertise';
import type { Stat } from '@/types/site';

export type NextSlot = { date: string; label: string; time: string };

const order = riseOrder;

/*
 * Headline entrance (ms from page load): each letter of "Clear numbers."
 * falls along a curve into place, a new one every FALL_STEP, all landed by
 * ~2s. Then "Calm decisions." types itself out with a moving cursor.
 */
const FALLEN = 'Clear numbers.';
const FALL_STEP = 75;
const FALL_MS = 1100; // .hero-fall duration in app.css
const TYPED = 'Calm decisions.';
const TYPE_START = 2100;
const TYPE_STEP = 75;
const HEADLINE = `${FALLEN} ${TYPED}`;

const delayVar = (ms: number) => ({ '--d': `${ms}ms` }) as CSSProperties;

/** Text below the headline starts rising as the last letters land. */
const after = (i: number) =>
    ({ ...order(i), '--base': '1700ms' }) as CSSProperties;

/**
 * Splits a phrase into words of letters. `pos` is the letter's place in the
 * whole phrase (spaces included, for typing); `n` counts letters only (for
 * the fall, so the space adds no gap).
 */
function lettersByWord(text: string) {
    let pos = 0;
    let n = 0;

    return text.split(' ').map((word) => {
        const letters = word.split('').map((char) => ({
            char,
            pos: pos++,
            n: n++,
        }));
        pos++; // the space

        return letters;
    });
}

const FALLEN_WORDS = lettersByWord(FALLEN);
const TYPED_WORDS = lettersByWord(TYPED);

/**
 * How long the whole entrance takes (typing, then the cursor's two 1s blinks
 * from app.css); after this it counts as seen until the next page load.
 */
const ENTRANCE_MS =
    Math.max(
        TYPE_START + TYPED.length * TYPE_STEP + 2000,
        (FALLEN.length - 1) * FALL_STEP + FALL_MS,
    ) + 200;

/**
 * The entrance plays on every full page load (including a refresh), but not
 * again when the visitor comes back to Home through in-site links: once it
 * has played, data-hero-seen on <html> switches it off until the next reload.
 * Leaving within ENTRANCE_MS lets it play once more on return.
 */
function useEntranceOncePerPageLoad() {
    useEffect(() => {
        const timer = window.setTimeout(
            () => document.documentElement.setAttribute('data-hero-seen', ''),
            ENTRANCE_MS,
        );

        return () => window.clearTimeout(timer);
    }, []);
}

export function Hero({
    photoUrl,
    photoSrcSet,
    stats,
    nextSlot,
}: {
    photoUrl: string | null;
    photoSrcSet: string | null;
    stats: Stat[];
    nextSlot: NextSlot | null;
}) {
    const badge = stats[0];
    useEntranceOncePerPageLoad();

    return (
        // From md up the hero fills the screen below the 60px header (3.75rem),
        // and the photo is sized so it and its floating cards fit on a laptop
        // without scrolling. Phones keep the stacked layout.
        <section className="home-hero relative isolate overflow-x-clip py-12 md:flex md:min-h-[calc(100svh-3.75rem)] md:items-center md:py-8">
            <Backdrop />

            <Container>
                <div className="grid items-center gap-12 md:grid-cols-[1.15fr_1fr] lg:gap-16">
                    <div>
                        <div className="hero-rise" style={order(0)}>
                            <Eyebrow>
                                CPA(K) · Auditor · Financial advisor
                            </Eyebrow>
                        </div>
                        <h1 className="hero-headline mb-4 text-4xl text-balance md:text-5xl lg:text-6xl">
                            {/* Screen readers and search engines get the whole line at once. */}
                            <span className="sr-only">{HEADLINE}</span>
                            {/* Words never break inside: each is a no-wrap group of letters. */}
                            <span aria-hidden>
                                {FALLEN_WORDS.map((letters, w) => (
                                    <Fragment key={w}>
                                        <span className="inline-block whitespace-nowrap">
                                            {letters.map(({ char, n }) => (
                                                <span
                                                    key={n}
                                                    className="hero-letter"
                                                >
                                                    <span
                                                        className="hero-fall"
                                                        style={delayVar(
                                                            n * FALL_STEP,
                                                        )}
                                                    >
                                                        <span className="hero-fall-y">
                                                            {char}
                                                        </span>
                                                    </span>
                                                </span>
                                            ))}
                                        </span>{' '}
                                    </Fragment>
                                ))}
                                <span
                                    className="text-brand-strong"
                                    style={
                                        {
                                            '--step': `${TYPE_STEP}ms`,
                                        } as CSSProperties
                                    }
                                >
                                    {TYPED_WORDS.map((letters, w) => (
                                        <Fragment key={w}>
                                            {w > 0 && ' '}
                                            <span className="inline-block whitespace-nowrap">
                                                {letters.map(
                                                    ({ char, pos, n }) => (
                                                        <span
                                                            key={pos}
                                                            className="hero-letter hero-glint"
                                                            style={
                                                                {
                                                                    '--g': `${n * 40}ms`,
                                                                } as CSSProperties
                                                            }
                                                        >
                                                            <span
                                                                className={`hero-char${pos === TYPED.length - 1 ? ' hero-char-last' : ''}`}
                                                                style={delayVar(
                                                                    TYPE_START +
                                                                        pos *
                                                                            TYPE_STEP,
                                                                )}
                                                            >
                                                                {char}
                                                            </span>
                                                        </span>
                                                    ),
                                                )}
                                            </span>
                                        </Fragment>
                                    ))}
                                </span>
                            </span>
                        </h1>
                        <p
                            className="hero-rise mb-6 max-w-prose text-base text-pretty text-muted-foreground md:text-lg"
                            style={after(0)}
                        >
                            Audit, tax and financial advisory for SMEs, SACCOs
                            and NGOs in Kenya. I help you stay compliant, keep
                            clean books and plan with confidence.
                        </p>
                        <div
                            className="hero-rise mb-8 flex flex-col gap-3 sm:flex-row md:mb-6"
                            style={after(1)}
                        >
                            <Button asChild variant="brand" size="lg">
                                <Link href={book()}>Book a consultation</Link>
                            </Button>
                            <Button asChild variant="outline" size="lg">
                                <Link href={expertiseIndex()}>
                                    Explore expertise
                                </Link>
                            </Button>
                        </div>
                        <ul
                            className="hero-rise flex flex-wrap gap-x-8 gap-y-4 border-t pt-5 md:gap-10"
                            style={after(2)}
                        >
                            {stats.map(({ value, label }) => (
                                <li key={label}>
                                    <b className="block font-serif text-2xl font-semibold text-primary md:text-3xl">
                                        <CountUp value={value} />
                                    </b>
                                    <span className="text-xs text-muted-foreground sm:text-sm">
                                        {label}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>

                    {/*
                     * md+: the 5:6 photo is as wide as the column, or as wide as
                     * the screen height allows, whichever is smaller. 10.5rem is
                     * the header, the hero padding and the cards' overhang; the
                     * extra 1.5rem is the md:pr-6 beside the photo.
                     */}
                    <div className="relative mx-auto w-full max-w-72 sm:max-w-80 md:w-[min(100%,calc((100svh-10.5rem)*5/6+1.5rem))] md:max-w-none md:pr-6">
                        {/* Offset brand block behind the photo; it settles into place on load. */}
                        <div
                            aria-hidden
                            className="hero-frame absolute inset-0 translate-x-4 translate-y-4 rotate-3 rounded-2xl bg-brand/80 md:translate-x-6 md:translate-y-6"
                        />
                        <div
                            aria-hidden
                            className="hero-frame absolute inset-0 -translate-x-3 -translate-y-3 -rotate-2 rounded-2xl border-2 border-cta"
                            style={{ animationDelay: '300ms' }}
                        />
                        <Portrait
                            src={photoUrl}
                            srcSet={photoSrcSet}
                            sizes="(min-width: 768px) 520px, 320px"
                            priority
                            className="relative rounded-2xl border-0 shadow-xl outline-0"
                        />

                        {badge && (
                            <div
                                className="hero-float absolute -top-4 -right-2 flex items-center gap-2 rounded-full border bg-card/95 px-3 py-1.5 text-sm shadow-lg backdrop-blur md:-right-4"
                                style={order(6)}
                            >
                                <Award className="size-4 text-cta" />
                                <span>
                                    <b className="font-semibold">
                                        {badge.value}
                                    </b>{' '}
                                    <span className="text-muted-foreground">
                                        {badge.label}
                                    </span>
                                </span>
                            </div>
                        )}

                        {nextSlot && (
                            <Link
                                href={book({ query: { date: nextSlot.date } })}
                                className="hero-float group absolute -bottom-5 -left-3 flex items-center gap-3 rounded-xl border bg-card/95 px-4 py-3 shadow-xl backdrop-blur transition-colors hover:border-brand md:-left-8"
                                style={order(8)}
                            >
                                <span className="relative grid size-9 shrink-0 place-items-center rounded-full bg-brand/10 text-brand-strong">
                                    <CalendarCheck className="size-4.5" />
                                    <span className="absolute top-0 right-0 flex size-2.5">
                                        <span className="absolute inline-flex size-full animate-ping rounded-full bg-emerald-500 opacity-60" />
                                        <span className="relative inline-flex size-2.5 rounded-full bg-emerald-500" />
                                    </span>
                                </span>
                                <span className="text-sm leading-tight">
                                    <span className="block text-xs text-muted-foreground">
                                        Next available
                                    </span>
                                    <b className="font-semibold">
                                        {nextSlot.label}, {nextSlot.time}
                                    </b>
                                    <span className="ml-1.5 text-brand-strong transition-transform group-hover:translate-x-0.5">
                                        →
                                    </span>
                                </span>
                            </Link>
                        )}
                    </div>
                </div>
            </Container>
        </section>
    );
}
