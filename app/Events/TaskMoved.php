<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskMoved implements ShouldBroadcast // Implement this interface
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $task;

    /**
     * Create a new event instance.
     */
    public function __construct(Task $task)
    {
        // I-load natin ang task kasama ang board para makuha ang project_id
        $this->task = $task->load('board');
    }

    /**
     * Get the channels the event should broadcast on.
     * Dito natin sasabihin kung SAAN ipapadala ang signal (e.g., Project Channel)
     */
    public function broadcastOn(): array
    {
        // Mag-broadcast sa specific channel ng Project
        // Example channel name: 'project.project-uuid-here'
        return [
            new PrivateChannel('project.' . $this->task->board->project_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'task.moved';
    }
}