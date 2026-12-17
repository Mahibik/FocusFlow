<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use App\Support\SpotifyPlaylist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Saved Spotify playlists shown through Spotify Embed (PRD 4.5). Only the
 * playlist id is used to build the iframe URL, never the raw user input.
 */
class PlaylistController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);
        $playlistId = SpotifyPlaylist::extractId($data['url']);

        $user->playlists()->create([
            'name' => $data['name'],
            'spotify_playlist_id' => $playlistId,
            'spotify_url' => SpotifyPlaylist::canonicalUrl($playlistId),
            // The first saved playlist becomes the favourite automatically.
            'is_favorite' => ! $user->playlists()->exists(),
        ]);

        return redirect()->route('pomodoro.index')->with('status', 'Playlist saved.');
    }

    public function update(Request $request, Playlist $playlist): RedirectResponse
    {
        $this->authorizeOwner($playlist);

        $data = $this->validated($request);
        $playlistId = SpotifyPlaylist::extractId($data['url']);

        $playlist->update([
            'name' => $data['name'],
            'spotify_playlist_id' => $playlistId,
            'spotify_url' => SpotifyPlaylist::canonicalUrl($playlistId),
        ]);

        return redirect()->route('pomodoro.index')->with('status', 'Playlist updated.');
    }

    public function favorite(Playlist $playlist): RedirectResponse
    {
        $this->authorizeOwner($playlist);

        DB::transaction(function () use ($playlist) {
            Playlist::where('user_id', $playlist->user_id)->update(['is_favorite' => false]);
            $playlist->update(['is_favorite' => true]);
        });

        return redirect()->route('pomodoro.index')->with('status', 'Favourite playlist updated.');
    }

    public function destroy(Playlist $playlist): RedirectResponse
    {
        $this->authorizeOwner($playlist);

        $playlist->delete();

        return redirect()->route('pomodoro.index')->with('status', 'Playlist removed.');
    }

    /**
     * @return array{name:string, url:string}
     */
    private function validated(Request $request): array
    {
        return $request->validateWithBag('playlist', [
            'name' => ['required', 'string', 'max:100'],
            'url' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! SpotifyPlaylist::isValid(is_string($value) ? $value : null)) {
                        $fail('Enter a valid Spotify playlist link, e.g. https://open.spotify.com/playlist/...');
                    }
                },
            ],
        ]);
    }
}
