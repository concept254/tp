<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PortalNotification extends Notification
{
    public function __construct(
        public string $action,
        public string $message,
        public ?string $url = null,
        public ?string $actor = null,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return ['action' => $this->action, 'message' => $this->message, 'url' => $this->url, 'actor' => $this->actor];
    }
}
