import { site } from '@/lib/site';
import { cn } from '@/lib/utils';
import type { Book } from '@/types/shop';

/**
 * A book drawn in CSS from the book's colour: spine, page edges, gloss and
 * cover typography. Text is sized in container units so the same cover works
 * from a ~120px shop card up to the detail page.
 *
 * An uploaded cover image replaces the drawn design; the spine, page edges and
 * light stay on top of it so photos still read as a physical book.
 *
 * - `3d`: tilted on a shelf, straightens when a `.group` ancestor is hovered.
 * - `flat`: same cover, no tilt.
 * - `thumb`: tiny list thumbnail; no text (the title sits next to it).
 */
export function BookCover({
    book,
    variant = 'flat',
    sizes,
    priority = false,
    className,
}: {
    book: Pick<Book, 'title' | 'category' | 'coverColor'> &
        Partial<Pick<Book, 'coverUrl' | 'coverSrcSet'>>;
    variant?: '3d' | 'flat' | 'thumb';
    /** Rendered width of the cover, for picking the right srcset file. */
    sizes?: string;
    /** Above the fold: load the image eagerly. */
    priority?: boolean;
    className?: string;
}) {
    const thumb = variant === 'thumb';
    const image = book.coverUrl ?? null;

    return (
        <div
            className={cn('relative', className)}
            {...(thumb
                ? { 'aria-hidden': true }
                : { role: 'img', 'aria-label': `Cover of ${book.title}` })}
        >
            {/* Shadow the book casts on the shelf. */}
            {variant === '3d' && (
                <div className="absolute inset-x-[6%] -bottom-[3%] h-[5%] rounded-[50%] bg-black/35 blur-md" />
            )}

            <div
                className={cn(
                    'relative aspect-3/4',
                    variant === '3d' &&
                        'origin-left [transform:perspective(900px)_rotateY(-20deg)] transition-transform duration-500 ease-out group-hover:[transform:perspective(900px)_rotateY(-6deg)] motion-reduce:transition-none',
                )}
            >
                {/* Page edges: the paper block shows past the cover's fore-edge. */}
                <div
                    className={cn(
                        'absolute top-[2%] -right-[3%] bottom-[0.5%] w-[10%] rounded-r-xs bg-[repeating-linear-gradient(90deg,var(--color-stone-100)_0,var(--color-stone-100)_1.5px,var(--color-stone-300)_1.5px,var(--color-stone-300)_2.5px)] shadow-sm',
                        thumb && '-right-[5%] w-[12%]',
                    )}
                />

                <div
                    className={cn(
                        '@container absolute inset-0 overflow-hidden rounded-xs rounded-r-md text-white shadow-[0_6px_14px_-4px_rgb(0_0_0/0.45)]',
                    )}
                    style={{ backgroundColor: book.coverColor }}
                >
                    {image && (
                        <img
                            src={image}
                            srcSet={book.coverSrcSet ?? undefined}
                            sizes={
                                book.coverSrcSet
                                    ? (sizes ?? (thumb ? '48px' : '220px'))
                                    : undefined
                            }
                            width={300}
                            height={400}
                            alt=""
                            loading={priority ? 'eager' : 'lazy'}
                            decoding="async"
                            className="absolute inset-0 size-full object-cover"
                        />
                    )}

                    {/* Spine and hinge crease. */}
                    <div
                        className={cn(
                            'absolute inset-y-0 left-0 w-[8%] bg-linear-to-r',
                            image
                                ? 'from-black/35 via-black/10 to-transparent'
                                : 'from-black/45 via-black/20 to-black/5',
                        )}
                    />
                    <div className="absolute inset-y-0 left-[9.5%] w-px bg-white/25 shadow-[1px_0_2px_rgb(0_0_0/0.35)]" />

                    {/* Light falling across the cover. */}
                    <div
                        className={cn(
                            'absolute inset-0 bg-linear-to-br via-transparent',
                            image
                                ? 'from-white/10 to-black/10'
                                : 'from-white/20 to-black/25',
                        )}
                    />
                    <div className="absolute inset-x-0 top-0 h-1/3 bg-linear-to-b from-white/10 to-transparent" />

                    {!thumb && !image && (
                        <div className="relative flex h-full flex-col pt-[11cqw] pr-[9cqw] pb-[9cqw] pl-[17cqw]">
                            <span className="text-[6cqw] leading-tight font-semibold tracking-[0.18em] uppercase opacity-80">
                                {book.category}
                            </span>
                            <span className="mt-auto font-serif text-[11cqw] leading-[1.1] font-semibold text-balance">
                                {book.title}
                            </span>
                            <span className="mt-[5cqw] mb-[8cqw] block h-[1.2cqw] min-h-px w-[24%] rounded-full bg-amber-300/85" />
                            <span className="text-[5.5cqw] leading-tight tracking-wide opacity-80">
                                {site.name}
                            </span>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
