<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CollageController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShareCardController;
use App\Http\Controllers\CoverProxyController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\SpotifyController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- visitantes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store')->middleware('throttle:login');
    Route::get('/cadastro', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/cadastro', [AuthController::class, 'register'])->name('register.store')->middleware('throttle:register');
    Route::get('/esqueci-senha', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/esqueci-senha', [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/redefinir-senha/{token}', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/redefinir-senha', [AuthController::class, 'reset'])->name('password.update')->middleware('throttle:5,1');
});

// ---------------------------------------------------------------- público (catálogo e comunidade)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/health/live', [HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [HealthController::class, 'ready'])->name('health.ready');
Route::redirect('/inicio', '/')->name('dashboard');
Route::get('/comunidade', [HomeController::class, 'community'])->name('community');
Route::get('/descobrir', [DiscoverController::class, 'index'])->name('discover');
Route::get('/descobrir/dados', [DiscoverController::class, 'data'])->middleware('throttle:60,1')->name('discover.data');
Route::post('/descobrir/atualizar/{category}', [DiscoverController::class, 'refresh'])->middleware('throttle:40,1')->whereAlpha('category')->name('discover.refresh');
Route::get('/buscar', [SearchController::class, 'index'])->name('search');
Route::get('/buscar/sugestoes', [SearchController::class, 'suggest'])->name('search.suggest')->middleware('throttle:90,1');

Route::get('/midia/{kind}/{user}/{v}', [MediaController::class, 'show'])->whereNumber('user')->name('media.user')->middleware('throttle:240,1');
Route::get('/imagem', [CoverProxyController::class, 'show'])->name('image.proxy')->middleware('throttle:120,1');
Route::get('/d/{source}/{kind}/{id}', [CatalogController::class, 'resolve'])->name('catalog.resolve')->middleware('throttle:30,1');
Route::get('/albuns/{album}', [CatalogController::class, 'album'])->name('albums.show');
Route::get('/musicas/{track}', [CatalogController::class, 'track'])->name('tracks.show');
Route::get('/artistas/{artist}', [CatalogController::class, 'artist'])->name('artists.show');

// Perfis públicos: /@gui, /@gui/avaliacoes ... (o username nunca é chave de relacionamento; veja App\Support\Username)
Route::get('/username/disponivel', [ProfileController::class, 'usernameAvailable'])->name('username.check')->middleware('throttle:40,1');
Route::get('/@{user}', [ProfileController::class, 'show'])->name('profile.show');
Route::get('/@{user}/{tab}', [ProfileController::class, 'show'])->whereIn('tab', ProfileController::TABS)->name('profile.tab');
Route::get('/@{user}/{which}', [ProfileController::class, 'connections'])->whereIn('which', ['seguidores', 'seguindo'])->name('profile.connections');
Route::get('/@{username}/listas/{slug}', [ListController::class, 'show'])->name('lists.show');
// Endereços antigos (/u/...) continuam funcionando.
Route::get('/u/{path}', fn (string $path) => redirect('/@'.$path, 301))->where('path', '.*');
Route::get('/listas', [ListController::class, 'index'])->name('lists.index');
Route::get('/colagens/{collage}', [CollageController::class, 'show'])->whereUuid('collage')->name('collages.show');

// ---------------------------------------------------------------- autenticado
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/perfil', [ProfileController::class, 'me'])->name('profile');
    Route::get('/configuracoes', [ProfileController::class, 'edit'])->name('settings.edit');
    Route::put('/configuracoes', [ProfileController::class, 'update'])->name('settings.update');
    Route::put('/configuracoes/senha', [ProfileController::class, 'updatePassword'])->name('settings.password');

    Route::delete('/buscar/historico', [SearchController::class, 'clearHistory'])->name('search.history.clear');

    // avaliações
    Route::get('/avaliacoes', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/avaliacoes/criar', [ReviewController::class, 'create'])->name('reviews.create');
    Route::get('/albuns/{album}/avaliar', [ReviewController::class, 'rate'])->name('albums.rate');
    Route::post('/albuns/{album}/avaliacao', [ReviewController::class, 'storeAlbum'])->name('reviews.store');
    Route::delete('/avaliacoes/{review}', [ReviewController::class, 'destroyAlbum'])->name('reviews.destroy');
    Route::post('/musicas/{track}/avaliacao', [ReviewController::class, 'storeTrack'])->name('track_reviews.store');
    Route::delete('/avaliacoes-musicas/{review}', [ReviewController::class, 'destroyTrack'])->name('track_reviews.destroy');

    // Colagens
    Route::get('/colagens', [CollageController::class, 'index'])->name('collages.index');
    Route::post('/colagens', [CollageController::class, 'store'])->name('collages.store');
    Route::get('/colagens/albuns', [CollageController::class, 'search'])->name('collages.search')->middleware('throttle:60,1');
    Route::get('/colagens/fonte', [CollageController::class, 'source'])->name('collages.source')->middleware('throttle:40,1');
    Route::post('/colagens/{collage}/duplicar', [CollageController::class, 'duplicate'])->whereUuid('collage')->name('collages.duplicate');
    Route::get('/colagens/{collage}/editar', [CollageController::class, 'edit'])->whereUuid('collage')->name('collages.edit');
    Route::put('/colagens/{collage}', [CollageController::class, 'update'])->whereUuid('collage')->name('collages.update');
    Route::delete('/colagens/{collage}', [CollageController::class, 'destroy'])->whereUuid('collage')->name('collages.destroy');

    // Music Cards (editor no navegador; nada é gerado nem guardado no servidor)
    Route::get('/avaliacoes/{review}/cartao', [ShareCardController::class, 'album'])->name('cards.album');
    Route::get('/avaliacoes-musicas/{review}/cartao', [ShareCardController::class, 'track'])->name('cards.track');
    Route::put('/cartoes/preferencias', [ShareCardController::class, 'savePrefs'])->name('cards.prefs');
    Route::delete('/cartoes/preferencias', [ShareCardController::class, 'resetPrefs'])->name('cards.prefs.reset');

    // biblioteca e favoritos
    Route::get('/biblioteca', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/biblioteca/{album}', [LibraryController::class, 'set'])->name('library.set');
    Route::delete('/biblioteca/{album}', [LibraryController::class, 'remove'])->name('library.remove');
    Route::middleware('throttle:social')->group(function () {
        Route::post('/favoritos/albuns/{album}', [LibraryController::class, 'favoriteAlbum'])->name('favorites.album');
        Route::post('/favoritos/albuns/{album}/destaque', [LibraryController::class, 'highlight'])->name('favorites.highlight');
        Route::post('/favoritos/musicas/{track}', [LibraryController::class, 'favoriteTrack'])->name('favorites.track');
        Route::post('/favoritos/artistas/{artist}', [LibraryController::class, 'favoriteArtist'])->name('favorites.artist');

        // social
        Route::post('/@{user}/seguir', [SocialController::class, 'follow'])->name('follow');
        Route::delete('/@{user}/seguir', [SocialController::class, 'unfollow'])->name('unfollow');
        Route::post('/avaliacoes/{review}/curtir', [SocialController::class, 'likeReview'])->name('reviews.like');
        Route::post('/avaliacoes/{review}/comentarios', [SocialController::class, 'commentReview'])->name('reviews.comment');
        Route::post('/listas/{list}/curtir', [SocialController::class, 'likeList'])->name('lists.like');
        Route::post('/listas/{list}/comentarios', [SocialController::class, 'commentList'])->name('lists.comment');
        Route::post('/comentarios/{comment}/curtir', [SocialController::class, 'likeComment'])->name('comments.like');
        Route::delete('/comentarios/{comment}', [SocialController::class, 'destroyComment'])->name('comments.destroy');
    });
    // notificações (todas as consultas são escopadas ao usuário autenticado)
    Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
    Route::middleware('throttle:notifications')->group(function () {
        Route::get('/notificacoes/lista', [NotificationController::class, 'list'])->name('notifications.list');
        Route::get('/notificacoes/resumo', [NotificationController::class, 'summary'])->name('notifications.summary');
        Route::post('/notificacoes/ler', [NotificationController::class, 'readAll'])->name('notifications.read');
        Route::post('/notificacoes/{id}/lida', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read-one');
        Route::delete('/notificacoes/{id}', [NotificationController::class, 'destroy'])->whereUuid('id')->name('notifications.destroy');
    });

    // listas
    Route::get('/listas/nova', [ListController::class, 'create'])->name('lists.create');
    Route::post('/listas', [ListController::class, 'store'])->name('lists.store');
    Route::get('/listas/{list}/editar', [ListController::class, 'edit'])->name('lists.edit');
    Route::put('/listas/{list}', [ListController::class, 'update'])->name('lists.update');
    Route::delete('/listas/{list}', [ListController::class, 'destroy'])->name('lists.destroy');
    Route::post('/listas/{list}/itens', [ListController::class, 'addItem'])->name('lists.items.add');
    Route::delete('/listas/{list}/itens/{type}/{id}', [ListController::class, 'removeItem'])->name('lists.items.remove');
    Route::post('/listas/{list}/itens/{type}/{id}/mover', [ListController::class, 'moveItem'])->name('lists.items.move');

    // estatísticas
    Route::get('/estatisticas', [StatsController::class, 'index'])->name('stats.index');
    Route::get('/estatisticas/retrospectiva/{year}', [StatsController::class, 'wrapped'])->whereNumber('year')->name('stats.wrapped');

    // Spotify (opcional)
    Route::get('/spotify', [SpotifyController::class, 'index'])->name('spotify.index');
    Route::get('/spotify/conectar', [SpotifyController::class, 'connect'])->name('spotify.connect');
    Route::get('/spotify/retorno', [SpotifyController::class, 'callback'])->name('spotify.callback');
    Route::post('/spotify/sincronizar', [SpotifyController::class, 'sync'])->name('spotify.sync')->middleware('throttle:6,1');
    Route::delete('/spotify', [SpotifyController::class, 'disconnect'])->name('spotify.disconnect');
});
