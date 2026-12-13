<?php

namespace App\Support;

use App\Models\AcademicLevel;
use App\Models\Setting;
use App\Models\Program;
use App\Models\Semester;
use Illuminate\Support\Collection;

/**
 * Request-memoized access to site settings and navigation data (Batch 3).
 * Settings themselves are cached in the Setting model and invalidated on
 * admin update; navigation levels/programs are queried once per request.
 * If the database has not been migrated yet, safe placeholder defaults are
 * returned so the layout never crashes before `php artisan migrate --seed`.
 */
class Site
{
    /** @var array<string, ?string>|null */
    protected static ?array $settings = null;

    protected static ?Collection $levels = null;

    protected static ?Collection $programs = null;

    protected static ?Collection $semesters = null;

    /** Clear request memoization (called when settings change in admin). */
    public static function flush(): void
    {
        static::$settings = null;
        static::$levels = null;
        static::$programs = null;
        static::$semesters = null;
    }

    /** Real academy defaults (Batch 0, 2026-12-13); admin settings override. */
    public static function defaults(): array
    {
        return [
            'site_name' => 'Aarem Online Educational Academy',
            'tagline' => 'Learn Smart. Achieve More.',
            'contact_phone' => '+977 9843543297',
            'contact_whatsapp' => '9779843543297',
            'contact_email' => 'Email to be announced (placeholder)',
            'contact_location' => 'Kathmandu, Nepal',
            'social_facebook' => 'https://www.facebook.com/Aarem99',
            'social_instagram' => '',
            'social_youtube' => 'https://www.youtube.com/@Aaremonline-Educationalacademy',
            'social_tiktok' => '',
            'stats_facebook_followers' => '6,387',
            'stats_programs' => '6',
            'stats_universities' => '3',
            'stats_top_lecture_views' => '15K+',
        ];
    }

    /** @return array<string, ?string> */
    public static function settings(): array
    {
        if (static::$settings === null) {
            try {
                static::$settings = array_merge(static::defaults(), array_filter(
                    Setting::allKeyed(),
                    fn ($value) => $value !== null && $value !== ''
                ));
            } catch (\Throwable) {
                static::$settings = static::defaults();
            }
        }

        return static::$settings;
    }

    public static function setting(string $key, ?string $default = null): ?string
    {
        $value = static::settings()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /** Digits-only WhatsApp number from settings (real published number). */
    public static function whatsappNumber(): string
    {
        return preg_replace('/\D+/', '', (string) static::setting('contact_whatsapp', '9779843543297'));
    }

    public static function whatsappUrl(string $message): string
    {
        return 'https://wa.me/'.static::whatsappNumber().'?text='.urlencode($message);
    }

    /** Published academic levels for header/footer navigation. */
    public static function levels(): Collection
    {
        if (static::$levels === null) {
            try {
                static::$levels = AcademicLevel::published()->orderBy('sort_order')->orderBy('id')->get();
            } catch (\Throwable) {
                static::$levels = collect();
            }
        }

        return static::$levels;
    }

    /** Published programs (with degree level) for header/footer/forms. */
    public static function programs(): Collection
    {
        if (static::$programs === null) {
            try {
                static::$programs = Program::published()
                    ->with('academicLevel:id,slug,name')
                    ->orderBy('sort_order')->orderBy('id')->get();
            } catch (\Throwable) {
                static::$programs = collect();
            }
        }

        return static::$programs;
    }

    /** Published semesters (with degree level) for enquiry forms. */
    public static function semesters(): Collection
    {
        if (static::$semesters === null) {
            try {
                static::$semesters = Semester::published()
                    ->with('academicLevel:id,slug,name')
                    ->orderBy('sort_order')->orderBy('id')->get();
            } catch (\Throwable) {
                static::$semesters = collect();
            }
        }

        return static::$semesters;
    }
}
