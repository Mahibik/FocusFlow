<?php

namespace App\Support;

/**
 * Validates Spotify playlist links and builds Spotify Embed URLs (PRD 4.5).
 *
 * Only open.spotify.com playlist links and spotify:playlist: URIs are
 * accepted, so the iframe source can never point at an arbitrary host.
 */
final class SpotifyPlaylist
{
    private const ID_PATTERN = '[A-Za-z0-9]{22}';

    public static function extractId(?string $input): ?string
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        // spotify:playlist:37i9dQZF1DXcBWIGoYBM5M
        if (preg_match('~^spotify:playlist:('.self::ID_PATTERN.')$~D', $input, $m)) {
            return $m[1];
        }

        $parts = parse_url($input);

        if (! is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || strtolower($parts['host'] ?? '') !== 'open.spotify.com'
            || isset($parts['user'])
            || isset($parts['port'])) {
            return null;
        }

        // /playlist/{id}, /embed/playlist/{id}, /intl-id/playlist/{id}
        $path = '~^/(?:intl-[a-z]{2}(?:-[A-Za-z]{2})?/)?(?:embed/)?playlist/('.self::ID_PATTERN.')/?$~D';

        return preg_match($path, $parts['path'] ?? '', $m) ? $m[1] : null;
    }

    public static function isValid(?string $input): bool
    {
        return self::extractId($input) !== null;
    }

    public static function canonicalUrl(string $playlistId): string
    {
        return 'https://open.spotify.com/playlist/'.$playlistId;
    }

    public static function embedUrl(string $playlistId): string
    {
        return 'https://open.spotify.com/embed/playlist/'.$playlistId.'?utm_source=generator';
    }
}
