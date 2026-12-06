/**
 * Getting a picked photo ready for upload. Any image is accepted: the server turns it upright,
 * crops it to the right shape and makes the web sizes. Here we only shrink big photos (a 12 MB
 * phone picture goes up as ~1 MB) and warn when an image is small enough to look blurry.
 * Formats the browser cannot open (e.g. HEIC on most browsers) go up unchanged.
 */

/** What the file inputs accept. HEIC is listed by extension because browsers rarely know its type. */
export const IMAGE_ACCEPT = 'image/*,.heic,.heif';

export const IMAGE_HELP =
    'Any photo: JPG, PNG, WebP or HEIC (iPhone), up to 15 MB. It is cropped and resized for you.';

export type PreparedImage = {
    file: File;
    /** False when the browser cannot display it (no live preview). */
    previewable: boolean;
    warning: string | null;
};

const MAX_SIDE = 2400;
const SHRINK_ABOVE_BYTES = 1.5 * 1024 * 1024;

export async function prepareImage(
    file: File,
    { ratio, recommendedWidth }: { ratio: number; recommendedWidth: number },
): Promise<PreparedImage> {
    let bitmap: ImageBitmap;
    try {
        bitmap = await createImageBitmap(file, {
            imageOrientation: 'from-image',
        });
    } catch {
        return { file, previewable: false, warning: null };
    }

    const { width, height } = bitmap;
    // Width left after the server crops to the target shape.
    const croppedWidth = Math.round(Math.min(width, height * ratio));
    const warning =
        croppedWidth < recommendedWidth
            ? `This image is small (${croppedWidth} px wide after cropping), so it may look blurry. ${recommendedWidth} px or wider is best.`
            : null;

    const scale = Math.min(1, MAX_SIDE / Math.max(width, height));
    if (scale === 1 && file.size <= SHRINK_ABOVE_BYTES) {
        bitmap.close();

        return { file, previewable: true, warning };
    }

    const canvas = document.createElement('canvas');
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        bitmap.close();

        return { file, previewable: true, warning };
    }
    ctx.fillStyle = '#fff'; // JPEG has no transparency
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.9),
    );
    if (!blob || blob.size >= file.size) {
        return { file, previewable: true, warning };
    }

    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

    return {
        file: new File([blob], name, {
            type: 'image/jpeg',
            lastModified: Date.now(),
        }),
        previewable: true,
        warning,
    };
}
