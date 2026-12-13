<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'label'];

    public const CACHE_KEY = 'site_settings';

    protected static function booted(): void
    {
        // Any admin change invalidates the cached settings lookup.
        static::saved(function () {
            Cache::forget(static::CACHE_KEY);
            \App\Support\Site::flush();
        });
        static::deleted(function () {
            Cache::forget(static::CACHE_KEY);
            \App\Support\Site::flush();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allKeyed()[$key] ?? $default;
    }

    public static function set(string $key, mixed $value, string $group = 'general', ?string $label = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value, 'group' => $group, 'label' => $label]
        );
    }

    /** @return array<string, ?string> Cached; invalidated on save/delete. */
    public static function allKeyed(): array
    {
        return Cache::rememberForever(static::CACHE_KEY,
            fn () => static::pluck('value', 'key')->all());
    }
}
