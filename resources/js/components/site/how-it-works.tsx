import { Link } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import { Eyebrow } from '@/components/site/container';
import { Button } from '@/components/ui/button';
import { book } from '@/routes';

export type Step = { title: string; text: string };

/**
 * Three numbered steps joined by a line that draws itself on scroll
 * (horizontal from md up, vertical on phones). Makes booking feel low-risk.
 */
export function HowItWorks({ steps }: { steps: Step[] }) {
    return (
        <div>
            <div className="mb-8 max-w-2xl">
                <Eyebrow>How it works</Eyebrow>
                <h2 className="text-3xl md:text-4xl">
                    From first call to a clear plan
                </h2>
            </div>

            <ol className="relative grid gap-8 md:grid-cols-3 md:gap-6">
                {/* Vertical line on phones, through the centre of the numbers. */}
                <span
                    aria-hidden
                    className="steps-line absolute top-6 bottom-6 left-6 w-0.5 origin-top bg-brand/40 md:hidden"
                    style={{ '--from-x': 1, '--from-y': 0 } as CSSProperties}
                />
                {/* Horizontal line from md up, from the first number to the last. */}
                <span
                    aria-hidden
                    className="steps-line absolute top-6 right-[calc(100%/6)] left-[calc(100%/6)] hidden h-0.5 origin-left bg-brand/40 md:block"
                />

                {steps.map((s, i) => (
                    <li
                        key={s.title}
                        className="relative flex gap-4 md:flex-col md:items-center md:text-center"
                    >
                        <span className="relative grid size-12 shrink-0 place-items-center rounded-full border-2 border-brand bg-background font-serif text-xl font-semibold text-brand-strong shadow-sm">
                            {i + 1}
                        </span>
                        <div className="md:max-w-xs">
                            <h3 className="mb-1 text-xl">{s.title}</h3>
                            <p className="text-muted-foreground">{s.text}</p>
                        </div>
                    </li>
                ))}
            </ol>

            <div className="mt-10 md:text-center">
                <Button asChild variant="brand" size="lg">
                    <Link href={book()}>Book a consultation</Link>
                </Button>
            </div>
        </div>
    );
}
