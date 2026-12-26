<?php

namespace App\Notifications;

use App\Models\WorkItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BugTriagedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly WorkItem $bug,
        public readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'work_item_id' => $this->bug->id,
            'key' => $this->bug->key,
            'title' => $this->bug->title,
            'severity' => $this->bug->severity?->value,
            'project_id' => $this->bug->project_id,
            'message' => $this->message,
        ];
    }
}
