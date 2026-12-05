import { Link } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { PostCard } from '@/components/site/post-card';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/blog';
import type { Post } from '@/types/blog';

const GAP = 16;
const INTERVAL_MS = 4000;

/**
 * Horizontally scrolling "Latest insights". Auto-advances unless the visitor
 * interacts, hovers, pauses it, or prefers reduced motion.
 */
export function InsightsCarousel({ posts }: { posts: Post[] }) {
    const track = useRef<HTMLDivElement>(null);
    const hovering = useRef(false);
    const [active, setActive] = useState(0);
    const [paused, setPaused] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    );
    const [interacted, setInteracted] = useState(false);
    const running = !paused && !interacted;

    const step = useCallback(() => {
        const first = track.current?.firstElementChild as HTMLElement | null;

        return first ? first.offsetWidth + GAP : 0;
    }, []);

    useEffect(() => {
        const el = track.current;

        if (!el) {
            return;
        }

        const stop = () => setInteracted(true);
        const events = ['pointerdown', 'touchstart', 'wheel', 'keydown'];
        events.forEach((e) => el.addEventListener(e, stop, { passive: true }));

        return () => events.forEach((e) => el.removeEventListener(e, stop));
    }, []);

    useEffect(() => {
        if (!running || posts.length < 2) {
            return;
        }

        const id = window.setInterval(() => {
            const el = track.current;

            if (!el || hovering.current) {
                return;
            }

            const max = el.scrollWidth - el.clientWidth;

            if (el.scrollLeft >= max - 4) {
                el.scrollTo({ left: 0, behavior: 'smooth' });
            } else {
                el.scrollBy({ left: step(), behavior: 'smooth' });
            }
        }, INTERVAL_MS);

        return () => window.clearInterval(id);
    }, [running, posts.length, step]);

    const go = (dir: -1 | 1) => {
        setInteracted(true);
        track.current?.scrollBy({ left: dir * step(), behavior: 'smooth' });
    };

    const goTo = (i: number) => {
        setInteracted(true);
        track.current?.scrollTo({ left: i * step(), behavior: 'smooth' });
    };

    const toggle = () => {
        if (running) {
            setPaused(true);
        } else {
            setPaused(false);
            setInteracted(false);
        }
    };

    if (posts.length === 0) {
        return null;
    }

    return (
        <div>
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-3xl">Latest insights</h2>
                {posts.length > 1 && (
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            className="hidden md:inline-flex"
                            aria-label="Previous article"
                            onClick={() => go(-1)}
                        >
                            ←
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            className="hidden md:inline-flex"
                            aria-label="Next article"
                            onClick={() => go(1)}
                        >
                            →
                        </Button>
                        <Button variant="outline" size="sm" onClick={toggle}>
                            {running ? 'Pause' : 'Play'}
                        </Button>
                    </div>
                )}
            </div>

            <div
                ref={track}
                onMouseEnter={() => (hovering.current = true)}
                onMouseLeave={() => (hovering.current = false)}
                onScroll={(e) => {
                    const s = step();

                    if (s) {
                        setActive(Math.round(e.currentTarget.scrollLeft / s));
                    }
                }}
                className="flex snap-x snap-mandatory [scrollbar-width:none] gap-4 overflow-x-auto pb-2 [&::-webkit-scrollbar]:hidden"
            >
                {posts.map((p) => (
                    <PostCard
                        key={p.id}
                        post={p}
                        className="flex-none basis-[82%] snap-start md:basis-[calc(33.333%-11px)]"
                    />
                ))}
            </div>

            {posts.length > 1 && (
                <div className="my-3 flex justify-center gap-2 md:hidden">
                    {posts.map((p, i) => (
                        <button
                            key={p.id}
                            type="button"
                            aria-label={`Article ${i + 1}`}
                            onClick={() => goTo(i)}
                            className={
                                i === active
                                    ? 'h-2.5 w-5.5 rounded-md bg-brand-strong'
                                    : 'size-2.5 rounded-full bg-border'
                            }
                        />
                    ))}
                </div>
            )}

            <p className="mt-2">
                <Link href={index()} className="text-brand-strong underline">
                    See all insights →
                </Link>
            </p>
        </div>
    );
}
