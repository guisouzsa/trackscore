<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Collage;
use App\Models\LibraryEntry;
use App\Models\MusicList;
use App\Models\Review;
use App\Models\Track;
use App\Models\TrackReview;
use App\Services\Spotify\SpotifyStats;
use App\Support\Music\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Colagens (Stories 1080×1920 como formato principal). O servidor guarda só referências + configuração:
 *  - Track Score (src "ts"): id do registro (álbum, artista ou faixa) — capa, título e nota são lidos da conta a cada abertura;
 *  - Spotify (src "sp"): apenas nome, artista e URL da imagem do item no momento da escolha (nenhum token, nenhum histórico).
 * A imagem é montada e exportada no navegador, com o mesmo proxy de capas dos Music Cards. Nada de imagem é guardado.
 */
class CollageController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $collages = $user->collages()->latest('updated_at')->get();
        $albumIds = $collages->flatMap(fn ($c) => collect($c->items)->filter(fn ($i) => ($i['src'] ?? 'ts') === 'ts' && ($i['kind'] ?? 'album') === 'album')->map(fn ($i) => $i['ref'] ?? $i['id'] ?? null)->filter()->take(4))->unique();
        $covers = Album::whereIn('id', $albumIds)->pluck('cover_url', 'id');
        return view('collages.index', ['collages' => $collages, 'covers' => $covers, 'lists' => $user->lists()->whereHas('albums')->withCount('albums')->latest()->limit(12)->get()]);
    }

    /** Cria o rascunho e abre direto no editor (opcionalmente já com uma lista). */
    public function store(Request $request)
    {
        $data = $request->validate(['title' => ['nullable', 'string', 'max:80'], 'list' => ['nullable', 'integer']]);
        $user = $request->user();
        $title = trim($data['title'] ?? '') ?: 'Minha colagem';
        $items = [];
        $config = Collage::DEFAULT_CONFIG;
        $config['aspect'] = 'story';
        if (! empty($data['list'])) {
            $list = MusicList::where('user_id', $user->id)->findOrFail($data['list']);
            $title = trim($data['title'] ?? '') ?: $list->title;
            $items = $list->albums()->limit(Collage::MAX_ITEMS)->pluck('albums.id')->map(fn ($id) => ['key' => "ts:album:$id", 'src' => 'ts', 'kind' => 'album', 'ref' => (int) $id])->all();
        }
        $collage = $user->collages()->create(['title' => mb_substr($title, 0, 80), 'description' => ! empty($list) ? mb_substr((string) $list->description, 0, 200) : null, 'config' => $config, 'items' => $items]);
        return redirect()->route('collages.edit', $collage);
    }

    public function duplicate(Request $request, Collage $collage)
    {
        abort_unless($collage->user_id === $request->user()->id, 403);
        $copy = $collage->replicate(['slug']);
        $copy->title = mb_substr('Cópia de '.$collage->title, 0, 80);
        $copy->is_public = false;
        $copy->save();
        return redirect()->route('collages.edit', $copy)->with('status', 'Colagem duplicada. A cópia é privada.');
    }

    public function edit(Request $request, Collage $collage)
    {
        abort_unless($collage->user_id === $request->user()->id, 403);
        $payload = [
            'id' => $collage->id, 'title' => $collage->title, 'description' => (string) $collage->description, 'isPublic' => $collage->is_public,
            'config' => $collage->settings(), 'defaults' => Collage::DEFAULT_CONFIG, 'items' => $this->items($collage, $request->user()),
            'user' => '@'.$collage->user->username, 'date' => $collage->created_at->translatedFormat('d \d\e M \d\e Y'),
            'sources' => $this->catalog($request->user()),
            'urls' => ['save' => route('collages.update', $collage), 'search' => route('collages.search'), 'source' => route('collages.source'), 'public' => route('collages.show', $collage), 'back' => route('collages.index')],
        ];
        return view('collages.editor', ['collage' => $collage, 'payload' => $payload]);
    }

    public function show(Request $request, Collage $collage)
    {
        $me = $request->user();
        $owner = $me && $me->id === $collage->user_id;
        abort_unless($collage->is_public || $owner, 404);
        $payload = [
            'title' => $collage->title, 'description' => (string) $collage->description, 'config' => $collage->settings(), 'items' => $this->items($collage, $collage->user, ! $owner, $me),
            'user' => '@'.$collage->user->username, 'date' => $collage->created_at->translatedFormat('d \d\e M \d\e Y'), 'view' => true,
        ];
        return view('collages.show', ['collage' => $collage, 'payload' => $payload, 'isOwner' => $owner]);
    }

    public function update(Request $request, Collage $collage)
    {
        abort_unless($collage->user_id === $request->user()->id, 403);
        $d = $request->validate([
            'title' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string', 'max:200'], 'is_public' => ['required', 'boolean'],
            'config' => ['required', 'array'],
            'config.layout' => ['required', Rule::in(Collage::LAYOUTS)], 'config.bg' => ['required', Rule::in(Collage::BACKGROUNDS)], 'config.aspect' => ['required', Rule::in(Collage::ASPECTS)],
            'config.gap' => ['required', 'integer', 'between:0,60'], 'config.size' => ['required', 'integer', 'between:50,130'], 'config.rotation' => ['required', 'integer', 'between:0,20'],
            'config.align' => ['required', Rule::in(['left', 'center'])],
            'config.show' => ['required', 'array'],
            'config.show.*' => ['boolean'],
            'config.c1' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'config.c2' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'config.intensity' => ['nullable', 'integer', 'between:0,100'],
            'config.meta' => ['nullable', 'array'], 'config.meta.period' => ['nullable', 'string', 'max:60'],
            'items' => ['present', 'array', 'max:'.Collage::MAX_ITEMS],
            'items.*.key' => ['required', 'string', 'max:200', 'distinct'],
            'items.*.src' => ['required', Rule::in(Collage::SOURCES)], 'items.*.kind' => ['required', Rule::in(Collage::KINDS)],
            'items.*.ref' => ['nullable', 'integer'],
            'items.*.n' => ['nullable', 'string', 'max:200'], 'items.*.a' => ['nullable', 'string', 'max:200'], 'items.*.i' => ['nullable', 'url:https', 'max:500'],
            'items.*.x' => ['nullable', 'numeric', 'between:-0.5,1.5'], 'items.*.y' => ['nullable', 'numeric', 'between:-0.5,1.5'],
            'items.*.s' => ['nullable', 'numeric', 'between:0.05,1.5'], 'items.*.r' => ['nullable', 'numeric', 'between:-45,45'], 'items.*.z' => ['nullable', 'integer', 'between:0,200'],
        ]);
        $user = $request->user();
        $items = [];
        foreach ($d['items'] as $i) {
            if ($i['src'] === 'ts') {
                // Só aceita registros que a própria conta tem (avaliou, favoritou, guardou ou listou). Nada de ids alheios.
                if (empty($i['ref']) || ! $this->owns($user, $i['kind'], (int) $i['ref'])) return response()->json(['message' => 'Item inválido.', 'errors' => ['items' => ['Um dos itens não pertence à sua conta.']]], 422);
                $keep = ['key' => $i['key'], 'src' => 'ts', 'kind' => $i['kind'], 'ref' => (int) $i['ref']];
            } else {
                if (empty($i['n'])) return response()->json(['message' => 'Item inválido.', 'errors' => ['items' => ['Item do Spotify sem nome.']]], 422);
                $keep = ['key' => $i['key'], 'src' => 'sp', 'kind' => $i['kind'], 'n' => $i['n'], 'a' => $i['a'] ?? null, 'i' => $this->spotifyImage($i['i'] ?? null)];
            }
            foreach (['x' => 4, 'y' => 4, 's' => 4, 'r' => 1] as $f => $dec) if (isset($i[$f])) $keep[$f] = round((float) $i[$f], $dec);
            if (isset($i['z'])) $keep['z'] = (int) $i['z'];
            $items[] = array_filter($keep, fn ($v) => $v !== null);
        }
        $collage->update(['title' => trim($d['title']), 'description' => trim($d['description'] ?? '') ?: null, 'is_public' => $d['is_public'], 'config' => $d['config'], 'items' => $items]);
        return response()->json(['ok' => true, 'savedAt' => now()->format('H:i')]);
    }

    public function destroy(Request $request, Collage $collage)
    {
        abort_unless($collage->user_id === $request->user()->id, 403);
        $collage->delete();
        return redirect()->route('collages.index')->with('status', 'Colagem excluída.');
    }

    // ---------------------------------------------------------------- fontes de conteúdo

    /** Catálogo das fontes mostrado no passo "Conteúdo". Só lista o que realmente existe para a conta. */
    private function catalog($user): array
    {
        $connected = (bool) $user->spotifyConnection;
        return [
            'spotify' => ['connected' => $connected, 'ranges' => SpotifyStats::RANGES + [SpotifyStats::WEEK => 'Últimos 7 dias (calculado)'], 'connectUrl' => route('spotify.connect')],
            'lists' => $user->lists()->whereHas('albums')->withCount('albums')->latest()->limit(30)->get()->map(fn ($l) => ['id' => $l->id, 'title' => $l->title, 'count' => $l->albums_count])->all(),
            'counts' => [
                'favAlbums' => DB::table('favorites')->where('user_id', $user->id)->count(),
                'reviews' => $user->reviews()->count(), 'trackReviews' => $user->trackReviews()->count(), 'favTracks' => DB::table('favorite_tracks')->where('user_id', $user->id)->count(),
                'favArtists' => DB::table('favorite_artists')->where('user_id', $user->id)->count(), 'library' => $user->library()->count(),
            ],
        ];
    }

    /** Itens de uma fonte. Track Score vem só dos registros da conta; Spotify, só da integração (cache de 30 min). */
    public function source(Request $request)
    {
        $d = $request->validate(['s' => ['required', 'string', 'max:40'], 'range' => ['nullable', 'string', 'max:20'], 'list' => ['nullable', 'integer'], 'limit' => ['nullable', 'integer', 'between:1,40']]);
        $user = $request->user();
        $limit = (int) ($d['limit'] ?? 12);
        $s = $d['s'];

        if (str_starts_with($s, 'sp.')) return $this->spotifySource($user, $s, $d['range'] ?? 'medium_term', $limit);

        $ts = fn (string $label, array $items, ?string $note = null) => response()->json(['items' => array_slice($items, 0, $limit), 'meta' => ['label' => $label, 'src' => 'ts', 'period' => null, 'note' => $note, 'total' => count($items)]]);

        switch ($s) {
            case 'ts.fav_albums':
                $rows = Album::with('artists')->join('favorites', 'favorites.album_id', '=', 'albums.id')->where('favorites.user_id', $user->id)
                    ->orderByRaw('favorites.highlight_position is null')->orderBy('favorites.highlight_position')->orderByDesc('favorites.created_at')->select('albums.*')->get();
                return $ts('Meus álbuns favoritos', $this->albumItems($rows, $user));
            case 'ts.top_reviews':
                $rows = Review::with('album.artists')->where('user_id', $user->id)->orderByDesc('rating')->orderByDesc('created_at')->limit(60)->get()->pluck('album')->filter();
                return $ts('Minhas melhores avaliações', $this->albumItems($rows, $user));
            case 'ts.library':
                $rows = LibraryEntry::with('album.artists')->where('user_id', $user->id)->where('status', 'listened')->latest('updated_at')->limit(60)->get()->pluck('album')->filter();
                return $ts('Minha biblioteca', $this->albumItems($rows, $user), 'Álbuns marcados como ouvidos.');
            case 'ts.list':
                $list = MusicList::where('user_id', $user->id)->findOrFail((int) ($d['list'] ?? 0));
                return $ts($list->title, $this->albumItems($list->albums()->with('artists')->get(), $user));
            case 'ts.fav_artists':
                $rows = Artist::join('favorite_artists', 'favorite_artists.artist_id', '=', 'artists.id')->where('favorite_artists.user_id', $user->id)->orderByDesc('favorite_artists.created_at')->select('artists.*')->get();
                $note = $rows->contains(fn ($a) => ! $a->image_url) ? 'Alguns artistas não têm foto no catálogo e aparecem com um bloco neutro.' : null;
                return $ts('Meus artistas favoritos', $rows->map(fn ($a) => $this->item('ts', 'artist', $a->id, $a->name, null, $this->proxy($a->image_url)))->all(), $note);
            case 'ts.fav_tracks':
                $rows = Track::with('artists', 'album')->join('favorite_tracks', 'favorite_tracks.track_id', '=', 'tracks.id')->where('favorite_tracks.user_id', $user->id)->orderByDesc('favorite_tracks.created_at')->select('tracks.*')->get();
                return $ts('Minhas músicas favoritas', $rows->map(fn ($t) => $this->item('ts', 'track', $t->id, $t->title, $t->artistNames(), $this->proxy($t->cover_url ?: $t->album?->cover_url)))->all());
            case 'ts.track_reviews':
                $rows = TrackReview::with('track.artists', 'track.album')->where('user_id', $user->id)->orderByDesc('rating')->orderByDesc('created_at')->limit(60)->get();
                return $ts('Minhas avaliações de músicas', $rows->filter(fn ($r) => $r->track)->map(fn ($r) => $this->item('ts', 'track', $r->track->id, $r->track->title, $r->track->artistNames(), $this->proxy($r->track->cover_url ?: $r->track->album?->cover_url)) + ['rating' => (float) $r->rating])->values()->all());
            case 'ts.highlights':
                $rows = Album::with('artists')->join('favorites', 'favorites.album_id', '=', 'albums.id')->where('favorites.user_id', $user->id)->whereNotNull('favorites.highlight_position')->orderBy('favorites.highlight_position')->select('albums.*')->get();
                return $ts('Meus destaques musicais', $this->albumItems($rows, $user));
        }
        return response()->json(['message' => 'Fonte desconhecida.'], 422);
    }

    private function spotifySource($user, string $s, string $range, int $limit)
    {
        $stats = app(SpotifyStats::class);
        if (! $user->spotifyConnection) return response()->json(['error' => 'Conecte o Spotify para usar esses dados.', 'code' => 'not_connected'], 409);
        $snap = $stats->snapshot($user);
        if (! $snap || $snap['error_code']) return response()->json(['error' => $snap['error'] ?? 'O Spotify não respondeu agora.', 'code' => $snap['error_code'] ?? 'unavailable'], 409);

        $kind = $s === 'sp.tracks' ? 'track' : 'artist';
        if ($range === SpotifyStats::WEEK) {
            $week = $snap['week'] ?? null;
            $rows = collect($kind === 'artist' ? ($week['artists'] ?? []) : ($week['tracks'] ?? []));
            $label = 'Últimos 7 dias (calculado)';
            $note = 'O Spotify não tem ranking semanal: isto é contado nas últimas reproduções que a API devolve (máx. 50)'.(! empty($week['partial']) ? ', e essa janela não cobre os 7 dias inteiros.' : '.');
        } else {
            abort_unless(isset(SpotifyStats::RANGES[$range]), 422);
            $rows = collect($snap['ranges'][$range][$kind === 'artist' ? 'artists' : 'tracks'] ?? []);
            $label = SpotifyStats::RANGES[$range];
            $note = null;
        }
        $items = $rows->take($limit)->map(fn ($r) => $this->item('sp', $kind, null, $r['name'], $kind === 'track' ? ($r['artist'] ?? null) : null, $this->proxy($r['image'] ?? null)) + ['key' => "sp:$kind:".mb_strtolower($r['name'].'|'.($r['artist'] ?? '')), 'i' => $r['image'] ?? null])->values()->all();
        return response()->json(['items' => $items, 'meta' => ['label' => $kind === 'artist' ? 'Meus artistas mais ouvidos' : 'Minhas músicas mais ouvidas', 'src' => 'sp', 'period' => $label, 'note' => $note ?: ($items ? null : 'O Spotify ainda não devolveu itens para esse período.'), 'total' => count($items)]]);
    }

    private function albumItems($albums, $user): array
    {
        $albums = collect($albums)->filter()->unique('id')->values();
        $ratings = Review::where('user_id', $user->id)->whereIn('album_id', $albums->pluck('id'))->pluck('rating', 'album_id');
        return $albums->map(fn ($a) => $this->item('ts', 'album', $a->id, $a->title, $a->artistNames(), $this->proxy($a->cover_url)) + (isset($ratings[$a->id]) ? ['rating' => (float) $ratings[$a->id]] : []))->all();
    }

    /** Item como o editor consome: o que é guardado ("stored") + o que é exibido ("album"). */
    private function item(string $src, string $kind, ?int $ref, string $name, ?string $artist, ?string $cover): array
    {
        return ['key' => $src === 'ts' ? "ts:$kind:$ref" : "sp:$kind:".mb_strtolower($name.'|'.$artist), 'src' => $src, 'kind' => $kind, 'ref' => $ref, 'album' => ['title' => $name, 'artist' => $artist ?? '', 'cover' => $cover, 'kind' => $kind, 'src' => $src]];
    }

    private function proxy(?string $url, int $size = 1000): ?string
    {
        return $url ? route('image.proxy', ['u' => Images::cover($url, $size)]) : null;
    }

    private function spotifyImage(?string $url): ?string
    {
        return $url && str_contains((string) parse_url($url, PHP_URL_HOST), 'scdn.co') ? $url : null;
    }

    private function owns($user, string $kind, int $id): bool
    {
        return match ($kind) {
            'album' => DB::table('reviews')->where(['user_id' => $user->id, 'album_id' => $id])->exists()
                || DB::table('library_entries')->where(['user_id' => $user->id, 'album_id' => $id])->exists()
                || DB::table('favorites')->where(['user_id' => $user->id, 'album_id' => $id])->exists()
                || DB::table('album_music_list')->join('music_lists', 'music_lists.id', '=', 'album_music_list.music_list_id')->where('music_lists.user_id', $user->id)->where('album_music_list.album_id', $id)->exists(),
            'artist' => DB::table('favorite_artists')->where(['user_id' => $user->id, 'artist_id' => $id])->exists(),
            'track' => DB::table('favorite_tracks')->where(['user_id' => $user->id, 'track_id' => $id])->exists() || DB::table('track_reviews')->where(['user_id' => $user->id, 'track_id' => $id])->exists(),
            default => false,
        };
    }

    /** Álbuns da própria conta (avaliados, na biblioteca ou favoritos) para a busca do passo "Conteúdo". */
    public function search(Request $request)
    {
        $user = $request->user();
        $term = trim((string) $request->query('q', ''));
        $q = Album::query()->with('artists')->where(function ($w) use ($user) {
            $w->whereIn('albums.id', fn ($s) => $s->select('album_id')->from('reviews')->where('user_id', $user->id))
              ->orWhereIn('albums.id', fn ($s) => $s->select('album_id')->from('library_entries')->where('user_id', $user->id))
              ->orWhereIn('albums.id', fn ($s) => $s->select('album_id')->from('favorites')->where('user_id', $user->id));
        });
        if ($term !== '') $q->where('albums.title', 'like', '%'.addcslashes($term, '%_\\').'%');
        $page = $q->orderBy('albums.title')->paginate(24)->withQueryString();
        $ids = $page->getCollection()->pluck('id');
        $ratings = Review::where('user_id', $user->id)->whereIn('album_id', $ids)->pluck('rating', 'album_id');
        return response()->json(['data' => $page->getCollection()->map(fn ($a) => $this->item('ts', 'album', $a->id, $a->title, $a->artistNames(), $this->proxy($a->cover_url)) + (isset($ratings[$a->id]) ? ['rating' => (float) $ratings[$a->id]] : []))->values(), 'next' => $page->nextPageUrl()]);
    }

    /**
     * Itens salvos já resolvidos para exibição. $public = visita de outra pessoa: Spotify só aparece se o dono
     * deixou "spotify" público, e notas só se "reviews" for público.
     */
    private function items(Collage $c, $owner, bool $public = false, $viewer = null): array
    {
        $stored = collect($c->items)->map(function ($i) {
            // Colagens antigas guardavam só {id}: eram álbuns do Track Score.
            if (! isset($i['key'])) $i = ['key' => 'ts:album:'.$i['id'], 'src' => 'ts', 'kind' => 'album', 'ref' => $i['id']] + $i;
            return $i;
        });
        $showSp = ! $public || $owner->showsSection('spotify', $viewer);
        $showRating = ! $public || $owner->showsSection('reviews', $viewer);

        $albums = Album::with('artists')->whereIn('id', $stored->where('src', 'ts')->where('kind', 'album')->pluck('ref'))->get()->keyBy('id');
        $artists = Artist::whereIn('id', $stored->where('src', 'ts')->where('kind', 'artist')->pluck('ref'))->get()->keyBy('id');
        $tracks = Track::with('artists', 'album')->whereIn('id', $stored->where('src', 'ts')->where('kind', 'track')->pluck('ref'))->get()->keyBy('id');
        $ar = Review::where('user_id', $owner->id)->whereIn('album_id', $albums->keys())->pluck('rating', 'album_id');
        $tr = TrackReview::where('user_id', $owner->id)->whereIn('track_id', $tracks->keys())->pluck('rating', 'track_id');

        return $stored->map(function ($i) use ($albums, $artists, $tracks, $ar, $tr, $showSp, $showRating) {
            if ($i['src'] === 'sp') {
                if (! $showSp) return null;
                return $i + ['album' => ['title' => $i['n'], 'artist' => $i['a'] ?? '', 'cover' => $this->proxy($i['i'] ?? null), 'kind' => $i['kind'], 'src' => 'sp']];
            }
            $ref = (int) $i['ref'];
            [$title, $artist, $cover, $rating] = match ($i['kind']) {
                'album' => isset($albums[$ref]) ? [$albums[$ref]->title, $albums[$ref]->artistNames(), $albums[$ref]->cover_url, $ar[$ref] ?? null] : [null, null, null, null],
                'artist' => isset($artists[$ref]) ? [$artists[$ref]->name, '', $artists[$ref]->image_url, null] : [null, null, null, null],
                default => isset($tracks[$ref]) ? [$tracks[$ref]->title, $tracks[$ref]->artistNames(), $tracks[$ref]->cover_url ?: $tracks[$ref]->album?->cover_url, $tr[$ref] ?? null] : [null, null, null, null],
            };
            if ($title === null) return null;
            return $i + ['album' => ['title' => $title, 'artist' => $artist, 'cover' => $this->proxy($cover), 'kind' => $i['kind'], 'src' => 'ts'] + ($showRating && $rating !== null ? ['rating' => (float) $rating] : [])];
        })->filter()->values()->all();
    }
}
