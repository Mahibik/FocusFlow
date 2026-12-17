<?php

namespace Tests\Unit;

use App\Support\Format;
use App\Support\SpotifyPlaylist;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pure PHP: no framework boot needed.
 */
class SupportClassesTest extends TestCase
{
    private const ID = '37i9dQZF1DXcBWIGoYBM5M';

    public static function acceptedLinks(): array
    {
        $id = self::ID;

        return [
            'share link' => ["https://open.spotify.com/playlist/$id"],
            'share link with si param' => ["https://open.spotify.com/playlist/$id?si=abc123"],
            'trailing slash' => ["https://open.spotify.com/playlist/$id/"],
            'embed link' => ["https://open.spotify.com/embed/playlist/$id"],
            'localised link' => ["https://open.spotify.com/intl-id/playlist/$id"],
            'spotify uri' => ["spotify:playlist:$id"],
            'surrounding spaces' => ["  https://open.spotify.com/playlist/$id  "],
        ];
    }

    public static function rejectedLinks(): array
    {
        $id = self::ID;

        return [
            'plain http' => ["http://open.spotify.com/playlist/$id"],
            'other host' => ["https://evil.example/playlist/$id"],
            'lookalike host' => ["https://open.spotify.com.evil.example/playlist/$id"],
            'host in path' => ["https://evil.example/open.spotify.com/playlist/$id"],
            'userinfo trick' => ["https://open.spotify.com@evil.example/playlist/$id"],
            'explicit port' => ["https://open.spotify.com:8443/playlist/$id"],
            'album' => ["https://open.spotify.com/album/$id"],
            'track' => ["https://open.spotify.com/track/$id"],
            'short id' => ['https://open.spotify.com/playlist/abc123'],
            'long id' => ["https://open.spotify.com/playlist/{$id}X"],
            'path traversal' => ["https://open.spotify.com/playlist/$id/../../x"],
            'javascript scheme' => ['javascript:alert(1)'],
            'data uri' => ['data:text/html,<script>alert(1)</script>'],
            'album uri' => ["spotify:album:$id"],
            'two uris separated by newline' => ["spotify:playlist:$id\nspotify:playlist:$id"],
            'markup injection' => ["https://open.spotify.com/playlist/$id\"><script>"],
            'empty' => [''],
        ];
    }

    #[DataProvider('acceptedLinks')]
    public function test_accepts_real_playlist_links(string $input): void
    {
        $this->assertSame(self::ID, SpotifyPlaylist::extractId($input));
    }

    #[DataProvider('rejectedLinks')]
    public function test_rejects_everything_else(string $input): void
    {
        $this->assertNull(SpotifyPlaylist::extractId($input));
    }

    public function test_embed_url_is_built_from_the_extracted_id_only(): void
    {
        $this->assertSame(
            'https://open.spotify.com/embed/playlist/'.self::ID.'?utm_source=generator',
            SpotifyPlaylist::embedUrl(self::ID),
        );
    }

    public function test_duration_formatting_matches_the_javascript_twin(): void
    {
        $this->assertSame('0m', Format::duration(0));
        $this->assertSame('<1m', Format::duration(59));
        $this->assertSame('1m', Format::duration(60));
        $this->assertSame('45m', Format::duration(2700));
        $this->assertSame('1h', Format::duration(3600));
        $this->assertSame('1h 30m', Format::duration(5400));
        $this->assertSame('25:00', Format::clock(1500));
        $this->assertSame('00:00', Format::clock(-3));
    }

    public function test_hex_colors_are_validated_before_reaching_inline_styles(): void
    {
        $this->assertSame('#C6FF35', Format::hexColor('#C6FF35'));
        $this->assertSame('#D9D9D4', Format::hexColor('red;background:url(x)'));
        $this->assertSame('#D9D9D4', Format::hexColor("#C6FF35\n"));
        $this->assertSame('#D9D9D4', Format::hexColor(null));
    }
}
