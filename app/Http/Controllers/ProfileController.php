<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Artist;
use App\Models\LibraryEntry;
use App\Models\Review;
use App\Models\TrackReview;
use App\Models\User;
use App\Models\UsernameRedirect;
use App\Rules\ValidUsername;
use App\Services\Spotify\SpotifyStats;
use App\Support\ReviewQuery;
use App\Support\Sql;
use App\Support\Username;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public const TABS = ['visao-geral', 'avaliacoes', 'albuns', 'musicas', 'artistas', 'favoritos', 'biblioteca', 'listas', 'estatisticas', 'sobre'];

    public const TAB_LABELS = [
        'visao-geral' => 'Visão geral', 'avaliacoes' => 'Avaliações', 'albuns' => 'Álbuns', 'musicas' => 'Músicas', 'artistas' => 'Artistas',
        'favoritos' => 'Favoritos', 'biblioteca' => 'Biblioteca', 'listas' => 'Listas', 'estatisticas' => 'Estatísticas', 'sobre' => 'Sobre',
    ];

    /** Seção de privacidade que protege cada aba. */
    private const TAB_SECTION = [
        'avaliacoes' => 'reviews', 'albuns' => 'reviews', 'musicas' => 'reviews', 'artistas' => 'reviews', 'favoritos' => 'favorites',
        'biblioteca' => 'library', 'listas' => 'lists', 'estatisticas' => 'stats',
    ];

    public function me(Request $request)
    {
        return redirect()->route('profile.show', $request->user()->username);
    }

    public function usernameAvailable(Request $request)
    {
        $problem = Username::problem((string) $request->query('u'), $request->user());
        return response()->json(['available' => $problem === null, 'username' => Username::normalize($request->query('u')), 'message' => $problem ?? 'Disponível.'])
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, User $user, SpotifyStats $spotify, string $tab = 'visao-geral')
    {
        $viewer = $request->user();
        $isMe = $viewer && $viewer->is($user);
        $locked = $user->is_private && ! $isMe && ! ($viewer && $viewer->isFollowing($user));
        $can = fn (string $section) => $user->showsSection($section, $viewer);
        $section = self::TAB_SECTION[$tab] ?? null;
        $tabHidden = ! $locked && $section && ! $can($section);

        $user->loadCount(['followers', 'following']);
        $counts = $this->counts($user, $isMe);
        $data = [
            'user' => $user, 'isMe' => $isMe, 'locked' => $locked, 'can' => $can, 'tab' => $tab, 'tabHidden' => $tabHidden,
            'tabs' => self::TAB_LABELS,
            'isFollowing' => $viewer && ! $isMe ? $viewer->isFollowing($user) : false,
            'counts' => $counts,
            'albumCount' => $counts['albums'], 'trackCount' => $counts['tracks'], 'avg' => $counts['avg'],
            'spotifyConnected' => $user->spotifyConnection !== null && ($isMe || $can('spotify')),
        ];

        // Coluna lateral: Spotify (só dono ou se o usuário tornou público), favoritos e gêneros mais avaliados.
        $data['nowPlaying'] = $data['spotifyConnected'] && ! $locked ? $spotify->nowPlaying($user) : null;
        $data['asideFavorites'] = ! $locked && $can('favorites') ? $user->favoriteAlbums()->with('artists')->orderByPivot('created_at', 'desc')->limit(4)->get() : collect();
        $data['asideGenres'] = ! $locked && $can('stats') ? DB::table('reviews')->join('album_genre', 'album_genre.album_id', '=', 'reviews.album_id')->join('genres', 'genres.id', '=', 'album_genre.genre_id')
            ->where('reviews.user_id', $user->id)->selectRaw('genres.name, count(*) c')->groupBy('genres.name')->orderByDesc('c')->limit(6)->pluck('name') : collect();

        if (! $locked && ! $tabHidden) $data += $this->{'tab'.str_replace('-', '', ucwords($tab, '-'))}($request, $user, $isMe, $can, $spotify);
        return view('profile.show', $data);
    }

    private function counts(User $user, bool $isMe): array
    {
        return [
            'albums' => $user->reviews()->count(),
            'tracks' => $user->trackReviews()->count(),
            'avg' => round((float) $user->reviews()->avg('rating'), 2) ?: null,
            'favAlbums' => $user->favoriteAlbums()->count(),
            'favTracks' => $user->favoriteTracks()->count(),
            'favArtists' => $user->favoriteArtists()->count(),
            'lists' => $user->lists()->when(! $isMe, fn ($q) => $q->where('is_public', true))->count(),
        ];
    }

    // ---------------------------------------------------------------- abas

    private function tabVisaoGeral(Request $request, User $user, bool $isMe, \Closure $can): array
    {
        $d = ['highlights' => collect(), 'recent' => collect(), 'trackRecent' => collect(), 'lists' => collect(), 'favoriteArtists' => collect(), 'favoriteTracks' => collect(),
            'favoriteAlbums' => collect(), 'activity' => collect(), 'nowListening' => collect(), 'topArtists' => collect(), 'distribution' => null];

        if ($can('favorites')) {
            $d['highlights'] = $user->favoriteAlbums()->with('artists')->wherePivotNotNull('highlight_position')->orderByPivot('highlight_position')->get();
            $d['favoriteAlbums'] = $user->favoriteAlbums()->with('artists')->orderByPivot('created_at', 'desc')->limit(12)->get();
            $d['favoriteArtists'] = $user->favoriteArtists()->orderByPivot('created_at', 'desc')->limit(10)->get();
            $d['favoriteTracks'] = $user->favoriteTracks()->with(['artists', 'album'])->orderByPivot('created_at', 'desc')->limit(6)->get();
        }
        if ($can('reviews')) {
            $d['recent'] = $user->reviews()->with('album.artists')->latest()->limit(6)->get();
            $d['trackRecent'] = $user->trackReviews()->with('track.artists', 'track.album')->latest()->limit(5)->get();
            $d['nowListening'] = LibraryEntry::with('album.artists')->where(['user_id' => $user->id, 'status' => 'listening'])->latest('updated_at')->limit(6)->get();
            $d['topArtists'] = $this->reviewedArtists($user)->limit(6)->get();
        }
        if ($can('stats')) $d['distribution'] = Review::distribution($user->reviews());
        if ($can('lists')) {
            $d['lists'] = $user->lists()->when(! $isMe, fn ($q) => $q->where('is_public', true))
                ->with(['user', 'albums' => fn ($a) => $a->limit(4)])->withCount(['albums', 'tracks', 'likes'])->latest()->limit(3)->get();
        }
        if ($can('activity')) {
            $d['activity'] = Activity::with('user')->where('user_id', $user->id)->latest('created_at')->limit(8)->get();
            $d['activity']->loadMorph('subject', [Review::class => ['album'], TrackReview::class => ['track'], \App\Models\MusicList::class => ['user']]);
        }
        return $d;
    }

    private function tabAvaliacoes(Request $request, User $user): array
    {
        $reviews = ReviewQuery::apply($user->reviews()->with('album.artists'), $user, $request)->paginate(20)->withQueryString();
        return ['reviews' => $reviews, 'order' => ReviewQuery::order($request), 'filter' => ReviewQuery::filter($request),
            'favIds' => $user->favoriteAlbums()->pluck('albums.id')->all(), 'ratings' => []];
    }

    private function tabAlbuns(Request $request, User $user): array
    {
        $reviews = ReviewQuery::apply($user->reviews()->with('album.artists'), $user, $request)->paginate(30)->withQueryString();
        return ['reviews' => $reviews, 'order' => ReviewQuery::order($request), 'filter' => ReviewQuery::filter($request)];
    }

    private function tabMusicas(Request $request, User $user): array
    {
        $trackReviews = ReviewQuery::apply($user->trackReviews()->with('track.artists', 'track.album'), $user, $request, 'favorite_tracks', 'track_id')->paginate(25)->withQueryString();
        return ['trackReviews' => $trackReviews, 'order' => ReviewQuery::order($request), 'filter' => ReviewQuery::filter($request),
            'favTrackIds' => $user->favoriteTracks()->pluck('tracks.id')->all()];
    }

    private function tabArtistas(Request $request, User $user): array
    {
        return ['reviewedArtists' => $this->reviewedArtists($user)->limit(60)->get(), 'favoriteArtists' => $user->favoriteArtists()->orderByPivot('created_at', 'desc')->get()];
    }

    private function tabFavoritos(Request $request, User $user): array
    {
        return [
            'favoriteAlbums' => $user->favoriteAlbums()->with('artists')->orderByPivot('created_at', 'desc')->get(),
            'favoriteTracks' => $user->favoriteTracks()->with(['artists', 'album'])->orderByPivot('created_at', 'desc')->get(),
            'favoriteArtists' => $user->favoriteArtists()->orderByPivot('created_at', 'desc')->get(),
            'highlights' => $user->favoriteAlbums()->wherePivotNotNull('highlight_position')->pluck('albums.id')->all(),
        ];
    }

    private function tabBiblioteca(Request $request, User $user): array
    {
        $statuses = LibraryEntry::STATUSES;
        $status = array_key_exists((string) $request->query('status'), $statuses) ? $request->query('status') : null;
        $sort = in_array($request->query('ordem'), ['recentes', 'titulo', 'artista', 'nota', 'ano'], true) ? $request->query('ordem') : 'recentes';

        $q = LibraryEntry::query()->where('library_entries.user_id', $user->id)->with('album.artists')
            ->leftJoin('albums', 'albums.id', '=', 'library_entries.album_id')
            ->leftJoin('reviews', fn ($j) => $j->on('reviews.album_id', '=', 'library_entries.album_id')->where('reviews.user_id', $user->id))
            ->select('library_entries.*', 'reviews.rating as my_rating')
            ->when($status, fn ($q) => $q->where('library_entries.status', $status))
            ->when($request->query('q'), fn ($q, $term) => $q->where('albums.title', 'like', '%'.addcslashes((string) $term, '%_\\').'%'));
        match ($sort) {
            'titulo' => $q->orderBy('albums.title'),
            'artista' => $q->orderBy(DB::raw('(select name from artists join album_artist aa on aa.artist_id = artists.id where aa.album_id = albums.id order by aa.is_primary desc, aa.position limit 1)')),
            'nota' => $q->orderByDesc('reviews.rating'),
            'ano' => $q->orderByDesc('albums.release_year'),
            default => $q->orderByDesc('library_entries.updated_at'),
        };
        $entries = $q->paginate(36)->withQueryString();
        $favIds = $user->favoriteAlbums()->pluck('albums.id')->all();
        $counts = LibraryEntry::where('user_id', $user->id)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return ['entries' => $entries, 'statusOk' => $status, 'libCounts' => $counts, 'sort' => $sort, 'term' => (string) $request->query('q'), 'favIds' => $favIds,
            'favCount' => count($favIds)];
    }

    private function tabListas(Request $request, User $user, bool $isMe): array
    {
        return ['lists' => $user->lists()->when(! $isMe, fn ($q) => $q->where('is_public', true))->with(['user', 'albums' => fn ($a) => $a->limit(4)])
            ->withCount(['albums', 'tracks', 'likes'])->latest()->get()];
    }

    private function tabEstatisticas(Request $request, User $user, bool $isMe, \Closure $can, SpotifyStats $spotify): array
    {
        $reviews = fn () => Review::where('user_id', $user->id);
        $topGenres = DB::table('reviews')->join('album_genre', 'album_genre.album_id', '=', 'reviews.album_id')->join('genres', 'genres.id', '=', 'album_genre.genre_id')
            ->where('reviews.user_id', $user->id)->selectRaw('genres.name, count(*) c')->groupBy('genres.name')->orderByDesc('c')->limit(8)->get();
        $byYear = $reviews()->selectRaw(Sql::year('reviews.created_at').' y, count(*) c')->groupBy('y')->orderBy('y')->pluck('c', 'y');
        // Evolução mensal (últimos 12 meses) e comparação entre períodos: só avaliações reais do Track Score.
        $since = now()->startOfMonth()->subMonths(11);
        $rows = $reviews()->where('created_at', '>=', $since)->selectRaw(Sql::yearMonth('reviews.created_at').' ym, count(*) c, avg(rating) a')->groupBy('ym')->get()->keyBy('ym');
        $monthly = collect(range(0, 11))->map(function ($i) use ($since, $rows) {
            $m = $since->copy()->addMonths($i); $row = $rows->get($m->format('Y-m'));
            return ['label' => $m->translatedFormat('M/y'), 'count' => (int) ($row->c ?? 0), 'avg' => $row ? round((float) $row->a, 2) : null];
        });
        $win = function ($from, $to) use ($user) {
            $a = Review::where('user_id', $user->id)->whereBetween('created_at', [$from, $to]);
            $b = \App\Models\TrackReview::where('user_id', $user->id)->whereBetween('created_at', [$from, $to]);
            return ['albums' => (clone $a)->count(), 'tracks' => (clone $b)->count(), 'avg' => (clone $a)->avg('rating')];
        };
        $compare = ['current' => $win(now()->subDays(30), now()), 'previous' => $win(now()->subDays(60), now()->subDays(30))];
        $d = Review::distribution($reviews());
        $mood = ['positive' => 0, 'mid' => 0, 'negative' => 0];
        foreach ($d as $k => $n) { if ((float) $k >= 4) $mood['positive'] += $n; elseif ((float) $k >= 2.5) $mood['mid'] += $n; else $mood['negative'] += $n; }
        $newArtists = DB::table('reviews')->join('album_artist', fn ($j) => $j->on('album_artist.album_id', '=', 'reviews.album_id')->where('album_artist.is_primary', true))
            ->join('artists', 'artists.id', '=', 'album_artist.artist_id')->where('reviews.user_id', $user->id)
            ->selectRaw('artists.name, artists.slug, min(reviews.created_at) first_at')->groupBy('artists.id', 'artists.name', 'artists.slug')
            ->havingRaw('min(reviews.created_at) >= ?', [now()->subDays(30)])->orderByDesc('first_at')->limit(8)->get();
        return [
            'monthly' => $monthly, 'compare' => $compare, 'mood' => $mood, 'newArtists' => $newArtists,
            'distribution' => Review::distribution($reviews()), 'topArtists' => $this->reviewedArtists($user)->limit(8)->get(), 'topGenres' => $topGenres, 'byYear' => $byYear,
            'best' => $reviews()->with('album.artists')->orderByDesc('rating')->latest()->limit(5)->get(),
            'spotify' => ($isMe || $can('spotify')) && $user->spotifyConnection ? $spotify->snapshot($user) : null,
            'spotifyConfigured' => $spotify->configured(),
        ];
    }

    private function tabSobre(): array
    {
        return [];
    }

    /** Artistas mais avaliados pelo usuário (álbuns), com contagem e média. */
    private function reviewedArtists(User $user)
    {
        return Artist::query()
            ->join('album_artist', fn ($j) => $j->on('album_artist.artist_id', '=', 'artists.id')->where('album_artist.is_primary', true))
            ->join('reviews', fn ($j) => $j->on('reviews.album_id', '=', 'album_artist.album_id')->where('reviews.user_id', $user->id))
            ->select('artists.*', DB::raw('count(reviews.id) as reviews_count'), DB::raw('avg(reviews.rating) as reviews_avg'))
            ->groupBy('artists.id')->orderByDesc('reviews_count')->orderByDesc('reviews_avg');
    }

    // ---------------------------------------------------------------- seguidores

    public function connections(Request $request, User $user, string $which)
    {
        abort_unless(in_array($which, ['seguidores', 'seguindo'], true), 404);
        abort_unless($user->showsSection('follows', $request->user()), 403, 'Este perfil mantém essas informações privadas.');
        $people = ($which === 'seguidores' ? $user->followers() : $user->following())->orderBy('follows.created_at', 'desc')->paginate(30);
        $myFollowing = $request->user() ? $request->user()->following()->pluck('users.id') : collect();
        return view('profile.connections', compact('user', 'which', 'people', 'myFollowing'));
    }

    // ---------------------------------------------------------------- configurações

    public function edit(Request $request)
    {
        $spotify = app(SpotifyStats::class);
        return view('profile.settings', ['user' => $request->user(), 'spotifyConfigured' => $spotify->configured(), 'spotifyStatus' => $request->user()->spotifyConnection]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $requested = Username::normalize($request->input('username'));
        $changing = $requested !== $user->username;

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:60'],
            'username' => ['required', 'string', new ValidUsername($user)],
            'bio' => ['nullable', 'string', 'max:300'],
            'location' => ['nullable', 'string', 'max:80'],
            'links' => ['nullable', 'array', 'max:5'],
            'links.*.label' => ['nullable', 'string', 'max:30'],
            'links.*.url' => ['nullable', 'url:http,https', 'max:200'],
            'accent' => ['nullable', 'string', Rule::in(array_keys(User::ACCENTS))],
            'banner_position' => ['nullable', 'integer', 'between:0,100'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=3000'],
        ], [
            'avatar.max' => 'A foto pode ter até 2 MB.', 'avatar.image' => 'Envie uma imagem JPG, PNG ou WebP.', 'avatar.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'banner.max' => 'O banner pode ter até 4 MB.', 'banner.image' => 'Envie uma imagem JPG, PNG ou WebP.', 'banner.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'links.*.url.url' => 'Informe links completos, começando com http:// ou https://.',
        ]);

        if ($changing && ($until = $user->usernameLockedUntil())) {
            return back()->withInput()->withErrors(['username' => 'Você só pode trocar o nome de usuário novamente em '.$until->format('d/m/Y').'.']);
        }

        $privacy = [];
        foreach (array_keys(User::PRIVACY_DEFAULTS) as $key) $privacy[$key] = $request->boolean('privacy_'.$key);

        $links = collect($data['links'] ?? [])->filter(fn ($l) => ! empty($l['url']))
            ->map(fn ($l) => ['label' => trim($l['label'] ?? '') ?: (parse_url($l['url'], PHP_URL_HOST) ?: 'Link'), 'url' => $l['url']])->values()->all();

        $attrs = ['display_name' => $data['display_name'], 'bio' => $data['bio'] ?? null, 'location' => $data['location'] ?? null, 'links' => $links ?: null,
            'accent' => $data['accent'] ?? null, 'banner_position' => (int) ($data['banner_position'] ?? 50),
            'is_private' => $request->boolean('is_private'), 'privacy' => $privacy];

        // A imagem antiga só é apagada DEPOIS que o banco confirmou a nova (se algo falhar, nada se perde).
        $obsolete = [];
        $created = [];
        foreach (['avatar' => 'avatars', 'banner' => 'banners'] as $field => $folder) {
            $column = $field.'_url';
            if ($file = $request->file($field)) {
                $dir = public_path('uploads/'.$folder);
                File::ensureDirectoryExists($dir);
                $name = $user->id.'-'.bin2hex(random_bytes(6)).'.'.$file->guessExtension();
                $file->move($dir, $name);
                $created[] = [$dir.'/'.$name];
                $obsolete[] = [$user->{$column}, $folder];
                $attrs[$column] = '/uploads/'.$folder.'/'.$name;
            } elseif ($request->boolean('remove_'.$field)) {
                $obsolete[] = [$user->{$column}, $folder];
                $attrs[$column] = null;
            }
        }

        try {
            $this->saveProfile($user, $attrs, $changing, $requested);
        } catch (\Throwable $e) {
            foreach ($created as [$path]) File::delete($path);   // desfaz só o que acabou de ser enviado
            throw $e;
        }
        foreach ($obsolete as [$url, $folder]) $this->deleteUpload($url, $folder);

        if ($request->expectsJson()) {
            session()->flash('status', 'Perfil atualizado.');
            return response()->json(['ok' => true, 'redirect' => route('settings.edit')]);
        }
        return redirect()->route('settings.edit')->with('status', 'Perfil atualizado.');
    }

    private function saveProfile(User $user, array $attrs, bool $changing, string $requested): void
    {
        DB::transaction(function () use ($user, $attrs, $changing, $requested) {
            if ($changing) {
                // O nome antigo passa a redirecionar e fica reservado para este usuário.
                UsernameRedirect::where('username', $requested)->where('user_id', $user->id)->delete();
                UsernameRedirect::updateOrCreate(['username' => $user->username], ['user_id' => $user->id]);
                $attrs += ['username' => $requested, 'username_changed_at' => now()];
            }
            $user->update($attrs);
        });
    }

    private function deleteUpload(?string $url, string $folder): void
    {
        if ($url && str_starts_with($url, '/uploads/'.$folder.'/')) File::delete(public_path(ltrim($url, '/')));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['current_password.current_password' => 'A senha atual está incorreta.', 'password.confirmed' => 'A confirmação não confere.', 'password.min' => 'A nova senha precisa ter ao menos 8 caracteres.']);
        $request->user()->update(['password' => $data['password']]);
        return back()->with('status', 'Senha alterada.');
    }
}
