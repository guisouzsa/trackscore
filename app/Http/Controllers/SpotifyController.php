<?php

namespace App\Http\Controllers;

use App\Services\Spotify\SpotifyStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SpotifyController extends Controller
{
    public function connect(Request $request, SpotifyStats $spotify)
    {
        if (! $spotify->configured()) return redirect()->route('settings.edit')->with('error', 'A integração com o Spotify não está configurada neste servidor.');
        $state = Str::random(40);
        $request->session()->put('spotify_state', $state);
        return redirect()->away($spotify->authorizeUrl($state));
    }

    public function callback(Request $request, SpotifyStats $spotify)
    {
        $expected = $request->session()->pull('spotify_state');
        if (! $expected || ! hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('settings.edit')->with('error', 'Não foi possível validar a conexão com o Spotify. Tente novamente.');
        }
        if ($request->query('error') || ! $request->query('code')) {
            return redirect()->route('settings.edit')->with('error', 'Você não autorizou a conexão com o Spotify.');
        }
        $ok = $spotify->exchange($request->user(), (string) $request->query('code'));
        Cache::forget('spotify:top:'.$request->user()->id);
        return redirect()->route('stats.index')->with($ok ? 'status' : 'error', $ok ? 'Spotify conectado.' : 'Falha ao conectar com o Spotify.');
    }

    public function disconnect(Request $request)
    {
        $request->user()->spotifyConnection?->delete();
        Cache::forget('spotify:top:'.$request->user()->id);
        return back()->with('status', 'Spotify desconectado e tokens removidos.');
    }
}
