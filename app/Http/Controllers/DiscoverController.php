<?php

namespace App\Http\Controllers;

use App\Services\Explorer\ExplorerFeed;
use App\Services\Music\MusicManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Explorer: radar global de música. Só fontes externas (Deezer, Apple Music); nada da comunidade influencia
 * o que aparece. A página renderiza o que já está em cache (sem esperar APIs) e a revalidação roda em
 * segundo plano pelas rotas "atualizar", chamadas pelo navegador ao abrir/recarregar.
 */
class DiscoverController extends Controller
{
    public function __construct(private MusicManager $music, private ExplorerFeed $feed) {}

    private function filters(Request $request): array
    {
        $type = in_array($request->query('tipo'), ['album', 'single', 'ep'], true) ? $request->query('tipo') : null;
        return [max(0, (int) $request->query('genero', 0)), $type];
    }

    private function sections(int $genre, ?string $type): array
    {
        $out = [];
        foreach (ExplorerFeed::categories() as $cat) {
            if ($this->feed->supports($cat, $genre)) $out[$cat] = $this->feed->view($cat, $genre, $type);
        }
        return $out;
    }

    public function index(Request $request)
    {
        [$genre, $type] = $this->filters($request);
        return view('discover.index', [
            'genres' => $this->music->genres(), 'genre' => $genre, 'type' => $type,
            'sections' => $this->sections($genre, $type),
        ]);
    }

    /** Fragmentos (HTML) de todas as seções a partir do cache, para trocar filtros sem recarregar a página. */
    public function data(Request $request): JsonResponse
    {
        [$genre, $type] = $this->filters($request);
        return response()->json(['sections' => collect($this->sections($genre, $type))->map(fn ($v) => $this->payload($v))->all()])
            ->header('Cache-Control', 'no-store');
    }

    /** Revalida UMA categoria (se vencida) e devolve o resultado. Idempotente e protegida contra concorrência. */
    public function refresh(Request $request, string $category): JsonResponse
    {
        abort_unless(isset(ExplorerFeed::CATEGORIES[$category]), 404);
        [$genre, $type] = $this->filters($request);
        $status = $this->feed->refresh($category, $genre);
        $v = $this->feed->view($category, $genre, $type);
        $v['failed'] = in_array($status, ['failed', 'backoff'], true);
        return response()->json(['status' => $status] + $this->payload($v))->header('Cache-Control', 'no-store');
    }

    private function payload(array $v): array
    {
        return [
            'state' => $v['state'], 'hash' => $v['hash'], 'updated' => $v['updated'],
            'section' => view('discover.partials.section', ['v' => $v, 'genre' => $v['genre']])->render(),
            'meta' => view('discover.partials.meta', ['v' => $v])->render(),
            'html' => view('discover.partials.body', ['v' => $v])->render(),
        ];
    }
}
