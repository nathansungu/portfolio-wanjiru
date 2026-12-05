import { Link } from '@inertiajs/react';
import { ExpertiseArt } from '@/components/site/expertise-art';
import { cn } from '@/lib/utils';
import { show } from '@/routes/blog';
import type { Post } from '@/types/blog';

const ART: Record<string, string> = {
    Tax: 'tax',
    Audit: 'audit',
    Planning: 'advisory',
};

export function PostCard({
    post,
    className,
}: {
    post: Post;
    className?: string;
}) {
    return (
        <Link
            href={show(post.slug)}
            className={cn(
                'card-interactive flex flex-col overflow-hidden rounded-xl border bg-card',
                className,
            )}
        >
            <div className="h-32 flex-none overflow-hidden bg-muted">
                {post.coverUrl ? (
                    <img
                        src={post.coverUrl}
                        srcSet={post.coverSrcSet ?? undefined}
                        sizes="(min-width: 768px) 340px, 100vw"
                        alt=""
                        width={640}
                        height={256}
                        loading="lazy"
                        decoding="async"
                        className="size-full object-cover"
                    />
                ) : (
                    <ExpertiseArt slug={ART[post.category] ?? 'risk'} />
                )}
            </div>
            <div className="flex flex-1 flex-col p-4">
                <span className="mb-1.5 text-xs font-semibold tracking-wide text-brand-strong uppercase">
                    {post.category} · {post.minutes} min read
                </span>
                <h3 className="mb-1 text-lg leading-snug">{post.title}</h3>
                <p className="mb-3 text-muted-foreground">{post.excerpt}</p>
                <span className="mt-auto font-semibold text-brand-strong">
                    Read article →
                </span>
            </div>
        </Link>
    );
}
