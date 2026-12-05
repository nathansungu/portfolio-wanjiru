import { Seo } from '@/components/site/seo';
import { Link } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { CtaBand } from '@/components/site/cta-band';
import { index } from '@/routes/blog';
import type { Post } from '@/types/blog';

export default function BlogShow({ post }: { post: Post }) {
    return (
        <>
            <Seo />

            <article className="py-12">
                <Container className="max-w-180">
                    <p className="mb-3">
                        <Link
                            href={index()}
                            className="text-brand-strong underline underline-offset-4"
                        >
                            All posts
                        </Link>
                    </p>

                    {!post.published && (
                        <p className="mb-4 rounded border border-l-4 border-l-amber-500 bg-card p-3 text-sm">
                            Draft preview. Only you can see this page.
                        </p>
                    )}

                    <span className="mb-2 block text-xs font-semibold tracking-wide text-brand-strong uppercase">
                        {post.category} · {post.minutes} min read
                    </span>
                    <h1 className="mb-2 text-4xl">{post.title}</h1>
                    <p className="mb-6 text-muted-foreground">{post.date}</p>

                    {post.coverUrl && (
                        <img
                            src={post.coverUrl}
                            srcSet={post.coverSrcSet ?? undefined}
                            sizes="(min-width: 768px) 720px, 100vw"
                            alt=""
                            width={1200}
                            height={630}
                            fetchPriority="high"
                            className="mb-8 aspect-[1200/630] w-full rounded-xl object-cover"
                        />
                    )}

                    {/* Sanitized server-side (App\Services\HtmlSanitizer) before it is stored. */}
                    <div
                        className="rich-text"
                        dangerouslySetInnerHTML={{ __html: post.body ?? '' }}
                    />
                </Container>
            </article>

            <CtaBand />
        </>
    );
}
