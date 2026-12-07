<?php

namespace App\Events;

use App\Models\TeacherAssignment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherAssignmentUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public TeacherAssignment $assignment,
        public string $action = 'updated',
    ) {}

    public function broadcastOn(): array
    {
        $this->assignment->loadMissing('teacher.user');
        $channels = [new PrivateChannel('admin')];

        if ($userId = $this->assignment->teacher?->user_id) {
            $channels[] = new PrivateChannel('user.'.$userId);
        }

        if ($this->assignment->assignment_type === TeacherAssignment::TYPE_DUTY) {
            $channels[] = new PrivateChannel('guru-piket');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'teacher-assignment.updated';
    }

    public function broadcastWith(): array
    {
        $this->assignment->loadMissing('teacher.user', 'class');

        return [
            'id' => $this->assignment->id,
            'teacher_id' => $this->assignment->teacher_id,
            'teacher_name' => $this->assignment->teacher?->user?->name,
            'assignment_type' => $this->assignment->assignment_type,
            'activity_name' => $this->assignment->activity_name,
            'class_name' => $this->assignment->class?->name,
            'action' => $this->action,
        ];
    }
}
