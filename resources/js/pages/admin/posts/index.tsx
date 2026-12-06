import { Head, Link, router } from '@inertiajs/react';
import { Eye, EyeOff, ExternalLink, Pencil, Plus, Trash2 } from 'lucide-react';
import {
    DataTable,
    DataTableEmpty,
    DataTableHead,
    DataTableRow,
    RowActions,
    StatusBadge,
} from '@/components/admin/data-table';
import { Button } from '@/components/ui/button';
import { create, destroy, edit, publish } from '@/routes/admin/posts';
import { show } from '@/routes/blog';
import type { Post } from '@/types/blog';

const COLUMNS = 4;

export default function AdminPosts({ posts }: { posts: Post[] }) {
    return (
        <>
            <Head title="Blogs" />
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-3xl">Blogs</h1>
                <Button asChild>
                    <Link href={create()}>
                        <Plus /> Write a new post
                    </Link>
                </Button>
            </div>

            <DataTable>
                <DataTableHead>
                    <th>Post</th>
                    <th className="hidden w-40 md:table-cell">Category</th>
                    <th className="w-28">Status</th>
                </DataTableHead>
                <tbody>
                    {posts.map((p) => (
                        <PostRow key={p.id} post={p} />
                    ))}
                    {posts.length === 0 && (
                        <DataTableEmpty colSpan={COLUMNS}>
                            No posts yet. Write your first one.
                        </DataTableEmpty>
                    )}
                </tbody>
            </DataTable>
        </>
    );
}

function PostRow({ post: p }: { post: Post }) {
    return (
        <DataTableRow muted={!p.published}>
            <td>
                <RowActions
                    label={`"${p.title}"`}
                    actions={[
                        { label: 'Edit', icon: Pencil, href: edit(p.id).url },
                        {
                            label: p.published ? 'View on site' : 'Preview',
                            icon: ExternalLink,
                            external: show(p.slug).url,
                        },
                        {
                            label: p.published ? 'Unpublish' : 'Publish',
                            icon: p.published ? EyeOff : Eye,
                            onSelect: () =>
                                router.patch(
                                    publish(p.id).url,
                                    { published: !p.published },
                                    { preserveScroll: true },
                                ),
                        },
                        {
                            label: 'Delete',
                            icon: Trash2,
                            destructive: true,
                            separated: true,
                            onSelect: () => {
                                if (
                                    window.confirm(
                                        `Delete "${p.title}"? It is removed from the blog.`,
                                    )
                                ) {
                                    router.delete(destroy(p.id).url, {
                                        preserveScroll: true,
                                    });
                                }
                            },
                        },
                    ]}
                />
            </td>
            <td>
                <Link
                    href={edit(p.id)}
                    className="font-medium text-foreground hover:underline"
                >
                    {p.title}
                </Link>
                <div className="text-muted-foreground">
                    {p.date}
                    {/* Category column is hidden on small screens. */}
                    <span className="md:hidden"> · {p.category}</span>
                </div>
            </td>
            <td className="hidden md:table-cell">{p.category}</td>
            <td>
                <StatusBadge
                    on={p.published}
                    onLabel="Published"
                    offLabel="Draft"
                />
            </td>
        </DataTableRow>
    );
}
