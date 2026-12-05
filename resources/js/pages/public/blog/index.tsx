import { Seo } from '@/components/site/seo';
import { Section } from '@/components/site/container';
import { PostCard } from '@/components/site/post-card';
import type { Post } from '@/types/blog';

export default function BlogIndex({ posts }: { posts: Post[] }) {
    return (
        <>
            <Seo />
            <Section>
                <h1 className="mb-2 text-4xl">Insights</h1>
                <p className="mb-6 max-w-prose text-muted-foreground">
                    Practical notes on tax, audit and financial planning for
                    Kenyan businesses.
                </p>
                {posts.length === 0 ? (
                    <p>No posts yet. Please check back soon.</p>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {posts.map((p) => (
                            <PostCard key={p.id} post={p} />
                        ))}
                    </div>
                )}
            </Section>
        </>
    );
}
