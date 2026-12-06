import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export function Container({
    className,
    ...props
}: HTMLAttributes<HTMLDivElement>) {
    return (
        <div
            className={cn('mx-auto w-full max-w-7xl px-5', className)}
            {...props}
        />
    );
}

export function Section({
    className,
    children,
    alt = false,
    ...props
}: HTMLAttributes<HTMLElement> & { alt?: boolean }) {
    return (
        <section
            className={cn(
                'reveal py-12 md:py-16',
                alt && 'texture-dots border-y bg-card',
                className,
            )}
            {...props}
        >
            <Container>{children}</Container>
        </section>
    );
}

export function Eyebrow({ children }: { children: React.ReactNode }) {
    return (
        <span className="mb-3 inline-block text-xs font-semibold tracking-widest text-brand-strong uppercase">
            {children}
        </span>
    );
}
