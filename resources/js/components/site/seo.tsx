import { Head, usePage } from '@inertiajs/react';
import type { Seo as SeoProps } from '@/types/seo';

/**
 * Page title, description and share tags from the page's `seo` prop. The same
 * tags are rendered server-side in app.blade.php; matching `head-key`s let this
 * replace them on client-side navigation instead of duplicating them.
 */
export function Seo() {
    const { seo, name } = usePage<{ seo: SeoProps; name: string }>().props;

    return (
        // The title callback in app.tsx adds " | site name", matching fullTitle.
        <Head title={seo.title}>
            <meta
                head-key="description"
                name="description"
                content={seo.description}
            />
            <meta
                head-key="robots"
                name="robots"
                content={seo.index ? 'index, follow' : 'noindex, nofollow'}
            />
            <link head-key="canonical" rel="canonical" href={seo.url} />
            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta
                head-key="og:title"
                property="og:title"
                content={seo.fullTitle}
            />
            <meta
                head-key="og:description"
                property="og:description"
                content={seo.description}
            />
            <meta head-key="og:url" property="og:url" content={seo.url} />
            <meta head-key="og:image" property="og:image" content={seo.image} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={name}
            />
            <meta head-key="og:locale" property="og:locale" content="en_KE" />
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content="summary_large_image"
            />
        </Head>
    );
}
