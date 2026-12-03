<?php

namespace App\Http\Controllers;

use App\Notifications\SocialNotice;
use App\Support\Sql;
use Illuminate\Http\Request;

/**
 * Central de notificações. TODAS as consultas partem de $request->user()->notifications():
 * um usuário nunca enxerga, marca ou apaga notificações de outro (id alheio = 404).
 */
class NotificationController extends Controller
{
    private const PAGE = 15;

    /** Página completa (acessível, funciona sem JavaScript). */
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);
        $unread = $user->unreadNotifications()->count();
        return view('notifications.index', compact('notifications', 'unread'));
    }

    /** Lista paginada por cursor (usada pelo painel). Filtros: tab=todas|nao-lidas, categoria. */
    public function list(Request $request)
    {
        $data = $request->validate([
            'tab' => ['nullable', 'in:todas,nao-lidas'],
            'categoria' => ['nullable', 'in:'.implode(',', SocialNotice::CATEGORIES)],
            'cursor' => ['nullable', 'string', 'max:300'],
        ]);
        $query = $request->user()->notifications()->orderByDesc('created_at')->orderByDesc('id');
        if (($data['tab'] ?? 'todas') === 'nao-lidas') $query->whereNull('read_at');
        if (! empty($data['categoria'])) $query->whereRaw('CAST('.Sql::jsonText('data', 'category').' AS TEXT) = ?', [$data['categoria']]);

        $page = $query->cursorPaginate(self::PAGE)->withQueryString();
        return response()->json([
            'items' => $page->getCollection()->map(fn ($n) => $this->present($n))->values(),
            'next' => $page->nextCursor()?->encode(),
            'unread' => $request->user()->unreadNotifications()->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Resumo mínimo para atualização "quase em tempo real": contagem de não lidas + id da mais recente.
     * Responde 304 (sem corpo) quando nada mudou, para custar quase nada.
     */
    public function summary(Request $request)
    {
        $user = $request->user();
        $unread = $user->unreadNotifications()->count();
        $latest = $user->notifications()->orderByDesc('created_at')->orderByDesc('id')->value('id');
        $payload = ['unread' => $unread, 'latest' => $latest];
        $etag = '"'.md5(json_encode($payload)).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
        }
        return response()->json($payload)->header('ETag', $etag)->header('Cache-Control', 'private, no-cache');
    }

    public function read(Request $request, string $id)
    {
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();
        return $this->done($request, 'Notificação marcada como lida.');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return $this->done($request, 'Notificações marcadas como lidas.');
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->delete();
        return $this->done($request, 'Notificação removida.');
    }

    private function done(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread' => $request->user()->unreadNotifications()->count()]);
        }
        return back()->with('status', $message);
    }

    private function present($n): array
    {
        $d = $n->data;
        return [
            'id' => $n->id,
            'kind' => $d['kind'] ?? 'info',
            'category' => $d['category'] ?? 'avaliacoes',
            'text' => $d['text'] ?? 'Nova notificação',
            'url' => $d['url'] ?? null,
            'actor' => ['name' => $d['actor_name'] ?? null, 'avatar' => $d['actor_avatar'] ?? null],
            'read' => $n->read_at !== null,
            'at' => $n->created_at->toIso8601String(),
            'ago' => $n->created_at->diffForHumans(),
        ];
    }
}
