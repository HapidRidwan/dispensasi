<?php

namespace App\Events;

use App\Models\Dispensation;
use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationCreated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Notification $notification) {}

    public function broadcastOn(): array
    {
        $this->notification->loadMissing('user');
        $channels = [new PrivateChannel('user.'.$this->notification->user_id)];

        if ($this->notification->user && $this->notification->user->role === 'admin') {
            $channels[] = new PrivateChannel('admin');
        }

        if ($this->notification->user && $this->notification->user->role === 'guru_piket') {
            $channels[] = new PrivateChannel('guru-piket');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'notification.created';
    }

    public function broadcastWith(): array
    {
        $this->notification->loadMissing('user', 'dispensation');
        $role = $this->notification->user?->role;
        $notificationRoute = match ($role) {
            'admin' => 'admin.notifications.index',
            'guru' => 'guru.notifications.index',
            'guru_piket' => 'piket.notifications.index',
            default => 'siswa.notifications.index',
        };
        $dispensationRoute = match (true) {
            $role === 'admin' => 'admin.dispensations.show',
            $role === 'guru' && $this->notification->dispensation?->letter_kind === Dispensation::KIND_TEACHER_DUTY => 'guru.activities.show',
            $role === 'guru' && $this->notification->dispensation?->letter_kind === Dispensation::KIND_TEACHER_PERMIT => 'guru.teacher-permits.show',
            $role === 'guru' => 'guru.dispensations.show',
            $role === 'guru_piket' => 'piket.permits.show',
            $role === 'siswa' => 'siswa.dispensations.show',
            default => null,
        };

        return [
            'id' => $this->notification->id,
            'title' => $this->notification->title,
            'message' => $this->notification->message,
            'notification_type' => $this->notification->notification_type,
            'dispensation_id' => $this->notification->dispensation_id,
            'is_read' => $this->notification->is_read,
            'created_at' => optional($this->notification->created_at)->toIso8601String(),
            'url' => $this->notification->dispensation_id && $dispensationRoute
                ? route($dispensationRoute, $this->notification->dispensation_id)
                : route($notificationRoute),
        ];
    }
}
