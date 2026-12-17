<?php

namespace App\Models;

use App\Support\SpotifyPlaylist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Playlist extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'spotify_playlist_id',
        'spotify_url',
        'is_favorite',
    ];

    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function embedUrl(): string
    {
        return SpotifyPlaylist::embedUrl($this->spotify_playlist_id);
    }
}
