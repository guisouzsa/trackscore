<?php

namespace App\Http\Controllers;

use App\Support\Music\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Entrega capas de álbuns do próprio domínio, para o canvas do editor de cards poder exportar a imagem
 * (imagens de outro domínio "contaminam" o canvas). NÃO armazena nada: busca, repassa e deixa o cache com o navegador.
 *
 * Segurança (SSRF): só https, só hosts da lista permitida em config('music.image_hosts'), sem seguir redirecionamentos,
 * só content-type image/*, limite de tamanho e de tempo.
 */
class CoverProxyController extends Controller
{
    private const MAX_BYTES = 6 * 1024 * 1024;

    public function show(Request $request)
    {
        $url = (string) $request->query('u', '');
        abort_unless($this->allowed($url), 404);

        try {
            $res = Http::timeout(6)->withOptions(['allow_redirects' => false])->accept('image/*')->get(Images::cover($url, 1000));
        } catch (\Throwable) {
            abort(404);
        }
        $type = strtolower((string) $res->header('Content-Type'));
        abort_unless($res->status() === 200 && str_starts_with($type, 'image/') && ! str_contains($type, 'svg'), 404);
        abort_if(strlen($res->body()) > self::MAX_BYTES, 404);

        return response($res->body(), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=604800, immutable',
            'Access-Control-Allow-Origin' => '*',          // só imagens públicas de capa
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function allowed(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['port'])) return false;
        $host = strtolower($parts['host']);
        foreach ((array) config('music.image_hosts', []) as $allowed) {
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) return true;
        }
        return false;
    }
}
