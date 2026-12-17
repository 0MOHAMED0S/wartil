<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TeacherSessionTerminated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $teacherId;

    public string $reason;

    public string $terminatedAt;

    /**
     * Create a new event instance.
     */
    public function __construct(int $teacherId, string $reason = 'new_device_login', ?string $terminatedAt = null)
    {
        $this->teacherId = $teacherId;
        $this->reason = $reason;
        $this->terminatedAt = $terminatedAt ?? now()->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('teacher.'.$this->teacherId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'session.terminated';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, int|string>
     */
    public function broadcastWith(): array
    {
        return [
            'teacher_id' => $this->teacherId,
            'reason' => $this->reason,
            'terminated_at' => $this->terminatedAt,
        ];
    }
}

