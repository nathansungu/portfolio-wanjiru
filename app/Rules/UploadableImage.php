<?php

namespace App\Rules;

use App\Services\ImageProcessor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Any photo the server can actually decode: JPG, PNG, WebP, GIF, AVIF, and HEIC (iPhone)
 * where Imagick supports it. No SVG (it can carry scripts). No minimum size: small images
 * are accepted and the form warns that they may look soft.
 */
class UploadableImage implements ValidationRule
{
    public const MAX_KB = 15360;

    /** @return list<mixed> rules for an optional image field */
    public static function rules(): array
    {
        return ['nullable', 'file', 'max:'.self::MAX_KB, 'mimes:jpg,jpeg,png,webp,gif,avif,heic,heif', new self];
    }

    /** @return array<string, string> messages for the field's rules */
    public static function messages(string $field, string $label): array
    {
        return [
            "{$field}.file" => "The {$label} must be a photo (JPG, PNG, WebP or HEIC).",
            "{$field}.mimes" => "The {$label} must be a photo (JPG, PNG, WebP or HEIC).",
            "{$field}.max" => "The {$label} must be 15 MB or smaller.",
        ];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $size = app(ImageProcessor::class)->inspect((string) $value->getRealPath());

        if ($size === null) {
            $fail("We couldn't read this image. Try a JPG or PNG copy of it.");
        } elseif ($size[0] * $size[1] > ImageProcessor::MAX_PIXELS) {
            $fail('This image is too large (over 60 megapixels). Try a smaller copy.');
        }
    }
}
