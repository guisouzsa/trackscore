<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\TrackReview;
use App\Services\Spotify\SpotifyStats;
use App\Support\Sql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Estatísticas pessoais. Tudo aqui vem das AVALIAÇÕES feitas no TrackScore —
 * não são dados de reprodução (o que o usuário realmente ouviu).
 */
class StatsController extends Controller
{
    public function index(Request $request, SpotifyStats $spotify)
    {
        $user = $request->user();
        $year = (int) $request->query('ano') ?: null;
        $reviews = fn () => Review::where('user_id', $user->id)->when($year, fn ($q) => $q->whereYear('reviews.created_at', $year));
        $tracks = fn () => TrackReview::where('user_id', $user->id)->when($year, fn ($q) => $q->whereYear('track_reviews.created_at', $year));

        $distribution = Review::distribution($reviews());

        $monthly = $reviews()->selectRaw(Sql::yearMonth('reviews.created_at').' m, count(*) c')->groupBy('m')->orderBy('m')->pluck('c', 'm');
        $topArtists = DB::table('reviews')->join('album_artist', fn ($j) => $j->on('album_artist.album_id', '=', 'reviews.album_id')->where('album_artist.is_primary', true))
            ->join('artists', 'artists.id', '=', 'album_artist.artist_id')->where('reviews.user_id', $user->id)
            ->when($year, fn ($q) => $q->whereYear('reviews.created_at', $year))
            ->selectRaw('artists.id, artists.name, artists.slug, count(*) c, avg(reviews.rating) a')->groupBy('artists.id', 'artists.name', 'artists.slug')->orderByDesc('c')->orderByDesc('a')->limit(8)->get();
        $topGenres = DB::table('reviews')->join('album_genre', 'album_genre.album_id', '=', 'reviews.album_id')->join('genres', 'genres.id', '=', 'album_genre.genre_id')
            ->where('reviews.user_id', $user->id)->when($year, fn ($q) => $q->whereYear('reviews.created_at', $year))
            ->selectRaw('genres.name, count(*) c')->groupBy('genres.name')->orderByDesc('c')->limit(8)->get();

        $years = Review::where('user_id', $user->id)->selectRaw(Sql::year('created_at').' y')->distinct()->orderByDesc('y')->pluck('y');

        return view('stats.index', [
            'year' => $year, 'years' => $years, 'totalAlbums' => $reviews()->count(), 'totalTracks' => $tracks()->count(),
            'average' => round((float) $reviews()->avg('rating'), 2) ?: null, 'distribution' => $distribution, 'monthly' => $monthly,
            'topArtists' => $topArtists, 'topGenres' => $topGenres,
            'best' => $reviews()->with('album.artists')->orderByDesc('rating')->latest()->limit(5)->get(),
            'latest' => $reviews()->with('album.artists')->latest()->limit(5)->get(),
            'favorites' => $user->favoriteAlbums()->count(),
            'spotify' => $user->spotifyConnection,
        ]);
    }

    public function wrapped(Request $request, int $year)
    {
        abort_unless($year >= 2000 && $year <= (int) now()->year, 404);
        $user = $request->user();
        $reviews = Review::with('album.artists', 'album.genres')->where('user_id', $user->id)->whereYear('created_at', $year)->get();
        $trackReviews = TrackReview::with('track.artists')->where('user_id', $user->id)->whereYear('created_at', $year)->get();

        $topArtist = $reviews->flatMap(fn ($r) => $r->album->artists->take(1))->countBy('name')->sortDesc()->keys()->first();
        $topGenre = $reviews->flatMap(fn ($r) => $r->album->genres->pluck('name'))->countBy()->sortDesc()->keys()->first();
        $bestAlbum = $reviews->sortByDesc('rating')->first();
        $bestTrack = $trackReviews->sortByDesc('rating')->first();
        // "Melhor descoberta": melhor nota entre álbuns pouco avaliados pela comunidade.
        $discovery = $reviews->filter(fn ($r) => Review::where('album_id', $r->album_id)->count() <= 3)->sortByDesc('rating')->first();

        return view('stats.wrapped', [
            'year' => $year, 'count' => $reviews->count(), 'trackCount' => $trackReviews->count(),
            'average' => $reviews->count() ? round($reviews->avg('rating'), 2) : null,
            'topArtist' => $topArtist, 'topGenre' => $topGenre, 'bestAlbum' => $bestAlbum, 'bestTrack' => $bestTrack, 'discovery' => $discovery,
        ]);
    }
}
