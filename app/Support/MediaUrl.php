<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Images are stored either as full URLs or as paths under public/ (media/...); clients always get a full URL.
 */
final class MediaUrl
{
    public static function from(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : url(ltrim($path, '/'));
    }
}
