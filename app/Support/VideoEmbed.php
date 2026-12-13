<?php

namespace App\Support;

/**
 * Turns an admin-entered lesson video URL into a safe player embed.
 *
 * Only allowlisted providers/hosts are accepted — an arbitrary URL is
 * never dropped into an iframe src. Supported: YouTube (unlisted ok),
 * Vimeo, Bunny Stream (mediadelivery iframe) and direct MP4 files.
 * Returns null for anything else so the player shows an honest
 * "video not available yet" state instead of embedding unknown hosts.
 */
class VideoEmbed
{
    /** @return array{provider:string, embed_url:?string, mp4_url:?string}|null */
    public static function fromUrl(?string $url): ?array
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if (! in_array($scheme, ['https', 'http'], true)) {
            return null;
        }

        // YouTube: watch / youtu.be / embed / shorts / live
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $id = $query['v'] ?? null;
            if (! $id && preg_match('#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{6,})#', $path, $m)) {
                $id = $m[1];
            }
            return self::youtube($id);
        }
        if ($host === 'youtu.be' && preg_match('#^/([A-Za-z0-9_-]{6,})#', $path, $m)) {
            return self::youtube($m[1]);
        }

        // Vimeo: vimeo.com/{id} or player.vimeo.com/video/{id}
        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('#^/(\d+)#', $path, $m)) {
            return self::vimeo($m[1], $query['h'] ?? null);
        }
        if ($host === 'player.vimeo.com' && preg_match('#^/video/(\d+)#', $path, $m)) {
            return self::vimeo($m[1], $query['h'] ?? null);
        }

        // Bunny Stream iframe embed: iframe.mediadelivery.net/embed/{libraryId}/{videoId}
        if ($host === 'iframe.mediadelivery.net'
            && preg_match('#^/embed/(\d+)/([A-Za-z0-9-]{8,})#', $path, $m)) {
            return ['provider' => 'bunny', 'mp4_url' => null,
                'embed_url' => "https://iframe.mediadelivery.net/embed/{$m[1]}/{$m[2]}?autoplay=false&preload=true"];
        }

        // Direct MP4 file (HTML5 player, resume position supported).
        if (str_ends_with(strtolower($path), '.mp4')) {
            return ['provider' => 'mp4', 'embed_url' => null, 'mp4_url' => $url];
        }

        return null;
    }

    private static function youtube(?string $id): ?array
    {
        if (! $id || ! preg_match('/^[A-Za-z0-9_-]{6,}$/', $id)) {
            return null;
        }
        return ['provider' => 'youtube', 'mp4_url' => null,
            'embed_url' => "https://www.youtube-nocookie.com/embed/{$id}?rel=0&enablejsapi=1"];
    }

    private static function vimeo(string $id, ?string $hash): array
    {
        $url = "https://player.vimeo.com/video/{$id}";
        if ($hash && preg_match('/^[A-Za-z0-9]+$/', $hash)) {
            $url .= '?h='.$hash;
        }
        return ['provider' => 'vimeo', 'embed_url' => $url, 'mp4_url' => null];
    }
}
