import { sectors } from '@/lib/site';

/**
 * "Who I work with": a slow, endless strip under the hero. The list is rendered
 * twice so the loop is seamless; the copy is hidden from screen readers.
 * With reduced motion the strip simply stands still.
 */
export function SectorsStrip() {
    const items = (copy: boolean) =>
        sectors.map((s) => (
            <li
                key={`${copy ? 'b' : 'a'}-${s}`}
                aria-hidden={copy || undefined}
                className="flex shrink-0 items-center gap-10 pr-10 font-serif text-lg whitespace-nowrap text-muted-foreground md:text-xl"
            >
                {s}
                <span aria-hidden className="size-1.5 rounded-full bg-cta" />
            </li>
        ));

    return (
        <section
            aria-label="Who I work with"
            className="marquee overflow-hidden border-y bg-card py-4"
        >
            {/* Fade the words out at both edges. */}
            <div className="mask-x-from-90% mask-x-to-100%">
                <ul className="marquee-track flex w-max">
                    {items(false)}
                    {items(true)}
                </ul>
            </div>
        </section>
    );
}
