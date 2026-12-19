<?php

namespace App\Modules\Support\Notifications;

use App\Modules\Support\Models\Ticket;
use Illuminate\Notifications\Notification;

/**
 * Bell notification for the assignee when the customer writes from the portal.
 */
class CustomerReplied extends Notification
{
    public function __construct(public Ticket $ticket, public string $url) {}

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
        return [
            'title' => __('Customer replied on :number', ['number' => $this->ticket->number]),
            'body' => $this->ticket->subject.' · '.$this->ticket->contactName(),
            'url' => $this->url,
            'icon' => 'chat-left-text',
        ];
    }
}
