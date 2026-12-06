import { Seo } from '@/components/site/seo';
import { Section } from '@/components/site/container';
import { ServiceCard } from '@/components/site/service-card';
import type { Service } from '@/types/services';

export default function ServicesIndex({ services }: { services: Service[] }) {
    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-2 text-4xl">Digital services</h1>
                <p className="mb-6 max-w-prose text-muted-foreground">
                    Services you can request online. Open one to see exactly
                    what is included and how long it takes.
                </p>
                {services.length === 0 ? (
                    <p>
                        No services are listed right now. Please check back
                        soon.
                    </p>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {services.map((s) => (
                            <ServiceCard key={s.id} service={s} />
                        ))}
                    </div>
                )}
            </Section>
        </>
    );
}
