<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/** Ordenação e filtros compartilhados pelas listas de avaliações (minhas avaliações e aba do perfil). */
class ReviewQuery
{
    public const ORDERS = ['recentes' => 'Mais recentes', 'antigas' => 'Mais antigas', 'melhores' => 'Melhor avaliadas', 'piores' => 'Menor avaliação', 'alfabetica' => 'Ordem alfabética'];
    public const PERIODS = ['todo' => 'Todo o período', '7d' => 'Últimos 7 dias', '30d' => 'Últimos 30 dias', '90d' => 'Últimos 90 dias', '6m' => 'Últimos 6 meses', '12m' => 'Últimos 12 meses', 'custom' => 'Intervalo personalizado'];
    public const VIEWS = ['grade' => 'Grade', 'lista' => 'Lista', 'ranking' => 'Ranking'];

    public static function period(Request $request): string
    {
        $p = (string) $request->query('periodo');
        return array_key_exists($p, self::PERIODS) ? $p : 'todo';
    }

    public static function view(Request $request): string
    {
        $v = (string) $request->query('vista');
        return array_key_exists($v, self::VIEWS) ? $v : 'grade';
    }

    /** Datas do intervalo personalizado (Y-m-d válidas) ou null. */
    public static function range(Request $request): array
    {
        $ok = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : null;
        return [$ok($request->query('de')), $ok($request->query('ate'))];
    }
    public const FILTERS = ['todas' => 'Todas', 'comentario' => 'Com comentário', 'favoritas' => 'Apenas favoritas'];

    public static function order(Request $request): string
    {
        $order = (string) $request->query('ordem');
        return array_key_exists($order, self::ORDERS) ? $order : 'recentes';
    }

    public static function filter(Request $request): string
    {
        $filter = (string) $request->query('filtro');
        return array_key_exists($filter, self::FILTERS) ? $filter : 'todas';
    }

    /** @param Builder $query consulta sobre Review (álbuns) ou TrackReview (músicas) */
    public static function apply(Builder|Relation $query, User $owner, Request $request, string $favoritesTable = 'favorites', string $foreignKey = 'album_id'): Builder|Relation
    {
        $table = $query->getModel()->getTable();
        $titleTable = $table === 'reviews' ? 'albums' : 'tracks';
        $period = self::period($request);
        if ($period === 'custom') {
            [$from, $to] = self::range($request);
            if ($from) $query->where("$table.created_at", '>=', $from.' 00:00:00');
            if ($to) $query->where("$table.created_at", '<=', $to.' 23:59:59');
        } elseif ($period !== 'todo') {
            $since = ['7d' => now()->subDays(7), '30d' => now()->subDays(30), '90d' => now()->subDays(90), '6m' => now()->subMonths(6), '12m' => now()->subMonths(12)][$period];
            $query->where("$table.created_at", '>=', $since);
        }
        $order = self::view($request) === 'ranking' && ! $request->query('ordem') ? 'melhores' : self::order($request);
        match ($order) {
            'alfabetica' => $query->orderBy(\Illuminate\Support\Facades\DB::raw("(select title from $titleTable where $titleTable.id = $table.".($table === 'reviews' ? 'album_id' : 'track_id').')')),
            'antigas' => $query->orderBy("$table.created_at")->orderBy("$table.id"),
            'melhores' => $query->orderByDesc("$table.rating")->orderByDesc("$table.created_at"),
            'piores' => $query->orderBy("$table.rating")->orderByDesc("$table.created_at"),
            default => $query->orderByDesc("$table.created_at")->orderByDesc("$table.id"),
        };
        match (self::filter($request)) {
            'comentario' => $query->whereNotNull("$table.body")->where("$table.body", '!=', ''),
            'favoritas' => $query->whereIn("$table.$foreignKey", fn ($q) => $q->select($foreignKey)->from($favoritesTable)->where('user_id', $owner->id)),
            default => null,
        };
        return $query;
    }
}
