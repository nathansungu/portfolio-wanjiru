export type Post = {
    id: number;
    slug: string;
    title: string;
    category: string;
    excerpt: string;
    minutes: number;
    date: string;
    published: boolean;
    /** Sanitized HTML. Only present on detail and edit pages. */
    body: string | null;
    coverUrl: string | null;
    coverSrcSet: string | null;
};
