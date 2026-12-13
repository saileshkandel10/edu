{{-- Batch 9: EducationalOrganization JSON-LD from real site settings only. --}}
@php
    $sameAs = array_values(array_filter([
        \App\Support\Site::setting('social_facebook'),
        \App\Support\Site::setting('social_youtube'),
        \App\Support\Site::setting('social_instagram'),
        \App\Support\Site::setting('social_tiktok'),
    ]));
    $org = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => \App\Support\Site::setting('site_name', 'Aarem Online Educational Academy'),
        'slogan' => \App\Support\Site::setting('tagline'),
        'url' => url('/'),
        'logo' => asset('images/logo.svg'),
        'telephone' => \App\Support\Site::setting('contact_phone'),
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Kathmandu',
            'addressCountry' => 'NP',
        ],
        'sameAs' => $sameAs ?: null,
    ]);
@endphp
<script type="application/ld+json">{!! json_encode($org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
