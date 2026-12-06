import { Link } from '@inertiajs/react';
import { Check, Clock } from 'lucide-react';
import { formatKes } from '@/lib/format';
import { show } from '@/routes/services';
import type { Service } from '@/types/services';

const MAX_INCLUSIONS = 3;

/**
 * A service as an offer: what it is, how long it takes, what is included and a
 * clear next step. The price only appears while the owner has prices public.
 */
export function ServiceCard({ service }: { service: Service }) {
    const extra = service.inclusions.length - MAX_INCLUSIONS;

    return (
        <Link
            href={show(service.slug)}
            className="group card-interactive relative flex h-full flex-col overflow-hidden rounded-xl border bg-card p-5 hover:border-brand"
        >
            {/* Brand bar that grows across the top on hover. */}
            <span
                aria-hidden
                className="absolute inset-x-0 top-0 h-1 origin-left scale-x-25 bg-brand transition-transform duration-300 group-hover:scale-x-100"
            />

            <div className="mb-3 flex flex-wrap items-center gap-2">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-brand/10 px-2.5 py-1 text-xs font-medium text-brand-strong">
                    <Clock className="size-3.5" />
                    {service.turnaround}
                </span>
                {service.priceKes !== null && (
                    <span className="ml-auto font-serif text-lg font-semibold text-primary">
                        {formatKes(service.priceKes)}
                    </span>
                )}
            </div>

            <h3 className="mb-1.5 text-xl">{service.name}</h3>
            <p className="mb-4 text-muted-foreground">{service.description}</p>

            {service.inclusions.length > 0 && (
                <ul className="mb-5 space-y-1.5 text-sm">
                    {service.inclusions.slice(0, MAX_INCLUSIONS).map((x) => (
                        <li key={x} className="flex gap-2">
                            <Check className="mt-0.5 size-4 shrink-0 text-cta" />
                            {x}
                        </li>
                    ))}
                    {extra > 0 && (
                        <li className="pl-6 text-muted-foreground">
                            + {extra} more
                        </li>
                    )}
                </ul>
            )}

            <span className="mt-auto font-semibold text-brand-strong">
                Request this service{' '}
                <span
                    aria-hidden
                    className="inline-block transition-transform group-hover:translate-x-1"
                >
                    →
                </span>
            </span>
        </Link>
    );
}
