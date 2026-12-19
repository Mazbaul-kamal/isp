<?php

namespace App\Modules\Portal\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Bell notification for staff when a customer asks for something from the portal
 * (a package change, or a bKash/Nagad payment to verify).
 */
class PortalRequestReceived extends Notification
{
    public function __construct(public string $title, public string $body, public string $url, public string $icon) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url, 'icon' => $this->icon];
    }
}
