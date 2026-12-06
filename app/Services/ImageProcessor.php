<?php

namespace App\Services;

use GdImage;
use Imagick;
use RuntimeException;
use Throwable;

/**
 * Turns any uploaded photo (JPG, PNG, WebP, GIF, AVIF, and HEIC where Imagick supports it)
 * into clean web images: turned upright from the camera's EXIF orientation, metadata
 * (including GPS) stripped, centre-cropped to a fixed shape, never upscaled.
 *
 * Uses Imagick when the extension is loaded (needed for HEIC), otherwise GD.
 */
class ImageProcessor
{
    /** Refuse decompression bombs: 60 megapixels covers every phone camera. */
    public const MAX_PIXELS = 60_000_000;

    private const IMAGICK_FORMATS = ['JPEG', 'JPG', 'PNG', 'WEBP', 'GIF', 'AVIF', 'HEIC', 'HEIF'];

    /** [width, height] if the file is an image we can decode, else null. */
    public function inspect(string $file): ?array
    {
        try {
            if ($this->useImagick()) {
                $img = new Imagick;
                $img->pingImage($file);
                if (! in_array(strtoupper($img->getImageFormat()), self::IMAGICK_FORMATS, true)) {
                    return null;
                }
                $size = [$img->getImageWidth(), $img->getImageHeight()];
                $img->clear();

                return $size[0] > 0 && $size[1] > 0 ? $size : null;
            }

            $info = @getimagesize($file);
            if (! $info || ! in_array($info[2], $this->gdTypes(), true)) {
                return null;
            }

            return [$info[0], $info[1]];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Crops to width:height = $ratio and renders a JPEG master (at most $masterWidth wide,
     * JPEG so link previews work everywhere) plus a WebP copy per width.
     *
     * @param  list<int>  $widths
     * @return array{master: string, variants: array<int, string>}
     */
    public function render(string $file, float $ratio, int $masterWidth, array $widths): array
    {
        return $this->useImagick()
            ? $this->renderImagick($file, $ratio, $masterWidth, $widths)
            : $this->renderGd($file, $ratio, $masterWidth, $widths);
    }

    /** @return array{0: int, 1: int, 2: int, 3: int} x, y, width, height of the centred crop. */
    private function cropBox(int $width, int $height, float $ratio): array
    {
        if ($width / $height > $ratio) {
            $w = max(1, (int) round($height * $ratio));

            return [intdiv($width - $w, 2), 0, $w, $height];
        }
        $h = max(1, (int) round($width / $ratio));

        return [0, intdiv($height - $h, 2), $width, $h];
    }

    private function useImagick(): bool
    {
        return extension_loaded('imagick') && class_exists(Imagick::class);
    }

    // ---- Imagick

    private function renderImagick(string $file, float $ratio, int $masterWidth, array $widths): array
    {
        $img = new Imagick;
        $img->readImage($file);
        if ($img->getNumberImages() > 1) {
            $img->setIteratorIndex(0); // first frame of a GIF or burst
            $img = $img->getImage();
        }
        if ($img->getImageWidth() * $img->getImageHeight() > self::MAX_PIXELS) {
            throw new RuntimeException('Image too large.');
        }

        $this->orientImagick($img);
        if ($img->getImageColorspace() === Imagick::COLORSPACE_CMYK) {
            $img->transformImageColorspace(Imagick::COLORSPACE_SRGB);
        }
        $img->stripImage();

        [$x, $y, $w, $h] = $this->cropBox($img->getImageWidth(), $img->getImageHeight(), $ratio);
        $img->cropImage($w, $h, $x, $y);
        $img->setImagePage(0, 0, 0, 0);

        $master = $this->scaledImagick($img, min($masterWidth, $w), $ratio);
        $master->setImageBackgroundColor('white');
        $master = $master->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);
        $master->setImageFormat('jpeg');
        $master->setImageCompressionQuality(85);
        $master->setInterlaceScheme(Imagick::INTERLACE_JPEG);

        $variants = [];
        foreach ($this->variantWidths($widths, $w) as $key => $target) {
            $copy = $this->scaledImagick($img, $target, $ratio);
            $copy->setImageFormat('webp');
            $copy->setImageCompressionQuality(80);
            $variants[$key] = $copy->getImageBlob();
            $copy->clear();
        }

        return ['master' => $master->getImageBlob(), 'variants' => $variants];
    }

    private function scaledImagick(Imagick $img, int $width, float $ratio): Imagick
    {
        $copy = clone $img;
        if ($width < $img->getImageWidth()) {
            $copy->resizeImage($width, max(1, (int) round($width / $ratio)), Imagick::FILTER_LANCZOS, 1);
        }

        return $copy;
    }

    private function orientImagick(Imagick $img): void
    {
        match ($img->getImageOrientation()) {
            Imagick::ORIENTATION_TOPRIGHT => $img->flopImage(),
            Imagick::ORIENTATION_BOTTOMRIGHT => $img->rotateImage('#000', 180),
            Imagick::ORIENTATION_BOTTOMLEFT => $img->flipImage(),
            Imagick::ORIENTATION_LEFTTOP => $img->transposeImage(),
            Imagick::ORIENTATION_RIGHTTOP => $img->rotateImage('#000', 90),
            Imagick::ORIENTATION_RIGHTBOTTOM => $img->transverseImage(),
            Imagick::ORIENTATION_LEFTBOTTOM => $img->rotateImage('#000', -90),
            default => null,
        };
        $img->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
    }

    // ---- GD

    /** @return list<int> */
    private function gdTypes(): array
    {
        $types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
        if (function_exists('imagecreatefromavif') && defined('IMAGETYPE_AVIF')) {
            $types[] = IMAGETYPE_AVIF;
        }

        return $types;
    }

    private function renderGd(string $file, float $ratio, int $masterWidth, array $widths): array
    {
        $info = @getimagesize($file);
        if (! $info || $info[0] * $info[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Unreadable or too large image.');
        }

        // A 12 MP photo needs ~60 MB as a GD bitmap; leave room for the crop and copies.
        $limit = ini_get('memory_limit');
        if ($limit !== '-1' && $this->bytes((string) $limit) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }

        $source = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            IMAGETYPE_GIF => @imagecreatefromgif($file),
            default => function_exists('imagecreatefromavif') ? @imagecreatefromavif($file) : false,
        };
        if (! $source instanceof GdImage) {
            throw new RuntimeException('Unreadable image.');
        }
        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->orientGd($source, $file);
        }

        [$x, $y, $w, $h] = $this->cropBox(imagesx($source), imagesy($source), $ratio);
        $cropped = imagecrop($source, ['x' => $x, 'y' => $y, 'width' => $w, 'height' => $h]);
        if (! $cropped) {
            throw new RuntimeException('Could not crop image.');
        }
        unset($source);

        $master = $this->scaledGd($cropped, min($masterWidth, $w), $ratio);
        $flat = imagecreatetruecolor(imagesx($master), imagesy($master));
        imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $master, 0, 0, 0, 0, imagesx($master), imagesy($master));
        imageinterlace($flat, true);
        ob_start();
        imagejpeg($flat, null, 85);
        $jpeg = (string) ob_get_clean();

        $variants = [];
        foreach ($this->variantWidths($widths, $w) as $key => $target) {
            $copy = $this->scaledGd($cropped, $target, $ratio);
            imagesavealpha($copy, true);
            ob_start();
            imagewebp($copy, null, 80);
            $variants[$key] = (string) ob_get_clean();
        }

        return ['master' => $jpeg, 'variants' => $variants];
    }

    private function scaledGd(GdImage $img, int $width, float $ratio): GdImage
    {
        if ($width >= imagesx($img)) {
            return $img;
        }
        imagealphablending($img, false);
        $scaled = imagescale($img, $width, max(1, (int) round($width / $ratio)), IMG_BICUBIC);

        return $scaled ?: $img;
    }

    private function orientGd(GdImage $img, string $file): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;

        switch ((int) $orientation) {
            case 2: imageflip($img, IMG_FLIP_HORIZONTAL);
                break;
            case 3: $img = imagerotate($img, 180, 0) ?: $img;
                break;
            case 4: imageflip($img, IMG_FLIP_VERTICAL);
                break;
            case 5: $img = imagerotate($img, -90, 0) ?: $img;
                imageflip($img, IMG_FLIP_HORIZONTAL);
                break;
            case 6: $img = imagerotate($img, -90, 0) ?: $img;
                break;
            case 7: $img = imagerotate($img, 90, 0) ?: $img;
                imageflip($img, IMG_FLIP_HORIZONTAL);
                break;
            case 8: $img = imagerotate($img, 90, 0) ?: $img;
                break;
        }

        return $img;
    }

    // ---- shared

    /**
     * Widths to render, keyed by the srcset width they are saved under. Never upscales:
     * widths larger than the cropped image are skipped, except the smallest one.
     *
     * @param  list<int>  $widths
     * @return array<int, int>
     */
    private function variantWidths(array $widths, int $available): array
    {
        $out = [];
        foreach ($widths as $i => $w) {
            if ($w <= $available || $i === 0) {
                $out[$w] = min($w, $available);
            }
        }

        return $out;
    }

    private function bytes(string $value): int
    {
        $n = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }
}
