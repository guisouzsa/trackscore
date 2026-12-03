<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/** Ordenação e filtros compartilhados pelas listas de avaliações (minhas avaliações e aba do perfil). */
class ReviewQuery
{
    public const ORDERS = ['recentes' => 'Mais recentes', 'antigas' => 'Mais antigas', 'melhores' => 'Melhor avaliadas', 'piores' => 'Menor avaliação'];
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
        match (self::order($request)) {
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
