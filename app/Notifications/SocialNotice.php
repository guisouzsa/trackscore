<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Notificação social gravada na tabela `notifications`.
 * Payload enxuto: só o necessário para exibir e navegar (nenhum dado de catálogo é copiado além do título citado no texto).
 */
class SocialNotice extends Notification
{
    public const CATEGORIES = ['seguidores', 'avaliacoes', 'listas', 'mencoes', 'plataforma'];

    public function __construct(public string $kind, public ?User $actor, public string $text, public string $url, public string $category = 'avaliacoes') {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind, 'category' => $this->category,
            'actor_id' => $this->actor?->id, 'actor_name' => $this->actor?->shownName(),
            'actor_username' => $this->actor?->username, 'actor_avatar' => $this->actor?->avatar_url,
            'text' => $this->text, 'url' => $this->url,
        ];
    }
}
