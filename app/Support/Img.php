<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class Img
{
    /** Public URL of an uploaded image (served from the public disk). */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Convert an uploaded raster image on the public disk to WebP (smaller, faster LCP)
     * and return the new path. Originals that cannot be converted are returned unchanged.
     */
    public static function toWebp(string $path, int $maxWidth = 1600, int $quality = 82): string
    {
        $disk = Storage::disk('public');
        if (! function_exists('imagewebp') || ! $disk->exists($path) || preg_match('/\.(webp|svg)$/i', $path)) {
            return $path;
        }
        $img = @imagecreatefromstring($disk->get($path));
        if (! $img) {
            return $path;
        }
        if (imagesx($img) > $maxWidth) {
            $img = imagescale($img, $maxWidth);
        }
        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        $new = preg_replace('/\.[^.]+$/', '', $path).'.webp';
        ob_start();
        imagewebp($img, null, $quality);
        $disk->put($new, ob_get_clean());
        $disk->delete($path);

        return $new;
    }
}
