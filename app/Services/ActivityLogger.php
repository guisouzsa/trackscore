<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\SocialNotice;
use Illuminate\Database\Eloquent\Model;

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

    /** Notifica $target sobre uma ação de $actor (nunca notifica a si mesmo). */
    public static function notify(User $target, User $actor, string $kind, string $text, string $url): void
    {
        if ($target->is($actor)) return;
        $target->notify(new SocialNotice($kind, $actor, $text, $url));
    }
}
