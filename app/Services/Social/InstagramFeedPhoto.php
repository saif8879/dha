<?php

namespace App\Services\Social;

use App\Models\SocialMedia;
use GdImage;

class InstagramFeedPhoto
{
    private const MIN_WIDTH = 320;

    private const MAX_WIDTH = 1440;

    private const MIN_RATIO = 0.8;

    private const MAX_RATIO = 1.91;

    /** Bound the decoded bitmap size even when the uploaded file compresses well. */
    private const MAX_SOURCE_PIXELS = 20_000_000;

    public static function needsConversion(SocialMedia $photo): bool
    {
        return $photo->mime !== 'image/jpeg'
            || ! self::widthIsSupported($photo)
            || ! self::ratioIsSupported($photo);
    }

    public static function widthIsSupported(SocialMedia $photo): bool
    {
        return ! $photo->width || ($photo->width >= self::MIN_WIDTH && $photo->width <= self::MAX_WIDTH);
    }

    public static function ratioIsSupported(SocialMedia $photo): bool
    {
        return ! $photo->width || ! $photo->height
            || ($photo->width >= self::MIN_RATIO * $photo->height && $photo->width <= self::MAX_RATIO * $photo->height);
    }

    public static function canConvert(SocialMedia $photo): bool
    {
        return $photo->kind === 'image' && $photo->disk === SocialMediaService::DISK
            && self::supports($photo->mime, (int) $photo->width, (int) $photo->height);
    }

    public static function jpeg(string $path): ?string
    {
        $size = @getimagesize($path);
        if (! $size || ! self::supports($size['mime'], $size[0], $size[1])) {
            return null;
        }

        $image = $size['mime'] === 'image/png' ? @imagecreatefrompng($path) : @imagecreatefromjpeg($path);
        if ($image === false) {
            return null;
        }
        if ($size['mime'] === 'image/jpeg') {
            $image = self::orientJpeg($image, $path);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $targetWidth = min(self::MAX_WIDTH, max(self::MIN_WIDTH, $width));
        $targetHeight = min(
            (int) floor($targetWidth / self::MIN_RATIO),
            max((int) ceil($targetWidth / self::MAX_RATIO), (int) round($targetWidth * $height / $width)),
        );
        $scale = min($targetWidth / $width, $targetHeight / $height);
        $drawWidth = max(1, (int) round($width * $scale));
        $drawHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($canvas === false) {
            return null;
        }
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled(
            $canvas, $image, intdiv($targetWidth - $drawWidth, 2), intdiv($targetHeight - $drawHeight, 2),
            0, 0, $drawWidth, $drawHeight, $width, $height,
        );

        $stream = tmpfile();
        if ($stream === false) {
            return null;
        }
        try {
            return imagejpeg($canvas, $stream, 90) ? (stream_get_contents($stream, offset: 0) ?: null) : null;
        } finally {
            fclose($stream);
        }
    }

    private static function supports(string $mime, int $width, int $height): bool
    {
        return $width > 0 && $height > 0 && $width * $height <= self::MAX_SOURCE_PIXELS
            && function_exists('imagejpeg')
            && match ($mime) {
                'image/png' => function_exists('imagecreatefrompng'),
                'image/jpeg' => function_exists('imagecreatefromjpeg'),
                default => false,
            };
    }

    private static function orientJpeg(GdImage $image, string $path): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (int) (@exif_read_data($path, 'IFD0')['Orientation'] ?? 1) : 1;
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }
        $degrees = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        return $degrees === 0 ? $image : (imagerotate($image, $degrees, 0) ?: $image);
    }
}
