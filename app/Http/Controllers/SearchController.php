<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\MusicList;
use App\Models\SearchHistory;
use App\Models\Track;
use App\Models\User;
use App\Services\Music\CatalogLookup;
use App\Services\Music\MusicManager;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(private MusicManager $music, private CatalogLookup $lookup) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $type = in_array($request->query('tipo'), ['artistas', 'albuns', 'musicas', 'usuarios', 'listas'], true) ? $request->query('tipo') : null;
        $data = ['q' => $q, 'tipo' => $type, 'artists' => [], 'albums' => [], 'tracks' => [], 'singles' => [], 'users' => collect(), 'lists' => collect(),
            'meta' => ['sources' => [], 'failed' => [], 'degraded' => false], 'history' => collect()];

        if (mb_strlen($q) >= 2) {
            $result = $this->music->search($q, 10);
            $data['meta'] = $result['meta'];
            $albums = $result['albums'];
            // Fontes fora do ar: o catálogo local continua pesquisável.
            if (! $result['meta']['sources']) {
                $local = $this->localCatalog($q);
                [$result['artists'], $albums, $result['tracks']] = [$local['artists'], $local['albums'], $local['tracks']];
            }
            $data['artists'] = $this->lookup->annotate($result['artists'], 'artist');
            $annotated = $this->lookup->annotate($albums, 'album');
            $data['albums'] = array_values(array_filter($annotated, fn ($a) => in_array($a['type'], ['album', 'live', 'compilation', 'soundtrack', 'mixtape', 'other'], true)));
            $data['singles'] = array_values(array_filter($annotated, fn ($a) => in_array($a['type'], ['single', 'ep', 'remix'], true)));
            $data['tracks'] = $this->lookup->annotate($result['tracks'], 'track');
            $data['users'] = $this->users($q, 8);
            $data['lists'] = $this->lists($q, 8);

            if ($user = $request->user()) {
                SearchHistory::updateOrCreate(['user_id' => $user->id, 'term' => mb_substr($q, 0, 120)], ['searched_at' => now()]);
            }
        } elseif ($user = $request->user()) {
            $data['history'] = SearchHistory::where('user_id', $user->id)->latest('searched_at')->limit(8)->get();
        }
        return view('search.index', $data);
    }

    public function suggest(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $data = $this->music->suggest($q);
        $cap = fn (array $items, string $kind) => array_slice($this->lookup->annotate($items, $kind), 0, 4);
        $out = [
            'degraded' => $data['degraded'],
            'artists' => array_map(fn ($a) => ['title' => $a['name'], 'subtitle' => 'Artista', 'image' => $a['image'], 'url' => $a['url_local_or_resolve']], $cap($data['artists'], 'artist')),
            'albums' => array_map(fn ($a) => ['title' => $a['title'], 'subtitle' => trim(($a['artist'] ?? '').' · '.\App\Support\Music\Normalizer::typeLabel($a['type']), ' ·'), 'image' => $a['cover'], 'url' => $a['url_local_or_resolve']], $cap($data['albums'], 'album')),
            'tracks' => array_map(fn ($t) => ['title' => $t['title'], 'subtitle' => trim(($t['artist'] ?? '').' · '.($t['album'] ?? ''), ' ·'), 'image' => $t['cover'], 'url' => $t['url_local_or_resolve']], $cap($data['tracks'], 'track')),
            'users' => [], 'lists' => [],
        ];
        if (mb_strlen($q) >= 2) {
            $out['users'] = $this->users($q, 3)->map(fn ($u) => ['title' => $u->shownName(), 'subtitle' => '@'.$u->username, 'image' => $u->avatar_url, 'url' => route('profile.show', $u->username)])->values();
            $out['lists'] = $this->lists($q, 3)->map(fn ($l) => ['title' => $l->title, 'subtitle' => 'Lista de @'.$l->user->username, 'image' => null, 'url' => $l->url()])->values();
        }
        return response()->json($out);
    }

    public function clearHistory(Request $request)
    {
        SearchHistory::where('user_id', $request->user()->id)->delete();
        return back()->with('status', 'Histórico de pesquisas apagado.');
    }

    private static function like(string $q): string
    {
        return '%'.addcslashes($q, '%_\\').'%';
    }

    private function users(string $q, int $limit)
    {
        return User::query()->where(fn ($w) => $w->where('username', 'like', self::like($q))->orWhere('display_name', 'like', self::like($q))->orWhere('name', 'like', self::like($q)))
            ->where('is_private', false)->limit($limit)->get();
    }

    private function lists(string $q, int $limit)
    {
        return MusicList::with(['user', 'albums' => fn ($a) => $a->limit(4)])->where('is_public', true)->where('title', 'like', self::like($q))
            ->withCount(['albums', 'tracks'])->limit($limit)->get();
    }

    /** Busca local usada apenas quando todas as fontes externas estão indisponíveis. */
    private function localCatalog(string $q): array
    {
        $like = self::like($q);
        $albums = Album::with('artists')->where('title', 'like', $like)->orWhereHas('artists', fn ($a) => $a->where('name', 'like', $like))->limit(12)->get()
            ->map(fn ($a) => ['kind' => 'album', 'source' => 'local', 'id' => (string) $a->id, 'title' => $a->title, 'artist' => $a->artistNames(), 'artists' => [],
                'cover' => $a->cover_url, 'year' => $a->release_year, 'type' => $a->release_type, 'track_count' => $a->track_count, 'alt' => [], 'local_url' => route('albums.show', $a->slug)])->all();
        $artists = Artist::where('name', 'like', $like)->limit(8)->get()
            ->map(fn ($a) => ['kind' => 'artist', 'source' => 'local', 'id' => (string) $a->id, 'name' => $a->name, 'image' => $a->image_url, 'alt' => [], 'local_url' => route('artists.show', $a->slug)])->all();
        $tracks = Track::with(['artists', 'album'])->where('title', 'like', $like)->limit(8)->get()
            ->map(fn ($t) => ['kind' => 'track', 'source' => 'local', 'id' => (string) $t->id, 'title' => $t->title, 'artist' => $t->artistNames(), 'album' => $t->album?->title,
                'cover' => $t->cover_url, 'duration_ms' => $t->duration_ms, 'alt' => [], 'local_url' => route('tracks.show', $t->slug)])->all();
        return compact('albums', 'artists', 'tracks');
    }
}
