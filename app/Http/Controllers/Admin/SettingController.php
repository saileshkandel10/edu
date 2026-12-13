<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** Editable settings: key => [label, group, type] */
    public static function definitions(): array
    {
        return [
            'site_name' => ['Site name', 'general', 'text'],
            'tagline' => ['Tagline', 'general', 'text'],
            'contact_phone' => ['Phone', 'contact', 'text'],
            'contact_whatsapp' => ['WhatsApp number (digits, with country code)', 'contact', 'text'],
            'contact_email' => ['Email', 'contact', 'text'],
            'contact_location' => ['Location', 'contact', 'text'],
            'social_facebook' => ['Facebook URL', 'social', 'url'],
            'social_instagram' => ['Instagram URL', 'social', 'url'],
            'social_youtube' => ['YouTube URL', 'social', 'url'],
            'social_tiktok' => ['TikTok URL', 'social', 'url'],
            'stats_facebook_followers' => ['Facebook Followers (stat, blank hides number)', 'stats', 'text'],
            'stats_programs' => ['Programs Supported (stat)', 'stats', 'text'],
            'stats_universities' => ['Universities Covered (stat)', 'stats', 'text'],
            'stats_top_lecture_views' => ['Views on Top YouTube Lecture (stat)', 'stats', 'text'],
        ];
    }

    public function index(): View
    {
        return view('admin.settings.index', [
            'definitions' => self::definitions(),
            'values' => Setting::allKeyed(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::definitions() as $key => [$label, $group, $type]) {
            $rules[$key] = $type === 'url'
                ? ['nullable', 'url', 'max:500']
                : ['nullable', 'string', 'max:500'];
        }

        $validated = $request->validate($rules);

        foreach (self::definitions() as $key => [$label, $group, $type]) {
            Setting::set($key, $validated[$key] ?? null, $group, $label);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Site settings updated.');
    }
}
