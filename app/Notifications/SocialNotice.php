<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class SocialNotice extends Notification
{
    public function __construct(public string $kind, public User $actor, public string $text, public string $url) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind, 'actor_id' => $this->actor->id, 'actor_name' => $this->actor->shownName(),
            'actor_username' => $this->actor->username, 'actor_avatar' => $this->actor->avatar_url,
            'text' => $this->text, 'url' => $this->url,
        ];
    }
}
