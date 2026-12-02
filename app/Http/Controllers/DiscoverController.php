<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Genre;
use App\Models\MusicList;
use App\Services\Music\CatalogLookup;
use App\Services\Music\MusicManager;
use Illuminate\Http\Request;

class DiscoverController extends Controller
{
    public function __construct(private MusicManager $music, private CatalogLookup $lookup) {}

    public function index(Request $request)
    {
        $genre = (int) $request->query('genero', 0);
        $type = in_array($request->query('tipo'), ['album', 'single', 'ep'], true) ? $request->query('tipo') : null;

        $chart = $this->music->chart($genre);
        $albums = $chart['albums'];
        if ($type) $albums = array_values(array_filter($albums, fn ($a) => $a['type'] === $type));

        $recent = $this->music->recentReleases($genre);
        $brazil = $genre === 0 ? $this->music->brazilianAlbums() : [];

        $ann = fn ($items, $kind) => $this->lookup->annotate($items, $kind);

        // Catálogo da comunidade (dados reais das avaliações)
        $local = Album::with('artists')->withAvg('reviews', 'rating')->withCount('reviews');
        $filters = ['ano' => (int) $request->query('ano') ?: null, 'ltipo' => $request->query('ltipo'), 'lgenero' => (int) $request->query('lgenero') ?: null,
            'nota' => (float) $request->query('nota') ?: null, 'ordem' => $request->query('ordem', 'nota')];
        $communityQuery = (clone $local)->has('reviews')
            ->when($filters['ano'], fn ($q, $v) => $q->where('release_year', $v))
            ->when($filters['ltipo'], fn ($q, $v) => $q->where('release_type', $v))
            ->when($filters['lgenero'], fn ($q, $v) => $q->whereHas('genres', fn ($g) => $g->whereKey($v)))
            ->when($filters['nota'], fn ($q, $v) => $q->having('reviews_avg_rating', '>=', $v));
        $communityQuery = match ($filters['ordem']) {
            'recentes' => $communityQuery->orderByDesc('albums.created_at'),
            'populares' => $communityQuery->orderByDesc('reviews_count'),
            'raros' => $communityQuery->having('reviews_count', '<=', 2)->orderByDesc('reviews_avg_rating'),
            default => $communityQuery->orderByDesc('reviews_avg_rating')->orderByDesc('reviews_count'),
        };

        return view('discover.index', [
            'genres' => $this->music->genres(), 'genre' => $genre, 'type' => $type,
            'chartAlbums' => $ann(array_slice($albums, 0, 18), 'album'),
            'chartArtists' => $ann(array_slice($chart['artists'], 0, 12), 'artist'),
            'chartTracks' => $ann(array_slice($chart['tracks'], 0, 10), 'track'),
            'recent' => $ann(array_values(array_filter($recent, fn ($a) => in_array($a['type'], ['album', 'live', 'compilation', 'soundtrack', 'other'], true))), 'album'),
            'recentSingles' => $ann(array_values(array_filter($recent, fn ($a) => in_array($a['type'], ['single', 'ep'], true))), 'album'),
            'brazil' => $ann($brazil, 'album'),
            'community' => $communityQuery->limit(18)->get(), 'filters' => $filters,
            'localGenres' => Genre::orderBy('name')->get(), 'years' => Album::whereNotNull('release_year')->distinct()->orderByDesc('release_year')->pluck('release_year'),
            'lists' => MusicList::with(['user', 'albums' => fn ($a) => $a->limit(4)])->withCount(['likes', 'albums', 'tracks'])->where('is_public', true)->orderByDesc('likes_count')->latest()->limit(6)->get(),
            'sourcesDown' => ! $chart['albums'] && ! $chart['artists'],
        ]);
    }
}
