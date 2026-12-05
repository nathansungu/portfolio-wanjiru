import { cn } from '@/lib/utils';

/** Placeholder portrait until the owner uploads a photo (profile-photo step). */
export function Portrait({
    className,
    src,
    srcSet,
    sizes,
    priority = false,
}: {
    className?: string;
    src?: string | null;
    srcSet?: string | null;
    sizes?: string;
    /** Above the fold: load eagerly and first. Otherwise lazy. */
    priority?: boolean;
}) {
    return (
        <div
            className={cn(
                'aspect-5/6 overflow-hidden rounded-md border-[5px] border-card outline outline-border',
                className,
            )}
        >
            {src ? (
                <img
                    src={src}
                    srcSet={srcSet ?? undefined}
                    sizes={srcSet ? sizes : undefined}
                    width={500}
                    height={600}
                    loading={priority ? 'eager' : 'lazy'}
                    fetchPriority={priority ? 'high' : 'auto'}
                    decoding="async"
                    alt="Wanjiru Kamau, CPA(K)"
                    className="size-full object-cover"
                />
            ) : (
                <svg
                    viewBox="0 0 300 360"
                    preserveAspectRatio="xMidYMin slice"
                    role="img"
                    aria-label="Portrait placeholder"
                    className="size-full"
                >
                    <rect width="300" height="360" fill="#32407A" />
                    <path
                        d="M50 360c0-75 45-105 100-105s100 30 100 105z"
                        fill="#232C52"
                    />
                    <rect
                        x="132"
                        y="232"
                        width="36"
                        height="38"
                        fill="#C98F6B"
                    />
                    <ellipse cx="150" cy="165" rx="50" ry="60" fill="#D9A27C" />
                    <path
                        d="M96 172c-14-76 28-108 58-108 42 0 68 36 52 112-4-44-18-64-54-66-32 2-48 22-56 62z"
                        fill="#2A1A14"
                    />
                    <circle
                        cx="120"
                        cy="186"
                        r="9"
                        fill="#E58A7B"
                        opacity=".45"
                    />
                    <circle
                        cx="180"
                        cy="186"
                        r="9"
                        fill="#E58A7B"
                        opacity=".45"
                    />
                    <path
                        d="M120 150q12-8 22 0M158 150q12-8 22 0"
                        stroke="#2A1A14"
                        strokeWidth="3"
                        fill="none"
                    />
                    <circle cx="132" cy="166" r="5" fill="#2A1A14" />
                    <circle cx="168" cy="166" r="5" fill="#2A1A14" />
                    <path
                        d="M124 190q26 30 52 0z"
                        fill="#fff"
                        stroke="#8A3B2E"
                        strokeWidth="3"
                        strokeLinejoin="round"
                    />
                    <circle cx="99" cy="200" r="5" fill="#E8AD90" />
                    <circle cx="201" cy="200" r="5" fill="#E8AD90" />
                    <path
                        d="M112 262l38 36 38-36"
                        stroke="#fff"
                        strokeWidth="5"
                        fill="none"
                    />
                </svg>
            )}
        </div>
    );
}
