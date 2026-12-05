import { Link } from '@inertiajs/react';
import { formatKes } from '@/lib/format';
import { show } from '@/routes/services';
import type { Service } from '@/types/services';

export function ServiceCard({ service }: { service: Service }) {
    return (
        <Link
            href={show(service.slug)}
            className="card-interactive block rounded border border-l-[5px] border-l-brand-strong bg-card px-4.5 py-4 hover:border-l-brand"
        >
            <h3 className="mb-1 text-xl">{service.name}</h3>
            <p className="text-muted-foreground">{service.description}</p>
            <p className="mt-2 font-serif text-xl font-semibold text-primary">
                {formatKes(service.priceKes)}
            </p>
        </Link>
    );
}
