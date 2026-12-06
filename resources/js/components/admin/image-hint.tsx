import { TriangleAlert } from 'lucide-react';
import type { PreparedImage } from '@/lib/prepare-image';

/** Notes under an image picker: no-preview formats (HEIC) and small images. */
export function ImageHint({ image }: { image: PreparedImage | null }) {
    if (!image) {
        return null;
    }

    return (
        <>
            {!image.previewable && (
                <p className="text-sm text-muted-foreground">
                    Your browser can't preview this format; it is converted when
                    you save.
                </p>
            )}
            {image.warning && (
                <p className="flex gap-1.5 text-sm text-foreground">
                    <TriangleAlert
                        className="mt-0.5 size-4 shrink-0 text-brand-strong"
                        aria-hidden
                    />
                    {image.warning}
                </p>
            )}
        </>
    );
}
