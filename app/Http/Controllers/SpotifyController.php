<?php

namespace App\Http\Controllers;

use App\Services\Spotify\SpotifyStats;
use Illuminate\Http\Request;

class SpotifyController extends Controller
{
    /** Aba própria do Spotify (navbar): ouvindo agora + estatísticas de reprodução da conta conectada. */
    public function index(Request $request, SpotifyStats $spotify)
    {
        $user = $request->user();
        return view('spotify.index', [
            'user' => $user, 'isMe' => true,
            'spotify' => $user->spotifyConnection ? $spotify->snapshot($user) : null,
            'spotifyConfigured' => $spotify->configured(),
            'nowPlaying' => $spotify->nowPlaying($user),
        ]);
    }

    public function connect(Request $request, SpotifyStats $spotify)
    {
        if (! $spotify->configured()) return redirect()->route('settings.edit')->with('error', 'A integração com o Spotify não está configurada neste servidor.');
        $auth = $spotify->beginAuthorization();
        // state (anti-CSRF) e code_verifier (PKCE) ficam só na sessão do servidor.
        $request->session()->put('spotify_oauth', ['state' => $auth['state'], 'verifier' => $auth['verifier']]);
        return redirect()->away($auth['url']);
    }

    public function callback(Request $request, SpotifyStats $spotify)
    {
        $stored = $request->session()->pull('spotify_oauth');
        if (! $stored || ! hash_equals($stored['state'], (string) $request->query('state'))) {
            return redirect()->route('settings.edit')->with('error', 'Não foi possível validar a conexão com o Spotify. Tente novamente.');
        }
        if ($request->query('error') || ! $request->query('code')) {
            return redirect()->route('settings.edit')->with('error', 'Você não autorizou a conexão com o Spotify.');
        }
        $ok = $spotify->exchange($request->user(), (string) $request->query('code'), $stored['verifier']);
        return redirect()->route('settings.edit')->with($ok ? 'status' : 'error', $ok ? 'Spotify conectado.' : 'Falha ao conectar com o Spotify.');
    }

    public function sync(Request $request, SpotifyStats $spotify)
    {
        abort_unless($request->user()->spotifyConnection, 404);
        $snapshot = $spotify->snapshot($request->user(), refresh: true);
        return back()->with($snapshot['error'] ? 'error' : 'status', $snapshot['error'] ?? 'Estatísticas do Spotify atualizadas.');
    }

    public function disconnect(Request $request, SpotifyStats $spotify)
    {
        $spotify->disconnect($request->user());
        return back()->with('status', 'Spotify desconectado e tokens removidos. Para revogar o acesso também no Spotify, use spotify.com/account/apps.');
    }
}
