<?php

namespace App\Support;

/**
 * Resolves image/file paths stored in the database to public URLs.
 * Seeded demo images live in public/images/...; admin uploads live on the
 * public storage disk (storage/app/public, exposed via storage:link).
 */
class Media
{
    public static function url(?string $path, ?string $fallback = null): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return $fallback !== null ? static::url($fallback) : null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}
