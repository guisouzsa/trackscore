<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Review;
use App\Models\Track;
use App\Models\TrackReview;
use App\Models\LibraryEntry;
use App\Services\Music\ArtistEnricher;
use App\Services\Music\CatalogImporter;
use App\Services\Music\CatalogLookup;
use App\Services\Music\MusicManager;
use App\Services\Music\ProviderUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    /** Média só é exibida com amostra mínima, para não sugerir consenso onde há uma única opinião. */
    public const MIN_REVIEWS_FOR_AVERAGE = 2;

    public function __construct(private CatalogImporter $importer, private CatalogLookup $lookup, private MusicManager $music) {}

    /** Importa (se necessário) um item vindo de uma fonte externa e redireciona para a página canônica. */
    public function resolve(string $source, string $kind, string $id)
    {
        abort_unless(in_array($source, ['deezer', 'itunes', 'musicbrainz', 'spotify'], true)
            && in_array($kind, ['album', 'artist', 'track'], true) && preg_match('/^[A-Za-z0-9\-]{1,40}$/', $id), 404);

        try {
            $model = match ($kind) {
                'album' => $this->importer->album($source, $id),
                'artist' => $this->importer->artist($source, $id),
                'track' => $this->importer->track($source, $id),
            };
        } catch (ProviderUnavailable $e) {
            return redirect()->route('search')->with('error', 'A fonte musical está indisponível agora. Tente novamente em instantes.');
        }
        abort_unless($model, 404, 'Não encontramos esse item na fonte musical.');

        return redirect()->route(match ($kind) { 'album' => 'albums.show', 'artist' => 'artists.show', 'track' => 'tracks.show' }, $model->slug);
    }

    public function album(Request $request, Album $album)
    {
        $album->load(['artists', 'genres', 'externalIdentifiers', 'tracks.artists']);
        $user = $request->user();

        $stats = Review::where('album_id', $album->id)->selectRaw('count(*) as c, avg(rating) as a')->first();
        $distribution = Review::distribution(Review::where('album_id', $album->id));
        $reviews = Review::with(['user', 'likes' => fn ($q) => $q->select('users.id')])->withCount(['likes', 'comments'])
            ->where('album_id', $album->id)->latest()->paginate(8)->withQueryString();
        $reviews->getCollection()->each->setRelation('album', $album);

        $trackStats = TrackReview::whereIn('track_id', $album->tracks->pluck('id'))->selectRaw('track_id, count(*) as c, avg(rating) as a')
            ->groupBy('track_id')->get()->keyBy('track_id');
        $myTrackRatings = $user ? TrackReview::where('user_id', $user->id)->whereIn('track_id', $album->tracks->pluck('id'))->pluck('rating', 'track_id') : collect();

        $primary = $album->artists->first();
        $related = Album::with('artists')->where('id', '!=', $album->id)
            ->when($primary, fn ($q) => $q->whereHas('artists', fn ($a) => $a->whereKey($primary->id)))->limit(6)->get();

        return view('catalog.album', [
            'album' => $album, 'count' => (int) $stats->c, 'average' => $stats->c >= self::MIN_REVIEWS_FOR_AVERAGE ? round((float) $stats->a, 1) : null,
            'rawAverage' => $stats->c ? round((float) $stats->a, 1) : null, 'distribution' => $distribution,
            'reviews' => $reviews, 'myReview' => $user ? Review::where(['user_id' => $user->id, 'album_id' => $album->id])->first() : null,
            'entry' => $user ? LibraryEntry::where(['user_id' => $user->id, 'album_id' => $album->id])->first() : null,
            'isFavorite' => $user ? $user->favoriteAlbums()->whereKey($album->id)->exists() : false,
            'highlight' => $user ? DB::table('favorites')->where(['user_id' => $user->id, 'album_id' => $album->id])->value('highlight_position') : null,
            'trackStats' => $trackStats, 'myTrackRatings' => $myTrackRatings, 'related' => $related,
            'lists' => $album->lists()->where('is_public', true)->with('user')->withCount('likes')->orderByDesc('likes_count')->limit(6)->get(),
            'sameGenre' => $album->genres->isNotEmpty() ? Album::with('artists')->where('id', '!=', $album->id)
                ->whereHas('genres', fn ($g) => $g->whereIn('genres.id', $album->genres->pluck('id')))->limit(6)->get() : collect(),
            'userLists' => $user ? $user->lists()->orderBy('title')->get(['id', 'title']) : collect(),
        ]);
    }

    public function track(Request $request, Track $track)
    {
        $track->load(['artists', 'album.artists', 'externalIdentifiers']);
        $user = $request->user();
        $stats = TrackReview::where('track_id', $track->id)->selectRaw('count(*) as c, avg(rating) as a')->first();
        $reviews = TrackReview::with('user')->where('track_id', $track->id)->latest()->paginate(8)->withQueryString();

        return view('catalog.track', [
            'track' => $track, 'count' => (int) $stats->c, 'average' => $stats->c >= self::MIN_REVIEWS_FOR_AVERAGE ? round((float) $stats->a, 1) : null,
            'rawAverage' => $stats->c ? round((float) $stats->a, 1) : null,
            'reviews' => $reviews, 'myReview' => $user ? TrackReview::where(['user_id' => $user->id, 'track_id' => $track->id])->first() : null,
            'isFavorite' => $user ? $user->favoriteTracks()->whereKey($track->id)->exists() : false,
            'albumReview' => ($user && $track->album_id) ? Review::where(['user_id' => $user->id, 'album_id' => $track->album_id])->first() : null,
            'lists' => $track->lists()->where('is_public', true)->with('user')->limit(6)->get(),
            'userLists' => $user ? $user->lists()->orderBy('title')->get(['id', 'title']) : collect(),
        ]);
    }

    public function artist(Request $request, Artist $artist, ArtistEnricher $enricher)
    {
        $artist->load('externalIdentifiers');
        $artist = $enricher->enrich($artist);
        $user = $request->user();

        $local = $artist->albums()->with('artists')->withAvg('reviews', 'rating')->withCount('reviews')->orderByDesc('release_year')->get();
        $discography = [];
        $topTracks = [];
        $unavailable = false;
        foreach (['deezer', 'itunes', 'musicbrainz'] as $source) {
            if (! ($id = $artist->externalId($source))) continue;
            try {
                $discography = $this->music->discography($source, $id);
                if ($source === 'deezer') $topTracks = $this->music->topTracks($source, $id);
                break;
            } catch (ProviderUnavailable) {
                $unavailable = true;
            }
        }
        $discography = $this->lookup->annotate($discography, 'album');
        $knownLocal = collect($discography)->pluck('local_url')->filter()->all();
        // Lançamentos já no catálogo que a fonte não listou continuam visíveis.
        $extra = $local->reject(fn ($a) => in_array(route('albums.show', $a->slug), $knownLocal, true));

        $groups = ['album' => [], 'ep' => [], 'single' => [], 'other' => []];
        foreach ($discography as $item) {
            $bucket = in_array($item['type'], ['album', 'ep', 'single'], true) ? $item['type'] : 'other';
            $groups[$bucket][] = $item;
        }

        $stats = Review::whereIn('album_id', $local->pluck('id'))->selectRaw('count(*) as c, avg(rating) as a')->first();

        return view('catalog.artist', [
            'artist' => $artist, 'groups' => $groups, 'extra' => $extra, 'local' => $local, 'unavailable' => $unavailable && ! $discography,
            'topTracks' => $this->lookup->annotate($topTracks, 'track'), 'reviewCount' => (int) $stats->c, 'average' => $stats->c ? round((float) $stats->a, 1) : null,
            'isFavorite' => $user ? $user->favoriteArtists()->whereKey($artist->id)->exists() : false,
            'lists' => \App\Models\MusicList::where('is_public', true)->whereHas('albums', fn ($q) => $q->whereIn('albums.id', $local->pluck('id')))->with('user')->limit(6)->get(),
        ]);
    }
}
