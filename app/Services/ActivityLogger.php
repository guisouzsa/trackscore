<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\SocialNotice;
use App\Support\Sql;
use Illuminate\Support\Facades\DB;

/** Registra atividades (feed) e dispara notificações sociais. */
class ActivityLogger
{
    public static function record(User $user, string $type, string $subjectType, int $subjectId): void
    {
        Activity::firstOrCreate(['user_id' => $user->id, 'type' => $type, 'subject_type' => $subjectType, 'subject_id' => $subjectId]);
    }

    public static function forget(string $subjectType, int $subjectId, ?string $type = null): void
    {
        Activity::where('subject_type', $subjectType)->where('subject_id', $subjectId)
            ->when($type, fn ($q) => $q->where('type', $type))->delete();
    }

    /**
     * Notifica $target sobre uma ação de $actor. Nunca notifica a si mesmo e não duplica:
     * se já existe uma notificação NÃO LIDA igual (mesmo autor, tipo e destino), nada é criado
     * (evita spam ao curtir/descurtir repetidamente). Retorna se criou.
     */
    public static function notify(User $target, User $actor, string $kind, string $text, string $url, string $category = 'avaliacoes'): bool
    {
        if ($target->is($actor)) return false;
        $exists = $target->unreadNotifications()
            ->whereRaw('CAST('.Sql::jsonText('data', 'actor_id').' AS TEXT) = ?', [(string) $actor->id])
            ->whereRaw('CAST('.Sql::jsonText('data', 'kind').' AS TEXT) = ?', [$kind])
            ->whereRaw('CAST('.Sql::jsonText('data', 'url').' AS TEXT) = ?', [$url])->exists();
        if ($exists) return false;
        $target->notify(new SocialNotice($kind, $actor, $text, $url, $category));
        return true;
    }

    /** Notifica usuários mencionados (@username) em um texto, exceto o autor e quem já foi avisado nesta ação. */
    public static function notifyMentions(User $actor, string $body, string $url, string $context, array $alreadyNotified = []): void
    {
        preg_match_all('/(?<![\w@.])@([A-Za-z0-9_.]{3,30})/u', $body, $m);
        $names = collect($m[1])->map(fn ($n) => mb_strtolower(rtrim($n, '.')))->unique()->take(5);
        if ($names->isEmpty()) return;
        User::whereIn(DB::raw('lower(username)'), $names->all())
            ->whereNotIn('id', array_merge([$actor->id], $alreadyNotified))->get()
            ->each(fn (User $u) => self::notify($u, $actor, 'mention', $actor->shownName().' mencionou você '.$context.'.', $url, 'mencoes'));
    }
}
