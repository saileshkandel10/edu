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
            // Batch 5 payments. Gateway secrets stay in env vars only —
            // these are just enable toggles + manual payment details.
            'payment_esewa_enabled' => ['Enable eSewa checkout (needs ESEWA_* env vars)', 'payments', 'toggle'],
            'payment_khalti_enabled' => ['Enable Khalti checkout (needs KHALTI_* env vars)', 'payments', 'toggle'],
            'payment_manual_enabled' => ['Enable manual / bank transfer payments', 'payments', 'toggle'],
            'manual_bank_name' => ['Manual payment — bank name (to be added by academy)', 'payments', 'text'],
            'manual_account_name' => ['Manual payment — account holder name', 'payments', 'text'],
            'manual_account_number' => ['Manual payment — account number', 'payments', 'text'],
            'manual_esewa_id' => ['Manual payment — eSewa wallet ID', 'payments', 'text'],
            'manual_khalti_id' => ['Manual payment — Khalti wallet ID', 'payments', 'text'],
            'manual_payment_instructions' => ['Manual payment — instructions for students', 'payments', 'textarea'],
        ];
    }

    public function index(): View
    {
        return view('admin.settings.index', [
            'definitions' => self::definitions(),
            'values' => Setting::allKeyed(),
            // Status only — secret values are never shown in admin.
            'gatewayStatus' => [
                'eSewa' => \App\Services\Payments\PaymentSettings::esewaConfigured(),
                'Khalti' => \App\Services\Payments\PaymentSettings::khaltiConfigured(),
                'Manual details' => \App\Services\Payments\PaymentSettings::manualConfigured(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (self::definitions() as $key => [$label, $group, $type]) {
            $rules[$key] = match ($type) {
                'url' => ['nullable', 'url', 'max:500'],
                'toggle' => ['nullable', 'in:0,1'],
                'textarea' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:500'],
            };
        }

        $validated = $request->validate($rules);

        foreach (self::definitions() as $key => [$label, $group, $type]) {
            $value = $type === 'toggle'
                ? ($request->boolean($key) ? '1' : '0')
                : ($validated[$key] ?? null);
            Setting::set($key, $value, $group, $label);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Site settings updated.');
    }
}
