<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\LibraryEntry;
use App\Models\Track;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status');
        $statusOk = array_key_exists($status, LibraryEntry::STATUSES) ? $status : null;

        $entries = LibraryEntry::with('album.artists')->where('user_id', $user->id)
            ->when($statusOk, fn ($q) => $q->where('status', $statusOk))->latest('updated_at')->paginate(24)->withQueryString();
        $counts = LibraryEntry::where('user_id', $user->id)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $ratings = $user->reviews()->whereIn('album_id', $entries->pluck('album_id'))->pluck('rating', 'album_id');

        $view = $request->query('aba');
        $favAlbums = $favTracks = $favArtists = collect();
        if (in_array($view, ['favoritos'], true)) {
            $favAlbums = $user->favoriteAlbums()->with('artists')->orderByPivot('created_at', 'desc')->get();
            $favTracks = $user->favoriteTracks()->with(['artists', 'album'])->orderByPivot('created_at', 'desc')->get();
            $favArtists = $user->favoriteArtists()->orderByPivot('created_at', 'desc')->get();
        }
        return view('library.index', compact('entries', 'counts', 'statusOk', 'ratings', 'view', 'favAlbums', 'favTracks', 'favArtists'));
    }

    public function set(Request $request, Album $album)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(LibraryEntry::STATUSES))]]);
        LibraryEntry::updateOrCreate(['user_id' => $request->user()->id, 'album_id' => $album->id], ['status' => $data['status']]);
        return back()->with('status', 'Biblioteca atualizada: '.LibraryEntry::STATUSES[$data['status']].'.');
    }

    public function remove(Request $request, Album $album)
    {
        LibraryEntry::where(['user_id' => $request->user()->id, 'album_id' => $album->id])->delete();
        return back()->with('status', 'Removido da biblioteca.');
    }

    // ---------------------------------------------------------------- favoritos

    public function favoriteAlbum(Request $request, Album $album)
    {
        $user = $request->user();
        if ($user->favoriteAlbums()->whereKey($album->id)->exists()) {
            $user->favoriteAlbums()->detach($album->id);
            ActivityLogger::forget('album', $album->id, 'favorite');
            return back()->with('status', 'Removido dos favoritos.');
        }
        $user->favoriteAlbums()->attach($album->id);
        ActivityLogger::record($user, 'favorite', 'album', $album->id);
        return back()->with('status', 'Álbum adicionado aos favoritos.');
    }

    /** Os "4 destaques" do perfil: subconjunto opcional dos favoritos, sem limitar a biblioteca. */
    public function highlight(Request $request, Album $album)
    {
        $user = $request->user();
        $current = DB::table('favorites')->where(['user_id' => $user->id, 'album_id' => $album->id])->first();
        if (! $current) return back()->with('error', 'Favorite o álbum antes de destacá-lo.');

        if ($current->highlight_position) {
            DB::table('favorites')->where(['user_id' => $user->id, 'album_id' => $album->id])->update(['highlight_position' => null]);
            return back()->with('status', 'Removido dos destaques do perfil.');
        }
        $taken = DB::table('favorites')->where('user_id', $user->id)->whereNotNull('highlight_position')->pluck('highlight_position')->all();
        $slot = collect([1, 2, 3, 4])->first(fn ($p) => ! in_array($p, $taken, true));
        if (! $slot) return back()->with('error', 'Você já tem 4 destaques. Remova um para escolher outro.');

        DB::table('favorites')->where(['user_id' => $user->id, 'album_id' => $album->id])->update(['highlight_position' => $slot]);
        return back()->with('status', 'Álbum adicionado aos destaques do perfil.');
    }

    public function favoriteTrack(Request $request, Track $track)
    {
        $result = $request->user()->favoriteTracks()->toggle($track->id);
        return back()->with('status', $result['attached'] ? 'Música adicionada aos favoritos.' : 'Música removida dos favoritos.');
    }

    public function favoriteArtist(Request $request, Artist $artist)
    {
        $result = $request->user()->favoriteArtists()->toggle($artist->id);
        return back()->with('status', $result['attached'] ? 'Artista adicionado aos favoritos.' : 'Artista removido dos favoritos.');
    }
}
