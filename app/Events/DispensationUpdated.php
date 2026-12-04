<?php

namespace App\Events;

use App\Models\Dispensation;
use App\Services\NotificationService;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DispensationUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Dispensation $dispensation,
        public string $action = 'updated',
    ) {}

    public function broadcastOn(): array
    {
        $notifications = app(NotificationService::class);
        $userIds = collect([$this->dispensation->applicant_user_id])
            ->merge($notifications->recipientUserIds($this->dispensation))
            ->merge($notifications->responsibleUserIds($this->dispensation));

        foreach ($this->dispensation->recipients()->with('student')->get() as $recipient) {
            if ($recipient->student) {
                $userIds = $userIds->merge($notifications->homeroomTeacherUserIds($recipient->student));
            }
        }

        $channels = $userIds
            ->filter()
            ->unique()
            ->map(fn ($id) => new PrivateChannel('user.'.$id))
            ->values()
            ->all();

        $channels[] = new PrivateChannel('admin');

        if ($this->dispensation->isStudentPermit()) {
            $channels[] = new PrivateChannel('guru-piket');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'dispensation.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->dispensation->id,
            'letter_kind' => $this->dispensation->letter_kind,
            'status' => $this->dispensation->status,
            'title' => $this->dispensation->title,
            'action' => $this->action,
        ];
    }
}
